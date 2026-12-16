<?php
/**
 * PolyMee AI Tool Gateway
 * Cổng kiểm soát duy nhất để thực thi mọi AI Tool:
 * Policy Mode -> RBAC Check -> Approval Center (nếu cần) -> Execute -> Audit Log -> Event Bus.
 */

declare(strict_types=1);

require_once __DIR__ . '/AiToolRegistry.php';
require_once __DIR__ . '/AiPolicyEngine.php';
require_once __DIR__ . '/AiEventBus.php';

class AiToolGateway
{
    public static function invoke(
        string $toolName,
        array $args,
        array $actorUser,
        array $perms,
        string $source = 'copilot',
        ?string $taskId = null,
        bool $bypassApproval = false
    ): array {
        $start = microtime(true);
        $tools = AiToolRegistry::all();

        $actorId = (int)($actorUser['id'] ?? 0);
        $actorName = (string)($actorUser['full_name'] ?? 'Thành viên');
        $actorRole = (string)($perms['role'] ?? 'CTV');

        if (!isset($tools[$toolName])) {
            return [
                'status' => 'denied',
                'policy_decision' => 'unknown_tool',
                'reason' => "Tool '{$toolName}' không tồn tại trong Tool Registry.",
                'data' => null,
            ];
        }

        $tool = $tools[$toolName];
        $eval = AiPolicyEngine::evaluate($perms, $tool, $bypassApproval);
        $duration = (int)round((microtime(true) - $start) * 1000);

        if (in_array($eval['decision'], ['kill_switch', 'denied_rbac'], true)) {
            $auditId = AiPolicyEngine::logAudit([
                'task_id' => $taskId,
                'actor_id' => $actorId,
                'actor_name' => $actorName,
                'actor_role' => $actorRole,
                'source' => $source,
                'tool_name' => $toolName,
                'arguments' => $args,
                'policy_decision' => $eval['decision'],
                'risk_level' => $tool['risk_level'],
                'result_summary' => $eval['reason'],
                'duration_ms' => $duration,
            ]);

            if ($eval['decision'] === 'denied_rbac') {
                AiEventBus::emit('ai.policy_blocked', 'tool_gateway', [
                    'tool_name' => $toolName,
                    'actor_name' => $actorName,
                    'actor_role' => $actorRole,
                    'reason' => $eval['reason'],
                ]);
            }

            return [
                'status' => 'denied',
                'policy_decision' => $eval['decision'],
                'reason' => $eval['reason'],
                'audit_id' => $auditId,
                'data' => null,
            ];
        }

        if ($eval['decision'] === 'require_approval') {
            $apr = AiPolicyEngine::createApproval([
                'task_id' => $taskId,
                'tool_name' => $toolName,
                'arguments' => $args,
                'actor_id' => $actorId,
                'actor_name' => $actorName,
                'actor_role' => $actorRole,
                'reason' => $eval['reason'],
                'risk_level' => $tool['risk_level'],
                'before' => ['status' => 'not_executed'],
                'after' => $args,
            ]);

            AiEventBus::emit('ai.approval_pending', 'tool_gateway', [
                'approval_id' => $apr['id'],
                'tool_name' => $toolName,
                'actor_name' => $actorName,
            ]);

            $auditId = AiPolicyEngine::logAudit([
                'task_id' => $taskId,
                'actor_id' => $actorId,
                'actor_name' => $actorName,
                'actor_role' => $actorRole,
                'source' => $source,
                'tool_name' => $toolName,
                'arguments' => $args,
                'policy_decision' => 'require_approval',
                'risk_level' => $tool['risk_level'],
                'result_summary' => "Chờ phê duyệt tại Approval Center ({$apr['id']})",
                'duration_ms' => $duration,
            ]);

            return [
                'status' => 'awaiting_approval',
                'policy_decision' => 'require_approval',
                'reason' => $eval['reason'],
                'approval' => $apr,
                'audit_id' => $auditId,
                'data' => null,
            ];
        }

        try {
            $data = ($tool['execute'])($args, $actorUser, $perms);
        } catch (\Throwable $e) {
            $duration = (int)round((microtime(true) - $start) * 1000);
            $auditId = AiPolicyEngine::logAudit([
                'task_id' => $taskId,
                'actor_id' => $actorId,
                'actor_name' => $actorName,
                'actor_role' => $actorRole,
                'source' => $source,
                'tool_name' => $toolName,
                'arguments' => $args,
                'policy_decision' => 'execution_error',
                'risk_level' => $tool['risk_level'],
                'result_summary' => $e->getMessage(),
                'duration_ms' => $duration,
            ]);
            return [
                'status' => 'error',
                'policy_decision' => 'execution_error',
                'reason' => $e->getMessage(),
                'audit_id' => $auditId,
                'duration_ms' => $duration,
                'data' => null,
            ];
        }
        $duration = (int)round((microtime(true) - $start) * 1000);

        $beforeSnapshot = (is_array($data) && isset($data['before'])) ? $data['before'] : ['status' => 'prior_state'];
        $afterSnapshot = is_array($data) && isset($data['after']) ? $data['after'] : null;
        $rollbackStatus = (!empty($tool['reversible']) && $afterSnapshot !== null) ? 'available' : 'none';

        $auditId = AiPolicyEngine::logAudit([
            'task_id' => $taskId,
            'actor_id' => $actorId,
            'actor_name' => $actorName,
            'actor_role' => $actorRole,
            'source' => $source,
            'tool_name' => $toolName,
            'arguments' => $args,
            'policy_decision' => $bypassApproval ? 'approved_and_executed' : 'allowed',
            'risk_level' => $tool['risk_level'],
            'result_summary' => 'Thực thi thành công',
            'before' => $beforeSnapshot,
            'after' => $afterSnapshot,
            'rollback_status' => $rollbackStatus,
            'duration_ms' => $duration,
        ]);

        // Phát sự kiện chủ động lên EventBus khi có biến đổi nghiệp vụ
        if ($toolName === 'auto_book_event' && !empty($data['event_id'])) {
            AiEventBus::emit('event.created', 'tool_gateway', [
                'event_id' => (int)$data['event_id'],
                'title' => $data['title'] ?? '',
                'shift_count' => (int)($data['shift_count'] ?? 0),
            ]);
        } elseif ($toolName === 'verify_lecturer_acceptance' && !empty($data['assignment_id'])) {
            AiEventBus::emit('lecturer.verified', 'tool_gateway', [
                'assignment_id' => (int)$data['assignment_id'],
                'contract_code' => $data['contract_code'] ?? '',
            ]);
        } elseif ($toolName === 'submit_drive_proof' && !empty($data['assignment_id'])) {
            AiEventBus::emit('proof.submitted', 'tool_gateway', [
                'assignment_id' => (int)$data['assignment_id'],
                'shift_name' => $data['shift_name'] ?? '',
            ]);
        }

        return [
            'status' => 'executed',
            'policy_decision' => $bypassApproval ? 'approved_and_executed' : 'allowed',
            'reason' => $eval['reason'],
            'audit_id' => $auditId,
            'duration_ms' => $duration,
            'data' => $data,
        ];
    }
}
