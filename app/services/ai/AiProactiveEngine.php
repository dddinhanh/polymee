<?php
/**
 * PolyMee Proactive AI Engine
 * Lắng nghe Event Bus, tự động chạy Event-driven Workflows và quét bất thường từ dữ liệu thực.
 */

declare(strict_types=1);

require_once __DIR__ . '/AiSchemaService.php';
require_once __DIR__ . '/../../helpers/RolePermissionHelper.php';

class AiProactiveEngine
{
    public static function listAlerts(int $limit = 25): array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);

        $stmt = $pdo->prepare("SELECT * FROM ai_alerts ORDER BY CASE WHEN status = 'open' THEN 0 ELSE 1 END ASC, created_at DESC LIMIT :lim");
        $stmt->bindValue(':lim', max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function listWorkflows(): array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);
        return $pdo->query("SELECT * FROM ai_workflows ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function toggleWorkflow(string $id, bool $enabled): array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);
        $pdo->prepare("UPDATE ai_workflows SET is_enabled = :en WHERE id = :id")
            ->execute([':en' => $enabled ? 1 : 0, ':id' => $id]);
        return self::listWorkflows();
    }

    public static function resolveAlert(string $id): void
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);
        $pdo->prepare("UPDATE ai_alerts SET status = 'resolved' WHERE id = :id")->execute([':id' => $id]);
    }

    public static function handleEvent(array $event): ?array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);

        $type = (string)($event['event_type'] ?? '');
        $payload = $event['payload'] ?? [];
        $now = date('Y-m-d H:i:s');

        // Kiểm tra workflow tương ứng có đang bật không
        $wfStmt = $pdo->prepare("SELECT * FROM ai_workflows WHERE trigger_type = :trig LIMIT 1");
        $wfStmt->execute([':trig' => $type]);
        $wf = $wfStmt->fetch(PDO::FETCH_ASSOC);
        if ($wf && (int)$wf['is_enabled'] === 0) {
            return null;
        }
        if ($wf) {
            $pdo->prepare("UPDATE ai_workflows SET last_run_at = :u WHERE id = :id")->execute([':u' => $now, ':id' => $wf['id']]);
        }

        $severity = 'info';
        $title = '';
        $analysis = '';
        $recommended = '';
        $targetPage = 'events';
        $targetId = isset($payload['event_id']) ? (int)$payload['event_id'] : null;

        if ($type === 'shift.understaffed') {
            $shiftName = (string)($payload['shift_name'] ?? 'Ca trực');
            $eventTitle = (string)($payload['event_title'] ?? 'Sự kiện');
            $missing = (int)($payload['missing_qty'] ?? 1);
            $severity = 'warning';
            $title = "Ca '{$shiftName}' còn thiếu {$missing} CTV";
            $analysis = "Sự kiện '{$eventTitle}' có ca '{$shiftName}' chưa đạt đủ chỉ tiêu nhân sự.";
            $recommended = 'Chạy Smart CTV Matching để tự động lọc CTV phù hợp kỹ năng và không trùng lịch.';
            $targetPage = 'event-workspace';
        } elseif ($type === 'proof.missing_vneid') {
            $studentName = (string)($payload['full_name'] ?? 'CTV');
            $missingList = implode(', ', (array)($payload['missing_fields'] ?? ['CCCD / VNeID / Ngân hàng']));
            $severity = 'warning';
            $title = "Hồ sơ '{$studentName}' chưa đủ điều kiện quyết toán";
            $analysis = "CTV đã tham gia ca trực nhưng còn thiếu: {$missingList}.";
            $recommended = 'Nhắc CTV bổ sung tại Hồ Sơ & Thanh Toán trước khi Hành chính ký duyệt chi trả.';
            $targetPage = 'submissions';
        } elseif ($type === 'shift.collision_detected') {
            $locName = (string)($payload['location_name'] ?? 'Phòng/Ca');
            $severity = 'critical';
            $title = "Phát hiện xung đột lịch tại {$locName}";
            $analysis = (string)($payload['message'] ?? 'Hai sự kiện/ca trực có khung giờ giao nhau.');
            $recommended = 'Điều chỉnh khung giờ hoặc đổi sang phòng trống khác.';
            $targetPage = 'rooms-booking';
        } elseif ($type === 'event.created') {
            $eventTitle = (string)($payload['title'] ?? 'Sự kiện mới');
            $shiftCount = (int)($payload['shift_count'] ?? 0);
            $severity = 'info';
            $title = "Sự kiện '{$eventTitle}' đã khởi tạo ({$shiftCount} ca trực)";
            $analysis = "Workflow WF_EVENT_CREATED đã ghi nhận sự kiện mới vào hệ thống điều phối.";
            $recommended = 'Mở Không gian sự kiện để phân công hoặc gửi mail mời CTV.';
            $targetPage = 'event-workspace';
        } elseif ($type === 'ai.policy_blocked') {
            $severity = 'critical';
            $title = "AI Policy Guard đã chặn yêu cầu bất thường";
            $analysis = (string)($payload['reason'] ?? 'Phát hiện mẫu Prompt Injection hoặc vượt quyền RBAC.');
            $recommended = 'Kiểm tra AI Audit Trail để rà soát nguồn phát sinh.';
            $targetPage = 'audit-trail';
        } elseif ($type === 'proof.submitted') {
            $shiftName = (string)($payload['shift_name'] ?? 'Ca trực');
            $assignId = (int)($payload['assignment_id'] ?? 0);
            $severity = 'info';
            $title = "CTV vừa nộp minh chứng cho {$shiftName}";
            $analysis = 'Hệ thống đã ghi nhận minh chứng mới và sẵn sàng chạy Pre-Audit kiểm tra tính hợp lệ.';
            $recommended = 'Mở Duyệt Minh Chứng để chạy Pre-Audit & nghiệm thu.';
            $targetPage = 'submissions';

            if ($assignId > 0 && class_exists('ProofQualityAuditService')) {
                try {
                    $auditSvc = new ProofQualityAuditService($pdo);
                    $rep = !empty($payload['run_quality_audit'])
                        ? $auditSvc->auditAssignment($assignId, [
                            'local_dir' => $payload['local_dir'] ?? '',
                            'drive_url' => $payload['drive_url'] ?? '',
                            'target_count' => (int)($payload['target_count'] ?? ProofQualityAuditService::DEFAULT_TARGET_COUNT),
                        ])
                        : $auditSvc->getLatestReport($assignId);

                    if ($rep && in_array($rep['status'] ?? '', ['FAIL', 'WARN'], true)) {
                        $severity = ($rep['status'] === 'FAIL') ? 'warning' : 'info';
                        $title = "Minh chứng {$shiftName} cần kiểm tra ({$rep['total_images']}/{$rep['target_count']} ảnh · Logo FPT: {$rep['logo_ok_count']})";
                        $analysis = (string)($rep['summary_text'] ?? $analysis);
                        $recommended = 'Yêu cầu CTV bổ sung đủ 50 ảnh đạt chuẩn hoặc gắn lại Logo FPT Polytechnic.';
                    }
                } catch (\Throwable $e) {}
            }
        } elseif ($type === 'lecturer.verified') {
            $ccode = (string)($payload['contract_code'] ?? 'Hợp đồng');
            $severity = 'info';
            $title = "Giảng viên đã nghiệm thu ({$ccode})";
            $analysis = 'Hợp đồng điện tử đã được khởi tạo và chuyển sang hàng chờ Hành chính ký duyệt chi trả.';
            $recommended = 'Mở Hợp Đồng & Quyết Toán để kiểm tra VNeID và phê duyệt chi trả.';
            $targetPage = 'accounting';
        } elseif ($type === 'ai.approval_pending') {
            $tName = (string)($payload['tool_name'] ?? 'AI Tool');
            $severity = 'warning';
            $title = "Tác vụ AI '{$tName}' đang chờ phê duyệt";
            $analysis = 'Policy Engine tạm giữ thao tác ghi theo chế độ Safe/Balanced.';
            $recommended = 'Mở Trợ lý AI để xem và xử lý yêu cầu chờ duyệt.';
            $targetPage = 'overview-report';
        } else {
            return null;
        }

        $alertId = 'ALT-' . substr((string)round(microtime(true) * 1000), -6) . '-' . strtoupper(bin2hex(random_bytes(1)));
        $pdo->prepare("
            INSERT INTO ai_alerts (id, event_id, severity, title, analysis, recommended_action, target_page, target_id, status, created_at)
            VALUES (:id, :eid, :sev, :title, :analysis, :rec, :tpage, :tid, 'open', :dt)
        ")->execute([
            ':id' => $alertId,
            ':eid' => $event['id'] ?? null,
            ':sev' => $severity,
            ':title' => $title,
            ':analysis' => $analysis,
            ':rec' => $recommended,
            ':tpage' => $targetPage,
            ':tid' => $targetId,
            ':dt' => $now,
        ]);

        return [
            'id' => $alertId,
            'event_id' => $event['id'] ?? null,
            'severity' => $severity,
            'title' => $title,
            'analysis' => $analysis,
            'recommended_action' => $recommended,
            'target_page' => $targetPage,
            'target_id' => $targetId,
            'status' => 'open',
            'created_at' => $now,
        ];
    }

    /**
     * Quét chủ động toàn bộ CSDL thực để phát hiện ca thiếu CTV, hồ sơ thiếu VNeID/STK, hoặc minh chứng chờ duyệt
     */
    public static function scanOperationalAnomalies(): array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);
        $createdAlerts = [];

        // 1. Ca trực chưa đủ chỉ tiêu
        $understaffed = $pdo->query("
            SELECT s.id as shift_id, s.name as shift_name, s.target_qty, s.approved_qty,
                   e.id as event_id, e.title as event_title
            FROM shifts s
            INNER JOIN events e ON s.event_id = e.id
            WHERE s.approved_qty < s.target_qty AND e.status = 'Published'
            ORDER BY s.start_time ASC
            LIMIT 3
        ")->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($understaffed as $row) {
            $title = "Ca '{$row['shift_name']}' còn thiếu " . max(1, (int)$row['target_qty'] - (int)$row['approved_qty']) . " CTV";
            $dup = $pdo->prepare("SELECT COUNT(*) FROM ai_alerts WHERE status = 'open' AND title = :t");
            $dup->execute([':t' => $title]);
            if ((int)$dup->fetchColumn() === 0) {
                $res = AiEventBus::emit('shift.understaffed', 'proactive_scanner', [
                    'event_id' => (int)$row['event_id'],
                    'event_title' => $row['event_title'],
                    'shift_id' => (int)$row['shift_id'],
                    'shift_name' => $row['shift_name'],
                    'missing_qty' => max(1, (int)$row['target_qty'] - (int)$row['approved_qty']),
                ]);
                if (!empty($res['alert'])) {
                    $createdAlerts[] = $res['alert'];
                }
            }
        }

        // 2. CTV đã nhận ca nhưng thiếu thông tin định danh / ngân hàng
        $assignRows = $pdo->query("
            SELECT sa.id as assignment_id, s.event_id, u.id as user_id, u.full_name, u.role_id,
                   u.phone, u.skills, u.id_card_number, u.vneid_image_url, u.bank_name, u.bank_account_number, u.bank_account_name
            FROM shift_assignments sa
            INNER JOIN users u ON sa.user_id = u.id
            INNER JOIN shifts s ON sa.shift_id = s.id
            WHERE sa.status = 'Approved'
            LIMIT 25
        ")->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $checkedUsers = [];
        foreach ($assignRows as $ar) {
            $uid = (int)$ar['user_id'];
            if (isset($checkedUsers[$uid])) {
                continue;
            }
            $checkedUsers[$uid] = true;
            $gate = RolePermissionHelper::evaluateProfileCompleteness($ar);
            if (!empty($gate['gateBlocksShift'])) {
                $title = "Hồ sơ '{$ar['full_name']}' chưa đủ điều kiện quyết toán";
                $dup = $pdo->prepare("SELECT COUNT(*) FROM ai_alerts WHERE status = 'open' AND title = :t");
                $dup->execute([':t' => $title]);
                if ((int)$dup->fetchColumn() === 0) {
                    $res = AiEventBus::emit('proof.missing_vneid', 'proactive_scanner', [
                        'event_id' => (int)$ar['event_id'],
                        'user_id' => $uid,
                        'full_name' => $ar['full_name'],
                        'missing_fields' => $gate['missingFields'],
                    ]);
                    if (!empty($res['alert'])) {
                        $createdAlerts[] = $res['alert'];
                    }
                    if (count($createdAlerts) >= 5) {
                        break;
                    }
                }
            }
        }

        return $createdAlerts;
    }

    /**
     * Biên dịch mô tả tiếng Việt thành Event-Driven Workflow lưu vào ai_workflows
     */
    public static function compileWorkflowFromPrompt(string $prompt): array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);

        require_once __DIR__ . '/DeepSeekClient.php';
        $llm = DeepSeekClient::chat([
            'response_format' => 'json_object',
            'temperature' => 0.15,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => "Bạn là AI Workflow Compiler cho hệ thống PolyMee.\n"
                        . "Các trigger_type hợp lệ: event.created, shift.understaffed, shift.collision_detected, proof.submitted, proof.missing_vneid, lecturer.verified, ai.approval_pending, ai.policy_blocked.\n"
                        . "Trả về JSON: {\"name\": \"Tên ngắn\", \"trigger_type\": \"...\", \"description\": \"Mô tả\", \"action_summary\": \"Hành động tự động\"}",
                ],
                ['role' => 'user', 'content' => $prompt],
            ],
        ]);

        $parsed = ($llm['mode'] === 'live_deepseek') ? (json_decode((string)$llm['content'], true) ?: []) : [];
        $lower = mb_strtolower($prompt, 'UTF-8');
        $fallbackTrigger = str_contains($lower, 'minh chứng') ? 'proof.submitted'
            : (str_contains($lower, 'trùng') ? 'shift.collision_detected'
            : (str_contains($lower, 'vneid') || str_contains($lower, 'cccd') ? 'proof.missing_vneid'
            : (str_contains($lower, 'nghiệm thu') ? 'lecturer.verified' : 'shift.understaffed')));

        $id = 'WF_' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $name = mb_substr(trim((string)($parsed['name'] ?? ('Workflow: ' . mb_substr($prompt, 0, 50, 'UTF-8')))), 0, 180, 'UTF-8');
        $trigger = trim((string)($parsed['trigger_type'] ?? $fallbackTrigger));
        $desc = trim((string)($parsed['description'] ?? $prompt));
        $act = trim((string)($parsed['action_summary'] ?? 'Tự động tạo cảnh báo Proactive Alert & đề xuất xử lý'));

        $pdo->prepare("
            INSERT INTO ai_workflows (id, name, trigger_type, description, action_summary, is_enabled, last_run_at)
            VALUES (:id, :name, :trig, :desc, :act, 1, NULL)
        ")->execute([
            ':id' => $id,
            ':name' => $name,
            ':trig' => $trigger,
            ':desc' => $desc,
            ':act' => $act,
        ]);

        return [
            'id' => $id,
            'name' => $name,
            'trigger_type' => $trigger,
            'description' => $desc,
            'action_summary' => $act,
            'is_enabled' => 1,
            'mode' => $llm['mode'] ?? 'offline_fallback',
        ];
    }
}
