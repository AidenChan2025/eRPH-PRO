<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;

class TimetableOcrService
{
    private const SYSTEM_PROMPT = <<<'PROMPT'
You are an OCR and structured timetable extractor for Malaysian school teachers (SK, SJKC, SJKT, SMK).
Extract every teaching period from the uploaded Jadual Waktu (timetable) image.
Ignore recess/rehat, assembly/perhimpunan, or blank cells.
Return ONLY valid JSON with this exact schema:
{"entries":[{"day_of_week":1,"start_time":"07:40","end_time":"08:10","subject":"Bahasa Melayu","class_name":"5 Bestari","room":""}]}
Rules:
- day_of_week: integer 1=Monday (Isnin/星期一), 2=Tuesday (Selasa/星期二), 3=Wednesday (Rabu/星期三), 4=Thursday (Khamis/星期四), 5=Friday (Jumaat/星期五), 6=Saturday, 7=Sunday (Ahad).
- start_time and end_time: 24-hour HH:MM format.
- subject: full or clear subject name (e.g. Bahasa Melayu, Matematik, Sains, English, 华文).
- class_name: class name (e.g. 5 Bestari, 3A, 4M).
- Do not include markdown fences or commentary.
PROMPT;

    /**
     * @return array{provider: string|null, status: string, entries: array<int, array<string, mixed>>, error: string|null}
     */
    public function extract(string $binaryImage, string $mimeType): array
    {
        $provider = strtolower((string) config('services.timetable_ocr.provider', 'tesseract'));

        if ($provider === 'tesseract' || $provider === 'local') {
            return $this->extractWithLocalTesseract($binaryImage, $mimeType);
        }

        $apiKey = (string) config('services.timetable_ocr.api_key', '');

        if ($apiKey === '' || strtolower($apiKey) === 'null') {
            return [
                'provider' => $provider,
                'status' => 'manual_required',
                'entries' => [],
                'error' => 'Vision OCR API key is not configured. Image archived; please enter or review timetable rows manually.',
            ];
        }

        try {
            $rawText = $provider === 'openai'
                ? $this->callOpenAiVision($binaryImage, $mimeType, $apiKey)
                : $this->callGeminiVision($binaryImage, $mimeType, $apiKey);

            $entries = $this->parseEntriesFromJsonText($rawText);

            return [
                'provider' => $provider,
                'status' => 'completed',
                'entries' => $entries,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'provider' => $provider,
                'status' => 'failed',
                'entries' => [],
                'error' => mb_substr($e->getMessage(), 0, 500),
            ];
        }
    }

    private function extractWithLocalTesseract(string $binaryImage, string $mimeType): array
    {
        $bin = (string) config('services.timetable_ocr.tesseract_bin', 'tesseract');
        $lang = (string) config('services.timetable_ocr.tesseract_lang', 'eng+msa+chi_sim');

        $ext = match ($mimeType) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $tmpPath = sys_get_temp_dir().'/erph_ocr_'.bin2hex(random_bytes(8)).'.'.$ext;
        file_put_contents($tmpPath, $binaryImage);

        try {
            $process = new Process([$bin, $tmpPath, 'stdout', '-l', $lang, '--psm', '6']);
            $process->setTimeout(30);
            $process->run();

            if (! $process->isSuccessful()) {
                return [
                    'provider' => 'tesseract',
                    'status' => 'manual_required',
                    'entries' => [],
                    'error' => 'Local Tesseract OCR is unavailable on this server. Image archived; please review or enter rows manually.',
                ];
            }

            $entries = $this->parseEntriesFromPlainText($process->getOutput());

            return [
                'provider' => 'tesseract',
                'status' => count($entries) > 0 ? 'completed' : 'manual_required',
                'entries' => $entries,
                'error' => count($entries) > 0 ? null : 'Tesseract could not detect structured periods. Image archived; please review manually.',
            ];
        } catch (\Throwable) {
            return [
                'provider' => 'tesseract',
                'status' => 'manual_required',
                'entries' => [],
                'error' => 'Local Tesseract OCR could not be executed. Image archived; please review manually.',
            ];
        } finally {
            @unlink($tmpPath);
        }
    }

