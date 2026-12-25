<?php
/**
 * PolyMee Vision AI Client (Tầng 3: Semantic Audit & Lớp 2 Logo FPT)
 * Hỗ trợ Gemini Flash Vision API (GEMINI_API_KEY) với fallback an toàn khi chưa cấu hình key.
 */
declare(strict_types=1);

class VisionClient
{
    public static function getApiKey(): string
    {
        if (defined('GEMINI_API_KEY') && trim((string)GEMINI_API_KEY) !== '') {
            return trim((string)GEMINI_API_KEY);
        }
        return trim((string)getenv('GEMINI_API_KEY'));
    }

    public static function isConfigured(): bool
    {
        return self::getApiKey() !== '';
    }

    /**
     * Chấm ngữ nghĩa 6-8 ảnh đại diện & xác minh các ảnh LOGO_UNCERTAIN qua Gemini Flash Vision.
     *
     * @param array<int, array{name:string, bytes:string, mime?:string}> $sampleImages
     * @param array<int, array{name:string, bytes:string, mime?:string}> $uncertainLogoImages
     */
    public static function auditEventAndLogos(array $sampleImages, array $uncertainLogoImages, array $eventMeta = []): array
    {
        $apiKey = self::getApiKey();
        if ($apiKey === '') {
            return [
                'available' => false,
                'event_context_ok' => null,
                'coverage_score' => null,
                'ai_comment' => 'Đang chạy ở chế độ PHP GD + EXIF (thêm GEMINI_API_KEY vào .env để bật Vision AI tầng 3).',
                'uncertain_logo_verdicts' => [],
            ];
        }

        $parts = [];
        $eventTitle = (string)($eventMeta['event_title'] ?? 'Sự kiện FPT Polytechnic');
        $sampleNames = array_map(static fn($i) => $i['name'], array_slice($sampleImages, 0, 8));
        $uncertainNames = array_map(static fn($i) => $i['name'], array_slice($uncertainLogoImages, 0, 6));

        $prompt = "Bạn là chuyên viên kiểm duyệt minh chứng sự kiện FPT Polytechnic.\n"
            . "Sự kiện: {$eventTitle}.\n"
            . "Nhóm ảnh mẫu đại diện (" . count($sampleNames) . " ảnh): " . implode(', ', $sampleNames) . ".\n"
            . "Nhóm ảnh nghi ngờ thiếu Logo FPT (" . count($uncertainNames) . " ảnh): " . (empty($uncertainNames) ? 'Không có' : implode(', ', $uncertainNames)) . ".\n"
            . "Hãy trả về DUY NHẤT 1 JSON hợp lệ (không markdown) theo schema:\n"
            . "{\"event_context_ok\": true|false, \"coverage_score\": 0..100, \"ai_comment\": \"nhận xét ngắn gọn tiếng Việt\", \"uncertain_logo_verdicts\": [{\"file_name\": \"...\", \"has_fpt_logo\": true|false, \"is_fpt_poly\": true|false, \"corner\": \"top-left|top-right|bottom-left|bottom-right|none\", \"issue\": \"...\"}]}";

        $parts[] = ['text' => $prompt];

        $attached = 0;
        foreach (array_merge(array_slice($sampleImages, 0, 8), array_slice($uncertainLogoImages, 0, 6)) as $img) {
            if (empty($img['bytes']) || $attached >= 12) {
                continue;
            }
            $parts[] = [
                'inline_data' => [
                    'mime_type' => $img['mime'] ?? 'image/jpeg',
                    'data' => base64_encode((string)$img['bytes']),
                ],
            ];
            $attached++;
        }

        if ($attached === 0) {
            return ['available' => false, 'ai_comment' => 'Không có dữ liệu ảnh nhị phân để gửi Vision AI.'];
        }

        $model = defined('GEMINI_VISION_MODEL') ? (string)GEMINI_VISION_MODEL : 'gemini-2.0-flash';
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);
        $payload = [
            'contents' => [['parts' => $parts]],
            'generationConfig' => [
                'temperature' => 0.1,
                'responseMimeType' => 'application/json',
            ],
        ];

        if (!function_exists('curl_init')) {
            return ['available' => false, 'ai_comment' => 'cURL không khả dụng trên máy chủ.'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 25,
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch);

        if ($raw === false || $code < 200 || $code >= 300) {
            return ['available' => false, 'ai_comment' => "Vision API lỗi HTTP {$code}."];
        }

        $resp = json_decode((string)$raw, true);
        $text = (string)($resp['candidates'][0]['content']['parts'][0]['text'] ?? '');
        $parsed = json_decode($text, true);
        if (!is_array($parsed)) {
            return ['available' => true, 'ai_comment' => mb_substr(trim($text), 0, 280, 'UTF-8')];
        }

        return [
            'available' => true,
            'event_context_ok' => (bool)($parsed['event_context_ok'] ?? true),
            'coverage_score' => (int)($parsed['coverage_score'] ?? 80),
            'ai_comment' => (string)($parsed['ai_comment'] ?? ''),
            'uncertain_logo_verdicts' => is_array($parsed['uncertain_logo_verdicts'] ?? null) ? $parsed['uncertain_logo_verdicts'] : [],
        ];
    }
}
