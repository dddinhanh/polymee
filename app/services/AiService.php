<?php
/**
 * PolyMee - AiService
 * Lớp dịch vụ tích hợp Google Gemini Function Calling thực tế (v1beta REST API)
 * Tự động fallback an toàn về Local Intent Engine khi chưa cấu hình GEMINI_API_KEY hoặc offline.
 */

declare(strict_types=1);

class AiService
{
    private string $apiKey;
    private string $model;

    public function __construct(?string $apiKey = null, ?string $model = null)
    {
        $this->apiKey = trim((string)($apiKey ?? (defined('GEMINI_API_KEY') ? GEMINI_API_KEY : '')));
        $this->model = trim((string)($model ?? (defined('GEMINI_MODEL') ? GEMINI_MODEL : 'gemini-1.5-flash')));
    }

    /**
     * Kiểm tra xem hệ thống đã cấu hình API Key Gemini thực tế hay chưa
     */
    public function isLiveLlmConfigured(): bool
    {
        return $this->apiKey !== ''
            && $this->apiKey !== 'DEMO_KEY_OR_AI_FALLBACK'
            && function_exists('curl_init');
    }

    /**
     * Gửi câu hỏi tới Gemini API kèm danh sách Function Declarations (Tool Calling)
     *
     * @param string   $message      Câu hỏi người dùng
     * @param array    $user         Thông tin người dùng hiện tại
     * @param array    $perms        Quyền RBAC của người dùng
     * @param callable $toolExecutor Callback thực thi tool: fn(string $name, array $args): array
     * @return array|null            ['type' => 'LLM_RESPONSE', 'text' => string, 'reply_html' => string] hoặc null nếu fallback
     */
    public function askWithTools(string $message, array $user, array $perms, callable $toolExecutor): ?array
    {
        if (!$this->isLiveLlmConfigured()) {
            return null;
        }

        $roleName = $perms['roleNameDisplay'] ?? 'Thành viên';
        $userName = $user['full_name'] ?? 'Bạn';
        $today = date('Y-m-d H:i');

        $systemPrompt = "Bạn là Trợ lý ảo PolyMee của Trường Cao đẳng FPT Polytechnic (Cơ sở Đồng Nai). "
            . "Người dùng đang trò chuyện là {$userName}, vai trò: {$roleName}. Thời gian hiện tại: {$today}. "
            . "Quy tắc bắt buộc: Trả lời ngắn gọn, chính xác bằng tiếng Việt; chỉ dựa vào dữ liệu từ các công cụ (tools) được cung cấp, "
            . "tuyệt đối không bịa số liệu, tên sự kiện hay mã ca trực. Nếu người dùng không có quyền thực hiện nghiệp vụ nào đó, hãy giải thích lịch sự theo vai trò.";

        $toolDeclarations = $this->buildToolDeclarations($perms);

        $contents = [
            [
                'role' => 'user',
                'parts' => [['text' => $message]]
            ]
        ];

        $payload = [
            'system_instruction' => [
                'parts' => [['text' => $systemPrompt]]
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.3,
                'maxOutputTokens' => 700
            ]
        ];

        if (!empty($toolDeclarations)) {
            $payload['tools'] = [
                ['function_declarations' => $toolDeclarations]
            ];
        }

        $firstResp = $this->callGeminiEndpoint($payload);
        if (!$firstResp) {
            return null;
        }

        $candidateParts = $firstResp['candidates'][0]['content']['parts'] ?? [];
        if (empty($candidateParts)) {
            return null;
        }

        // Kiểm tra xem Gemini có yêu cầu gọi Function Tool hay không
        $functionCallPart = null;
        foreach ($candidateParts as $part) {
            if (isset($part['functionCall'])) {
                $functionCallPart = $part['functionCall'];
                break;
            }
        }

        if ($functionCallPart !== null) {
            $toolName = (string)($functionCallPart['name'] ?? '');
            $toolArgs = is_array($functionCallPart['args'] ?? null) ? $functionCallPart['args'] : [];
            $toolResult = $toolExecutor($toolName, $toolArgs);

            $payload['contents'][] = [
                'role' => 'model',
                'parts' => $candidateParts
            ];
            $payload['contents'][] = [
                'role' => 'function',
                'parts' => [
                    [
                        'functionResponse' => [
                            'name' => $toolName,
                            'response' => ['result' => $toolResult]
                        ]
                    ]
                ]
            ];

            $secondResp = $this->callGeminiEndpoint($payload);
            $secondParts = $secondResp['candidates'][0]['content']['parts'] ?? [];
            $text = $this->extractTextFromParts($secondParts);
            if ($text !== '') {
                return [
                    'type' => 'LLM_FUNCTION_CALL',
                    'text' => $text,
                    'reply_html' => '<div class="ai-llm-reply">' . nl2br(htmlspecialchars($text)) . '</div>',
                    'data' => ['tool_used' => $toolName]
                ];
            }
            return null;
        }

        $text = $this->extractTextFromParts($candidateParts);
        if ($text === '') {
            return null;
        }

        return [
            'type' => 'LLM_RESPONSE',
            'text' => $text,
            'reply_html' => '<div class="ai-llm-reply">' . nl2br(htmlspecialchars($text)) . '</div>'
        ];
    }

