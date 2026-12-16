<?php
/**
 * PolyMee DeepSeek v4 Client
 * Hỗ trợ Function Calling, Structured JSON Output, reasoning_effort,
 * tự động fallback model (deepseek-chat) và fallback offline an toàn.
 */

declare(strict_types=1);

require_once __DIR__ . '/AiPolicyEngine.php';

class DeepSeekClient
{
    public static function isConfigured(): bool
    {
        $key = trim((string)(defined('DEEPSEEK_API_KEY') ? DEEPSEEK_API_KEY : (getenv('DEEPSEEK_API_KEY') ?: '')));
        return $key !== ''
            && !str_contains($key, 'your-deepseek-api-key')
            && function_exists('curl_init');
    }

    public static function chat(array $options): array
    {
        $start = microtime(true);
        $settings = AiPolicyEngine::getSettings();
        $defaultModel = defined('DEEPSEEK_MODEL') ? DEEPSEEK_MODEL : 'deepseek-flash';
        $model = trim((string)($options['model'] ?? ($settings['active_model'] ?? $defaultModel)));
        if ($model === '') {
            $model = $defaultModel;
        }

        if (!empty($settings['offline_mode']) || !self::isConfigured()) {
            return [
                'mode' => 'offline_fallback',
                'model' => $model,
                'content' => '',
                'tool_calls' => [],
                'duration_ms' => (int)round((microtime(true) - $start) * 1000),
                'usage' => null,
            ];
        }

        $apiKey = trim((string)(defined('DEEPSEEK_API_KEY') ? DEEPSEEK_API_KEY : getenv('DEEPSEEK_API_KEY')));
        $baseUrl = rtrim((string)(defined('DEEPSEEK_BASE_URL') ? DEEPSEEK_BASE_URL : (getenv('DEEPSEEK_BASE_URL') ?: 'https://api.deepseek.com')), '/');

        $resp = self::sendRequest($baseUrl, $apiKey, $model, $options);

        // Nếu model không tồn tại trên endpoint hiện tại (400/404), thử lại 1 lần với deepseek-chat
        if (!$resp['ok'] && in_array($resp['http_code'], [400, 404], true) && $model !== 'deepseek-chat') {
            $resp = self::sendRequest($baseUrl, $apiKey, 'deepseek-chat', $options, true);
        }

        if (!$resp['ok']) {
            return [
                'mode' => 'offline_fallback',
                'model' => $model,
                'error' => $resp['error'] ?? ('HTTP ' . $resp['http_code']),
                'http_code' => $resp['http_code'],
                'content' => '',
                'tool_calls' => [],
                'duration_ms' => (int)round((microtime(true) - $start) * 1000),
                'usage' => null,
            ];
        }

        $json = $resp['json'];
        $msg = $json['choices'][0]['message'] ?? [];

        return [
            'mode' => 'live_deepseek',
            'model' => (string)($json['model'] ?? $model),
            'content' => (string)($msg['content'] ?? ''),
            'tool_calls' => is_array($msg['tool_calls'] ?? null) ? $msg['tool_calls'] : [],
            'duration_ms' => (int)round((microtime(true) - $start) * 1000),
            'usage' => $json['usage'] ?? null,
        ];
    }

    private static function sendRequest(
        string $baseUrl,
        string $apiKey,
        string $model,
        array $options,
        bool $omitReasoning = false
    ): array {
        $body = [
            'model' => $model,
            'messages' => $options['messages'] ?? [],
            'temperature' => $options['temperature'] ?? 0.15,
            'max_tokens' => max(2048, min(4096, (int)($options['max_tokens'] ?? 2048))),
        ];

        if (!$omitReasoning && (str_contains($model, 'pro') || str_contains($model, 'flash'))) {
            $body['reasoning_effort'] = str_contains($model, 'pro') ? 'high' : 'low';
        }
        if (!empty($options['tools'])) {
            $body['tools'] = $options['tools'];
            $body['tool_choice'] = 'auto';
        }
        if (($options['response_format'] ?? 'text') === 'json_object') {
            $body['response_format'] = ['type' => 'json_object'];
        }

        $ch = curl_init($baseUrl . '/v1/chat/completions');
        if ($ch === false) {
            return ['ok' => false, 'http_code' => 0, 'error' => 'curl_init failed'];
        }

        $encoded = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($encoded === false) {
            return ['ok' => false, 'http_code' => 0, 'error' => 'JSON encode failed: ' . json_last_error_msg()];
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 35,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
            ],
            CURLOPT_POSTFIELDS => $encoded,
        ]);

        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        unset($ch);

        if ($raw === false || $curlErr !== '') {
            return ['ok' => false, 'http_code' => $httpCode, 'error' => $curlErr ?: 'Network error'];
        }
        if ($httpCode < 200 || $httpCode >= 300) {
            return ['ok' => false, 'http_code' => $httpCode, 'error' => substr((string)$raw, 0, 300)];
        }

        $decoded = json_decode((string)$raw, true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'http_code' => $httpCode, 'error' => 'Invalid JSON response'];
        }

        return ['ok' => true, 'http_code' => $httpCode, 'json' => $decoded];
    }
}
