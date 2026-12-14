<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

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
        $provider = strtolower((string) config('services.timetable_ocr.provider', 'gemini'));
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