    /**
     * Gọi Gemini API với Structured JSON Output cho Planner / Text-to-SQL
     */
    public function generateJson(string $systemPrompt, string $userPrompt, float $temperature = 0.15): ?array
    {
        if (!$this->isLiveLlmConfigured()) {
            return null;
        }

        $payload = [
            'system_instruction' => [
                'parts' => [['text' => $systemPrompt]]
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $userPrompt]]
                ]
            ],
            'generationConfig' => [
                'temperature' => $temperature,
                'maxOutputTokens' => 1000,
                'responseMimeType' => 'application/json'
            ]
        ];

        $resp = $this->callGeminiEndpoint($payload);
        if (!$resp) {
            return null;
        }
        $parts = $resp['candidates'][0]['content']['parts'] ?? [];
        $text = $this->extractTextFromParts($parts);
        if ($text === '') {
            return null;
        }
        // Strip markdown fences if any
        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($text));
        $decoded = json_decode((string)$clean, true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Khai báo danh sách Function Calling theo quyền RBAC của người dùng
     */
    private function buildToolDeclarations(array $perms): array
    {
        $tools = [
            [
                'name' => 'get_events_overview',
                'description' => 'Lấy danh sách các sự kiện sắp diễn ra tại FPT Polytechnic kèm địa điểm và số ca trực.'
            ]
        ];

        if (!empty($perms['canRegisterShift']) || !empty($perms['canViewMyShifts'])) {
            $tools[] = [
                'name' => 'get_my_shifts',
                'description' => 'Tra cứu danh sách các ca trực mà sinh viên/CTV hiện tại đã đăng ký và trạng thái nghiệm thu.'
            ];
        }

        if (!empty($perms['canCreateEvent']) || !empty($perms['canManageCtvProfiles'])) {
            $tools[] = [
                'name' => 'check_available_rooms',
                'description' => 'Tra cứu tình trạng các phòng học, hội trường khả dụng tại FPT Polytechnic.'
            ];
            $tools[] = [
                'name' => 'check_available_ctvs',
                'description' => 'Lọc danh sách cộng tác viên (CTV/Media) đang hoạt động và sẵn sàng nhận ca trực.'
            ];
        }

        return $tools;
    }

    private function extractTextFromParts(array $parts): string
    {
        $chunks = [];
        foreach ($parts as $part) {
            if (isset($part['text']) && is_string($part['text'])) {
                $chunks[] = trim($part['text']);
            }
        }
        return trim(implode("\n\n", array_filter($chunks)));
    }

    private function callGeminiEndpoint(array $payload): ?array
    {
        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
            rawurlencode($this->model),
            rawurlencode($this->apiKey)
        );

        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);

        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch);

        if ($raw === false || $httpCode < 200 || $httpCode >= 300) {
            return null;
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }
}
