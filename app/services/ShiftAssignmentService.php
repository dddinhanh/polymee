<?php
/**
 * PolyMee - ShiftAssignmentService
 * Bulk assignment & bulk email invitation business logic extracted from DashboardController
 */

declare(strict_types=1);

require_once __DIR__ . '/CollisionService.php';
require_once __DIR__ . '/ActivityLogService.php';
require_once __DIR__ . '/../helpers/RolePermissionHelper.php';
require_once __DIR__ . '/../models/ShiftModel.php';

class ShiftAssignmentService
{
    private PDO $db;
    private ShiftModel $shiftModel;
    private CollisionService $collisionService;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->getConnection();
        $this->shiftModel = new ShiftModel();
        $this->collisionService = new CollisionService();
    }

    public function bulkAssign(int $shiftId, array $userIds, array $actor): array
    {
        $shift = $this->shiftModel->findWithEvent($shiftId);
        if (!$shift) {
            return ['status' => 404, 'payload' => ['success' => false, 'message' => 'Không tìm thấy ca trực.']];
        }

        $stmtUser = $this->db->prepare("SELECT u.*, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id = r.id WHERE u.id = :uid LIMIT 1");
        $assigned = [];
        $skipped = [];

        foreach ($userIds as $uid) {
            $stmtUser->execute([':uid' => $uid]);
            $targetUser = $stmtUser->fetch(PDO::FETCH_ASSOC);
            if (!$targetUser) {
                $skipped[] = ['user_id' => $uid, 'reason' => 'Không tìm thấy CTV'];
                continue;
            }

            $profileGate = RolePermissionHelper::evaluateProfileCompleteness($targetUser);
            if (!empty($profileGate['gateBlocksShift'])) {
                $skipped[] = ['user_id' => $uid, 'full_name' => $targetUser['full_name'], 'reason' => 'Thiếu hồ sơ CCCD/STK'];
                continue;
            }

            $conflict = $this->collisionService->checkStudentShiftConflict($uid, (string)$shift['start_time'], (string)$shift['end_time'], $shiftId);
            if (!empty($conflict['has_conflict'])) {
                $skipped[] = ['user_id' => $uid, 'full_name' => $targetUser['full_name'], 'reason' => 'Trùng lịch ca khác'];
                continue;
            }

            $res = $this->shiftModel->registerUserForShift($shiftId, $uid);
            if (!empty($res['success'])) {
                $assigned[] = ['user_id' => $uid, 'full_name' => $targetUser['full_name'], 'student_code' => $targetUser['student_code'] ?? ''];
            } else {
                $skipped[] = ['user_id' => $uid, 'full_name' => $targetUser['full_name'], 'reason' => $res['message'] ?? 'Không thể gán'];
            }
        }

        if (!empty($assigned)) {
            $names = implode(', ', array_column($assigned, 'full_name'));
            ActivityLogService::log($actor, 'BULK_ASSIGN_CTV', 'SHIFT', $shiftId, "Gán nhanh " . count($assigned) . " CTV ({$names}) vào ca [{$shift['name']}].");
        }

        $assignedCount = count($assigned);
        $skippedCount = count($skipped);
        return [
            'status' => $assignedCount > 0 ? 200 : 400,
            'payload' => [
                'success' => $assignedCount > 0,
                'message' => $assignedCount > 0
                    ? "Đã gán nhanh {$assignedCount} CTV vào ca [{$shift['name']}]" . ($skippedCount > 0 ? " (bỏ qua {$skippedCount} CTV)." : '!')
                    : 'Không gán được CTV nào vào ca (đã gán trước đó hoặc bị trùng lịch/thiếu hồ sơ).',
                'assigned_count' => $assignedCount,
                'skipped_count' => $skippedCount,
                'assigned' => $assigned,
                'skipped' => $skipped
            ]
        ];
    }

    public function bulkInvite(int $shiftId, array $userIds, array $actor): array
    {
        $shift = $this->shiftModel->findWithEvent($shiftId);
        if (!$shift) {
            return ['status' => 404, 'payload' => ['success' => false, 'message' => 'Không tìm thấy ca trực.']];
        }

        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        $stmtUsers = $this->db->prepare("SELECT id, full_name, student_code, email FROM users WHERE id IN ({$placeholders}) AND is_active = 1");
        $stmtUsers->execute($userIds);
        $users = $stmtUsers->fetchAll(PDO::FETCH_ASSOC) ?: [];

        if (empty($users)) {
            return ['status' => 404, 'payload' => ['success' => false, 'message' => 'Không tìm thấy danh sách CTV hợp lệ để gửi thư mời.']];
        }

        $invited = [];
        $summaryLabels = [];
        foreach ($users as $u) {
            $email = trim((string)($u['email'] ?? '')) ?: (($u['student_code'] ?? ('ctv' . $u['id'])) . '@fpt.edu.vn');
            $invited[] = [
                'user_id' => (int)$u['id'],
                'full_name' => (string)$u['full_name'],
                'student_code' => (string)($u['student_code'] ?? ''),
                'email' => $email
            ];
            $summaryLabels[] = "{$u['full_name']} ({$email})";
        }

        $senderName = $actor['full_name'] ?? 'Giảng viên phụ trách';
        $shiftTimeFmt = !empty($shift['start_time']) ? date('H:i d/m/Y', strtotime((string)$shift['start_time'])) : '';
        $eventTitle = (string)($shift['event_title'] ?? 'Sự kiện');
        ActivityLogService::log(
            $actor,
            'INVITE_CTV_SHIFT',
            'SHIFT',
            $shiftId,
            "Giảng viên {$senderName} đã gửi email mời nhận ca [{$shift['name']}] ({$shiftTimeFmt}) - Sự kiện [{$eventTitle}] tới " . count($invited) . ' CTV: ' . implode(', ', $summaryLabels)
        );

        return [
            'status' => 200,
            'payload' => [
                'success' => true,
                'message' => "Đã gửi email mời nhận ca [{$shift['name']}] tới " . count($invited) . ' CTV phù hợp thành công!',
                'invited_count' => count($invited),
                'invited' => $invited
            ]
        ];
    }
}
