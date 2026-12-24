<?php
/**
 * PolyMee AI Orchestrator (Goal-Driven Brain)
 * - Context Hydration (event_id, shift_id, selected_records, Persistent Memory)
 * - Multi-step DeepSeek v4 Agentic Loop (tối đa 4 vòng tool calling) + Offline Fallback
 * - 8-State Task Lifecycle + X-Ray Trace + Generative UI JSON
 */

declare(strict_types=1);

require_once __DIR__ . '/AiSchemaService.php';
require_once __DIR__ . '/AiPolicyEngine.php';
require_once __DIR__ . '/AiToolGateway.php';
require_once __DIR__ . '/AiEventBus.php';
require_once __DIR__ . '/AiMemoryService.php';
require_once __DIR__ . '/DeepSeekClient.php';

class AiOrchestrator
{
    public static function runTask(
        string $goal,
        array $context,
        array $user,
        array $perms,
        string $source = 'copilot',
        array $history = []
    ): array {
        $start = microtime(true);
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);

        $taskId = 'TSK-' . substr((string)round(microtime(true) * 1000), -6) . '-' . strtoupper(bin2hex(random_bytes(2)));
        $now = date('Y-m-d H:i:s');
        $userId = (int)($user['id'] ?? 0);
        $roleCode = (string)($perms['role'] ?? 'CTV');

