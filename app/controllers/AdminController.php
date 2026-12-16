<?php
/**
 * PolyMee - AdminController
 * Bảng điều khiển quản trị và duyệt nghiệm thu minh chứng
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../helpers/RolePermissionHelper.php';

class AdminController extends BaseController
{
    private EventModel $eventModel;
    private DriveSubmissionModel $driveModel;
    private ShiftModel $shiftModel;

    public function __construct()
    {
        parent::__construct();
        $this->eventModel = new EventModel();
        $this->driveModel = new DriveSubmissionModel();
        $this->shiftModel = new ShiftModel();
    }

    /**
     * Bảng điều khiển Dashboard Admin
     */
    public function dashboard(): void
    {
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canVerifyLecturer']) && empty($perms['canViewAuditLogs'])) {
            SessionHelper::setFlash('error', 'Bạn không có quyền truy cập trang quản trị.');
            $this->redirect(URL_ROOT . '/dashboard');
            return;
        }
        $stats = $this->eventModel->getDashboardStats();
        $events = $this->eventModel->getEventsWithDetails();
        $submissions = $this->driveModel->getSubmissionsWithDetails(10);

        $this->render('admin/dashboard', [
            'pageTitle' => 'Dashboard Quản Trị Hệ Thống PolyMee',
            'stats' => $stats,
            'events' => $events,
            'submissions' => $submissions
        ]);
    }

    /**
     * Duyệt bài nghiệm thu minh chứng Google Drive
     */
    public function reviewSubmission(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect(URL_ROOT . '/admin/dashboard');
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canVerifyLecturer']) && empty($perms['canViewAuditLogs'])) {
            $this->json(['success' => false, 'message' => 'Không có quyền duyệt minh chứng.'], 403);
            return;
        }

        $id = (int)($_POST['submission_id'] ?? 0);
        $status = $_POST['status'] ?? 'Accepted'; // 'Accepted' hoặc 'Rejected'

        if ($id > 0 && in_array($status, ['Accepted', 'Rejected'], true)) {
            $this->driveModel->updateStatus($id, $status);
            SessionHelper::setFlash('success', 'Đã cập nhật trạng thái nghiệm thu: ' . $status);
        }

        $this->redirect(URL_ROOT . '/admin/dashboard');
    }
}
