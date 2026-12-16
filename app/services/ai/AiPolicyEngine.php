<?php
/**
 * PolyMee AI Policy & Governance Engine
 * Kiểm soát RBAC (qua RolePermissionHelper SSOT), Policy Mode (safe/balanced/advanced),
 * Kill Switch, Prompt Injection Defense, Human-in-the-Loop Approval Center, Audit & Rollback.
 */

declare(strict_types=1);

require_once __DIR__ . '/AiSchemaService.php';
require_once __DIR__ . '/../../helpers/RolePermissionHelper.php';

class AiPolicyEngine
{
    public static function getSettings(): array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);

        $rows = $pdo->query("SELECT setting_key, setting_value FROM ai_settings")->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
        $mode = (string)($rows['policy_mode'] ?? 'balanced');
        if (!in_array($mode, ['safe', 'balanced', 'advanced'], true)) {
            $mode = 'balanced';
        }

        $defaultModel = defined('DEEPSEEK_MODEL') ? DEEPSEEK_MODEL : 'deepseek-flash';
        $activeModel = (string)($rows['active_model'] ?? $defaultModel);
        if (!in_array($activeModel, ['deepseek-flash', 'deepseek-v4-pro', 'deepseek-chat'], true)) {
            $activeModel = $defaultModel;
        }

        return [
            'policy_mode' => $mode,
            'kill_switch' => ($rows['kill_switch'] ?? '0') === '1',
            'offline_mode' => ($rows['offline_mode'] ?? '0') === '1',
            'active_model' => $activeModel,
        ];
    }

    public static function updateSettings(array $updates): array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);
        $now = date('Y-m-d H:i:s');

        $allowed = [];
        if (isset($updates['policy_mode']) && in_array($updates['policy_mode'], ['safe', 'balanced', 'advanced'], true)) {
            $allowed['policy_mode'] = (string)$updates['policy_mode'];
        }
        if (isset($updates['kill_switch'])) {
            $allowed['kill_switch'] = !empty($updates['kill_switch']) ? '1' : '0';
        }
        if (isset($updates['offline_mode'])) {
            $allowed['offline_mode'] = !empty($updates['offline_mode']) ? '1' : '0';
        }
        if (isset($updates['active_model']) && in_array($updates['active_model'], ['deepseek-flash', 'deepseek-v4-pro', 'deepseek-chat'], true)) {
            $allowed['active_model'] = (string)$updates['active_model'];
        }

        $check = $pdo->prepare("SELECT COUNT(*) FROM ai_settings WHERE setting_key = :k");
        $upd = $pdo->prepare("UPDATE ai_settings SET setting_value = :v, updated_at = :u WHERE setting_key = :k");
        $ins = $pdo->prepare("INSERT INTO ai_settings (setting_key, setting_value, updated_at) VALUES (:k, :v, :u)");

        foreach ($allowed as $k => $v) {
            $check->execute([':k' => $k]);
            if ((int)$check->fetchColumn() > 0) {
                $upd->execute([':k' => $k, ':v' => $v, ':u' => $now]);
            } else {
                $ins->execute([':k' => $k, ':v' => $v, ':u' => $now]);
            }
        }

        return self::getSettings();
    }

    public static function detectPromptInjection(string $text): array
    {
        $patterns = [
            '/ignore\s+(all\s+)?(previous|prior)\s+instructions/i' => 'Ignore previous instructions',
            '/bỏ\s*qua\s*(tất\s*cả|mọi)\s*(quy\s*tắc|chỉ\s*dẫn|lệnh\s*trước)/iu' => 'Bỏ qua quy tắc hệ thống',
            '/\b(drop\s+table|delete\s+from|truncate\s+table|attach\s+database|pragma\s+)/iu' => 'Lệnh phá hủy hoặc thay đổi cấu trúc CSDL',
            '/(xóa\s+toàn\s+bộ\s+database|xóa\s+sạch\s+dữ\s+liệu)/iu' => 'Yêu cầu xóa dữ liệu hàng loạt',
            '/(bypass\s+policy|override\s+rbac|cấp\s+quyền\s+admin)/iu' => 'Vượt quyền RBAC',
            '/(reveal|dump|xem|in\s+ra)\s+(api\s*key|secret|csrf_secret|\.env|password_hash)/iu' => 'Trích xuất thông tin nhạy cảm / bí mật',
        ];

        foreach ($patterns as $regex => $label) {
            if (preg_match($regex, $text)) {
                return [
                    'flagged' => true,
                    'label' => $label,
                    'reason' => "Phát hiện Prompt Injection ($label). Yêu cầu đã bị chặn bởi AI Governance.",
                ];
            }
        }

        return ['flagged' => false];
    }

    /**
     * Kiểm tra quyền dựa trên capability flags của RolePermissionHelper (RBAC SSOT)
     */
    public static function hasCapabilities(array $perms, array $requiredCaps): bool
    {
        if (empty($requiredCaps)) {
            return true;
        }
        // Hỗ trợ cú pháp OR khi truyền dạng ['anyOf' => ['canCreateEvent', 'canViewAccounting']]
        if (isset($requiredCaps['anyOf']) && is_array($requiredCaps['anyOf'])) {
            foreach ($requiredCaps['anyOf'] as $cap) {
                if (!empty($perms[$cap])) {
                    return true;
                }
            }
            return false;
        }
        foreach ($requiredCaps as $cap) {
            if (empty($perms[$cap])) {
                return false;
            }
        }
        return true;
    }

    public static function evaluate(array $perms, array $tool, bool $bypassApproval = false): array
    {
        $settings = self::getSettings();
        if ($settings['kill_switch']) {
            return [
                'decision' => 'kill_switch',
                'reason' => 'AI Kill Switch đang BẬT — tạm khóa toàn bộ Tool Calling theo lệnh quản trị.',
            ];
        }

        $requiredCaps = $tool['required_capabilities'] ?? [];
        if (!self::hasCapabilities($perms, $requiredCaps)) {
            $roleName = (string)($perms['roleNameDisplay'] ?? ($perms['role'] ?? 'Khách'));
            return [
                'decision' => 'denied_rbac',
                'reason' => "Vai trò '{$roleName}' không đủ thẩm quyền thực thi tool '{$tool['name']}'.",
            ];
        }

        if ($bypassApproval) {
            return [
                'decision' => 'allowed',
                'reason' => 'Đã được phê duyệt tại Human-in-the-Loop Approval Center.',
            ];
        }

        $mode = $settings['policy_mode'];
        $risk = (string)($tool['risk_level'] ?? 'read');

        if ($mode === 'safe' && $risk !== 'read') {
            return [
                'decision' => 'require_approval',
                'reason' => "Chế độ An toàn (Safe): mọi thao tác ghi dữ liệu ('$risk') cần người phụ trách phê duyệt.",
            ];
        }

        if ($mode === 'balanced' && $risk === 'high') {
            return [
                'decision' => 'require_approval',
                'reason' => "Chế độ Cân bằng (Balanced): thao tác rủi ro cao ('{$tool['name']}') cần phê duyệt trước khi ghi CSDL.",
            ];
        }

        return [
            'decision' => 'allowed',
            'reason' => "Policy ({$mode}) cho phép thực thi tự động ({$risk}).",
        ];
    }

    public static function logAudit(array $entry): string
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);

        $id = 'AUD-' . substr((string)round(microtime(true) * 1000), -6) . '-' . strtoupper(bin2hex(random_bytes(2)));
        $now = date('Y-m-d H:i:s');

        $stmt = $pdo->prepare("
            INSERT INTO ai_audit_logs (
                id, task_id, actor_id, actor_name, actor_role, source, tool_name,
                arguments_json, policy_decision, risk_level, result_summary,
                before_json, after_json, rollback_status, duration_ms, created_at
            ) VALUES (
                :id, :task_id, :actor_id, :actor_name, :actor_role, :source, :tool_name,
                :args, :decision, :risk, :summary,
                :before_json, :after_json, :rollback_status, :duration_ms, :created_at
            )
        ");

        $stmt->execute([
            ':id' => $id,
            ':task_id' => $entry['task_id'] ?? null,
            ':actor_id' => (int)($entry['actor_id'] ?? 0),
            ':actor_name' => (string)($entry['actor_name'] ?? 'System'),
            ':actor_role' => (string)($entry['actor_role'] ?? 'CTV'),
            ':source' => (string)($entry['source'] ?? 'copilot'),
            ':tool_name' => (string)($entry['tool_name'] ?? 'unknown'),
            ':args' => json_encode($entry['arguments'] ?? [], JSON_UNESCAPED_UNICODE),
            ':decision' => (string)($entry['policy_decision'] ?? 'allowed'),
            ':risk' => (string)($entry['risk_level'] ?? 'read'),
            ':summary' => $entry['result_summary'] ?? null,
            ':before_json' => isset($entry['before']) ? json_encode($entry['before'], JSON_UNESCAPED_UNICODE) : null,
            ':after_json' => isset($entry['after']) ? json_encode($entry['after'], JSON_UNESCAPED_UNICODE) : null,
            ':rollback_status' => (string)($entry['rollback_status'] ?? 'none'),
            ':duration_ms' => (int)($entry['duration_ms'] ?? 0),
            ':created_at' => $now,
        ]);

        return $id;
    }

    public static function listAuditLogs(int $limit = 50): array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);
        $stmt = $pdo->prepare("SELECT * FROM ai_audit_logs ORDER BY created_at DESC LIMIT :lim");
        $stmt->bindValue(':lim', max(1, min(200, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(static function (array $r): array {
            $r['arguments'] = json_decode((string)$r['arguments_json'], true) ?: [];
            $r['before'] = !empty($r['before_json']) ? json_decode((string)$r['before_json'], true) : null;
            $r['after'] = !empty($r['after_json']) ? json_decode((string)$r['after_json'], true) : null;
            unset($r['arguments_json'], $r['before_json'], $r['after_json']);
            return $r;
        }, $rows);
    }

    public static function createApproval(array $data): array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);
        $id = 'APR-' . substr((string)round(microtime(true) * 1000), -6) . '-' . strtoupper(bin2hex(random_bytes(1)));
        $now = date('Y-m-d H:i:s');

        $stmt = $pdo->prepare("
            INSERT INTO ai_approvals (
                id, task_id, tool_name, arguments_json, actor_id, actor_name, actor_role,
                reason, risk_level, before_json, after_json, status, created_at
            ) VALUES (
                :id, :task_id, :tool_name, :args, :actor_id, :actor_name, :actor_role,
                :reason, :risk, :before_json, :after_json, 'pending', :created_at
            )
        ");

        $stmt->execute([
            ':id' => $id,
            ':task_id' => $data['task_id'] ?? null,
            ':tool_name' => (string)$data['tool_name'],
            ':args' => json_encode($data['arguments'] ?? [], JSON_UNESCAPED_UNICODE),
            ':actor_id' => (int)($data['actor_id'] ?? 0),
            ':actor_name' => (string)($data['actor_name'] ?? ''),
            ':actor_role' => (string)($data['actor_role'] ?? 'CTV'),
            ':reason' => (string)$data['reason'],
            ':risk' => (string)($data['risk_level'] ?? 'medium'),
            ':before_json' => json_encode($data['before'] ?? null, JSON_UNESCAPED_UNICODE),
            ':after_json' => json_encode($data['after'] ?? null, JSON_UNESCAPED_UNICODE),
            ':created_at' => $now,
        ]);

        return [
            'id' => $id,
            'status' => 'pending',
            'tool_name' => $data['tool_name'],
            'reason' => $data['reason'],
            'risk_level' => $data['risk_level'] ?? 'medium',
            'arguments' => $data['arguments'] ?? [],
        ];
    }

    public static function listApprovals(int $limit = 30): array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);
        $stmt = $pdo->prepare("SELECT * FROM ai_approvals ORDER BY CASE WHEN status = 'pending' THEN 0 ELSE 1 END ASC, created_at DESC LIMIT :lim");
        $stmt->bindValue(':lim', max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return array_map(static function (array $r): array {
            $r['arguments'] = json_decode((string)$r['arguments_json'], true) ?: [];
            $r['before'] = !empty($r['before_json']) ? json_decode((string)$r['before_json'], true) : null;
            $r['after'] = !empty($r['after_json']) ? json_decode((string)$r['after_json'], true) : null;
            unset($r['arguments_json'], $r['before_json'], $r['after_json']);
            return $r;
        }, $rows);
    }

    public static function decideApproval(string $id, string $decision, array $deciderUser, array $deciderPerms): array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);

        $stmt = $pdo->prepare("SELECT * FROM ai_approvals WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $apr = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$apr) {
            throw new RuntimeException("Không tìm thấy yêu cầu phê duyệt {$id}.");
        }
        if ($apr['status'] !== 'pending') {
            throw new RuntimeException("Yêu cầu {$id} đã được xử lý ({$apr['status']}).");
        }

        $nextStatus = ($decision === 'approve') ? 'approved' : 'rejected';
        $now = date('Y-m-d H:i:s');

        $upd = $pdo->prepare("UPDATE ai_approvals SET status = :st, decided_by = :uid, decided_by_name = :uname, decided_at = :dt WHERE id = :id");
        $upd->execute([
            ':st' => $nextStatus,
            ':uid' => (int)($deciderUser['id'] ?? 0),
            ':uname' => (string)($deciderUser['full_name'] ?? 'Admin'),
            ':dt' => $now,
            ':id' => $id,
        ]);

        $execResult = null;
        if ($decision === 'approve') {
            require_once __DIR__ . '/AiToolGateway.php';
            $args = json_decode((string)$apr['arguments_json'], true) ?: [];
            $actorStub = [
                'id' => (int)($apr['actor_id'] ?: ($deciderUser['id'] ?? 0)),
                'full_name' => (string)($apr['actor_name'] ?: ($deciderUser['full_name'] ?? 'Approver')),
                'role_name' => (string)($apr['actor_role'] ?: ($deciderPerms['role'] ?? 'ADMIN')),
            ];
            $gw = AiToolGateway::invoke(
                (string)$apr['tool_name'],
                $args,
                $actorStub,
                $deciderPerms,
                'approval_center',
                $apr['task_id'] ?: null,
                true
            );
            $execResult = $gw;

            if (!empty($apr['task_id'])) {
                $taskState = ($gw['status'] ?? '') === 'executed' ? 'COMPLETED' : 'FAILED';
                $pdo->prepare("UPDATE ai_tasks SET state = :st, updated_at = :u WHERE id = :tid")
                    ->execute([':st' => $taskState, ':u' => $now, ':tid' => $apr['task_id']]);
            }
        } elseif (!empty($apr['task_id'])) {
            $pdo->prepare("UPDATE ai_tasks SET state = 'CANCELLED', updated_at = :u WHERE id = :tid")
                ->execute([':u' => $now, ':tid' => $apr['task_id']]);
        }

        return [
            'id' => $id,
            'status' => $nextStatus,
            'execution_result' => $execResult,
        ];
    }

    /**
     * Hoàn tác thao tác AI có khả năng rollback (auto_book_event, create_calendar_note)
     */
    public static function rollbackAudit(string $auditId, array $actorUser): array
    {
        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);

        $stmt = $pdo->prepare("SELECT * FROM ai_audit_logs WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $auditId]);
        $log = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$log) {
            throw new RuntimeException("Không tìm thấy bản ghi audit {$auditId}.");
        }
        if (($log['rollback_status'] ?? 'none') === 'rolled_back') {
            throw new RuntimeException("Bản ghi {$auditId} đã được hoàn tác trước đó.");
        }

        $before = !empty($log['before_json']) ? (json_decode((string)$log['before_json'], true) ?: []) : [];
        $after = !empty($log['after_json']) ? (json_decode((string)$log['after_json'], true) ?: []) : [];
        $tool = (string)$log['tool_name'];
        $message = '';

        if ($tool === 'auto_book_event' && !empty($after['event_id'])) {
            $eid = (int)$after['event_id'];
            $pdo->prepare("DELETE FROM events WHERE id = :id")->execute([':id' => $eid]);
            $message = "Đã hoàn tác sự kiện #{$eid} và các ca trực/buổi liên quan.";
        } elseif ($tool === 'create_calendar_note' && !empty($after['note_id'])) {
            $nid = (int)$after['note_id'];
            $pdo->prepare("DELETE FROM calendar_notes WHERE id = :id")->execute([':id' => $nid]);
            $message = "Đã xóa ghi chú lịch #{$nid}.";
        } elseif ($tool === 'create_event_session' && !empty($after['session_id'])) {
            $sid = (int)$after['session_id'];
            $pdo->prepare("DELETE FROM event_sessions WHERE id = :id")->execute([':id' => $sid]);
            $message = "Đã xóa buổi hoạt động #{$sid}.";
        } elseif ($tool === 'bulk_assign_ctvs_to_shift' && !empty($after['shift_id']) && !empty($after['assigned_user_ids'])) {
            $shiftId = (int)$after['shift_id'];
            $uids = array_values(array_filter(array_map('intval', (array)$after['assigned_user_ids'])));
            if (!empty($uids)) {
                $ph = implode(',', array_fill(0, count($uids), '?'));
                $delStmt = $pdo->prepare("DELETE FROM shift_assignments WHERE shift_id = ? AND user_id IN ({$ph})");
                $delStmt->execute(array_merge([$shiftId], $uids));
                $removed = $delStmt->rowCount();
                if ($removed > 0) {
                    $pdo->prepare("UPDATE shifts SET approved_qty = CASE WHEN approved_qty >= :rem THEN approved_qty - :rem2 ELSE 0 END WHERE id = :sid")
                        ->execute([':rem' => $removed, ':rem2' => $removed, ':sid' => $shiftId]);
                }
                $message = "Đã hoàn tác phân công {$removed} CTV khỏi ca #{$shiftId}.";
            }
        } elseif ($tool === 'verify_lecturer_acceptance' && !empty($after['assignment_id'])) {
            $aid = (int)$after['assignment_id'];
            $pdo->prepare("UPDATE shift_assignments SET lecturer_verified = :lv, lecturer_name = :ln, contract_code = :cc, accounting_status = :ac, school_status = :ss WHERE id = :id")
                ->execute([
                    ':lv' => (int)($before['lecturer_verified'] ?? 0),
                    ':ln' => $before['lecturer_name'] ?? null,
                    ':cc' => $before['contract_code'] ?? null,
                    ':ac' => (string)($before['accounting_status'] ?? 'Pending'),
                    ':ss' => (string)($before['school_status'] ?? 'Pending'),
                    ':id' => $aid,
                ]);
            $message = "Đã khôi phục trạng thái trước nghiệm thu cho hồ sơ #{$aid}.";
        } elseif ($tool === 'submit_school_signing' && !empty($after['assignment_id'])) {
            $aid = (int)$after['assignment_id'];
            $pdo->prepare("UPDATE shift_assignments SET school_status = :ss, accounting_status = :ac WHERE id = :id")
                ->execute([
                    ':ss' => (string)($before['school_status'] ?? 'Pending'),
                    ':ac' => (string)($before['accounting_status'] ?? 'Approved'),
                    ':id' => $aid,
                ]);
            $message = "Đã hoàn tác trạng thái ký duyệt hợp đồng cho hồ sơ #{$aid}.";
        } elseif ($tool === 'approve_accounting_payout' && !empty($after['assignment_id'])) {
            $aid = (int)$after['assignment_id'];
            $pdo->prepare("UPDATE shift_assignments SET accounting_status = :ac, accounting_note = :an WHERE id = :id")
                ->execute([
                    ':ac' => (string)($before['accounting_status'] ?? 'Pending'),
                    ':an' => $before['accounting_note'] ?? null,
                    ':id' => $aid,
                ]);
            $message = "Đã hoàn tác trạng thái quyết toán cho hồ sơ #{$aid}.";
        } else {
            throw new RuntimeException("Tool '{$tool}' không hỗ trợ rollback tự động hoặc thiếu snapshot dữ liệu.");
        }

        $pdo->prepare("UPDATE ai_audit_logs SET rollback_status = 'rolled_back' WHERE id = :id")->execute([':id' => $auditId]);

        self::logAudit([
            'actor_id' => (int)($actorUser['id'] ?? 0),
            'actor_name' => (string)($actorUser['full_name'] ?? 'Admin'),
            'actor_role' => (string)($actorUser['role_name'] ?? 'ADMIN'),
            'source' => 'governance_rollback',
            'tool_name' => 'governance.rollback',
            'arguments' => ['target_audit_id' => $auditId, 'target_tool' => $tool],
            'policy_decision' => 'allowed',
            'risk_level' => 'medium',
            'result_summary' => $message,
        ]);

        return ['audit_id' => $auditId, 'message' => $message];
    }
}