        $pdo->prepare("
            INSERT INTO ai_tasks (id, user_id, role_code, goal, context_json, state, created_at, updated_at)
            VALUES (:id, :uid, :role, :goal, :ctx, 'PENDING', :c, :u)
        ")->execute([
            ':id' => $taskId,
            ':uid' => $userId,
            ':role' => $roleCode,
            ':goal' => $goal,
            ':ctx' => json_encode($context, JSON_UNESCAPED_UNICODE),
            ':c' => $now,
            ':u' => $now,
        ]);

        // 1. Prompt Injection Defense
        $inj = AiPolicyEngine::detectPromptInjection($goal);
        if (!empty($inj['flagged'])) {
            AiPolicyEngine::logAudit([
                'task_id' => $taskId,
                'actor_id' => $userId,
                'actor_name' => (string)($user['full_name'] ?? 'User'),
                'actor_role' => $roleCode,
                'source' => $source,
                'tool_name' => 'governance.prompt_injection_guard',
                'arguments' => ['goal' => $goal],
                'policy_decision' => 'blocked_prompt_injection',
                'risk_level' => 'high',
                'result_summary' => $inj['reason'],
            ]);
            AiEventBus::emit('ai.policy_blocked', 'orchestrator', ['reason' => $inj['reason'], 'goal' => $goal]);
            $trace = ['llm_mode' => 'blocked', 'plan' => [['step' => 'Prompt Guard', 'status' => 'failed']], 'tool_traces' => []];
            self::updateTaskState($pdo, $taskId, 'FAILED', [], [['type' => 'alert', 'severity' => 'critical', 'title' => 'Yêu cầu bị chặn bởi AI Policy Guard', 'message' => $inj['reason']]], $inj['reason'], $trace);

            return [
                'task_id' => $taskId,
                'state' => 'FAILED',
                'blocked' => true,
                'action_type' => 'POLICY_BLOCKED',
                'text' => $inj['reason'],
                'outputs' => [['type' => 'alert', 'severity' => 'critical', 'title' => 'AI Governance Guard', 'message' => $inj['reason']]],
                'plan' => [['step' => 'Kiểm tra an toàn đầu vào (Prompt Guard)', 'status' => 'failed']],
                'xray_trace' => $trace,
            ];
        }

        // 2. PLANNING & Context Hydration
        self::updateTaskState($pdo, $taskId, 'PLANNING');
        $hydrated = self::hydrateContext($pdo, $context, $user);
        $settings = AiPolicyEngine::getSettings();

        // 3. Thử Multi-Step DeepSeek v4 Agentic Loop nếu đã cấu hình & không bật Offline Mode
        if (empty($settings['offline_mode']) && DeepSeekClient::isConfigured()) {
            $agentRes = self::runDeepSeekAgentLoop($pdo, $taskId, $goal, $context, $hydrated, $user, $perms, $source, $settings, $start, $history);
            if ($agentRes !== null) {
                return $agentRes;
            }
        }

        // 4. Deterministic Local Planner Fallback (100% ổn định khi Offline)
        $planDecision = self::planToolExecution($goal, $context, $user, $perms);
        $planSteps = [
            ['step' => 'Nhận diện ngữ cảnh & ý định mục tiêu', 'status' => 'done'],
            ['step' => "Chọn công cụ: {$planDecision['tool']}", 'status' => 'done'],
            ['step' => 'Kiểm tra RBAC & Policy Engine', 'status' => 'running'],
            ['step' => 'Tổng hợp Generative UI', 'status' => 'pending'],
        ];

        if ($planDecision['tool'] === 'none') {
            $trace = ['llm_mode' => 'offline_fallback', 'llm_model' => $settings['active_model'], 'hydrated_context' => $hydrated, 'plan' => $planSteps, 'tool_traces' => []];
            self::updateTaskState($pdo, $taskId, 'COMPLETED', $planSteps, $planDecision['outputs'], null, $trace);
            return [
                'task_id' => $taskId,
                'state' => 'COMPLETED',
                'blocked' => false,
                'llm_mode' => 'offline_fallback',
                'llm_model' => $settings['active_model'],
                'action_type' => 'COPILOT_GUIDANCE',
                'text' => $planDecision['text'],
                'outputs' => $planDecision['outputs'],
                'plan' => $planSteps,
                'xray_trace' => $trace,
                'context' => $context,
            ];
        }

        $planSteps[2]['status'] = 'done';
        self::updateTaskState($pdo, $taskId, 'RUNNING', $planSteps);

        $gw = AiToolGateway::invoke($planDecision['tool'], $planDecision['args'], $user, $perms, $source, $taskId);
        $toolTraces = [[
            'tool_name' => $planDecision['tool'],
            'arguments' => $planDecision['args'],
            'status' => $gw['status'],
            'policy_decision' => $gw['policy_decision'],
            'reason' => $gw['reason'] ?? '',
        ]];

        if ($gw['status'] === 'awaiting_approval') {
            $planSteps[2]['status'] = 'waiting';
            $outputs = [[
                'type' => 'approval',
                'approval' => $gw['approval'],
                'reason' => $gw['reason'],
                'can_decide' => !empty($perms['canManageRoles']) || !empty($perms['canApproveAccounting']) || !empty($perms['canCreateEvent']),
            ]];
            $trace = ['llm_mode' => 'offline_fallback', 'llm_model' => $settings['active_model'], 'hydrated_context' => $hydrated, 'plan' => $planSteps, 'tool_traces' => $toolTraces];
            self::updateTaskState($pdo, $taskId, 'AWAITING_APPROVAL', $planSteps, $outputs, null, $trace);

            return [
                'task_id' => $taskId,
                'state' => 'AWAITING_APPROVAL',
                'blocked' => false,
                'llm_mode' => 'offline_fallback',
                'llm_model' => $settings['active_model'],
                'action_type' => 'AWAITING_APPROVAL',
                'text' => "Yêu cầu **{$planDecision['tool']}** đang chờ phê duyệt: {$gw['reason']}",
                'outputs' => $outputs,
                'plan' => $planSteps,
                'audit_id' => $gw['audit_id'] ?? null,
                'xray_trace' => $trace,
                'context' => $context,
            ];
        }

        if ($gw['status'] === 'denied') {
            $planSteps[2]['status'] = 'failed';
            $outputs = [[
                'type' => 'alert',
                'severity' => 'warning',
                'title' => $gw['policy_decision'] === 'kill_switch' ? 'AI Kill Switch đang BẬT' : 'Từ chối theo phân quyền RBAC',
                'message' => $gw['reason'],
            ]];
            $trace = ['llm_mode' => 'offline_fallback', 'llm_model' => $settings['active_model'], 'hydrated_context' => $hydrated, 'plan' => $planSteps, 'tool_traces' => $toolTraces];
            self::updateTaskState($pdo, $taskId, 'FAILED', $planSteps, $outputs, $gw['reason'], $trace);

            return [
                'task_id' => $taskId,
                'state' => 'FAILED',
                'blocked' => true,
                'llm_mode' => 'offline_fallback',
                'llm_model' => $settings['active_model'],
                'action_type' => 'PERMISSION_DENIED',
                'text' => $gw['reason'],
                'outputs' => $outputs,
                'plan' => $planSteps,
                'audit_id' => $gw['audit_id'] ?? null,
                'xray_trace' => $trace,
                'context' => $context,
            ];
        }

        $planSteps[3]['status'] = 'done';
        self::updateTaskState($pdo, $taskId, 'VERIFYING', $planSteps);
        $rendered = self::buildGenerativeOutputs($planDecision['tool'], $gw['data'] ?? [], $goal, $context);
        $durationMs = (int)round((microtime(true) - $start) * 1000);
        $trace = [
            'llm_mode' => 'offline_fallback',
            'llm_model' => $settings['active_model'],
            'hydrated_context' => $hydrated,
            'plan' => $planSteps,
            'tool_traces' => $toolTraces,
            'duration_ms' => $durationMs,
        ];
        self::updateTaskState($pdo, $taskId, 'COMPLETED', $planSteps, $rendered['outputs'], null, $trace);

        return [
            'task_id' => $taskId,
            'state' => 'COMPLETED',
            'blocked' => false,
            'llm_mode' => 'offline_fallback',
            'llm_model' => $settings['active_model'],
            'tool_used' => $planDecision['tool'],
            'action_type' => $rendered['action_type'],
            'text' => $rendered['text'],
            'outputs' => $rendered['outputs'],
            'plan' => $planSteps,
            'audit_id' => $gw['audit_id'] ?? null,
            'duration_ms' => $durationMs,
            'xray_trace' => $trace,
            'context' => $context,
        ];
    }

    private static function runDeepSeekAgentLoop(
        PDO $pdo,
        string $taskId,
        string $goal,
        array $context,
        array $hydrated,
        array $user,
        array $perms,
        string $source,
        array $settings,
        float $start,
        array $history = []
    ): ?array {
        $schemas = AiToolRegistry::openAiSchemas($perms);
        $roleName = (string)($perms['roleNameDisplay'] ?? ($perms['role'] ?? 'Thành viên'));
        $userName = (string)($user['full_name'] ?? 'Bạn');
        $memPrompt = AiMemoryService::getPromptContext((int)($user['id'] ?? 0), (string)($user['department'] ?? ''));
        $capsSummary = json_encode([
            'canCreateEvent' => !empty($perms['canCreateEvent']),
            'canVerifyLecturer' => !empty($perms['canVerifyLecturer']),
            'canSubmitSchoolSigning' => !empty($perms['canSubmitSchoolSigning']),
            'canApproveAccounting' => !empty($perms['canApproveAccounting']),
        ], JSON_UNESCAPED_UNICODE);

        $currentTime = date('Y-m-d H:i:s');
        $sysPrompt = "Bạn là AI-Native Orchestrator của hệ thống Quản trị Sự kiện & Điều phối CTV PolyMee (FPT Polytechnic).\n"
            . "Thời gian hiện tại: {$currentTime}.\n"
            . "Người dùng: {$userName} (Vai trò: {$roleName}, Mã role: {$perms['role']}). Quyền hạn: {$capsSummary}.\n"
            . "Ngữ cảnh màn hình hiện tại: " . json_encode($hydrated, JSON_UNESCAPED_UNICODE) . "\n"
            . ($memPrompt !== '' ? $memPrompt . "\n" : '')
            . "Nguyên tắc bắt buộc:\n"
            . "1. Luôn gọi các Tool được cung cấp để lấy dữ liệu THẬT từ SQLite/MySQL; tuyệt đối KHÔNG bịa số liệu, tên sự kiện hay mã ca.\n"
            . "2. Câu hỏi gợi ý sự kiện sắp tới / còn slot / phù hợp vai trò -> gọi `get_events_overview` với `upcoming_only: true`, `only_open_slots: true` và `shift_type` tương ứng vai trò (`MEDIA` cho vai trò MEDIA, `FACILITY` cho vai trò CTV). Tuyệt đối KHÔNG gợi ý sự kiện đã qua (trước {$currentTime}) hoặc đã đủ chỉ tiêu (0 slot trống).\n"
            . "3. Khi sinh viên/CTV/Media nhờ đăng ký vào một sự kiện hoặc ca trực -> gọi `prepare_shift_registration` (truyền `event_id`, `shift_id` hoặc `event_title`) để kiểm tra điều kiện và hiển thị thẻ xác nhận có nút bấm ngay trong khung chat; tóm tắt ngắn gọn ca trực và mời người dùng bấm **Xác nhận đăng ký**.\n"
            . "4. Khi sinh viên/CTV/Media gửi link Google Drive minh chứng -> gọi `submit_drive_proof` (truyền `drive_url`, kèm `event_title`/`date` nếu có) để mở thẻ chọn đúng sự kiện & ca trực ngay trong khung chat; KHÔNG nói là đã nộp xong mà mời người dùng chọn đúng ca trực và bấm **Xác nhận nộp minh chứng**.\n"
            . "5. Câu hỏi thống kê/thanh toán/báo cáo dữ liệu -> gọi `run_readonly_sql` hoặc `get_events_overview` (chỉ đặt `upcoming_only: false` khi người dùng hỏi rõ về quá khứ hoặc tháng trước).\n"
            . "6. Câu hỏi về quy chế, điểm tích cực, định mức thù lao, quy chuẩn ảnh/Drive, VNeID -> gọi `search_policy_knowledge` và trích dẫn nguồn.\n"
            . "7. Nếu người dùng muốn tạo sự kiện mới, hỏi cần cung cấp thông tin gì để tạo sự kiện, hoặc chưa đưa đủ chi tiết để đặt lịch ngay -> gọi `open_create_event_form` để hiển thị biểu mẫu tạo sự kiện & ca trực ngay trong khung chat (điền sẵn các trường người dùng đã nhắc nếu có) và trả lời ngắn gọn mời người dùng điền form.\n"
            . "8. Nếu người dùng yêu cầu thao tác vượt quyền (VD: Giảng viên yêu cầu duyệt chi trả kế toán), hãy giải thích rõ quyền hạn hiện tại và hướng dẫn vai trò phù hợp.\n"
            . "9. Trả lời bằng tiếng Việt rõ ràng, súc tích dạng Markdown.";

        $messages = [
            ['role' => 'system', 'content' => $sysPrompt],
        ];
        foreach (array_slice($history, -6) as $h) {
            if (!empty($h['role']) && isset($h['content']) && in_array($h['role'], ['user', 'assistant'], true)) {
                $content = trim((string)$h['content']);
                if ($content !== '') {
                    $messages[] = ['role' => $h['role'], 'content' => mb_substr($content, 0, 1500, 'UTF-8')];
                }
            }
        }
        $messages[] = ['role' => 'user', 'content' => $goal];

        $toolTraces = [];
        $sqlQueries = [];
        $ragCitations = [];
        $blocks = [];
        $finalText = '';
        $hasApproval = false;
        $lastTool = null;
        $lastAuditId = null;
        $usedModel = $settings['active_model'] ?? 'deepseek-flash';

        self::updateTaskState($pdo, $taskId, 'RUNNING');

        for ($round = 0; $round < 4; $round++) {
            $llm = DeepSeekClient::chat([
                'model' => $usedModel,
                'messages' => $messages,
                'tools' => $schemas,
                'temperature' => 0.15,
            ]);

            if (($llm['mode'] ?? '') !== 'live_deepseek') {
                if ($round > 0 && !empty($blocks)) {
                    $finalText = 'Đã tổng hợp dữ liệu từ các công cụ hệ thống.';
                    break;
                }
                return null; // Fallback an toàn về Local Planner
            }
            $usedModel = (string)($llm['model'] ?? $usedModel);

            if (empty($llm['tool_calls'])) {
                $finalText = trim((string)($llm['content'] ?? ''));
                break;
            }

            $messages[] = [
                'role' => 'assistant',
                'content' => ($llm['content'] ?? '') !== '' ? $llm['content'] : null,
                'tool_calls' => $llm['tool_calls'],
            ];

            foreach ($llm['tool_calls'] as $tc) {
                $tName = (string)($tc['function']['name'] ?? '');
                $tArgs = json_decode((string)($tc['function']['arguments'] ?? '{}'), true) ?: [];
                $gw = AiToolGateway::invoke($tName, $tArgs, $user, $perms, $source, $taskId);
                $lastTool = $tName;
                $lastAuditId = $gw['audit_id'] ?? $lastAuditId;

                $toolTraces[] = [
                    'tool_name' => $tName,
                    'arguments' => $tArgs,
                    'status' => $gw['status'],
                    'policy_decision' => $gw['policy_decision'],
                    'reason' => $gw['reason'] ?? '',
                ];

                if ($gw['status'] === 'executed' && is_array($gw['data'])) {
                    if ($tName === 'run_readonly_sql' && isset($gw['data']['sql'])) {
                        $sqlQueries[] = $gw['data']['sql'];
                    }
                    if ($tName === 'search_policy_knowledge' && !empty($gw['data']['docs'])) {
                        foreach ($gw['data']['docs'] as $d) {
                            $ragCitations[] = $d['citation'] ?? ($d['title'] ?? '');
                        }
                    }
                    $built = self::buildGenerativeOutputs($tName, $gw['data'], $goal, $context);
                    foreach ($built['outputs'] as $b) {
                        if (($b['type'] ?? '') !== 'text') {
                            $blocks[] = $b;
                        }
                    }
                } elseif ($gw['status'] === 'awaiting_approval' && isset($gw['approval'])) {
                    $hasApproval = true;
                    $blocks[] = [
                        'type' => 'approval',
                        'approval' => $gw['approval'],
                        'reason' => $gw['reason'],
                        'can_decide' => !empty($perms['canManageRoles']) || !empty($perms['canApproveAccounting']) || !empty($perms['canCreateEvent']),
                    ];
                } elseif ($gw['status'] === 'denied') {
                    $blocks[] = [
                        'type' => 'alert',
                        'severity' => 'warning',
                        'title' => "Policy / RBAC từ chối ({$tName})",
                        'message' => $gw['reason'],
                    ];
                } elseif ($gw['status'] === 'error') {
                    $blocks[] = [
                        'type' => 'alert',
                        'severity' => 'warning',
                        'title' => "Lưu ý khi chạy {$tName}",
                        'message' => $gw['reason'],
                    ];
                }

                $toolPayloadJson = json_encode(
                    $gw['status'] === 'executed' ? $gw['data'] : ['status' => $gw['status'], 'reason' => $gw['reason']],
                    JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
                );
                $messages[] = [
                    'role' => 'tool',
                    'tool_call_id' => (string)($tc['id'] ?? uniqid('tc_')),
                    'name' => $tName,
                    'content' => mb_substr((string)$toolPayloadJson, 0, 8000, 'UTF-8'),
                ];
            }
        }

        if ($finalText !== '') {
            array_unshift($blocks, ['type' => 'text', 'content' => $finalText]);
        } elseif (empty($blocks)) {
            $blocks[] = ['type' => 'text', 'content' => 'Đã hoàn tất xử lý qua DeepSeek Orchestrator.'];
        }

        $finalState = $hasApproval ? 'AWAITING_APPROVAL' : 'COMPLETED';
        $durationMs = (int)round((microtime(true) - $start) * 1000);
        $planSteps = [
            ['step' => 'Context Hydration & Memory', 'status' => 'done'],
            ['step' => 'DeepSeek v4 Multi-Step Planning', 'status' => 'done'],
            ['step' => 'Tool Gateway & Policy Check', 'status' => $hasApproval ? 'waiting' : 'done'],
            ['step' => 'Generative UI Synthesis', 'status' => 'done'],
        ];
        $trace = [
            'llm_mode' => 'live_deepseek',
            'llm_model' => $usedModel,
            'hydrated_context' => $hydrated,
            'plan' => $planSteps,
            'tool_traces' => $toolTraces,
            'sql_queries' => $sqlQueries,
            'rag_citations' => array_values(array_unique($ragCitations)),
            'duration_ms' => $durationMs,
        ];
        self::updateTaskState($pdo, $taskId, $finalState, $planSteps, $blocks, null, $trace);

        return [
            'task_id' => $taskId,
            'state' => $finalState,
            'blocked' => false,
            'llm_mode' => 'live_deepseek',
            'llm_model' => $usedModel,
            'tool_used' => $lastTool,
            'action_type' => $hasApproval ? 'AWAITING_APPROVAL' : 'DEEPSEEK_AGENT_RESPONSE',
            'text' => $finalText !== '' ? $finalText : 'Đã hoàn tất xử lý yêu cầu.',
            'outputs' => $blocks,
            'plan' => $planSteps,
            'audit_id' => $lastAuditId,
            'duration_ms' => $durationMs,
            'xray_trace' => $trace,
            'context' => $context,
        ];
    }

    private static function hydrateContext(PDO $pdo, array $context, array $user): array
    {
        $out = [
            'current_page' => (string)($context['current_page'] ?? 'calendar'),
            'selected_date' => (string)($context['selected_date'] ?? ''),
            'event' => null,
            'shift' => null,
            'selected_records_count' => count((array)($context['selected_records'] ?? [])),
            'user_department' => (string)($user['department'] ?? ''),
        ];

        $eventId = (int)($context['event_id'] ?? 0);
        if ($eventId > 0) {
            $st = $pdo->prepare("SELECT id, title, start_time, end_time, status, department FROM events WHERE id = :id LIMIT 1");
            $st->execute([':id' => $eventId]);
            $out['event'] = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        $shiftId = (int)($context['shift_id'] ?? 0);
        if ($shiftId > 0) {
            $st = $pdo->prepare("SELECT id, name, shift_type, target_qty, approved_qty FROM shifts WHERE id = :id LIMIT 1");
            $st->execute([':id' => $shiftId]);
            $out['shift'] = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        return $out;
    }

    private static function updateTaskState(
        PDO $pdo,
        string $taskId,
        string $state,
        ?array $plan = null,
        ?array $outputs = null,
        ?string $error = null,
        ?array $trace = null
    ): void {
        $sql = "UPDATE ai_tasks SET state = :st, updated_at = :u";
        $params = [':st' => $state, ':u' => date('Y-m-d H:i:s'), ':id' => $taskId];
        if ($plan !== null) {
            $sql .= ", plan_json = :p";
            $params[':p'] = json_encode($plan, JSON_UNESCAPED_UNICODE);
        }
        if ($outputs !== null) {
            $sql .= ", outputs_json = :o";
            $params[':o'] = json_encode($outputs, JSON_UNESCAPED_UNICODE);
        }
        if ($error !== null) {
            $sql .= ", error_message = :e";
            $params[':e'] = $error;
        }
        if ($trace !== null) {
            $sql .= ", trace_json = :tr";
            $params[':tr'] = json_encode($trace, JSON_UNESCAPED_UNICODE);
        }
        $sql .= " WHERE id = :id";
        $pdo->prepare($sql)->execute($params);
    }

    private static function planToolExecution(string $goal, array $context, array $user, array $perms): array
    {
        $lower = mb_strtolower($goal, 'UTF-8');
        $eventId = (int)($context['event_id'] ?? 0);
        $shiftId = (int)($context['shift_id'] ?? 0);

        if (preg_match('/https:\/\/(?:drive|docs)\.google\.com\/[^\s]+/i', $goal, $m)) {
            $driveArgs = ['drive_url' => $m[0], 'summary' => $goal];
            if (preg_match('/\b(\d{4}-\d{2}-\d{2})\b/', $goal, $dm)) {
                $driveArgs['date'] = $dm[1];
            } elseif (preg_match('/\b(\d{1,2})[\/\-](\d{1,2})(?:[\/\-](\d{4}))?\b/', $goal, $dm)) {
                $yr = !empty($dm[3]) ? $dm[3] : date('Y');
                $driveArgs['date'] = sprintf('%04d-%02d-%02d', (int)$yr, (int)$dm[2], (int)$dm[1]);
            }
            if (preg_match('/(?:sự kiện|workshop|hội thảo|chương trình)\s+([^,\n\.\?]+?)(?:\s+ngày|\s+https?:|$)/iu', $goal, $tm)) {
                $driveArgs['event_title'] = trim($tm[1]);
            }
            return ['tool' => 'submit_drive_proof', 'args' => $driveArgs];
        }

        if (
            str_contains($lower, 'quy chế') || str_contains($lower, 'quy chuẩn') || str_contains($lower, 'điều kiện')
            || str_contains($lower, 'quy định') || str_contains($lower, 'hướng dẫn') || str_contains($lower, 'chính sách')
        ) {
            return ['tool' => 'search_policy_knowledge', 'args' => ['query' => $goal]];
        }

        if (
            !empty($perms['canRegisterShift'])
            && (str_contains($lower, 'đăng ký') || str_contains($lower, 'nhận ca') || str_contains($lower, 'tham gia'))
            && (str_contains($lower, 'sự kiện') || str_contains($lower, 'ca ') || str_contains($lower, 'workshop') || str_contains($lower, 'giáng sinh'))
        ) {
            $evTitle = '';
            if (preg_match('/(?:sự kiện|workshop|hội thảo)\s+([^,\n\.\?]+)/iu', $goal, $tm)) {
                $evTitle = trim($tm[1]);
            }
            return [
                'tool' => 'prepare_shift_registration',
                'args' => ['event_id' => $eventId, 'shift_id' => $shiftId, 'event_title' => $evTitle],
            ];
        }

        if (
            (str_contains($lower, 'tạo sự kiện') || str_contains($lower, 'tạo lịch') || str_contains($lower, 'lên lịch sự kiện'))
            && (
                str_contains($lower, 'thông tin gì') || str_contains($lower, 'cần cung cấp')
                || str_contains($lower, 'cách tạo') || str_contains($lower, 'mở form')
                || str_contains($lower, 'biểu mẫu') || str_contains($lower, 'muốn tạo sự kiện')
            )
        ) {
            return [
                'tool' => 'open_create_event_form',
                'args' => ['date' => (string)($context['selected_date'] ?? '')],
            ];
        }

        if (
            (str_contains($lower, 'đặt lịch') || str_contains($lower, 'tạo sự kiện') || str_contains($lower, 'đặt giúp') || str_contains($lower, 'lên lịch'))
            && (str_contains($lower, 'sự kiện') || str_contains($lower, 'workshop') || str_contains($lower, 'hội thảo') || str_contains($lower, 'khách mời'))
        ) {
            $title = 'Sự kiện FPoly: ' . mb_substr($goal, 0, 60, 'UTF-8');
            if (preg_match('/(?:sự kiện|workshop|hội thảo)\s+([^,\n\.]+)/iu', $goal, $tm)) {
                $title = trim($tm[1]);
            }
            $date = date('Y-m-d', strtotime('+3 days'));
            if (preg_match('/(\d{1,2})\/(\d{1,2})(?:\/(\d{4}))?/', $goal, $dm)) {
                $yr = $dm[3] ?? date('Y');
                $date = sprintf('%04d-%02d-%02d', (int)$yr, (int)$dm[2], (int)$dm[1]);
            }
            return ['tool' => 'auto_book_event', 'args' => ['title' => $title, 'date' => $date, 'description' => $goal]];
        }

        if (str_contains($lower, 'ghi chú') || str_contains($lower, 'nhắc lịch') || str_contains($lower, 'tạo note')) {
            return [
                'tool' => 'create_calendar_note',
                'args' => ['title' => mb_substr($goal, 0, 80, 'UTF-8'), 'date' => (string)($context['selected_date'] ?? date('Y-m-d')), 'content' => $goal],
            ];
        }

        if (str_contains($lower, 'gợi ý ctv') || str_contains($lower, 'smart match') || str_contains($lower, 'ghép ctv') || str_contains($lower, 'xếp hạng ctv')) {
            return ['tool' => 'smart_match_ctvs', 'args' => ['shift_id' => $shiftId]];
        }

        if (str_contains($lower, 'pre-audit') || str_contains($lower, 'tiền kiểm') || str_contains($lower, 'rà soát minh chứng') || str_contains($lower, 'kiểm tra minh chứng')) {
            return ['tool' => 'pre_audit_event_proofs', 'args' => ['event_id' => $eventId]];
        }

        if (str_contains($lower, 'báo cáo sau sự kiện') || str_contains($lower, 'tổng kết sự kiện') || str_contains($lower, 'post-event')) {
            return ['tool' => 'generate_post_event_report', 'args' => ['event_id' => $eventId, 'recipient' => 'both']];
        }

        if (
            str_contains($lower, 'sql') || str_contains($lower, 'thống kê') || str_contains($lower, 'tổng hợp')
            || str_contains($lower, 'quyết toán') || str_contains($lower, 'thanh toán') || str_contains($lower, 'thiếu ctv')
            || str_contains($lower, 'audit') || str_contains($lower, 'báo cáo') || str_contains($lower, 'bao nhiêu')
        ) {
            if (AiPolicyEngine::hasCapabilities($perms, ['anyOf' => ['canCreateEvent', 'canViewAccounting', 'canViewAuditLogs']])) {
                return ['tool' => 'run_readonly_sql', 'args' => ['question' => $goal]];
            }
        }

        if (str_contains($lower, 'phòng') || str_contains($lower, 'hội trường') || str_contains($lower, 'địa điểm')) {
            return ['tool' => 'check_available_rooms', 'args' => ['date' => (string)($context['selected_date'] ?? '')]];
        }

        if (str_contains($lower, 'ctv') || str_contains($lower, 'cộng tác viên') || str_contains($lower, 'rảnh') || str_contains($lower, 'nhân sự')) {
            if (!empty($perms['canManageCtvProfiles'])) {
                return ['tool' => 'check_available_ctvs', 'args' => ['skill' => str_contains($lower, 'media') ? 'Media' : '']];
            }
        }

        if (str_contains($lower, 'điểm tích cực') || str_contains($lower, 'điểm rèn luyện') || str_contains($lower, 'uy tín')) {
            return ['tool' => 'get_positive_points', 'args' => []];
        }
        if (str_contains($lower, 'ca trực') || str_contains($lower, 'lịch trực') || str_contains($lower, 'việc của tôi') || str_contains($lower, 'hôm nay')) {
            return ['tool' => !empty($perms['canViewMyShifts']) ? 'get_my_shifts' : 'get_events_overview', 'args' => []];
        }

        return ['tool' => !empty($perms['canViewMyShifts']) ? 'get_my_shifts' : 'get_events_overview', 'args' => []];
    }

    private static function buildGenerativeOutputs(string $toolName, array $data, string $goal, array $context): array
    {
        $outputs = [];
        $text = '';
        $actionType = strtoupper($toolName);

        switch ($toolName) {
            case 'run_readonly_sql':
                $rows = $data['rows'] ?? [];
                $cols = $data['columns'] ?? [];
                $sql = (string)($data['sql'] ?? '');
                $expl = (string)($data['explanation'] ?? 'Kết quả truy vấn');
                $text = "{$expl} (" . count($rows) . " dòng dữ liệu).";
                $outputs[] = ['type' => 'text', 'content' => "**{$expl}**\n`{$sql}`"];
                $outputs[] = ['type' => 'table', 'title' => 'Kết quả Text-to-SQL', 'columns' => $cols, 'rows' => $rows];
                if (!empty($data['chart_spec'])) {
                    $outputs[] = ['type' => 'chart', 'title' => 'Biểu đồ trực quan', 'spec' => $data['chart_spec']];
                }
                break;

            case 'search_policy_knowledge':
                $docs = $data['docs'] ?? [];
                $text = count($docs) > 0
                    ? 'Tìm thấy ' . count($docs) . ' tài liệu quy chế phù hợp từ kho tri thức PolyMee.'
                    : 'Không tìm thấy quy chế khớp trực tiếp trong kho tri thức.';
                foreach ($docs as $d) {
                    $outputs[] = ['type' => 'text', 'content' => "**{$d['title']}** *(Score: " . ($d['score'] ?? 1) . ")*\n{$d['content']}"];
                }
                break;

            case 'prepare_shift_registration':
                if (!empty($data['ready']) && !empty($data['shift'])) {
                    $sh = $data['shift'];
                    $text = "Bạn có chắc muốn đăng ký **{$sh['name']}** thuộc sự kiện **{$sh['event_title']}**? Vui lòng bấm nút **Xác nhận đăng ký** bên dưới.";
                    $outputs[] = ['type' => 'text', 'content' => $text];
                    $outputs[] = ['type' => 'confirm_shift_register', 'shift' => $sh];
                } else {
                    $text = (string)($data['error'] ?? 'Chưa thể chuẩn bị đăng ký ca trực.');
                    $outputs[] = ['type' => 'alert', 'severity' => 'warning', 'title' => 'Chưa thể đăng ký ca trực', 'message' => $text];
                }
                break;

            case 'open_create_event_form':
                $text = 'Tôi đã mở sẵn biểu mẫu tạo sự kiện kèm ca trực ngay bên dưới. Bạn chỉ cần điền thông tin và bấm **Tạo sự kiện & Ca trực**.';
                $outputs[] = ['type' => 'text', 'content' => $text];
                $outputs[] = [
                    'type' => 'create_event_form',
                    'locations' => $data['locations'] ?? [],
                    'defaults' => $data['defaults'] ?? [],
                ];
                break;

            case 'get_events_overview':
                $stats = $data['stats'] ?? [];
                $events = $data['events'] ?? [];
                $text = "Hệ thống hiện có " . ($stats['total_events'] ?? count($events)) . " sự kiện, tỷ lệ lấp đầy CTV " . ($stats['fill_rate_percent'] ?? 0) . "%.";
                $outputs[] = ['type' => 'text', 'content' => $text];
                break;

            case 'check_available_rooms':
                $rooms = $data['rooms'] ?? [];
                $text = "Đã kiểm tra " . count($rooms) . " phòng / hội trường trong cơ sở.";
                $rows = array_map(static fn(array $r): array => [
                    'Phòng' => $r['name'] ?? '',
                    'Loại' => $r['room_type'] ?? '',
                    'Sức chứa' => (string)($r['capacity'] ?? 0),
                    'Trạng thái' => $r['status'] ?? 'Available',
                ], $rooms);
                $outputs[] = ['type' => 'text', 'content' => $text];
                if (!empty($rows)) {
                    $outputs[] = ['type' => 'table', 'title' => 'Danh mục Phòng & Hội trường', 'columns' => array_keys($rows[0]), 'rows' => $rows];
                }
                $outputs[] = ['type' => 'navigation', 'label' => 'Mở Lịch Đặt Phòng', 'page' => 'rooms-booking'];
                break;

            case 'check_available_ctvs':
                $ctvs = $data['ctvs'] ?? [];
                $text = "Tìm thấy " . count($ctvs) . " cộng tác viên phù hợp đang hoạt động.";
                $rows = array_map(static fn(array $c): array => [
                    'Mã SV' => $c['student_code'] ?? '',
                    'Họ tên' => $c['full_name'] ?? '',
                    'Vai trò' => $c['role_name'] ?? '',
                    'Kỹ năng' => $c['skills'] ?: 'Tổng hợp',
                    'Ca đã nhận' => (string)($c['assigned_count'] ?? 0),
                ], $ctvs);
                $outputs[] = ['type' => 'text', 'content' => $text];
                if (!empty($rows)) {
                    $outputs[] = ['type' => 'table', 'title' => 'CTV sẵn sàng nhận ca', 'columns' => array_keys($rows[0]), 'rows' => $rows];
                }
                break;

            case 'smart_match_ctvs':
                $shift = $data['shift'] ?? [];
                $cands = array_slice($data['candidates'] ?? [], 0, 8);
                $text = "Đã xếp hạng " . count($cands) . " ứng viên CTV cho ca '" . ($shift['name'] ?? '') . "'.";
                $rows = array_map(static fn(array $c): array => [
                    'Họ tên' => $c['full_name'] ?? '',
                    'Mã SV' => $c['student_code'] ?? '',
                    'Điểm phù hợp' => (string)($c['match_score'] ?? 0) . '/100',
                    'Trạng thái lịch' => !empty($c['has_conflict']) ? 'Trùng lịch' : 'Rảnh',
                ], $cands);
                $outputs[] = ['type' => 'text', 'content' => $text];
                if (!empty($rows)) {
                    $outputs[] = ['type' => 'table', 'title' => 'Top ứng viên Smart Matching', 'columns' => array_keys($rows[0]), 'rows' => $rows];
                }
                break;

            case 'pre_audit_event_proofs':
                $items = $data['items'] ?? [];
                $warnCount = count(array_filter($items, static fn(array $i): bool => ($i['status'] ?? '') === 'WARN'));
                $text = "Hoàn tất Pre-Audit " . count($items) . " hồ sơ (phát hiện {$warnCount} cảnh báo cần bổ sung).";
                $rows = array_map(static fn(array $i): array => [
                    'CTV' => $i['full_name'] ?? '',
                    'Ca trực' => $i['shift_name'] ?? '',
                    'Kết quả' => $i['status'] ?? 'PASS',
                    'Chi tiết' => implode('; ', (array)($i['flags'] ?? [])),
                ], $items);
                $outputs[] = ['type' => 'text', 'content' => $text];
                if (!empty($rows)) {
                    $outputs[] = ['type' => 'table', 'title' => 'Kết quả Pre-Audit Minh chứng', 'columns' => array_keys($rows[0]), 'rows' => $rows];
                }
                $outputs[] = ['type' => 'navigation', 'label' => 'Mở Duyệt Minh Chứng', 'page' => 'submissions'];
                break;

            case 'get_my_shifts':
                $shifts = $data['shifts'] ?? [];
                $text = count($shifts) > 0
                    ? "Bạn hiện có " . count($shifts) . " ca trực đã đăng ký."
                    : "Bạn chưa đăng ký ca trực nào. Hãy mở mục Sự Kiện & Việc Mới để nhận ca.";
                $rows = array_map(static fn(array $s): array => [
                    'Sự kiện' => $s['event_title'] ?? '',
                    'Ca trực' => $s['shift_name'] ?? '',
                    'Thời gian' => $s['start_time'] ?? '',
                    'Thù lao' => number_format((int)($s['remuneration_amount'] ?? 0)) . 'đ',
                    'Nghiệm thu' => !empty($s['lecturer_verified']) ? 'Đã duyệt' : 'Chờ duyệt',
                ], $shifts);
                $outputs[] = ['type' => 'text', 'content' => $text];
                if (!empty($rows)) {
                    $outputs[] = ['type' => 'table', 'title' => 'Ca trực của bạn', 'columns' => array_keys($rows[0]), 'rows' => $rows];
                }
                $outputs[] = ['type' => 'navigation', 'label' => 'Mở Việc Của Tôi', 'page' => 'my-shifts'];
                break;

            case 'get_positive_points':
                $pts = (int)($data['verified_points'] ?? 0);
                $tot = (int)($data['total_shifts'] ?? 0);
                $ver = (int)($data['verified_shifts'] ?? 0);
                $text = "Bạn hiện có {$pts} điểm tích cực ({$ver}/{$tot} ca đã được Giảng viên nghiệm thu).";
                $outputs[] = [
                    'type' => 'kpi_grid',
                    'items' => [
                        ['label' => 'Điểm tích cực', 'value' => (string)$pts],
                        ['label' => 'Ca đã nghiệm thu', 'value' => "{$ver}/{$tot}"],
                    ],
                ];
                break;

            case 'auto_book_event':
                if (!empty($data['conflict'])) {
                    $text = (string)($data['message'] ?? 'Phòng bị trùng lịch.');
                    $outputs[] = ['type' => 'alert', 'severity' => 'warning', 'title' => 'Xung đột lịch phòng', 'message' => $text];
                } else {
                    $actionType = 'AUTO_EVENT_CREATED';
                    $text = "Đã tạo sự kiện '{$data['title']}' (#{$data['event_id']}) kèm {$data['shift_count']} ca trực mặc định.";
                    $outputs[] = ['type' => 'alert', 'severity' => 'success', 'title' => 'Đã lập lịch sự kiện tự động', 'message' => $text];
                    $outputs[] = ['type' => 'navigation', 'label' => 'Xem trên Bảng Lịch', 'page' => 'calendar'];
                }
                break;

            case 'create_calendar_note':
                $text = "Đã lưu ghi chú lịch '{$data['title']}' vào ngày {$data['date']}.";
                $outputs[] = ['type' => 'alert', 'severity' => 'success', 'title' => 'Đã tạo ghi chú lịch', 'message' => $text];
                $outputs[] = ['type' => 'navigation', 'label' => 'Xem Bảng Lịch', 'page' => 'calendar'];
                break;

            case 'submit_drive_proof':
                if (!empty($data['error'])) {
                    $text = (string)$data['error'];
                    $outputs[] = ['type' => 'alert', 'severity' => 'warning', 'title' => 'Chưa thể nộp link Drive', 'message' => $text];
                } elseif (!empty($data['needs_selection']) && !empty($data['assignments'])) {
                    $text = 'Vui lòng chọn đúng **sự kiện & ca trực** bạn muốn gắn link Google Drive bên dưới rồi bấm **Xác nhận nộp minh chứng**.';
                    $outputs[] = ['type' => 'text', 'content' => $text];
                    $outputs[] = [
                        'type' => 'select_drive_shift',
                        'drive_url' => (string)($data['drive_url'] ?? ''),
                        'summary' => (string)($data['summary'] ?? ''),
                        'suggested_assignment_id' => (int)($data['suggested_assignment_id'] ?? 0),
                        'assignments' => $data['assignments'],
                    ];
                } else {
                    $text = "Đã ghi nhận link Google Drive cho ca '{$data['shift_name']}' ({$data['event_title']}).";
                    $outputs[] = ['type' => 'alert', 'severity' => 'success', 'title' => 'Nộp link minh chứng thành công', 'message' => $text];
                }
                break;

            default:
                $text = 'Yêu cầu đã được xử lý qua AI Tool Gateway.';
                $outputs[] = ['type' => 'text', 'content' => $text];
                break;
        }

        return ['action_type' => $actionType, 'text' => $text, 'outputs' => $outputs];
    }
}