    /**
     * Deterministic zero-AI CSV parser: day,start_time,end_time,subject,class_name[,room]
     *
     * @return array<int, array{day_of_week: int, start_time: string, end_time: string, subject: string, class_name: string, room: string}>
     */
    public function parseEntriesFromCsv(string $csvText): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($csvText)) ?: [];
        $normalized = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $cols = str_getcsv($line);
            if (count($cols) < 5) {
                continue;
            }

            $day = $this->parseDayToken((string) $cols[0]);
            $start = $this->normalizeTime((string) $cols[1]);
            $end = $this->normalizeTime((string) $cols[2]);
            $subject = trim((string) $cols[3]);
            $className = trim((string) $cols[4]);
            $room = trim((string) ($cols[5] ?? ''));

            if ($day === null || $start === null || $end === null || $subject === '' || $className === '') {
                continue;
            }

            $normalized[] = [
                'day_of_week' => $day,
                'start_time' => $start,
                'end_time' => $end,
                'subject' => mb_substr($subject, 0, 120),
                'class_name' => mb_substr($className, 0, 120),
                'room' => mb_substr($room, 0, 80),
            ];
        }

        usort($normalized, fn (array $a, array $b) => [$a['day_of_week'], $a['start_time']] <=> [$b['day_of_week'], $b['start_time']]);

        return $normalized;
    }

    /**
     * Deterministic zero-AI plain text parser for OCR output or pasted timetable text.
     *
     * @return array<int, array{day_of_week: int, start_time: string, end_time: string, subject: string, class_name: string, room: string}>
     */
    public function parseEntriesFromPlainText(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $currentDay = 1;
        $normalized = [];

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);
            if ($line === '') {
                continue;
            }

            // Detect day header or inline day token
            $detectedDay = $this->detectDayInLine($line);
            if ($detectedDay !== null) {
                $currentDay = $detectedDay;
            }

            // Skip common non-teaching slots
            if (preg_match('/\b(rehat|recess|break|perhimpunan|assembly)\b|休息|周会/iu', $line)) {
                continue;
            }

            // Match time range e.g. 07:40 - 08:10 or 7.40–8.10
            if (! preg_match('/(\d{1,2}[:.]\d{2})\s*[-–—~to]+\s*(\d{1,2}[:.]\d{2})/iu', $line, $timeMatch)) {
                continue;
            }

            $start = $this->normalizeTime($timeMatch[1]);
            $end = $this->normalizeTime($timeMatch[2]);
            if ($start === null || $end === null) {
                continue;
            }

            $remainder = trim(str_replace($timeMatch[0], '', $line));
            $remainder = trim((string) preg_replace('/^(isnin|selasa|rabu|khamis|jumaat|sabtu|ahad|monday|tuesday|wednesday|thursday|friday|saturday|sunday|mon|tue|wed|thu|fri|sat|sun|星期[一二三四五六日天]|周[一二三四五六日天])[\s,:|–-]*/iu', '', $remainder));

            if ($remainder === '') {
                continue;
            }

            // Split subject & class_name via "|", "/", "-", "(class)", or last 1-2 tokens
            $subject = $remainder;
            $className = 'General';
            if (preg_match('/^(.+?)\s*[\(\[（]([^\)）\]]+)[\)\]）]$/u', $remainder, $m)) {
                $subject = trim($m[1]);
                $className = trim($m[2]);
            } elseif (preg_match('/^(.+?)\s*[|\/\-]\s*(.+)$/u', $remainder, $m)) {
                $subject = trim($m[1]);
                $className = trim($m[2]);
            } elseif (preg_match('/^(.+?)\s+(\d\s*[A-Za-z0-9\p{Han}]+)$/u', $remainder, $m)) {
                $subject = trim($m[1]);
                $className = trim($m[2]);
            }

            if ($subject === '') {
                continue;
            }

            $normalized[] = [
                'day_of_week' => $currentDay,
                'start_time' => $start,
                'end_time' => $end,
                'subject' => mb_substr($subject, 0, 120),
                'class_name' => mb_substr($className, 0, 120),
                'room' => '',
            ];
        }

        usort($normalized, fn (array $a, array $b) => [$a['day_of_week'], $a['start_time']] <=> [$b['day_of_week'], $b['start_time']]);

        return $normalized;
    }

    private function parseDayToken(string $token): ?int
    {
        $clean = mb_strtolower(trim($token));
        if (ctype_digit($clean)) {
            $n = (int) $clean;
            return ($n >= 1 && $n <= 7) ? $n : null;
        }

        return $this->detectDayInLine($clean);
    }

    private function detectDayInLine(string $line): ?int
    {
        $map = [
            1 => '/\b(isnin|monday|mon)\b|星期一|周一/iu',
            2 => '/\b(selasa|tuesday|tue)\b|星期二|周二/iu',
            3 => '/\b(rabu|wednesday|wed)\b|星期三|周三/iu',
            4 => '/\b(khamis|thursday|thu)\b|星期四|周四/iu',
            5 => '/\b(jumaat|friday|fri)\b|星期五|周五/iu',
            6 => '/\b(sabtu|saturday|sat)\b|星期六|周六/iu',
            7 => '/\b(ahad|sunday|sun)\b|星期日|星期天|周日/iu',
        ];

        foreach ($map as $day => $pattern) {
            if (preg_match($pattern, $line)) {
                return $day;
            }
        }

        return null;
    }

    private function callGeminiVision(string $binaryImage, string $mimeType, string $apiKey): string
    {
        $model = (string) config('services.timetable_ocr.model', 'gemini-2.5-flash');
        $baseUrl = rtrim((string) config('services.timetable_ocr.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $url = "{$baseUrl}/models/{$model}:generateContent";

        $response = Http::timeout(45)
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->post($url, [
                'contents' => [[
                    'parts' => [
                        ['text' => self::SYSTEM_PROMPT],
                        [
                            'inline_data' => [
                                'mime_type' => $mimeType,
                                'data' => base64_encode($binaryImage),
                            ],
                        ],
                    ],
                ]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'temperature' => 0.1,
                ],
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Gemini Vision OCR request failed with HTTP '.$response->status());
        }

        return (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
    }

    private function callOpenAiVision(string $binaryImage, string $mimeType, string $apiKey): string
    {
        $model = (string) config('services.timetable_ocr.model', 'gpt-4o-mini');
        $baseUrl = rtrim((string) config('services.timetable_ocr.base_url', 'https://api.openai.com/v1'), '/');
        $dataUri = 'data:'.$mimeType.';base64,'.base64_encode($binaryImage);

        $response = Http::timeout(45)
            ->withToken($apiKey)
            ->post("{$baseUrl}/chat/completions", [
                'model' => $model,
                'temperature' => 0.1,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => self::SYSTEM_PROMPT],
                    [
                        'role' => 'user',
                        'content' => [
                            ['type' => 'text', 'text' => 'Extract all teaching periods from this timetable image.'],
                            ['type' => 'image_url', 'image_url' => ['url' => $dataUri]],
                        ],
                    ],
                ],
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('OpenAI Vision OCR request failed with HTTP '.$response->status());
        }

        return (string) data_get($response->json(), 'choices.0.message.content', '');
    }

    /**
     * @return array<int, array{day_of_week: int, start_time: string, end_time: string, subject: string, class_name: string, room: string}>
     */
    public function parseEntriesFromJsonText(string $rawText): array
    {
        $cleaned = trim($rawText);
        $cleaned = preg_replace('/^```(?:json)?\s*/i', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/\s*```$/', '', $cleaned) ?? $cleaned;

        $decoded = json_decode($cleaned, true);
        if (! is_array($decoded)) {
            throw new \RuntimeException('OCR response did not contain valid JSON.');
        }

        $items = $decoded['entries'] ?? $decoded;
        if (! is_array($items)) {
            return [];
        }

        $normalized = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $day = (int) ($item['day_of_week'] ?? 0);
            $start = $this->normalizeTime((string) ($item['start_time'] ?? ''));
            $end = $this->normalizeTime((string) ($item['end_time'] ?? ''));
            $subject = trim((string) ($item['subject'] ?? ''));
            $className = trim((string) ($item['class_name'] ?? ''));
            $room = trim((string) ($item['room'] ?? ''));

            if ($day < 1 || $day > 7 || $start === null || $end === null || $subject === '' || $className === '') {
                continue;
            }

            $normalized[] = [
                'day_of_week' => $day,
                'start_time' => $start,
                'end_time' => $end,
                'subject' => mb_substr($subject, 0, 120),
                'class_name' => mb_substr($className, 0, 120),
                'room' => mb_substr($room, 0, 80),
            ];
        }

        usort($normalized, fn (array $a, array $b) => [$a['day_of_week'], $a['start_time']] <=> [$b['day_of_week'], $b['start_time']]);

        return $normalized;
    }

    private function normalizeTime(string $value): ?string
    {
        $value = str_replace('.', ':', trim($value));
        if (preg_match('/^(\d{1,2}):(\d{2})/', $value, $m)) {
            $hour = (int) $m[1];
            $minute = (int) $m[2];
            if ($hour >= 0 && $hour <= 23 && $minute >= 0 && $minute <= 59) {
                return sprintf('%02d:%02d', $hour, $minute);
            }
        }

        return null;
    }
}
