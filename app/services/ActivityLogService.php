<?php
/**
 * PolyMee - ActivityLogService
 * Centralized Audit Trail writer shared across Controllers and Services
 */

declare(strict_types=1);

class ActivityLogService
{
    public static function log(array $user, string $action, string $targetType, int|string $targetId, string $details): void
    {
        try {
            $db = Database::getInstance()->getConnection();
            $nowSql = Database::nowExpr($db);
            $stmt = $db->prepare(
                "INSERT INTO activity_logs (user_id, user_name, user_role, action, target_type, target_id, details, ip_address, created_at)
                 VALUES (:user_id, :user_name, :user_role, :action, :target_type, :target_id, :details, :ip_address, {$nowSql})"
            );
            $stmt->execute([
                ':user_id' => $user['id'] ?? null,
                ':user_name' => $user['full_name'] ?? 'Hệ thống',
                ':user_role' => $user['role_name'] ?? 'Guest',
                ':action' => $action,
                ':target_type' => $targetType,
                ':target_id' => (string)$targetId,
                ':details' => $details,
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);
        } catch (\Throwable $e) {
            error_log('Failed to log activity: ' . $e->getMessage());
        }
    }
}
