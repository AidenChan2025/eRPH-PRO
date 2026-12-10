<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class RphAiAssistant
{
    public function draft(array $input): array
    {
        $topic = (string) ($input['topic'] ?? $input['title'] ?? $input['subject'] ?? 'pembelajaran');
        $grade = (string) ($input['grade_level'] ?? 'murid');
        $fallback = [
            'title' => $topic,
            'objektif' => "Murid {$grade} dapat menerangkan dan menggunakan {$topic} dengan betul.",
            'kriteria_kejayaan' => "Murid dapat menyelesaikan sekurang-kurangnya 3 daripada 4 tugasan dan menerangkan jawapan.",
            'aktiviti' => "Set induksi: kaitkan {$topic} dengan pengalaman murid. Guru menerangkan contoh berpandu; murid menjalankan aktiviti berpasangan dan berkongsi dapatan.",
            'differentiation' => 'Sokongan: kad petunjuk, contoh langkah demi langkah dan bimbingan kumpulan kecil. Pengayaan: tugasan aplikasi terbuka dengan justifikasi.',
            'pentaksiran' => 'Pemerhatian, soal jawab dan semakan hasil kerja; gunakan bukti untuk menentukan TP secara profesional.',
            'pbd_tp_mapping' => ['TP1' => 'Mengenal pasti dengan bimbingan', 'TP2' => 'Memahami dan melaksanakan tugasan rutin', 'TP3' => 'Mengaplikasi pengetahuan dalam situasi biasa'],
            'refleksi' => 'Siapakah yang mencapai objektif? Apakah bukti pembelajaran dan tindakan susulan yang diperlukan?',
            'source' => 'deterministic-fallback',
        ];

        return $this->completeJson($input, $fallback, 'Sediakan draf RPH ringkas dalam Bahasa Melayu. Kembalikan JSON sahaja dengan keys title, objektif, kriteria_kejayaan, aktiviti, differentiation, pentaksiran, pbd_tp_mapping, refleksi. Setiap nilai teks hendaklah sesuai untuk borang RPH; pbd_tp_mapping objek TP ke deskriptor. Jangan membuat keputusan rasmi TP.', 'RPH draf');
    }

    public function suggestPbd(array $input): array
    {
        $grade = trim((string) ($input['grade_level'] ?? $input['year_level'] ?? 'Tahun 1'));
        preg_match('/(?:tahun|year|darjah)\\s*(\\d+)|^(\\d+)$/iu', $grade, $matches);
        $year = (int) ($matches[1] ?? $matches[2] ?? 1);
        $max = $year === 1 || str_contains(strtoupper((string) ($input['curriculum_version'] ?? '')), 'KP2027') ? 3 : 6;
        $evidence = trim((string) ($input['evidence'] ?? ''));
        $suggested = $evidence === '' ? 1 : min($max, max(1, (int) ceil(mb_strlen($evidence) / 120)));
        $fallback = ['suggested_tp' => $suggested, 'scale_max' => $max, 'rationale' => $evidence === '' ? 'Bukti belum diberikan; TP1 ialah titik mula konservatif dan perlu disahkan guru.' : 'Cadangan konservatif berdasarkan bukti yang diberi; guru perlu mengesahkan bukti terhadap deskriptor kurikulum.', 'confidence' => $evidence === '' ? 0.2 : 0.45, 'source' => 'deterministic-fallback'];

        $result = $this->completeJson($input, $fallback, "Cadangkan TP berdasarkan bukti sahaja. Return JSON keys suggested_tp (integer), scale_max (integer), rationale (string), confidence (number 0..1). Maksimum skala ialah {$max}; jangan melebihi had. Ini cadangan untuk semakan guru.", 'PBD');
        $result['scale_max'] = $max;
        // Apply the scale cap after the provider response; the fallback remains
        // conservative and monotonic with the amount of supplied evidence.
        $result['suggested_tp'] = min($max, max((int) $fallback['suggested_tp'], min($max, (int) $result['suggested_tp'])));
        $result['confidence'] = min(1, max(0, (float) $result['confidence']));

        return $result;
    }

    public function coTeachingSplit(array $input): array
    {
        $model = (string) ($input['model'] ?? 'One Teach One Assist');
        $models = ['One Teach One Observe', 'One Teach One Assist', 'Station Teaching', 'Parallel Teaching', 'Alternative Teaching', 'Team Teaching'];
        if (! in_array($model, $models, true)) $model = $models[1];
        $topic = (string) ($input['topic'] ?? $input['title'] ?? 'topik pembelajaran');
        $fallback = ['model' => $model, 'lead_tasks' => 'Memimpin penerangan dan memodelkan strategi bagi '.$topic.'.', 'support_tasks' => 'Memantau penglibatan, merekod pemerhatian dan memberi sokongan terarah kepada murid.', 'shared_activities' => ['Menetapkan objektif bersama', 'Menyemak hasil pembelajaran dan merancang susulan'], 'transitions' => ['Terangkan arahan dan peranan sebelum aktiviti', 'Beri isyarat pertukaran yang dipersetujui', 'Semak kefahaman sebelum penutup'], 'source' => 'deterministic-fallback'];

        return $this->completeJson($input, $fallback, 'Jana pembahagian tugas co-teaching praktikal. Kekalkan model yang diminta. Return JSON keys model, lead_tasks, support_tasks, shared_activities (array), transitions (array).', 'Co-teaching');
    }

    private function completeJson(array $input, array $fallback, string $instruction, string $label): array
    {
        $key = (string) config('services.deepseek.api_key');
        if ($key === '' || strtolower($key) === 'null') return $fallback;

        try {
            $response = Http::withToken($key)->acceptJson()->timeout(12)->post(rtrim((string) config('services.deepseek.base_url'), '/') . '/chat/completions', [
                'model' => config('services.deepseek.model', 'deepseek-chat'), 'temperature' => 0.1, 'response_format' => ['type' => 'json_object'],
                'messages' => [['role' => 'system', 'content' => $instruction], ['role' => 'user', 'content' => json_encode($input, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]],
            ])->throw();
            $json = json_decode((string) data_get($response->json(), 'choices.0.message.content'), true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($json)) return $fallback;
            foreach ($fallback as $field => $default) {
                if ($field === 'source') continue;
                if (! array_key_exists($field, $json) || ! is_string($default) && ! is_array($default) && ! is_int($default) && ! is_float($default)) continue;
                if (gettype($json[$field]) === gettype($default)) $fallback[$field] = $json[$field];
            }
            $fallback['source'] = 'deepseek';
            return $fallback;
        } catch (\Throwable) {
            return $fallback;
        }
    }
}
