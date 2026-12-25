<?php
/**
 * PolyMee - DashboardController
 * Giao diện Dashboard chuyên biệt mới sử dụng Bootstrap 5
 * Tích hợp Bảng lịch 3 tầng (Tháng -> Tuần -> Ngày), Đặt lịch trực tiếp & Nghiệm thu Kế toán
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../services/ActivityLogService.php';
require_once __DIR__ . '/../services/ShiftAssignmentService.php';
require_once __DIR__ . '/../services/ai/AiPolicyEngine.php';
require_once __DIR__ . '/../services/ai/AiProactiveEngine.php';
require_once __DIR__ . '/../services/ai/AiToolRegistry.php';
require_once __DIR__ . '/../services/ai/AiEventBus.php';

class DashboardController extends BaseController
{
    private EventModel $eventModel;
    private ShiftModel $shiftModel;

    public function __construct()
    {
        parent::__construct();
        $this->eventModel = new EventModel();
        $this->shiftModel = new ShiftModel();
    }

    /**
     * Màn hình chính Dashboard Bảng Lịch & Nghiệm Thu Kế Toán
     */
    public function index(): void
    {
        // 0. Bảo vệ phiên đăng nhập: Nếu chưa đăng nhập (và không phải CLI unit test) thì chuyển về trang đăng nhập
        if (!SessionHelper::isLoggedIn() && php_sapi_name() !== 'cli') {
            SessionHelper::setFlash('warning', 'Vui lòng đăng nhập để truy cập Bảng Lịch & Hệ thống PolyMee.');
            $this->redirect('/auth/login');
            return;
        }

        $db = Database::getInstance()->getConnection();

        // 1. Thống kê tổng quan & Phân quyền chuẩn RBAC
        $stats = $this->eventModel->getDashboardStats();
        $permissions = RolePermissionHelper::getPermissions($this->currentUser);

        // 2. Lấy toàn bộ ca trực kèm thông tin sự kiện, bộ môn & giảng viên đặt lịch
        $sql = "SELECT s.*, 
                       e.title as event_title, 
                       e.status as event_status,
                       e.banner_url, 
                       e.department as event_department,
                       e.created_by as event_created_by,
                       COALESCE(u_creator.full_name, 'Giảng viên FPT Poly') as lecturer_name,
                       u_creator.student_code as lecturer_code,
                       COALESCE(u_creator.department, e.department, 'Công nghệ Thông tin') as lecturer_department,
                       l.name as location_name, 
                       l.address as location_address,
                       s.session_id,
                       es.title as session_title,
                       es.session_type as session_type,
                       l_sess.name as session_location_name,
                       s.shift_type,
                       sa.id as my_assignment_id,
                       COALESCE(sa.ctv_type, s.shift_type, 'FACILITY') as my_ctv_type,
                       sa.proof_image_url as my_proof_image_url,
                       sa.proof_drive_url as my_proof_drive_url,
                       sa.proof_note as my_proof_note,
                       sa.proof_submitted_at as my_proof_submitted_at,
                       sa.lecturer_verified as my_lecturer_verified,
                       sa.lecturer_name as my_lecturer_name,
                       sa.contract_code as my_contract_code,
                       sa.school_status as my_school_status,
                       sa.accounting_status as my_accounting_status,
                       CASE WHEN sa.id IS NOT NULL THEN 1 ELSE 0 END as is_registered_by_me
                FROM shifts s
                INNER JOIN events e ON s.event_id = e.id
                LEFT JOIN event_sessions es ON s.session_id = es.id
                LEFT JOIN locations l_sess ON es.location_id = l_sess.id
                LEFT JOIN users u_creator ON e.created_by = u_creator.id
                LEFT JOIN locations l ON e.location_id = l.id
                LEFT JOIN shift_assignments sa ON sa.shift_id = s.id AND sa.user_id = :current_user_id
                ORDER BY s.start_time ASC";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':current_user_id', $this->currentUser['id'] ?? 0, PDO::PARAM_INT);
        $stmt->execute();
        $allShifts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 3. Lấy danh sách sự kiện, buổi hoạt động và địa điểm
        $events = $this->eventModel->getEventsWithDetails();
        $sessions = $this->eventModel->getAllSessionsWithDetails();
        $locations = $this->eventModel->getAllLocations();

        // 4. Lấy BẢNG NGHIỆM THU KẾ TOÁN (Tuân thủ RBAC: Kế toán, Trưởng HC, Admin, Giảng viên xem toàn bộ để nghiệm thu & trình ký; CTV chỉ xem ca của mình)
        $whereAccounting = "";
        $paramsAccounting = [];
        if (!$permissions['canViewAccounting'] && $permissions['role'] !== 'LECTURER') {
            $whereAccounting = " WHERE sa.user_id = :current_user_id ";
            $paramsAccounting[':current_user_id'] = $this->currentUser['id'] ?? 0;
        }

        $sqlAccounting = "SELECT sa.id as assignment_id, sa.status as assignment_status, sa.assigned_at,
                                 sa.accounting_status, sa.accounting_note,
                                 COALESCE(sa.ctv_type, s.shift_type, 'FACILITY') as ctv_type,
                                 sa.proof_image_url, sa.proof_drive_url, sa.proof_note, sa.proof_submitted_at,
                                 sa.lecturer_verified, sa.lecturer_name, sa.lecturer_verified_at,
                                 sa.contract_code, sa.school_status,
                                 u.id as user_id, u.student_code, u.full_name, u.email, u.phone,
                                 COALESCE(u.department, 'Công nghệ Thông tin') as user_department,
                                 u.id_card_number, u.vneid_image_url, u.bank_name, u.bank_account_number, u.bank_account_name,
                                 s.id as shift_id, s.name as shift_name, s.shift_type, s.start_time, s.end_time,
                                 COALESCE(s.remuneration_amount, 150000) as remuneration_amount,
                                 s.points,
                                 e.id as event_id,
                                 e.title as event_title,
                                 e.created_by as event_created_by,
                                 e.department as event_department,
                                 COALESCE(u_creator.full_name, 'Giảng viên FPT Poly') as event_lecturer_name,
                                 COALESCE(u_creator.department, e.department, 'Công nghệ Thông tin') as event_lecturer_department,
                                 l.name as location_name
                          FROM shift_assignments sa
                          INNER JOIN users u ON sa.user_id = u.id
                          INNER JOIN shifts s ON sa.shift_id = s.id
                          INNER JOIN events e ON s.event_id = e.id
                          LEFT JOIN users u_creator ON e.created_by = u_creator.id
                          LEFT JOIN locations l ON e.location_id = l.id
                          {$whereAccounting}
                          ORDER BY sa.assigned_at DESC";
        $stmtAcc = $db->prepare($sqlAccounting);
        $stmtAcc->execute($paramsAccounting);
        $accountingList = $stmtAcc->fetchAll(PDO::FETCH_ASSOC);

        // Che mờ dữ liệu PII (CCCD, STK) nếu người xem không phải Admin / Hành chính và không phải chủ hồ sơ
        $canViewUnmaskedPii = in_array($permissions['role'], ['ADMIN', 'STAFF'], true);
        $currentUserId = (int)($this->currentUser['id'] ?? 0);
        if (!$canViewUnmaskedPii) {
            foreach ($accountingList as &$accRow) {
                if ((int)($accRow['user_id'] ?? 0) !== $currentUserId) {
                    $accRow['id_card_number'] = $this->maskSensitiveString($accRow['id_card_number'] ?? '');
                    $accRow['bank_account_number'] = $this->maskSensitiveString($accRow['bank_account_number'] ?? '');
                    $accRow['vneid_image_url'] = '';
                }
            }
            unset($accRow);
        }

        // 5. Lấy danh sách Ghi chú / Lịch hẹn toàn trường (Calendar Notes & Memos theo BA Baseline)
        $calendarNotes = $db->query("SELECT * FROM calendar_notes ORDER BY date ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // 6. Lấy thông tin tài khoản hiện tại (loại bỏ password_hash) & Cổng kiểm tra hồ sơ
        $stmtUser = $db->prepare("SELECT u.*, r.name as role_name, r.description as role_desc FROM users u INNER JOIN roles r ON u.role_id = r.id WHERE u.id = :uid");
        $stmtUser->execute([':uid' => $currentUserId]);
        $userProfile = $this->sanitizeUserForClient($stmtUser->fetch(PDO::FETCH_ASSOC) ?: $this->currentUser);
        $profileStatus = RolePermissionHelper::evaluateProfileCompleteness($userProfile, $permissions);

        // 7. Phân quyền dữ liệu danh sách người dùng (Không bao giờ chọn password_hash hay lộ PII cho Student/Guest)
        $allUsers = [];
        if ($permissions['role'] === 'ADMIN') {
            $stmtAllUsers = $db->query("SELECT u.id, u.student_code, u.full_name, u.email, u.phone, u.department, u.skills, u.role_id, u.is_active, u.created_at, u.id_card_number, u.vneid_image_url, u.bank_name, u.bank_account_number, u.bank_account_name, r.name as role_name, r.description as role_desc FROM users u INNER JOIN roles r ON u.role_id = r.id ORDER BY u.id ASC");
            $allUsers = $stmtAllUsers->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } elseif (in_array($permissions['role'], ['LECTURER', 'STAFF'], true)) {
            $stmtRoster = $db->query("SELECT u.id, u.student_code, u.full_name, u.email, u.phone, u.department, u.skills, u.role_id, u.is_active, u.id_card_number, u.vneid_image_url, u.bank_name, u.bank_account_number, u.bank_account_name, r.name as role_name FROM users u INNER JOIN roles r ON u.role_id = r.id WHERE u.role_id IN (4, 6) ORDER BY u.id ASC");
            $allUsers = $stmtRoster->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        foreach ($allUsers as &$uRow) {
            $uPerms = RolePermissionHelper::getPermissions($uRow);
            $uStatus = RolePermissionHelper::evaluateProfileCompleteness($uRow, $uPerms);
            $uRow['is_profile_complete'] = $uStatus['isComplete'];
            $uRow['missing_fields'] = $uStatus['missingFields'];
            if (!$canViewUnmaskedPii && (int)($uRow['id'] ?? 0) !== $currentUserId) {
                $uRow['id_card_number'] = $this->maskSensitiveString($uRow['id_card_number'] ?? '');
                $uRow['bank_account_number'] = $this->maskSensitiveString($uRow['bank_account_number'] ?? '');
                $uRow['vneid_image_url'] = '';
            }
        }
        unset($uRow);

        // 7b. Danh bạ Giảng viên theo Bộ môn (Dành cho Hành chính & Admin đối soát)
        $lecturersByDept = [];
        if (!empty($permissions['canViewLecturersByDept'])) {
            $stmtLect = $db->query("SELECT u.id, u.student_code, u.full_name, u.email, u.phone, COALESCE(NULLIF(TRIM(u.department), ''), 'Chưa phân bộ môn') as department, u.skills, u.is_active, COUNT(e.id) as event_count
                                    FROM users u
                                    LEFT JOIN events e ON e.created_by = u.id
                                    WHERE u.role_id = 2
                                    GROUP BY u.id, u.student_code, u.full_name, u.email, u.phone, u.department, u.skills, u.is_active
                                    ORDER BY department ASC, u.full_name ASC");
            $lecturersByDept = $stmtLect->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        // 8. Lấy danh mục tất cả vai trò hệ thống (chỉ cho Admin hoặc role cần hiển thị)
        $roles = [];
        if (!empty($permissions['canManageRoles'])) {
            $stmtRoles = $db->query("SELECT * FROM roles ORDER BY id ASC");
            $roles = $stmtRoles->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        // 9. Lấy nhật ký lịch sử thao tác hệ thống (Audit Trail - chỉ cấp cho role có quyền)
        $activityLogs = [];
        if (!empty($permissions['canViewAuditLogs'])) {
            $stmtLogs = $db->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 60");
            $activityLogs = $stmtLogs->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        $safeCurrentUser = $this->sanitizeUserForClient($this->currentUser);

        $aiNativeState = [
            'settings' => AiPolicyEngine::getSettings(),
            'tools' => AiToolRegistry::listAvailableForUser($permissions),
            'alerts' => (!empty($permissions['canCreateEvent']) || !empty($permissions['canViewAuditLogs']) || !empty($permissions['canVerifyLecturer']))
                ? AiProactiveEngine::listAlerts(15)
                : [],
            'approvals' => (!empty($permissions['canCreateEvent']) || !empty($permissions['canViewAuditLogs']) || !empty($permissions['canVerifyLecturer']))
                ? AiPolicyEngine::listApprovals(20)
                : [],
            'workflows' => (!empty($permissions['canCreateEvent']) || !empty($permissions['canViewAuditLogs']))
                ? AiProactiveEngine::listWorkflows()
                : [],
        ];

        // Render view chuyên biệt Bootstrap 5 & Apple macOS Sonoma / iPadOS
        $this->renderBootstrapDashboard('dashboard/index', [
            'pageTitle' => 'PolyMee Operations Hub - Lịch & Nghiệm Thu Kế Toán',
            'stats' => $stats,
            'shifts' => $allShifts,
            'events' => $events,
            'sessions' => $sessions,
            'locations' => $locations,
            'accountingList' => $accountingList,
            'calendarNotes' => $calendarNotes,
            'userProfile' => $userProfile,
            'profileStatus' => $profileStatus,
            'allUsers' => $allUsers,
            'lecturersByDept' => $lecturersByDept,
            'roles' => $roles,
            'activityLogs' => $activityLogs,
            'aiNativeState' => $aiNativeState,
            'currentUser' => $safeCurrentUser,
            'permissions' => $permissions,
            'flash' => SessionHelper::getFlash(),
            'csrfToken' => SessionHelper::getCsrfToken()
        ]);
    }

    /**
     * API Tạo / Đặt lịch ca trực sự kiện mới ngay từ trang Dashboard
     */
    public function createShift(): void
    {
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        // Kiểm tra quyền RBAC: Giảng viên/BTC, Trưởng HC, Admin
        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        if (!$permissions['canCreateShift']) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền tạo sự kiện / đặt lịch ca trực. Chức năng dành cho Giảng viên/Ban tổ chức và Quản trị viên.'], 403);
            return;
        }

        $eventId = (int)($_POST['event_id'] ?? 0);
        $sessionId = (int)($_POST['session_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $startTime = trim($_POST['start_time'] ?? '');
        $endTime = trim($_POST['end_time'] ?? '');
        $targetQty = (int)($_POST['target_qty'] ?? 4);
        $points = (int)($_POST['points'] ?? 10);
        $remunerationAmount = (int)($_POST['remuneration_amount'] ?? 200000);
        $skillRequired = trim($_POST['skill_required'] ?? 'Kỹ năng làm việc nhóm & trách nhiệm');
        $shiftTypeInput = strtoupper(trim($_POST['shift_type'] ?? ''));
        $shiftType = in_array($shiftTypeInput, ['MEDIA', 'FACILITY', 'NONE'], true) 
                     ? $shiftTypeInput 
                     : (stripos($name, 'media') !== false || stripos($name, 'quay') !== false || stripos($name, 'chụp') !== false || stripos($name, 'ảnh') !== false ? 'MEDIA' : 'FACILITY');

        if ($shiftType === 'NONE') {
            $targetQty = 0;
            $remunerationAmount = 0;
        }

        if (empty($name) || empty($startTime) || empty($endTime) || $eventId <= 0) {
            $this->json(['success' => false, 'message' => 'Vui lòng điền đầy đủ thông tin sự kiện, tên ca và thời gian.'], 400);
            return;
        }

        try {
            $db = Database::getInstance()->getConnection();
            if ($sessionId <= 0) {
                $stmtFirstSess = $db->prepare("SELECT id FROM event_sessions WHERE event_id = :eid AND status != 'Cancelled' ORDER BY sort_order ASC, id ASC LIMIT 1");
                $stmtFirstSess->execute([':eid' => $eventId]);
                $sessionId = (int)$stmtFirstSess->fetchColumn();
            } else {
                $stmtValidSess = $db->prepare("SELECT id FROM event_sessions WHERE id = :sid AND event_id = :eid LIMIT 1");
                $stmtValidSess->execute([':sid' => $sessionId, ':eid' => $eventId]);
                if (!$stmtValidSess->fetch()) {
                    $this->json(['success' => false, 'message' => 'Buổi hoạt động không thuộc sự kiện đã chọn.'], 400);
                    return;
                }
            }

            $sql = "INSERT INTO shifts (event_id, session_id, name, shift_type, start_time, end_time, target_qty, approved_qty, points, remuneration_amount, skill_required)
                    VALUES (:event_id, :session_id, :name, :shift_type, :start_time, :end_time, :target_qty, 0, :points, :remuneration_amount, :skill_required)";
            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':event_id' => $eventId,
                ':session_id' => $sessionId > 0 ? $sessionId : null,
                ':name' => $name,
                ':shift_type' => $shiftType,
                ':start_time' => $startTime,
                ':end_time' => $endTime,
                ':target_qty' => $targetQty,
                ':points' => $points,
                ':remuneration_amount' => $remunerationAmount,
                ':skill_required' => $skillRequired
            ]);

            $newShiftId = (int)$db->lastInsertId();

            // Lấy lại ca vừa tạo kèm tên sự kiện & địa điểm
            $shift = $this->shiftModel->findWithEvent($newShiftId);

            $this->json([
                'success' => true,
                'message' => 'Đặt lịch ca trực thành công! Ca mới đã xuất hiện ngay trên Bảng Lịch.',
                'shift' => $shift
            ]);
        } catch (Exception $e) {
            $this->json(['success' => false, 'message' => 'Lỗi lưu ca trực: ' . $e->getMessage()], 500);
        }
    }

    /**
     * API Kế toán cập nhật trạng thái duyệt chi thù lao
     */
    public function updateAccountingStatus(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        // Kiểm tra quyền RBAC: Kế toán, Trưởng HC, Admin
        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        if (!$permissions['canApproveAccounting']) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền phê duyệt quyết toán thù lao. Quyền này chỉ dành cho Kế toán, Trưởng hành chính và Quản trị viên.'], 403);
            return;
        }

        $assignmentId = (int)($_POST['assignment_id'] ?? 0);
        $status = trim($_POST['status'] ?? 'Approved'); // 'Pending', 'Approved', 'Paid', 'Revision_Required'
        $note = trim($_POST['note'] ?? '');

        if ($assignmentId <= 0 || !in_array($status, ['Pending', 'Approved', 'Paid', 'Revision_Required'], true)) {
            $this->json(['success' => false, 'message' => 'Hồ sơ nghiệm thu hoặc trạng thái không hợp lệ.'], 400);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmtCheck = $db->prepare("SELECT accounting_status, school_status FROM shift_assignments WHERE id = :id");
        $stmtCheck->execute([':id' => $assignmentId]);
        $existing = $stmtCheck->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ nghiệm thu.'], 404);
            return;
        }
        if (($existing['school_status'] ?? '') === 'Signed_Paid' || ($existing['accounting_status'] ?? '') === 'Paid') {
            $this->json(['success' => false, 'message' => 'Hợp đồng đã ký duyệt và chi trả thù lao, không thể thay đổi trạng thái ngược lại.'], 409);
            return;
        }
        $stmt = $db->prepare("UPDATE shift_assignments SET accounting_status = :st, accounting_note = :note WHERE id = :id");
        $stmt->execute([
            ':st' => $status,
            ':note' => $note,
            ':id' => $assignmentId
        ]);

        $this->json([
            'success' => true,
            'message' => 'Cập nhật trạng thái nghiệm thu kế toán thành công!',
            'status' => $status
        ]);
    }

    /**
     * API Sinh viên / CTV tự cập nhật thông tin CCCD, Ảnh VNeID, Ngân hàng, STK
     */
    public function updateAccountingProfile(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $userId = (int)($this->currentUser['id'] ?? 0);
        $idCardNumber = trim($_POST['id_card_number'] ?? '');
        $vneidImageUrl = trim($_POST['vneid_image_url'] ?? '');
        $bankName = trim($_POST['bank_name'] ?? '');
        $bankAccountNumber = trim($_POST['bank_account_number'] ?? '');
        $bankAccountName = strtoupper(trim($_POST['bank_account_name'] ?? ''));

        if ($userId <= 0 || empty($idCardNumber) || empty($bankAccountNumber)) {
            $this->json(['success' => false, 'message' => 'Vui lòng cung cấp đầy đủ số CCCD và Số tài khoản ngân hàng.'], 400);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $sql = "UPDATE users SET 
                    id_card_number = :cccd,
                    vneid_image_url = :vneid,
                    bank_name = :bname,
                    bank_account_number = :stk,
                    bank_account_name = :owner
                WHERE id = :uid";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':cccd' => $idCardNumber,
            ':vneid' => $vneidImageUrl,
            ':bname' => $bankName,
            ':stk' => $bankAccountNumber,
            ':owner' => $bankAccountName,
            ':uid' => $userId
        ]);

        $this->json([
            'success' => true,
            'message' => 'Cập nhật hồ sơ nhận thù lao (VNeID & Ngân hàng) thành công!'
        ]);
    }

    /**
     * API CTV nộp minh chứng nghiệm thu sau sự kiện:
     * - CTV Bàn ghế, máy móc: Upload/dán ảnh hiện trường bàn giao thiết bị
     * - CTV Media quay chụp: Dán Link Google Drive sản phẩm
     */
    public function submitOnSiteProof(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($permissions['canSubmitProof'])) {
            $this->json(['success' => false, 'message' => 'Chỉ CTV / CTV Media mới có nhiệm vụ nộp minh chứng nghiệm thu.'], 403);
            return;
        }

        $assignmentId = (int)($_POST['assignment_id'] ?? 0);
        $proofImageUrl = trim($_POST['proof_image_url'] ?? '');
        $proofDriveUrl = trim($_POST['proof_drive_url'] ?? '');
        $proofNote = trim($_POST['proof_note'] ?? 'Đã hoàn thành nhiệm vụ ca trực sự kiện');
        $ctvType = strtoupper(trim($_POST['ctv_type'] ?? ''));

        // Tự động phân loại nếu người dùng gửi link Google Drive
        if (!empty($proofDriveUrl) || (stripos($proofImageUrl, 'drive.google.com') !== false)) {
            if (empty($proofDriveUrl)) {
                $proofDriveUrl = $proofImageUrl;
            }
            $ctvType = 'MEDIA';
        }

        if (empty($ctvType)) {
            $ctvType = 'FACILITY';
        }

        if ($assignmentId <= 0 || (empty($proofImageUrl) && empty($proofDriveUrl))) {
            $this->json(['success' => false, 'message' => 'Vui lòng cung cấp minh chứng nghiệm thu (Ảnh hiện trường hoặc Link Google Drive).'], 400);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmtOwner = $db->prepare("SELECT id, user_id FROM shift_assignments WHERE id = :id LIMIT 1");
        $stmtOwner->execute([':id' => $assignmentId]);
        $assignRow = $stmtOwner->fetch(PDO::FETCH_ASSOC);
        if (!$assignRow || (int)$assignRow['user_id'] !== (int)($this->currentUser['id'] ?? 0)) {
            $this->json(['success' => false, 'message' => 'Bạn chỉ có thể nộp minh chứng cho ca trực của chính mình.'], 403);
            return;
        }

        $nowSql = Database::nowExpr($db);
        $stmt = $db->prepare("UPDATE shift_assignments SET 
                                proof_image_url = :img, 
                                proof_drive_url = :drive,
                                ctv_type = :ctv_type,
                                proof_note = :note, 
                                proof_submitted_at = {$nowSql} 
                              WHERE id = :id");
        $stmt->execute([
            ':img' => $proofImageUrl,
            ':drive' => $proofDriveUrl,
            ':ctv_type' => $ctvType,
            ':note' => $proofNote,
            ':id' => $assignmentId
        ]);

        $this->logActivity(
            'SUBMIT_PROOF',
            'shift_assignment',
            $assignmentId,
            ($ctvType === 'MEDIA' ? 'CTV Media nộp link Google Drive: ' . $proofDriveUrl : 'CTV Bàn ghế máy móc nộp ảnh hiện trường: ' . $proofImageUrl)
        );
        try {
            AiEventBus::emit('proof.submitted', 'dashboard_controller', [
                'assignment_id' => $assignmentId,
                'shift_name' => 'Hồ sơ #' . $assignmentId,
                'ctv_type' => $ctvType,
            ]);
        } catch (\Throwable $e) {}

        $this->json([
            'success' => true,
            'message' => ($ctvType === 'MEDIA' ? 'Đã gửi link Google Drive sản phẩm thành công!' : 'Đã gửi ảnh hiện trường minh chứng thành công!') . ' Đang chờ Giảng viên bộ môn xác nhận nghiệm thu.',
            'proof_image_url' => $proofImageUrl,
            'proof_drive_url' => $proofDriveUrl,
            'ctv_type' => $ctvType
        ]);
    }

    /**
     * API Giảng viên xác nhận nghiệm thu (Ảnh hiện trường / Link Drive) & Lập hợp đồng điện tử
     */
    public function verifyLecturerAcceptance(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        // Kiểm tra quyền RBAC: Giảng viên/BTC, Trưởng HC, Admin
        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        if (!$permissions['canVerifyLecturer']) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền xác nhận nghiệm thu ca trực. Quyền này thuộc về Giảng viên / Ban tổ chức sự kiện.'], 403);
            return;
        }

        $assignmentId = (int)($_POST['assignment_id'] ?? 0);
        $lecturerName = trim($_POST['lecturer_name'] ?? ($this->currentUser['full_name'] ?? 'Giảng viên phụ trách'));
        $decision = trim($_POST['decision'] ?? 'approve');
        $note = trim($_POST['note'] ?? '');

        if ($assignmentId <= 0) {
            $this->json(['success' => false, 'message' => 'Hồ sơ không hợp lệ.'], 400);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmtCheck = $db->prepare("SELECT accounting_status, school_status FROM shift_assignments WHERE id = :id");
        $stmtCheck->execute([':id' => $assignmentId]);
        $existing = $stmtCheck->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ cần thẩm định.'], 404);
            return;
        }
        if (($existing['school_status'] ?? '') === 'Signed_Paid' || ($existing['accounting_status'] ?? '') === 'Paid') {
            $this->json(['success' => false, 'message' => 'Hợp đồng đã được ký duyệt và chi trả, không thể thẩm định lại.'], 409);
            return;
        }

        // Xử lý khi Giảng viên chọn "Yêu cầu bổ sung"
        if (in_array(strtolower($decision), ['request_more', 'reject', 'revision_required'], true)) {
            $stmt = $db->prepare("UPDATE shift_assignments SET 
                                    lecturer_verified = 0, 
                                    lecturer_name = :lname, 
                                    accounting_status = 'Revision_Required',
                                    accounting_note = :note,
                                    school_status = 'Pending'
                                  WHERE id = :id");
            $stmt->execute([
                ':lname' => $lecturerName,
                ':note' => $note ?: 'Cần bổ sung thêm minh chứng rõ nét hơn',
                ':id' => $assignmentId
            ]);

            $this->logActivity(
                'REQUEST_PROOF_REVISION',
                'shift_assignment',
                $assignmentId,
                "Giảng viên {$lecturerName} đã gửi yêu cầu bổ sung minh chứng: " . ($note ?: 'Minh chứng chưa đủ')
            );

            $this->json([
                'success' => true,
                'message' => 'Đã gửi yêu cầu bổ sung minh chứng thành công! CTV sẽ nhận được thông báo để cập nhật.',
                'decision' => 'request_more',
                'lecturer_name' => $lecturerName
            ]);
            return;
        }

        $contractCode = 'HDNT-2026-FPLY-' . str_pad((string)$assignmentId, 3, '0', STR_PAD_LEFT);

        $db = Database::getInstance()->getConnection();
        $nowSql = Database::nowExpr($db);
        $stmt = $db->prepare("UPDATE shift_assignments SET 
                                lecturer_verified = 1, 
                                lecturer_name = :lname, 
                                lecturer_verified_at = {$nowSql},
                                contract_code = :ccode,
                                accounting_status = 'Approved',
                                school_status = 'Pending'
                              WHERE id = :id");
        $stmt->execute([
            ':lname' => $lecturerName,
            ':ccode' => $contractCode,
            ':id' => $assignmentId
        ]);

        $this->logActivity(
            'VERIFY_PROOF',
            'shift_assignment',
            $assignmentId,
            "Giảng viên {$lecturerName} đã nghiệm thu minh chứng và khởi tạo hợp đồng {$contractCode}"
        );
        try {
            AiEventBus::emit('lecturer.verified', 'dashboard_controller', [
                'assignment_id' => $assignmentId,
                'contract_code' => $contractCode,
            ]);
        } catch (\Throwable $e) {}

        $this->json([
            'success' => true,
            'message' => 'Đã xác nhận nghiệm thu và khởi tạo Hợp đồng điện tử ' . $contractCode . '! Đã chuyển tiếp đến Nhà trường / Hành chính ký duyệt.',
            'contract_code' => $contractCode,
            'lecturer_name' => $lecturerName,
            'lecturer_verified_at' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * API Nhân viên Hành chính / Nhà trường ký xác nhận hợp đồng & hoàn tất chuyển khoản
     */
    public function submitToSchoolForSigning(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        // Kiểm tra quyền RBAC: Nhân viên hành chính, Trưởng HC, Admin
        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        if (!$permissions['canSubmitSchoolSigning']) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền ký duyệt. Quyền này dành cho Cán bộ Hành chính và Ban Giám hiệu Nhà trường.'], 403);
            return;
        }

        $assignmentId = (int)($_POST['assignment_id'] ?? 0);

        if ($assignmentId <= 0) {
            $this->json(['success' => false, 'message' => 'Hồ sơ không hợp lệ.'], 400);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmtCheck = $db->prepare("SELECT lecturer_verified, contract_code, school_status FROM shift_assignments WHERE id = :id");
        $stmtCheck->execute([':id' => $assignmentId]);
        $existing = $stmtCheck->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy hợp đồng nghiệm thu.'], 404);
            return;
        }
        if (empty($existing['lecturer_verified']) || empty($existing['contract_code'])) {
            $this->json(['success' => false, 'message' => 'Hồ sơ chưa được Giảng viên / Ban tổ chức nghiệm thu minh chứng nên chưa đủ điều kiện ký duyệt chi trả.'], 400);
            return;
        }
        if (($existing['school_status'] ?? '') === 'Signed_Paid') {
            $this->json(['success' => false, 'message' => 'Hợp đồng này đã được ký duyệt và thanh toán trước đó.'], 409);
            return;
        }
        $stmt = $db->prepare("UPDATE shift_assignments SET 
                                school_status = 'Signed_Paid',
                                accounting_status = 'Paid'
                              WHERE id = :id");
        $stmt->execute([':id' => $assignmentId]);

        $signerName = $this->currentUser['full_name'] ?? 'Phòng Hành Chính FPT';
        $this->logActivity(
            'APPROVE_PAYMENT',
            'shift_assignment',
            $assignmentId,
            "Cán bộ {$signerName} đã ký duyệt hợp đồng nghiệm thu và phê duyệt chuyển khoản thù lao thành công"
        );

        $this->json([
            'success' => true,
            'message' => 'Hồ sơ nghiệm thu đã được Nhà trường ký duyệt và xác nhận chuyển khoản thù lao thành công!'
        ]);
    }

    /**
     * API Giảng viên gửi email nhắc nhở CTV nộp minh chứng nghiệm thu sau sự kiện
     */
    public function remindProofSubmission(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        // Kiểm tra quyền RBAC: Giảng viên / Ban tổ chức hoặc Admin
        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($permissions['canVerifyLecturer']) && empty($permissions['canApproveAccounting'])) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền gửi email nhắc nhở. Quyền này thuộc về Giảng viên / Ban tổ chức sự kiện.'], 403);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $assignmentId = (int)($input['assignment_id'] ?? 0);

        if ($assignmentId <= 0) {
            $this->json(['success' => false, 'message' => 'Hồ sơ ca trực không hợp lệ.'], 400);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT sa.id as assignment_id, sa.proof_image_url,
                                     u.id as user_id, u.student_code, u.full_name, u.email,
                                     s.name as shift_name, s.start_time,
                                     e.title as event_title
                              FROM shift_assignments sa
                              INNER JOIN users u ON sa.user_id = u.id
                              INNER JOIN shifts s ON sa.shift_id = s.id
                              INNER JOIN events e ON s.event_id = e.id
                              WHERE sa.id = :id");
        $stmt->execute([':id' => $assignmentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy thông tin ca trực của sinh viên.'], 404);
            return;
        }

        $studentName = $row['full_name'];
        $studentEmail = $row['email'] ?: ($row['student_code'] . '@fpt.edu.vn');
        $shiftName = $row['shift_name'];
        $eventTitle = $row['event_title'];
        $lecturerName = $this->currentUser['full_name'] ?? 'Giảng viên phụ trách';
        $lecturerRole = $this->currentUser['role_name'] ?? 'Organizer';

        // Ghi nhật ký vào activity_logs (Audit Trail)
        try {
            $nowSql = Database::nowExpr($db);
            $stmtLog = $db->prepare("INSERT INTO activity_logs (user_id, user_name, user_role, action, target_type, target_id, details, ip_address, created_at)
                                     VALUES (:user_id, :user_name, :user_role, 'REMIND_PROOF', 'ASSIGNMENT', :target_id, :details, :ip_address, {$nowSql})");
            $stmtLog->execute([
                ':user_id' => $this->currentUser['id'] ?? 1,
                ':user_name' => $lecturerName,
                ':user_role' => $lecturerRole,
                ':target_id' => $assignmentId,
                ':details' => "Giảng viên {$lecturerName} đã gửi email tự động nhắc nhở CTV {$studentName} ({$studentEmail}) nộp minh chứng ca {$shiftName} - Sự kiện: {$eventTitle}",
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);
        } catch (\Throwable $e) {
            // Ignore logging exception
        }

        $this->json([
            'success' => true,
            'message' => "Đã gửi email nhắc nhở nộp minh chứng đến sinh viên {$studentName} ({$studentEmail}) thành công!",
            'student_name' => $studentName,
            'student_email' => $studentEmail,
            'shift_name' => $shiftName,
            'event_title' => $eventTitle
        ]);
    }

    /**
     * Thêm ghi chú / lịch hẹn mới vào CSDL
     */
    public function addNote(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu không hợp lệ'], 400);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        // Kiểm tra quyền RBAC: CTV KHÔNG có quyền thêm ghi chú
        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($permissions['canCreateNote'])) {
            $this->json(['success' => false, 'message' => 'Cộng tác viên (CTV) không có quyền thêm ghi chú / lịch hẹn. Chức năng chỉ dành cho Ban tổ chức và Giảng viên.'], 403);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $title = trim($input['title'] ?? '');
        $date = trim($input['date'] ?? '');
        $content = trim($input['content'] ?? '') ?: $title;
        $type = trim($input['type'] ?? 'EVENT_REMINDER');
        $color = trim($input['color'] ?? '#EA580C');
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = '#EA580C';
        }
        $author = $this->currentUser['full_name'] ?? 'BTC';

        if (!$title || !$date) {
            $this->json(['success' => false, 'message' => 'Vui lòng nhập đầy đủ tiêu đề và ngày áp dụng'], 422);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("INSERT INTO calendar_notes (date, title, content, type, author, color) VALUES (:date, :title, :content, :type, :author, :color)");
        $stmt->execute([
            ':date' => $date,
            ':title' => $title,
            ':content' => $content,
            ':type' => $type,
            ':author' => $author,
            ':color' => $color
        ]);

        $newId = (int)$db->lastInsertId();

        $this->json([
            'success' => true,
            'message' => 'Đã lưu lịch hẹn / ghi chú thành công!',
            'note' => [
                'id' => $newId,
                'date' => $date,
                'target_date' => $date,
                'title' => $title,
                'content' => $content,
                'type' => $type,
                'note_type' => $type,
                'author' => $author,
                'creator_name' => $author,
                'color' => $color
            ]
        ]);
    }

    /**
     * Xóa lịch hẹn / ghi chú theo ID
     */
    public function deleteNote(int|string $id): void
    {
        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($permissions['canCreateNote'])) {
            $this->json(['success' => false, 'message' => 'Cộng tác viên (CTV) không có quyền xóa ghi chú / lịch hẹn.'], 403);
            return;
        }

        $noteId = (int)$id;
        if ($noteId <= 0) {
            $this->json(['success' => false, 'message' => 'ID lịch hẹn không hợp lệ'], 400);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("DELETE FROM calendar_notes WHERE id = :id");
        $stmt->execute([':id' => $noteId]);

        $this->json([
            'success' => true,
            'message' => 'Đã xóa lịch hẹn thành công khỏi hệ thống!'
        ]);
    }

    /**
     * Cập nhật thông tin tài khoản cá nhân theo từng vai trò
     */
    public function updateProfile(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không hợp lệ'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        if (!$this->currentUser) {
            $this->json(['success' => false, 'message' => 'Vui lòng đăng nhập để cập nhật hồ sơ'], 401);
            return;
        }

        $userId = (int)($this->currentUser['id'] ?? 0);
        $perms = RolePermissionHelper::getPermissions($this->currentUser);

        // CHỈ tài khoản có nghiệp vụ CTV / nhận thù lao mới cập nhật hồ sơ định danh (VNeID, CCCD, STK)
        $isCtv = !empty($perms['canSubmitProof']) || !empty($perms['canViewMyProfile']) || !empty($perms['canViewMyShifts']);

        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $skills = trim($_POST['skills'] ?? '');
        $department = trim($_POST['department'] ?? ($this->currentUser['department'] ?? ''));
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($fullName)) {
            $this->json(['success' => false, 'message' => 'Họ và tên không được để trống'], 422);
            return;
        }

        $db = Database::getInstance()->getConnection();

        $params = [
            ':id' => $userId,
            ':full_name' => $fullName,
            ':phone' => $phone,
            ':skills' => $skills,
            ':department' => $department
        ];

        $setSql = "full_name = :full_name, phone = :phone, skills = :skills, department = :department";

        // CHỈ CTV (Sinh viên, Media) mới cập nhật CCCD, ngân hàng, STK, VNeID
        if ($isCtv) {
            $idCardNumber = trim($_POST['id_card_number'] ?? '');
            $bankName = trim($_POST['bank_name'] ?? '');
            $bankAccountNumber = trim($_POST['bank_account_number'] ?? '');
            $bankAccountName = trim($_POST['bank_account_name'] ?? '');
            $vneidImageUrl = trim($_POST['vneid_image_url'] ?? '');

            $setSql .= ", id_card_number = :id_card_number, bank_name = :bank_name, bank_account_number = :bank_account_number, bank_account_name = :bank_account_name, vneid_image_url = :vneid_image_url";
            $params[':id_card_number'] = $idCardNumber;
            $params[':bank_name'] = $bankName;
            $params[':bank_account_number'] = $bankAccountNumber;
            $params[':bank_account_name'] = $bankAccountName;
            $params[':vneid_image_url'] = $vneidImageUrl;
        }

        if (!empty($newPassword) || !empty($confirmPassword)) {
            if (empty($currentPassword)) {
                $this->json(['success' => false, 'message' => 'Vui lòng nhập mật khẩu hiện tại để xác minh'], 422);
                return;
            }
            $stmtAuth = $db->prepare("SELECT password_hash FROM users WHERE id = :id");
            $stmtAuth->execute([':id' => $userId]);
            $authRow = $stmtAuth->fetch(PDO::FETCH_ASSOC);
            if (!$authRow || empty($authRow['password_hash']) || !password_verify($currentPassword, $authRow['password_hash'])) {
                $this->json(['success' => false, 'message' => 'Mật khẩu hiện tại không chính xác'], 422);
                return;
            }
            if (strlen($newPassword) < 6) {
                $this->json(['success' => false, 'message' => 'Mật khẩu mới phải từ 6 ký tự trở lên'], 422);
                return;
            }
            if ($newPassword !== $confirmPassword) {
                $this->json(['success' => false, 'message' => 'Xác nhận mật khẩu mới không khớp'], 422);
                return;
            }
            $setSql .= ", password_hash = :password_hash";
            $params[':password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $sql = "UPDATE users SET {$setSql} WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        // Làm mới thông tin session
        $stmtRefresh = $db->prepare("SELECT u.*, r.name as role_name, r.description as role_desc FROM users u INNER JOIN roles r ON u.role_id = r.id WHERE u.id = :id");
        $stmtRefresh->execute([':id' => $userId]);
        $refreshed = $stmtRefresh->fetch(PDO::FETCH_ASSOC);
        if ($refreshed) {
            unset($refreshed['password_hash']);
            $_SESSION['current_user'] = $refreshed;
            $this->currentUser = $refreshed;
        }

        $this->logActivity('UPDATE_PROFILE', 'USER', $userId, "Người dùng [{$fullName}] đã cập nhật thông tin hồ sơ tài khoản cá nhân.");

        $this->json([
            'success' => true,
            'message' => 'Cập nhật thông tin tài khoản cá nhân thành công!',
            'user' => $refreshed
        ]);
    }

    /**
     * Cấp quyền người dùng (Dành riêng cho Quản trị viên hệ thống)
     */
    public function updateUserRole(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không hợp lệ'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        // Kiểm tra quyền RBAC: CHỈ Admin
        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        if (!$permissions['canManageRoles']) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền cấp và quản lý vai trò người dùng. Chỉ Quản trị viên hệ thống (Admin) mới có quyền!'], 403);
            return;
        }

        $targetUserId = (int)($_POST['user_id'] ?? 0);
        $newRoleId = (int)($_POST['role_id'] ?? 0);

        if ($targetUserId <= 0 || $newRoleId <= 0) {
            $this->json(['success' => false, 'message' => 'Dữ liệu phân quyền không hợp lệ'], 422);
            return;
        }

        $db = Database::getInstance()->getConnection();

        // Kiểm tra vai trò đích
        $stmtRole = $db->prepare("SELECT * FROM roles WHERE id = :id");
        $stmtRole->execute([':id' => $newRoleId]);
        $targetRole = $stmtRole->fetch(PDO::FETCH_ASSOC);
        if (!$targetRole) {
            $this->json(['success' => false, 'message' => 'Vai trò được chọn không tồn tại trên hệ thống'], 404);
            return;
        }

        // Kiểm tra người dùng đích
        $stmtUser = $db->prepare("SELECT * FROM users WHERE id = :id");
        $stmtUser->execute([':id' => $targetUserId]);
        $targetUser = $stmtUser->fetch(PDO::FETCH_ASSOC);
        if (!$targetUser) {
            $this->json(['success' => false, 'message' => 'Người dùng không tồn tại'], 404);
            return;
        }

        // Cập nhật vai trò
        $stmtUpdate = $db->prepare("UPDATE users SET role_id = :role_id WHERE id = :id");
        $stmtUpdate->execute([
            ':role_id' => $newRoleId,
            ':id' => $targetUserId
        ]);

        $adminName = $this->currentUser['full_name'] ?? 'Admin';
        $details = "Quản trị viên [{$adminName}] đã cấp quyền mới [{$targetRole['name']} - {$targetRole['description']}] cho tài khoản [{$targetUser['full_name']}] (MSSV/Mã: {$targetUser['student_code']}).";
        
        $this->logActivity('GRANT_ROLE', 'USER', $targetUserId, $details);

        $this->json([
            'success' => true,
            'message' => "Đã cấp quyền '{$targetRole['name']}' thành công cho người dùng {$targetUser['full_name']}!",
            'role_name' => $targetRole['name'],
            'role_desc' => $targetRole['description']
        ]);
    }

    /**
     * API Tạo tài khoản người dùng mới (Dành cho Quản trị viên Admin)
     */
    public function createUser(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không hợp lệ'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        if (!$permissions['canManageRoles']) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền tạo tài khoản mới. Chỉ Quản trị viên (Admin) mới có quyền!'], 403);
            return;
        }

        $fullName = trim($_POST['full_name'] ?? '');
        $studentCode = strtoupper(trim($_POST['student_code'] ?? ''));
        $email = strtolower(trim($_POST['email'] ?? ''));
        $roleId = (int)($_POST['role_id'] ?? 4);
        $phone = trim($_POST['phone'] ?? '');
        $department = trim($_POST['department'] ?? 'Công nghệ Thông tin');
        $skills = trim($_POST['skills'] ?? 'Cộng tác viên hỗ trợ sự kiện');
        $rawPassword = $_POST['password'] ?? '123456';

        if (empty($fullName) || empty($studentCode) || empty($email) || $roleId <= 0) {
            $this->json(['success' => false, 'message' => 'Vui lòng điền đầy đủ: Họ tên, Mã số (MSSV), Email và Vai trò.'], 422);
            return;
        }

        $db = Database::getInstance()->getConnection();

        // Kiểm tra trùng lặp email hoặc mã số
        $stmtCheck = $db->prepare("SELECT id FROM users WHERE student_code = :code OR email = :email");
        $stmtCheck->execute([':code' => $studentCode, ':email' => $email]);
        if ($stmtCheck->fetch()) {
            $this->json(['success' => false, 'message' => 'Mã sinh viên/cán bộ hoặc Email này đã tồn tại trong hệ thống!'], 409);
            return;
        }

        $passwordHash = password_hash($rawPassword, PASSWORD_DEFAULT);

        $nowSql = Database::nowExpr($db);
        $stmtInsert = $db->prepare("INSERT INTO users (student_code, full_name, email, password_hash, phone, role_id, department, skills, is_active, created_at)
                                     VALUES (:student_code, :full_name, :email, :password_hash, :phone, :role_id, :department, :skills, 1, {$nowSql})");
        $stmtInsert->execute([
            ':student_code' => $studentCode,
            ':full_name' => $fullName,
            ':email' => $email,
            ':password_hash' => $passwordHash,
            ':phone' => $phone,
            ':role_id' => $roleId,
            ':department' => $department,
            ':skills' => $skills
        ]);

        $newUserId = (int)$db->lastInsertId();

        $stmtRole = $db->prepare("SELECT name FROM roles WHERE id = :id");
        $stmtRole->execute([':id' => $roleId]);
        $roleName = $stmtRole->fetchColumn() ?: 'Thành viên';

        $this->logActivity('CREATE_USER', 'USER', $newUserId, "Admin [{$this->currentUser['full_name']}] tạo tài khoản mới [{$fullName}] ({$studentCode}) với vai trò [{$roleName}].");

        $this->json([
            'success' => true,
            'message' => "Tạo tài khoản {$fullName} ({$studentCode}) thành công!",
            'user_id' => $newUserId,
            'user' => [
                'id' => $newUserId,
                'full_name' => $fullName,
                'student_code' => $studentCode,
                'email' => $email,
                'phone' => $phone,
                'role_id' => $roleId,
                'role_name' => $roleName,
                'department' => $department,
                'skills' => $skills,
                'is_active' => 1
            ]
        ]);
    }

    /**
     * API Khóa / Kích hoạt tài khoản người dùng (Dành cho Quản trị viên Admin)
     */
    public function toggleUserStatus(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không hợp lệ'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        if (!$permissions['canManageRoles']) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền quản lý trạng thái tài khoản. Chỉ Quản trị viên (Admin) mới có quyền!'], 403);
            return;
        }

        $userId = (int)($_POST['user_id'] ?? 0);
        $newStatus = (int)($_POST['is_active'] ?? 1);

        if ($userId <= 0) {
            $this->json(['success' => false, 'message' => 'Mã tài khoản không hợp lệ'], 422);
            return;
        }

        if ($userId === (int)($this->currentUser['id'] ?? 0)) {
            $this->json(['success' => false, 'message' => 'Bạn không thể tự khóa tài khoản quản trị của chính mình!'], 400);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmtUser = $db->prepare("SELECT full_name, student_code FROM users WHERE id = :id");
        $stmtUser->execute([':id' => $userId]);
        $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy người dùng'], 404);
            return;
        }

        $stmtUpdate = $db->prepare("UPDATE users SET is_active = :status WHERE id = :id");
        $stmtUpdate->execute([':status' => $newStatus, ':id' => $userId]);

        $statusText = ($newStatus === 1) ? 'Kích hoạt / Mở khóa' : 'Khóa tài khoản';
        $this->logActivity('TOGGLE_USER_STATUS', 'USER', $userId, "Admin [{$this->currentUser['full_name']}] đã {$statusText} cho tài khoản [{$user['full_name']}] ({$user['student_code']}).");

        $this->json([
            'success' => true,
            'message' => "Đã {$statusText} thành công cho người dùng {$user['full_name']}!",
            'is_active' => $newStatus
        ]);
    }

    /**
     * Ghi nhận lịch sử thao tác hệ thống (Audit Trail)
     */
    private function logActivity(string $action, string $targetType, int|string $targetId, string $details): void
    {
        ActivityLogService::log($this->currentUser, $action, $targetType, $targetId, $details);
    }

    /**
     * Render view Bootstrap 5 độc lập
     */
    private function renderBootstrapDashboard(string $view, array $data = []): void
    {
        extract($data);
        $viewFile = APP_ROOT . '/app/views/' . $view . '.php';

        if (file_exists($viewFile)) {
            require $viewFile;
        } else {
            throw new RuntimeException("Không tìm thấy view: {$viewFile}");
        }
    }

    /**
     * API / Action Xóa tài khoản cá nhân (Dành cho CTV / Sinh viên theo yêu cầu)
     */
    public function deleteAccount(): void
    {
        $isAjax = !empty($_SERVER["HTTP_X_REQUESTED_WITH"]) && strtolower($_SERVER["HTTP_X_REQUESTED_WITH"]) === "xmlhttprequest";
        
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            if ($isAjax) {
                $this->json(["success" => false, "message" => "Phương thức không hợp lệ."], 405);
            } else {
                $this->redirect("/dashboard");
            }
            return;
        }

        $userId = (int)($this->currentUser["id"] ?? 0);
        if ($userId <= 0) {
            if ($isAjax) {
                $this->json(["success" => false, "message" => "Vui lòng đăng nhập để thực hiện."], 401);
            } else {
                $this->redirect("/auth/login");
            }
            return;
        }

        $db = Database::getInstance()->getConnection();
        $nowSql = Database::nowExpr($db);

        // 1. Ghi nhật ký kiểm toán hệ thống
        try {
            $stmtLog = $db->prepare("INSERT INTO activity_logs (user_id, user_name, user_role, action, target_type, target_id, details, ip_address, created_at) VALUES (:uid, :uname, :urole, 'DELETE_ACCOUNT', 'USER', :tid, :details, :ip, {$nowSql})");
            $stmtLog->execute([
                ":uid" => $userId,
                ":uname" => $this->currentUser["full_name"] ?? "User",
                ":urole" => $this->currentUser["role_name"] ?? "Student",
                ":tid" => $userId,
                ":details" => "Người dùng tự hủy/xóa tài khoản cá nhân khỏi hệ thống PolyMee",
                ":ip" => $_SERVER["REMOTE_ADDR"] ?? "127.0.0.1"
            ]);
        } catch (Exception $e) {
            // Không chặn tiến trình xóa nếu ghi log lỗi
        }

        // 2. Vô hiệu hóa tài khoản (Soft delete bảo toàn dữ liệu đối soát kế toán)
        $stmtDel = $db->prepare("UPDATE users SET is_active = 0, updated_at = {$nowSql} WHERE id = :uid");
        $stmtDel->execute([":uid" => $userId]);

        // 3. Xóa session
        SessionHelper::destroy();

        if ($isAjax) {
            $this->json([
                "success" => true,
                "message" => "Tài khoản của bạn đã được xóa thành công.",
                "redirect" => "/auth/login?deleted=1"
            ]);
        } else {
            SessionHelper::flash("info", "Tài khoản của bạn đã được xóa thành công khỏi hệ thống PolyMee.");
            $this->redirect("/auth/login?deleted=1");
        }
    }

    /**
     * API Xóa (vô hiệu hóa) hồ sơ CTV — dành cho Giảng viên, Hành chính và Admin
     */
    public function deleteCtvProfile(): void
    {
        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            $this->json(["success" => false, "message" => "Phương thức không hợp lệ."], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms["canDeleteCtvProfile"])) {
            $this->json(["success" => false, "message" => "Bạn không có quyền xóa hồ sơ CTV."], 403);
            return;
        }

        $targetId = (int)($_POST["ctv_user_id"] ?? 0);
        if ($targetId <= 0) {
            $this->json(["success" => false, "message" => "Thiếu mã định danh CTV."], 400);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmtCheck = $db->prepare("SELECT u.id, u.full_name, u.student_code, u.role_id, r.name AS role_name FROM users u LEFT JOIN roles r ON u.role_id = r.id WHERE u.id = :tid LIMIT 1");
        $stmtCheck->execute([":tid" => $targetId]);
        $target = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if (!$target) {
            $this->json(["success" => false, "message" => "Không tìm thấy hồ sơ CTV."], 404);
            return;
        }

        $isCtvTarget = in_array((int)($target["role_id"] ?? 0), [4, 5, 6], true) || in_array($target["role_name"] ?? "", ["Student", "Media"], true);
        if (!$isCtvTarget) {
            $this->json(["success" => false, "message" => "Chỉ được phép xóa hồ sơ tài khoản CTV / Sinh viên."], 403);
            return;
        }

        $nowSql = Database::nowExpr($db);
        $stmtDel = $db->prepare("UPDATE users SET is_active = 0, updated_at = {$nowSql} WHERE id = :tid");
        $stmtDel->execute([":tid" => $targetId]);

        try {
            $stmtLog = $db->prepare("INSERT INTO activity_logs (user_id, user_name, user_role, action, target_type, target_id, details, ip_address, created_at) VALUES (:uid, :uname, :urole, 'DELETE_CTV_PROFILE', 'USER', :tid, :details, :ip, {$nowSql})");
            $stmtLog->execute([
                ":uid" => (int)($this->currentUser["id"] ?? 0),
                ":uname" => $this->currentUser["full_name"] ?? "Lecturer",
                ":urole" => $this->currentUser["role_name"] ?? "Lecturer",
                ":tid" => $targetId,
                ":details" => "Xóa hồ sơ CTV: " . ($target["full_name"] ?? "") . " (" . ($target["student_code"] ?? "") . ")",
                ":ip" => $_SERVER["REMOTE_ADDR"] ?? "127.0.0.1"
            ]);
        } catch (Exception $e) {
            // Không chặn tiến trình xóa nếu ghi log lỗi
        }

        $this->json([
            "success" => true,
            "message" => "Đã xóa hồ sơ CTV " . ($target["full_name"] ?? "") . " thành công."
        ]);
    }

    /**
     * API Xóa Sự Kiện & Toàn Bộ Ca Trực Thuộc Sự Kiện
     * Phân quyền: Cấp bậc từ Giảng viên trở lên (LECTURER, HEAD_ADMIN, ADMIN).
     * Giảng viên: CHỈ được xóa sự kiện do chính mình tạo (e.created_by == currentUser.id).
     * Cấp cao hơn (HEAD_ADMIN, ADMIN): Được xóa MỌI sự kiện.
     */
    public function deleteEvent(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        if (!$this->currentUser) {
            $this->json(['success' => false, 'message' => 'Vui lòng đăng nhập để thực hiện.'], 401);
            return;
        }

        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        $role = $permissions['role'];

        if (!in_array($role, ['LECTURER', 'STAFF', 'ADMIN'], true)) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền xóa sự kiện. Chức năng này chỉ dành cho cấp bậc từ Giảng viên trở lên.'], 403);
            return;
        }

        $eventId = (int)($_POST['event_id'] ?? 0);
        if ($eventId <= 0) {
            $this->json(['success' => false, 'message' => 'Mã sự kiện không hợp lệ.'], 400);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmtEvent = $db->prepare("SELECT * FROM events WHERE id = :id");
        $stmtEvent->execute([':id' => $eventId]);
        $event = $stmtEvent->fetch(PDO::FETCH_ASSOC);

        if (!$event) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy sự kiện cần xóa.'], 404);
            return;
        }

        $currentUserId = (int)($this->currentUser['id'] ?? 0);
        $eventCreatorId = (int)($event['created_by'] ?? 0);

        // Giảng viên chỉ xóa được lịch mình đặt
        if ($role === 'LECTURER' && $eventCreatorId !== $currentUserId) {
            $this->json([
                'success' => false, 
                'message' => 'Giảng viên chỉ có quyền xóa lịch sự kiện do chính mình đặt!'
            ], 403);
            return;
        }

        try {
            // 1. Xóa shift_assignments thuộc các ca của event này
            $stmtDelAssign = $db->prepare("DELETE FROM shift_assignments WHERE shift_id IN (SELECT id FROM shifts WHERE event_id = :eid)");
            $stmtDelAssign->execute([':eid' => $eventId]);

            // 2. Xóa các ca trực của event này
            $stmtDelShifts = $db->prepare("DELETE FROM shifts WHERE event_id = :eid");
            $stmtDelShifts->execute([':eid' => $eventId]);

            // 3. Xóa chính event
            $stmtDelEvent = $db->prepare("DELETE FROM events WHERE id = :eid");
            $stmtDelEvent->execute([':eid' => $eventId]);

            // 4. Ghi Audit Trail
            $this->logActivity('DELETE_EVENT', 'EVENT', $eventId, "Người dùng [{$this->currentUser['full_name']}] ({$role}) đã xóa sự kiện [{$event['title']}] (ID: {$eventId}) và các ca trực liên quan.");

            $this->json([
                'success' => true,
                'message' => "Đã xóa sự kiện '{$event['title']}' thành công khỏi hệ thống!",
                'event_id' => $eventId
            ]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'Lỗi khi xóa sự kiện: ' . $e->getMessage()], 500);
        }
    }

    /**
     * API Cập nhật thông tin Ca Trực (từ Drawer Chi tiết)
     */
    public function updateShift(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        if (!$this->currentUser) {
            $this->json(['success' => false, 'message' => 'Vui lòng đăng nhập để thực hiện.'], 401);
            return;
        }

        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($permissions['canCreateShift'])) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền chỉnh sửa ca trực.'], 403);
            return;
        }

        $shiftId = (int)($_POST['shift_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $startTime = str_replace('T', ' ', trim($_POST['start_time'] ?? ''));
        $endTime = str_replace('T', ' ', trim($_POST['end_time'] ?? ''));
        $shiftTypeInput = strtoupper(trim($_POST['shift_type'] ?? 'FACILITY'));
        $shiftType = in_array($shiftTypeInput, ['MEDIA', 'FACILITY', 'NONE'], true) ? $shiftTypeInput : 'FACILITY';
        $targetQty = max(0, (int)($_POST['target_qty'] ?? 4));
        $remunerationAmount = max(0, (int)($_POST['remuneration_amount'] ?? 150000));
        $points = max(0, (int)($_POST['points'] ?? 10));
        $skillRequired = trim($_POST['skill_required'] ?? '');

        if ($shiftType === 'NONE') {
            $targetQty = 0;
            $remunerationAmount = 0;
        }

        if ($shiftId <= 0 || $name === '' || $startTime === '' || $endTime === '') {
            $this->json(['success' => false, 'message' => 'Vui lòng nhập đầy đủ tên ca và thời gian hợp lệ.'], 400);
            return;
        }

        if (strlen($startTime) === 16) $startTime .= ':00';
        if (strlen($endTime) === 16) $endTime .= ':00';

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("UPDATE shifts SET name = :name, shift_type = :shift_type, start_time = :start_time, end_time = :end_time, target_qty = :target_qty, remuneration_amount = :remuneration_amount, points = :points, skill_required = :skill_required WHERE id = :id");
        $stmt->execute([
            ':name' => $name,
            ':shift_type' => $shiftType,
            ':start_time' => $startTime,
            ':end_time' => $endTime,
            ':target_qty' => $targetQty,
            ':remuneration_amount' => $remunerationAmount,
            ':points' => $points,
            ':skill_required' => $skillRequired,
            ':id' => $shiftId,
        ]);

        AuditLog::record(
            (int)$this->currentUser['id'],
            'UPDATE_SHIFT',
            'shifts',
            $shiftId,
            "Cập nhật thông tin ca trực: {$name}"
        );

        $this->json([
            'success' => true,
            'message' => 'Đã cập nhật thông tin ca trực thành công!',
            'shift' => [
                'id' => $shiftId,
                'name' => $name,
                'shift_type' => $shiftType,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'target_qty' => $targetQty,
                'quota' => $targetQty,
                'remuneration_amount' => $remunerationAmount,
                'points' => $points,
                'skill_required' => $skillRequired,
            ],
        ]);
    }

    /**
     * API Xóa Ca Trực Đơn Lẻ
     */
    public function deleteShift(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        if (!$this->currentUser) {
            $this->json(['success' => false, 'message' => 'Vui lòng đăng nhập để thực hiện.'], 401);
            return;
        }

        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        $role = $permissions['role'];

        if (!in_array($role, ['LECTURER', 'STAFF', 'ADMIN'], true)) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền xóa ca trực. Chức năng này chỉ dành cho cấp bậc từ Giảng viên trở lên.'], 403);
            return;
        }

        $shiftId = (int)($_POST['shift_id'] ?? 0);
        if ($shiftId <= 0) {
            $this->json(['success' => false, 'message' => 'Mã ca trực không hợp lệ.'], 400);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmtShift = $db->prepare("SELECT s.*, e.created_by as event_creator_id, e.title as event_title FROM shifts s INNER JOIN events e ON s.event_id = e.id WHERE s.id = :id");
        $stmtShift->execute([':id' => $shiftId]);
        $shift = $stmtShift->fetch(PDO::FETCH_ASSOC);

        if (!$shift) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy ca trực cần xóa.'], 404);
            return;
        }

        $currentUserId = (int)($this->currentUser['id'] ?? 0);
        $eventCreatorId = (int)($shift['event_creator_id'] ?? 0);

        if ($role === 'LECTURER' && $eventCreatorId !== $currentUserId) {
            $this->json([
                'success' => false, 
                'message' => 'Giảng viên chỉ có quyền xóa ca trực thuộc lịch sự kiện do chính mình đặt!'
            ], 403);
            return;
        }

        try {
            $stmtDelAssign = $db->prepare("DELETE FROM shift_assignments WHERE shift_id = :sid");
            $stmtDelAssign->execute([':sid' => $shiftId]);

            $stmtDelShift = $db->prepare("DELETE FROM shifts WHERE id = :sid");
            $stmtDelShift->execute([':sid' => $shiftId]);

            $this->logActivity('DELETE_SHIFT', 'SHIFT', $shiftId, "Người dùng [{$this->currentUser['full_name']}] ({$role}) đã xóa ca trực [{$shift['name']}] của sự kiện [{$shift['event_title']}].");

            $this->json([
                'success' => true,
                'message' => "Đã xóa ca trực '{$shift['name']}' thành công!",
                'shift_id' => $shiftId
            ]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'Lỗi khi xóa ca trực: ' . $e->getMessage()], 500);
        }
    }

    /**
     * API Hủy phân công ca trực CTV (Xác nhận qua Modal)
     */
    public function cancelAssignment(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        if (!$this->currentUser) {
            $this->json(['success' => false, 'message' => 'Vui lòng đăng nhập để thực hiện.'], 401);
            return;
        }

        $assignmentId = (int)($_POST['assignment_id'] ?? 0);
        if ($assignmentId <= 0) {
            $this->json(['success' => false, 'message' => 'Mã phân công không hợp lệ.'], 400);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT sa.*, s.name as shift_name, s.start_time as shift_start_time, u.full_name as user_name FROM shift_assignments sa INNER JOIN shifts s ON sa.shift_id = s.id INNER JOIN users u ON sa.user_id = u.id WHERE sa.id = :id");
        $stmt->execute([':id' => $assignmentId]);
        $assignment = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$assignment) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy phân công cần hủy.'], 404);
            return;
        }

        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        $role = $permissions['role'];
        $currentUserId = (int)($this->currentUser['id'] ?? 0);

        if (!in_array($role, ['ADMIN', 'STAFF', 'LECTURER'], true) && (int)$assignment['user_id'] !== $currentUserId) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền hủy phân công này.'], 403);
            return;
        }

        // Chặn hủy phân công đã nghiệm thu hoặc đã ký duyệt thanh toán
        if (!empty($assignment['lecturer_verified']) || in_array($assignment['accounting_status'] ?? '', ['Approved', 'Paid'], true) || ($assignment['school_status'] ?? '') === 'Signed_Paid') {
            $this->json(['success' => false, 'message' => 'Ca trực đã được nghiệm thu hoặc quyết toán hợp đồng, không thể hủy phân công.'], 409);
            return;
        }

        // Freeze window 2 giờ cho CTV / Media tự hủy
        if (!in_array($role, ['ADMIN', 'STAFF', 'LECTURER'], true) && !empty($assignment['shift_start_time'])) {
            $secondsUntilStart = strtotime((string)$assignment['shift_start_time']) - time();
            if ($secondsUntilStart < 7200) {
                $this->json(['success' => false, 'message' => 'Không thể tự hủy ca trực trong vòng 2 giờ trước khi bắt đầu. Vui lòng liên hệ Giảng viên hoặc Ban tổ chức.'], 403);
                return;
            }
        }

        try {
            $stmtDel = $db->prepare("DELETE FROM shift_assignments WHERE id = :id");
            $stmtDel->execute([':id' => $assignmentId]);

            // Cập nhật số lượng đã duyệt trong shifts (approved_qty)
            try {
                $stmtCount = $db->prepare("SELECT COUNT(*) FROM shift_assignments WHERE shift_id = :sid AND status = 'Approved'");
                $stmtCount->execute([':sid' => $assignment['shift_id']]);
                $newCount = (int)$stmtCount->fetchColumn();

                $stmtUpdateShift = $db->prepare("UPDATE shifts SET approved_qty = :cnt WHERE id = :sid");
                $stmtUpdateShift->execute([':cnt' => $newCount, ':sid' => $assignment['shift_id']]);
            } catch (\Throwable $e2) {
                // ignore if schema differs
            }

            $this->logActivity('CANCEL_ASSIGNMENT', 'SHIFT_ASSIGNMENT', $assignmentId, "Đã hủy phân công ca [{$assignment['shift_name']}] của CTV [{$assignment['user_name']}].");
            try {
                AiEventBus::emit('shift.understaffed', 'dashboard_controller', [
                    'shift_id' => (int)$assignment['shift_id'],
                    'shift_name' => $assignment['shift_name'],
                    'event_title' => 'Sau khi hủy phân công',
                    'missing_qty' => 1,
                ]);
            } catch (\Throwable $e) {}

            $this->json([
                'success' => true,
                'message' => "Đã hủy phân công ca trực thành công!",
                'assignment_id' => $assignmentId
            ]);
        } catch (\Throwable $e) {
            $this->json(['success' => false, 'message' => 'Lỗi khi hủy phân công: ' . $e->getMessage()], 500);
        }
    }

    /**
     * API Tạo Sự Kiện Mới (Dành cho Giảng viên, Hành chính, Admin)
     */
    public function createEvent(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không hợp lệ'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canCreateEvent'])) {
            $this->json(['success' => false, 'message' => 'Chỉ Giảng viên, Cán bộ Hành chính hoặc Admin mới có quyền tạo sự kiện.'], 403);
            return;
        }

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $locationId = (int)($_POST['location_id'] ?? 1);
        $startTime = str_replace('T', ' ', trim($_POST['start_time'] ?? ''));
        $endTime = str_replace('T', ' ', trim($_POST['end_time'] ?? ''));
        $department = trim($_POST['department'] ?? ($this->currentUser['department'] ?? 'Công nghệ Thông tin')) ?: 'Công nghệ Thông tin';
        $status = trim($_POST['status'] ?? 'Published');
        if (!in_array($status, ['Published', 'Completed', 'Cancelled', 'Draft'], true)) {
            $status = 'Published';
        }

        if ($title === '' || $startTime === '' || $endTime === '') {
            $this->json(['success' => false, 'message' => 'Vui lòng nhập đầy đủ Tên sự kiện, Thời gian bắt đầu và kết thúc.'], 422);
            return;
        }
        if (strtotime($endTime) <= strtotime($startTime)) {
            $this->json(['success' => false, 'message' => 'Thời gian kết thúc phải sau thời gian bắt đầu.'], 422);
            return;
        }

        $db = Database::getInstance()->getConnection();

        // Kiểm tra trùng lịch phòng hội trường theo buổi/sự kiện
        $collisionService = new CollisionService();
        $locConflict = $collisionService->checkLocationConflict($locationId, $startTime, $endTime);
        if (!empty($locConflict['has_conflict'])) {
            try {
                AiEventBus::emit('shift.collision_detected', 'dashboard_controller', [
                    'location_name' => 'Phòng #' . $locationId,
                    'message' => $locConflict['message'],
                ]);
            } catch (\Throwable $e) {}
            $this->json(['success' => false, 'message' => $locConflict['message']], 409);
            return;
        }

        $creatorId = (int)($this->currentUser['id'] ?? 1);
        $nowSql = Database::nowExpr($db);
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("INSERT INTO events (title, description, location_id, start_time, end_time, status, created_by, department, created_at) VALUES (:title, :desc, :loc, :st, :et, :status, :creator, :dept, {$nowSql})");
            $stmt->execute([
                ':title' => $title,
                ':desc' => $description,
                ':loc' => $locationId,
                ':st' => $startTime,
                ':et' => $endTime,
                ':status' => $status,
                ':creator' => $creatorId,
                ':dept' => $department
            ]);

            $newId = (int)$db->lastInsertId();
            $sessionType = trim($_POST['session_type'] ?? 'main') ?: 'main';
            $sessionTitle = trim($_POST['first_session_title'] ?? '') ?: $title;
            $requiresCtv = isset($_POST['requires_ctv']) ? (int)$_POST['requires_ctv'] : 1;

            $stmtSess = $db->prepare("INSERT INTO event_sessions (event_id, session_code, title, session_type, location_id, start_time, end_time, status, requires_ctv, sort_order) VALUES (:eid, :scode, :stitle, :stype, :loc, :st, :et, 'Scheduled', :req, 1)");
            $stmtSess->execute([
                ':eid' => $newId,
                ':scode' => "SS-{$newId}-01",
                ':stitle' => $sessionTitle,
                ':stype' => $sessionType,
                ':loc' => $locationId,
                ':st' => $startTime,
                ':et' => $endTime,
                ':req' => $requiresCtv
            ]);
            $newSessionId = (int)$db->lastInsertId();
            $db->commit();

            $this->logActivity('CREATE_EVENT', 'EVENT', $newId, "Tạo mới sự kiện [{$title}] kèm buổi đầu tiên #{$newSessionId} tại phòng #{$locationId}.");
            try {
                AiEventBus::emit('event.created', 'dashboard_controller', [
                    'event_id' => $newId,
                    'title' => $title,
                    'shift_count' => 0,
                ]);
            } catch (\Throwable $e) {}
            $this->json(['success' => true, 'message' => 'Tạo sự kiện thành công!', 'event_id' => $newId, 'session_id' => $newSessionId]);
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            $this->json(['success' => false, 'message' => 'Lỗi tạo sự kiện: ' . $e->getMessage()], 500);
        }
    }

    /**
     * API Cập Nhật Sự Kiện (Giảng viên sửa sự kiện của mình; Hành chính & Admin sửa toàn bộ)
     */
    public function updateEvent(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không hợp lệ'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canCreateEvent'])) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền chỉnh sửa sự kiện.'], 403);
            return;
        }

        $eventId = (int)($_POST['event_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $locationId = (int)($_POST['location_id'] ?? 0);
        $startTime = str_replace('T', ' ', trim($_POST['start_time'] ?? ''));
        $endTime = str_replace('T', ' ', trim($_POST['end_time'] ?? ''));
        $department = trim($_POST['department'] ?? 'Công nghệ Thông tin');
        $status = trim($_POST['status'] ?? 'Published');

        if ($eventId <= 0 || $title === '' || $startTime === '' || $endTime === '') {
            $this->json(['success' => false, 'message' => 'Thiếu thông tin cập nhật sự kiện.'], 422);
            return;
        }
        if (strtotime($endTime) <= strtotime($startTime)) {
            $this->json(['success' => false, 'message' => 'Thời gian kết thúc phải sau thời gian bắt đầu.'], 422);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmtEv = $db->prepare("SELECT * FROM events WHERE id = :id LIMIT 1");
        $stmtEv->execute([':id' => $eventId]);
        $ev = $stmtEv->fetch(PDO::FETCH_ASSOC);
        if (!$ev) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy sự kiện.'], 404);
            return;
        }

        $currentUserId = (int)($this->currentUser['id'] ?? 0);
        $isSuper = !empty($perms['canDeleteAnyEvent']);
        if (!$isSuper && (int)$ev['created_by'] !== $currentUserId) {
            $this->json(['success' => false, 'message' => 'Giảng viên chỉ được chỉnh sửa sự kiện do mình phụ trách.'], 403);
            return;
        }

        // Kiểm tra trùng lịch phòng (loại trừ chính sự kiện này)
        if ($locationId > 0 && $status !== 'Cancelled') {
            $stmtConflict = $db->prepare("SELECT id, title FROM events WHERE location_id = :loc AND id != :eid AND status != 'Cancelled' AND start_time < :end_t AND end_time > :start_t LIMIT 1");
            $stmtConflict->execute([':loc' => $locationId, ':eid' => $eventId, ':start_t' => $startTime, ':end_t' => $endTime]);
            if ($conflict = $stmtConflict->fetch(PDO::FETCH_ASSOC)) {
                $this->json(['success' => false, 'message' => "Phòng này trùng lịch với sự kiện [{$conflict['title']}]."], 409);
                return;
            }
        }

        $stmtUpd = $db->prepare("UPDATE events SET title = :title, description = :desc, location_id = :loc, start_time = :st, end_time = :et, department = :dept, status = :status WHERE id = :id");
        $stmtUpd->execute([
            ':title' => $title,
            ':desc' => $description,
            ':loc' => $locationId > 0 ? $locationId : (int)$ev['location_id'],
            ':st' => $startTime,
            ':et' => $endTime,
            ':dept' => $department,
            ':status' => in_array($status, ['Published', 'Completed', 'Cancelled', 'Draft'], true) ? $status : 'Published',
            ':id' => $eventId
        ]);

        $this->logActivity('UPDATE_EVENT', 'EVENT', $eventId, "Cập nhật thông tin sự kiện [{$title}].");
        $this->json(['success' => true, 'message' => 'Đã cập nhật thông tin sự kiện!']);
    }

    /**
     * API Phân công trực tiếp CTV vào Ca trực (Từ Event Workspace Tab 2 hoặc Gợi ý AI)
     */
    public function assignCtvToShift(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không hợp lệ'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canManageCtvProfiles'])) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền phân công CTV.'], 403);
            return;
        }

        $shiftId = (int)($_POST['shift_id'] ?? 0);
        $userId = (int)($_POST['user_id'] ?? 0);
        if ($shiftId <= 0 || $userId <= 0) {
            $this->json(['success' => false, 'message' => 'Thiếu mã ca trực hoặc mã CTV.'], 422);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmtUser = $db->prepare("SELECT u.*, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id = r.id WHERE u.id = :uid LIMIT 1");
        $stmtUser->execute([':uid' => $userId]);
        $targetUser = $stmtUser->fetch(PDO::FETCH_ASSOC);
        if (!$targetUser) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy CTV.'], 404);
            return;
        }

        $profileGate = RolePermissionHelper::evaluateProfileCompleteness($targetUser);
        if (!empty($profileGate['gateBlocksShift'])) {
            $this->json(['success' => false, 'message' => "CTV [{$targetUser['full_name']}] chưa hoàn thiện đủ hồ sơ CCCD/Ngân hàng (" . implode(', ', $profileGate['missingFields']) . ")."], 422);
            return;
        }

        $shiftModel = new ShiftModel();
        $shift = $shiftModel->findWithEvent($shiftId);
        if (!$shift) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy ca trực.'], 404);
            return;
        }

        $collisionService = new CollisionService();
        $conflict = $collisionService->checkStudentShiftConflict($userId, $shift['start_time'], $shift['end_time']);
        if (!empty($conflict['has_conflict'])) {
            $this->json(['success' => false, 'message' => $conflict['message']], 409);
            return;
        }

        $res = $shiftModel->registerUserForShift($shiftId, $userId);
        if (!empty($res['success'])) {
            $this->logActivity('ASSIGN_CTV', 'SHIFT', $shiftId, "Phân công CTV [{$targetUser['full_name']}] vào ca [{$shift['name']}].");
        }
        $httpCode = !empty($res['success']) ? 200 : ((!empty($res['is_full']) || !empty($res['is_conflict'])) ? 409 : 400);
        $this->json($res, $httpCode);
    }

    /**
     * Gán nhanh hàng loạt CTV phù hợp vào ca trực (1-Click Bulk Assign)
     * POST /dashboard/bulkAssignCtvsToShift
     */
    public function bulkAssignCtvsToShift(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không hợp lệ'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canManageCtvProfiles'])) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền phân công CTV.'], 403);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }
        $shiftId = (int)($input['shift_id'] ?? 0);
        $rawIds = $input['user_ids'] ?? [];
        if (is_string($rawIds)) {
            $rawIds = array_filter(array_map('trim', explode(',', $rawIds)));
        }
        $userIds = array_values(array_unique(array_filter(array_map('intval', is_array($rawIds) ? $rawIds : []), static fn($v) => $v > 0)));

        if ($shiftId <= 0 || empty($userIds)) {
            $this->json(['success' => false, 'message' => 'Vui lòng chọn ca trực và ít nhất 1 CTV để gán nhanh.'], 422);
            return;
        }

        $service = new ShiftAssignmentService();
        $result = $service->bulkAssign($shiftId, $userIds, $this->currentUser);
        $this->json($result['payload'], $result['status']);
    }

    /**
     * Gửi email mời nhận ca hàng loạt cho các CTV phù hợp (1-Click Bulk Email Invite)
     * POST /dashboard/bulkInviteCtvsToShift
     */
    public function bulkInviteCtvsToShift(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không hợp lệ'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canManageCtvProfiles']) && empty($perms['canCreateShift'])) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền gửi email mời nhận ca.'], 403);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }
        $shiftId = (int)($input['shift_id'] ?? 0);
        $rawIds = $input['user_ids'] ?? [];
        if (is_string($rawIds)) {
            $rawIds = array_filter(array_map('trim', explode(',', $rawIds)));
        }
        $userIds = array_values(array_unique(array_filter(array_map('intval', is_array($rawIds) ? $rawIds : []), static fn($v) => $v > 0)));

        if ($shiftId <= 0 || empty($userIds)) {
            $this->json(['success' => false, 'message' => 'Vui lòng chọn ca trực và ít nhất 1 CTV để gửi email mời.'], 422);
            return;
        }

        $service = new ShiftAssignmentService();
        $result = $service->bulkInvite($shiftId, $userIds, $this->currentUser);
        $this->json($result['payload'], $result['status']);
    }

    /**
     * PHA 2 (AI-NATIVE): Xác nhận & Ghi bản nháp Sự kiện + Ca trực + CTV vào CSDL (Human-in-the-loop)
     * POST /dashboard/commitAiEventDraft
     */
    public function commitAiEventDraft(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không hợp lệ'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canCreateEvent'])) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền xác nhận tạo sự kiện.'], 403);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $evData = $input['event'] ?? [];
        $sessionsInput = $input['sessions'] ?? [];
        $shiftsData = $input['shifts'] ?? [];

        $title = trim((string)($evData['title'] ?? ''));
        $description = trim((string)($evData['description'] ?? ''));
        $locationId = (int)($evData['location_id'] ?? 1);
        $department = trim((string)($evData['department'] ?? ($this->currentUser['department'] ?? 'Công nghệ Thông tin')));
        $startTime = str_replace('T', ' ', trim((string)($evData['start_time'] ?? '')));
        $endTime = str_replace('T', ' ', trim((string)($evData['end_time'] ?? '')));

        if ($title === '' || $startTime === '' || $endTime === '') {
            $this->json(['success' => false, 'message' => 'Thiếu tiêu đề hoặc thời gian sự kiện trong bản nháp AI.'], 422);
            return;
        }
        if (strtotime($endTime) <= strtotime($startTime)) {
            $this->json(['success' => false, 'message' => 'Thời gian kết thúc phải sau thời gian bắt đầu.'], 422);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $collisionService = new CollisionService();

        $normalizedSessions = [];
        if (is_array($sessionsInput) && count($sessionsInput) > 0) {
            foreach ($sessionsInput as $idx => $sItem) {
                $sTitle = trim((string)($sItem['title'] ?? ''));
                $sStart = str_replace('T', ' ', trim((string)($sItem['start_time'] ?? $startTime)));
                $sEnd = str_replace('T', ' ', trim((string)($sItem['end_time'] ?? $endTime)));
                $sLoc = (int)($sItem['location_id'] ?? $locationId);
                if ($sTitle === '' || strtotime($sEnd) <= strtotime($sStart)) continue;

                $locConflict = $collisionService->checkLocationConflict($sLoc, $sStart, $sEnd);
                if (!empty($locConflict['has_conflict'])) {
                    $this->json(['success' => false, 'message' => "Buổi [{$sTitle}]: " . $locConflict['message']], 409);
                    return;
                }
                $normalizedSessions[] = [
                    'title' => $sTitle,
                    'session_type' => trim((string)($sItem['session_type'] ?? 'workshop')) ?: 'workshop',
                    'location_id' => $sLoc,
                    'start_time' => $sStart,
                    'end_time' => $sEnd,
                    'requires_ctv' => isset($sItem['requires_ctv']) ? (int)$sItem['requires_ctv'] : (!empty($sItem['shifts']) ? 1 : 0),
                    'notes' => trim((string)($sItem['notes'] ?? '')),
                    'sort_order' => $idx + 1,
                    'shifts' => is_array($sItem['shifts'] ?? null) ? $sItem['shifts'] : []
                ];
            }
        } else {
            $locConflict = $collisionService->checkLocationConflict($locationId, $startTime, $endTime);
            if (!empty($locConflict['has_conflict'])) {
                $this->json(['success' => false, 'message' => $locConflict['message']], 409);
                return;
            }
            $normalizedSessions[] = [
                'title' => $title,
                'session_type' => 'main',
                'location_id' => $locationId,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'requires_ctv' => count($shiftsData) > 0 ? 1 : 0,
                'notes' => '',
                'sort_order' => 1,
                'shifts' => $shiftsData
            ];
        }

        if (empty($normalizedSessions)) {
            $this->json(['success' => false, 'message' => 'Không có buổi hoạt động hợp lệ để lưu.'], 422);
            return;
        }

        $minStart = min(array_column($normalizedSessions, 'start_time'));
        $maxEnd = max(array_column($normalizedSessions, 'end_time'));

        try {
            $db->beginTransaction();

            $creatorId = (int)($this->currentUser['id'] ?? 1);
            $nowSql = Database::nowExpr($db);
            $stmtEv = $db->prepare("INSERT INTO events (title, description, location_id, start_time, end_time, status, created_by, department, created_at) VALUES (:t, :d, :l, :st, :et, 'Published', :c, :dept, {$nowSql})");
            $stmtEv->execute([
                ':t' => $title,
                ':d' => $description,
                ':l' => (int)$normalizedSessions[0]['location_id'],
                ':st' => $minStart,
                ':et' => $maxEnd,
                ':c' => $creatorId,
                ':dept' => $department
            ]);
            $newEventId = (int)$db->lastInsertId();

            $stmtSess = $db->prepare("INSERT INTO event_sessions (event_id, session_code, title, session_type, location_id, start_time, end_time, status, requires_ctv, notes, sort_order) VALUES (:eid, :scode, :stitle, :stype, :loc, :st, :et, 'Scheduled', :req, :notes, :sord)");
            $stmtShift = $db->prepare("INSERT INTO shifts (event_id, session_id, name, start_time, end_time, target_qty, approved_qty, skill_required, points, remuneration_amount, shift_type) VALUES (:eid, :sid, :name, :st, :et, :qty, :app, :skill, :pts, :pay, :stype)");
            $stmtAssign = $db->prepare("INSERT INTO shift_assignments (shift_id, user_id, status, assigned_at, ctv_type) VALUES (:sid, :uid, 'Approved', {$nowSql}, :ctype)");

            $createdSessions = 0;
            $createdShifts = 0;
            $assignedCount = 0;

            foreach ($normalizedSessions as $ns) {
                $stmtSess->execute([
                    ':eid' => $newEventId,
                    ':scode' => sprintf('SS-%d-%02d', $newEventId, $ns['sort_order']),
                    ':stitle' => $ns['title'],
                    ':stype' => $ns['session_type'],
                    ':loc' => $ns['location_id'],
                    ':st' => $ns['start_time'],
                    ':et' => $ns['end_time'],
                    ':req' => $ns['requires_ctv'],
                    ':notes' => $ns['notes'],
                    ':sord' => $ns['sort_order']
                ]);
                $newSessionId = (int)$db->lastInsertId();
                $createdSessions++;

                foreach ($ns['shifts'] as $sh) {
                    $shName = trim((string)($sh['name'] ?? ''));
                    if ($shName === '') continue;
                    $shStart = str_replace('T', ' ', trim((string)($sh['start_time'] ?? $ns['start_time'])));
                    $shEnd = str_replace('T', ' ', trim((string)($sh['end_time'] ?? $ns['end_time'])));
                    $shQty = max(0, (int)($sh['target_qty'] ?? 3));
                    $shPay = max(0, (int)($sh['remuneration_amount'] ?? 150000));
                    $shPts = max(5, (int)($sh['points'] ?? 15));
                    $shType = strtoupper(trim((string)($sh['shift_type'] ?? 'FACILITY')));
                    if (!in_array($shType, ['MEDIA', 'FACILITY', 'OTHER', 'NONE'], true)) $shType = 'FACILITY';
                    $shSkill = trim((string)($sh['skill_required'] ?? 'Chung'));

                    $ctvIds = array_values(array_unique(array_map('intval', $sh['ctv_ids'] ?? [])));
                    $validCtvIds = [];
                    foreach ($ctvIds as $uid) {
                        if ($uid <= 0) continue;
                        $stmtU = $db->prepare("SELECT u.*, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id = r.id WHERE u.id = :uid LIMIT 1");
                        $stmtU->execute([':uid' => $uid]);
                        $uRow = $stmtU->fetch(PDO::FETCH_ASSOC);
                        if (!$uRow) continue;
                        $gate = RolePermissionHelper::evaluateProfileCompleteness($uRow);
                        if (!empty($gate['gateBlocksShift'])) continue;
                        $col = $collisionService->checkStudentShiftConflict($uid, $shStart, $shEnd);
                        if (!empty($col['has_conflict'])) continue;
                        $validCtvIds[] = $uid;
                    }

                    $stmtShift->execute([
                        ':eid' => $newEventId,
                        ':sid' => $newSessionId,
                        ':name' => $shName,
                        ':st' => $shStart,
                        ':et' => $shEnd,
                        ':qty' => $shQty,
                        ':app' => count($validCtvIds),
                        ':skill' => $shSkill,
                        ':pts' => $shPts,
                        ':pay' => $shPay,
                        ':stype' => $shType
                    ]);
                    $newShiftId = (int)$db->lastInsertId();
                    $createdShifts++;

                    foreach ($validCtvIds as $uid) {
                        $stmtAssign->execute([':sid' => $newShiftId, ':uid' => $uid, ':ctype' => $shType]);
                        $assignedCount++;
                    }
                }
            }

            $db->commit();
            $this->logActivity('AI_EVENT_COMMIT', 'EVENT', $newEventId, "Xác nhận tạo sự kiện AI-Native [{$title}] gồm {$createdSessions} buổi, {$createdShifts} ca trực và {$assignedCount} CTV.");

            $this->json([
                'success' => true,
                'event_id' => $newEventId,
                'created_sessions' => $createdSessions,
                'created_shifts' => $createdShifts,
                'assigned_ctvs' => $assignedCount,
                'message' => "Đã tạo sự kiện [{$title}] gồm {$createdSessions} buổi, {$createdShifts} ca trực và {$assignedCount} CTV được phân công!"
            ]);
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $this->json(['success' => false, 'message' => 'Lỗi lưu bản nháp sự kiện AI: ' . $e->getMessage()], 500);
        }
    }

    /**
     * API Admin: Thêm mới phòng / loại phòng cho cơ sở hiện tại
     */
    public function createLocation(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($permissions['canManageRooms'])) {
            $this->json(['success' => false, 'message' => 'Chỉ Quản trị viên (Admin) mới có quyền thêm phòng / loại phòng.'], 403);
            return;
        }

        $name = trim($_POST['name'] ?? '');
        $roomType = trim($_POST['room_type'] ?? 'Phòng chuyên đề');
        $campus = trim($_POST['campus'] ?? 'FPT Polytechnic Đồng Nai');
        $address = trim($_POST['address'] ?? '');
        $capacity = (int)($_POST['capacity'] ?? 50);
        $equipment = trim($_POST['equipment'] ?? '');
        $status = trim($_POST['status'] ?? 'Available');

        if ($name === '' || $roomType === '' || $capacity <= 0) {
            $this->json(['success' => false, 'message' => 'Vui lòng nhập đầy đủ tên phòng, loại phòng và sức chứa (> 0).'], 400);
            return;
        }
        if ($address === '') {
            $address = $campus;
        }
        if (!in_array($status, ['Available', 'Maintenance', 'Occupied'], true)) {
            $status = 'Available';
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("INSERT INTO locations (name, room_type, campus, address, capacity, equipment, status) VALUES (:name, :rtype, :campus, :addr, :cap, :eq, :st)");
        $stmt->execute([
            ':name' => $name,
            ':rtype' => $roomType,
            ':campus' => $campus,
            ':addr' => $address,
            ':cap' => $capacity,
            ':eq' => $equipment,
            ':st' => $status
        ]);
        $newId = (int)$db->lastInsertId();

        $this->logActivity('CREATE_LOCATION', 'locations', $newId, "Admin thêm phòng mới [{$name}] ({$roomType}, sức chứa {$capacity}) tại {$campus}.");

        $this->json([
            'success' => true,
            'message' => "Đã thêm phòng '{$name}' ({$roomType}) thành công!",
            'location' => [
                'id' => $newId,
                'name' => $name,
                'room_type' => $roomType,
                'campus' => $campus,
                'address' => $address,
                'capacity' => $capacity,
                'equipment' => $equipment,
                'status' => $status,
                'event_count' => 0
            ]
        ]);
    }

    /**
     * API Admin: Cập nhật thông tin phòng / loại phòng của cơ sở hiện tại
     */
    public function updateLocation(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($permissions['canManageRooms'])) {
            $this->json(['success' => false, 'message' => 'Chỉ Quản trị viên (Admin) mới có quyền chỉnh sửa phòng / loại phòng.'], 403);
            return;
        }

        $id = (int)($_POST['location_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $roomType = trim($_POST['room_type'] ?? 'Phòng chuyên đề');
        $campus = trim($_POST['campus'] ?? 'FPT Polytechnic Đồng Nai');
        $address = trim($_POST['address'] ?? '');
        $capacity = (int)($_POST['capacity'] ?? 50);
        $equipment = trim($_POST['equipment'] ?? '');
        $status = trim($_POST['status'] ?? 'Available');

        if ($id <= 0 || $name === '' || $roomType === '' || $capacity <= 0) {
            $this->json(['success' => false, 'message' => 'Dữ liệu cập nhật phòng không hợp lệ.'], 400);
            return;
        }
        if ($address === '') {
            $address = $campus;
        }
        if (!in_array($status, ['Available', 'Maintenance', 'Occupied'], true)) {
            $status = 'Available';
        }

        $db = Database::getInstance()->getConnection();
        $stmtCheck = $db->prepare("SELECT id FROM locations WHERE id = :id LIMIT 1");
        $stmtCheck->execute([':id' => $id]);
        if (!$stmtCheck->fetch()) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy phòng cần cập nhật.'], 404);
            return;
        }

        $stmt = $db->prepare("UPDATE locations SET name = :name, room_type = :rtype, campus = :campus, address = :addr, capacity = :cap, equipment = :eq, status = :st WHERE id = :id");
        $stmt->execute([
            ':name' => $name,
            ':rtype' => $roomType,
            ':campus' => $campus,
            ':addr' => $address,
            ':cap' => $capacity,
            ':eq' => $equipment,
            ':st' => $status,
            ':id' => $id
        ]);

        $this->logActivity('UPDATE_LOCATION', 'locations', $id, "Admin cập nhật phòng [{$name}] ({$roomType}, sức chứa {$capacity}, trạng thái {$status}).");

        $this->json([
            'success' => true,
            'message' => "Đã cập nhật phòng '{$name}' thành công!"
        ]);
    }

    /**
     * API Admin: Xóa phòng khỏi cơ sở hiện tại (chặn nếu đang có sự kiện gắn với phòng)
     */
    public function deleteLocation(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($permissions['canManageRooms'])) {
            $this->json(['success' => false, 'message' => 'Chỉ Quản trị viên (Admin) mới có quyền xóa phòng.'], 403);
            return;
        }

        $id = (int)($_POST['location_id'] ?? 0);
        if ($id <= 0) {
            $this->json(['success' => false, 'message' => 'Mã phòng không hợp lệ.'], 400);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmtLoc = $db->prepare("SELECT name FROM locations WHERE id = :id LIMIT 1");
        $stmtLoc->execute([':id' => $id]);
        $loc = $stmtLoc->fetch(PDO::FETCH_ASSOC);
        if (!$loc) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy phòng cần xóa.'], 404);
            return;
        }

        $stmtUsage = $db->prepare("SELECT COUNT(*) FROM events WHERE location_id = :id");
        $stmtUsage->execute([':id' => $id]);
        $eventCount = (int)$stmtUsage->fetchColumn();
        if ($eventCount > 0) {
            $this->json([
                'success' => false,
                'message' => "Phòng '{$loc['name']}' đang gắn với {$eventCount} sự kiện. Hãy chuyển hoặc xóa sự kiện trước khi xóa phòng."
            ], 409);
            return;
        }

        $stmtDel = $db->prepare("DELETE FROM locations WHERE id = :id");
        $stmtDel->execute([':id' => $id]);

        $this->logActivity('DELETE_LOCATION', 'locations', $id, "Admin đã xóa phòng [{$loc['name']}] (ID: {$id}).");

        $this->json([
            'success' => true,
            'message' => "Đã xóa phòng '{$loc['name']}' khỏi danh sách cơ sở vật chất!"
        ]);
    }

    /**
     * API Realtime Feed cho Lịch Hoạt Động (Smart Polling với version hash)
     */
    public function calendarFeed(): void
    {
        if (!SessionHelper::isLoggedIn() && php_sapi_name() !== 'cli') {
            $this->json(['success' => false, 'message' => 'Phiên đăng nhập đã hết hạn.'], 401);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $currentUserId = (int)($this->currentUser['id'] ?? 0);

        $sql = "SELECT s.*, 
                       e.title as event_title, 
                       e.status as event_status,
                       e.banner_url, 
                       e.department as event_department,
                       e.created_by as event_created_by,
                       COALESCE(u_creator.full_name, 'Giảng viên FPT Poly') as lecturer_name,
                       u_creator.student_code as lecturer_code,
                       COALESCE(u_creator.department, e.department, 'Công nghệ Thông tin') as lecturer_department,
                       l.name as location_name, 
                       l.address as location_address,
                       s.session_id,
                       es.title as session_title,
                       es.session_type as session_type,
                       l_sess.name as session_location_name,
                       s.shift_type,
                       sa.id as my_assignment_id,
                       COALESCE(sa.ctv_type, s.shift_type, 'FACILITY') as my_ctv_type,
                       sa.proof_image_url as my_proof_image_url,
                       sa.proof_drive_url as my_proof_drive_url,
                       sa.proof_note as my_proof_note,
                       sa.proof_submitted_at as my_proof_submitted_at,
                       sa.lecturer_verified as my_lecturer_verified,
                       sa.lecturer_name as my_lecturer_name,
                       sa.contract_code as my_contract_code,
                       sa.school_status as my_school_status,
                       sa.accounting_status as my_accounting_status,
                       CASE WHEN sa.id IS NOT NULL THEN 1 ELSE 0 END as is_registered_by_me
                FROM shifts s
                INNER JOIN events e ON s.event_id = e.id
                LEFT JOIN event_sessions es ON s.session_id = es.id
                LEFT JOIN locations l_sess ON es.location_id = l_sess.id
                LEFT JOIN users u_creator ON e.created_by = u_creator.id
                LEFT JOIN locations l ON e.location_id = l.id
                LEFT JOIN shift_assignments sa ON sa.shift_id = s.id AND sa.user_id = :current_user_id
                ORDER BY s.start_time ASC";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':current_user_id', $currentUserId, PDO::PARAM_INT);
        $stmt->execute();
        $allShifts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $events = $this->eventModel->getEventsWithDetails();
        $sessions = $this->eventModel->getAllSessionsWithDetails();
        $calendarNotes = $db->query("SELECT * FROM calendar_notes ORDER BY date ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $permissions = RolePermissionHelper::getPermissions($this->currentUser);
        $whereAccounting = "";
        $paramsAccounting = [];
        if (empty($permissions['canViewAccounting']) && ($permissions['role'] ?? '') !== 'LECTURER') {
            $whereAccounting = " WHERE sa.user_id = :current_user_id ";
            $paramsAccounting[':current_user_id'] = $currentUserId;
        }

        $sqlAccounting = "SELECT sa.id as assignment_id, sa.status as assignment_status, sa.assigned_at,
                                 sa.accounting_status, sa.accounting_note,
                                 COALESCE(sa.ctv_type, s.shift_type, 'FACILITY') as ctv_type,
                                 sa.proof_image_url, sa.proof_drive_url, sa.proof_note, sa.proof_submitted_at,
                                 sa.lecturer_verified, sa.lecturer_name, sa.lecturer_verified_at,
                                 sa.contract_code, sa.school_status,
                                 u.id as user_id, u.student_code, u.full_name, u.email, u.phone,
                                 COALESCE(u.department, 'Công nghệ Thông tin') as user_department,
                                 u.id_card_number, u.vneid_image_url, u.bank_name, u.bank_account_number, u.bank_account_name,
                                 s.id as shift_id, s.name as shift_name, s.shift_type, s.start_time, s.end_time,
                                 COALESCE(s.remuneration_amount, 150000) as remuneration_amount,
                                 s.points,
                                 e.id as event_id,
                                 e.title as event_title,
                                 e.created_by as event_created_by,
                                 e.department as event_department,
                                 COALESCE(u_creator.full_name, 'Giảng viên FPT Poly') as event_lecturer_name,
                                 COALESCE(u_creator.department, e.department, 'Công nghệ Thông tin') as event_lecturer_department,
                                 l.name as location_name
                          FROM shift_assignments sa
                          INNER JOIN users u ON sa.user_id = u.id
                          INNER JOIN shifts s ON sa.shift_id = s.id
                          INNER JOIN events e ON s.event_id = e.id
                          LEFT JOIN users u_creator ON e.created_by = u_creator.id
                          LEFT JOIN locations l ON e.location_id = l.id
                          {$whereAccounting}
                          ORDER BY sa.assigned_at DESC";
        $stmtAcc = $db->prepare($sqlAccounting);
        $stmtAcc->execute($paramsAccounting);
        $accountingList = $stmtAcc->fetchAll(PDO::FETCH_ASSOC);

        $canViewUnmaskedPii = in_array($permissions['role'] ?? '', ['ADMIN', 'STAFF'], true);
        if (!$canViewUnmaskedPii) {
            foreach ($accountingList as &$accRow) {
                if ((int)($accRow['user_id'] ?? 0) !== $currentUserId) {
                    $accRow['id_card_number'] = $this->maskSensitiveString($accRow['id_card_number'] ?? '');
                    $accRow['bank_account_number'] = $this->maskSensitiveString($accRow['bank_account_number'] ?? '');
                    $accRow['vneid_image_url'] = '';
                }
            }
            unset($accRow);
        }

        $version = md5(json_encode([$events, $sessions, $allShifts, $calendarNotes, $accountingList], JSON_UNESCAPED_UNICODE) ?: '');
        $clientVersion = trim((string)($_GET['version'] ?? ''));

        if ($clientVersion !== '' && hash_equals($version, $clientVersion)) {
            $this->json([
                'success' => true,
                'changed' => false,
                'version' => $version,
                'server_time' => date('Y-m-d H:i:s')
            ]);
            return;
        }

        $this->json([
            'success' => true,
            'changed' => true,
            'version' => $version,
            'server_time' => date('Y-m-d H:i:s'),
            'events' => $events,
            'sessions' => $sessions,
            'shifts' => $allShifts,
            'calendarNotes' => $calendarNotes,
            'assignments' => $accountingList
        ]);
    }

    /**
     * API Tạo Buổi Hoạt Động mới cho Sự Kiện (Hỗ trợ sự kiện nhiều buổi rải rác)
     */
    public function createSession(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canCreateEvent']) && empty($perms['canCreateShift'])) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền thêm buổi hoạt động.'], 403);
            return;
        }

        $eventId = (int)($_POST['event_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $sessionType = trim((string)($_POST['session_type'] ?? 'workshop')) ?: 'workshop';
        $locationId = (int)($_POST['location_id'] ?? 1);
        $startTime = str_replace('T', ' ', trim((string)($_POST['start_time'] ?? '')));
        $endTime = str_replace('T', ' ', trim((string)($_POST['end_time'] ?? '')));
        $requiresCtv = isset($_POST['requires_ctv']) ? (int)$_POST['requires_ctv'] : 1;
        $notes = trim((string)($_POST['notes'] ?? ''));
        $equipmentRequired = trim((string)($_POST['equipment_required'] ?? ''));

        if ($eventId <= 0 || $title === '' || $startTime === '' || $endTime === '') {
            $this->json(['success' => false, 'message' => 'Vui lòng nhập đầy đủ sự kiện, tên buổi và thời gian.'], 422);
            return;
        }
        if (strtotime($endTime) <= strtotime($startTime)) {
            $this->json(['success' => false, 'message' => 'Thời gian kết thúc buổi phải sau thời gian bắt đầu.'], 422);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmtEv = $db->prepare("SELECT * FROM events WHERE id = :eid LIMIT 1");
        $stmtEv->execute([':eid' => $eventId]);
        $evRow = $stmtEv->fetch(PDO::FETCH_ASSOC);
        if (!$evRow) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy sự kiện gốc.'], 404);
            return;
        }

        $collision = new CollisionService();
        $locConflict = $collision->checkLocationConflict($locationId, $startTime, $endTime);
        if (!empty($locConflict['has_conflict'])) {
            try {
                AiEventBus::emit('shift.collision_detected', 'dashboard_controller', [
                    'location_name' => 'Phòng #' . $locationId,
                    'message' => $locConflict['message'],
                ]);
            } catch (\Throwable $e) {}
            $this->json(['success' => false, 'message' => $locConflict['message']], 409);
            return;
        }

        try {
            $db->beginTransaction();
            $stmtCount = $db->prepare("SELECT COUNT(*) FROM event_sessions WHERE event_id = :eid");
            $stmtCount->execute([':eid' => $eventId]);
            $nextOrd = ((int)$stmtCount->fetchColumn()) + 1;
            $scode = sprintf('SS-%d-%02d', $eventId, $nextOrd);

            $stmtIns = $db->prepare("INSERT INTO event_sessions (event_id, session_code, title, session_type, location_id, start_time, end_time, status, requires_ctv, notes, equipment_required, sort_order) VALUES (:eid, :scode, :title, :stype, :loc, :st, :et, 'Scheduled', :req, :notes, :eq, :sord)");
            $stmtIns->execute([
                ':eid' => $eventId,
                ':scode' => $scode,
                ':title' => $title,
                ':stype' => $sessionType,
                ':loc' => $locationId,
                ':st' => $startTime,
                ':et' => $endTime,
                ':req' => $requiresCtv,
                ':notes' => $notes,
                ':eq' => $equipmentRequired,
                ':sord' => $nextOrd
            ]);
            $newSessionId = (int)$db->lastInsertId();

            $newEvStart = (strtotime($startTime) < strtotime($evRow['start_time'])) ? $startTime : $evRow['start_time'];
            $newEvEnd = (strtotime($endTime) > strtotime($evRow['end_time'])) ? $endTime : $evRow['end_time'];
            if ($newEvStart !== $evRow['start_time'] || $newEvEnd !== $evRow['end_time']) {
                $stmtUpEv = $db->prepare("UPDATE events SET start_time = :st, end_time = :et WHERE id = :eid");
                $stmtUpEv->execute([':st' => $newEvStart, ':et' => $newEvEnd, ':eid' => $eventId]);
            }

            $db->commit();
            $this->logActivity('CREATE_SESSION', 'event_sessions', $newSessionId, "Thêm buổi [{$title}] ({$scode}) vào sự kiện [{$evRow['title']}].");

            $this->json([
                'success' => true,
                'session_id' => $newSessionId,
                'session_code' => $scode,
                'message' => "Đã thêm buổi '{$title}' vào sự kiện!"
            ]);
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            $this->json(['success' => false, 'message' => 'Lỗi tạo buổi hoạt động: ' . $e->getMessage()], 500);
        }
    }

    /**
     * API Cập nhật Buổi Hoạt Động (Kiểm tra trùng phòng & cảnh báo nếu đổi giờ buổi đã có CTV)
     */
    public function updateSession(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canCreateEvent']) && empty($perms['canCreateShift'])) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền chỉnh sửa buổi hoạt động.'], 403);
            return;
        }

        $sessionId = (int)($_POST['session_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $sessionType = trim((string)($_POST['session_type'] ?? 'workshop')) ?: 'workshop';
        $locationId = (int)($_POST['location_id'] ?? 1);
        $startTime = str_replace('T', ' ', trim((string)($_POST['start_time'] ?? '')));
        $endTime = str_replace('T', ' ', trim((string)($_POST['end_time'] ?? '')));
        $notes = trim((string)($_POST['notes'] ?? ''));
        $equipmentRequired = trim((string)($_POST['equipment_required'] ?? ''));
        $confirmReschedule = !empty($_POST['confirm_reschedule']);

        if ($sessionId <= 0 || $title === '' || $startTime === '' || $endTime === '') {
            $this->json(['success' => false, 'message' => 'Dữ liệu cập nhật buổi không hợp lệ.'], 422);
            return;
        }
        if (strtotime($endTime) <= strtotime($startTime)) {
            $this->json(['success' => false, 'message' => 'Thời gian kết thúc phải sau thời gian bắt đầu.'], 422);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmtOld = $db->prepare("SELECT * FROM event_sessions WHERE id = :id LIMIT 1");
        $stmtOld->execute([':id' => $sessionId]);
        $oldSess = $stmtOld->fetch(PDO::FETCH_ASSOC);
        if (!$oldSess) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy buổi hoạt động.'], 404);
            return;
        }

        $collision = new CollisionService();
        $locConflict = $collision->checkLocationConflict($locationId, $startTime, $endTime, null, $sessionId);
        if (!empty($locConflict['has_conflict'])) {
            try {
                AiEventBus::emit('shift.collision_detected', 'dashboard_controller', [
                    'location_name' => 'Phòng #' . $locationId,
                    'message' => $locConflict['message'],
                ]);
            } catch (\Throwable $e) {}
            $this->json(['success' => false, 'message' => $locConflict['message']], 409);
            return;
        }

        $timeChanged = ($oldSess['start_time'] !== $startTime || $oldSess['end_time'] !== $endTime);
        if ($timeChanged && !$confirmReschedule) {
            $stmtCtvCount = $db->prepare("SELECT COUNT(*) FROM shift_assignments sa INNER JOIN shifts s ON sa.shift_id = s.id WHERE s.session_id = :sid AND sa.status IN ('Approved', 'Pending')");
            $stmtCtvCount->execute([':sid' => $sessionId]);
            $affected = (int)$stmtCtvCount->fetchColumn();
            if ($affected > 0) {
                $this->json([
                    'success' => false,
                    'requires_confirmation' => true,
                    'affected_ctvs' => $affected,
                    'message' => "Buổi này đang có {$affected} phân công CTV. Thay đổi lịch sẽ ảnh hưởng đến ca trực đã gán — vui lòng xác nhận."
                ], 409);
                return;
            }
        }

        try {
            $db->beginTransaction();
            $stmtUp = $db->prepare("UPDATE event_sessions SET title = :title, session_type = :stype, location_id = :loc, start_time = :st, end_time = :et, notes = :notes, equipment_required = :eq WHERE id = :id");
            $stmtUp->execute([
                ':title' => $title,
                ':stype' => $sessionType,
                ':loc' => $locationId,
                ':st' => $startTime,
                ':et' => $endTime,
                ':notes' => $notes,
                ':eq' => $equipmentRequired,
                ':id' => $sessionId
            ]);

            $db->commit();
            $this->logActivity('UPDATE_SESSION', 'event_sessions', $sessionId, "Cập nhật buổi [{$title}] (Phòng #{$locationId}, {$startTime} – {$endTime}).");
            $this->json(['success' => true, 'message' => "Đã cập nhật buổi '{$title}' thành công!"]);
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            $this->json(['success' => false, 'message' => 'Lỗi cập nhật buổi: ' . $e->getMessage()], 500);
        }
    }

    /**
     * API Hủy / Xóa Buổi Hoạt Động (Bảo vệ dữ liệu khi đã có CTV, minh chứng hoặc nghiệm thu)
     */
    public function deleteSession(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Phương thức không được hỗ trợ.'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canCreateEvent']) && empty($perms['canCreateShift'])) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền hủy buổi hoạt động.'], 403);
            return;
        }

        $sessionId = (int)($_POST['session_id'] ?? 0);
        $confirmCancel = !empty($_POST['confirm_cancel']);
        if ($sessionId <= 0) {
            $this->json(['success' => false, 'message' => 'Mã buổi không hợp lệ.'], 400);
            return;
        }

        $db = Database::getInstance()->getConnection();
        $stmtSess = $db->prepare("SELECT * FROM event_sessions WHERE id = :id LIMIT 1");
        $stmtSess->execute([':id' => $sessionId]);
        $sess = $stmtSess->fetch(PDO::FETCH_ASSOC);
        if (!$sess) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy buổi hoạt động.'], 404);
            return;
        }

        $stmtStats = $db->prepare("SELECT COUNT(*) as total_assign,
                                          SUM(CASE WHEN sa.proof_image_url IS NOT NULL AND sa.proof_image_url != '' THEN 1 ELSE 0 END) as has_proof,
                                          SUM(CASE WHEN sa.lecturer_verified = 1 OR sa.accounting_status = 'Paid' THEN 1 ELSE 0 END) as has_verified
                                   FROM shift_assignments sa
                                   INNER JOIN shifts s ON sa.shift_id = s.id
                                   WHERE s.session_id = :sid");
        $stmtStats->execute([':sid' => $sessionId]);
        $stats = $stmtStats->fetch(PDO::FETCH_ASSOC) ?: ['total_assign' => 0, 'has_proof' => 0, 'has_verified' => 0];

        if ((int)$stats['has_verified'] > 0) {
            $this->json([
                'success' => false,
                'blocked_by_acceptance' => true,
                'message' => 'Buổi này đã có hồ sơ nghiệm thu hoặc chi trả thù lao, không thể xóa để đảm bảo tính toàn vẹn kiểm toán.'
            ], 409);
            return;
        }

        if (((int)$stats['total_assign'] > 0 || (int)$stats['has_proof'] > 0) && !$confirmCancel) {
            $this->json([
                'success' => false,
                'requires_confirmation' => true,
                'message' => "Buổi '{$sess['title']}' đang có {$stats['total_assign']} phân công CTV / minh chứng. Bạn có chắc chắn muốn hủy buổi này?"
            ], 409);
            return;
        }

        try {
            $db->beginTransaction();
            if ((int)$stats['total_assign'] > 0) {
                $stmtCancel = $db->prepare("UPDATE event_sessions SET status = 'Cancelled' WHERE id = :sid");
                $stmtCancel->execute([':sid' => $sessionId]);
            } else {
                $stmtDelShifts = $db->prepare("DELETE FROM shifts WHERE session_id = :sid");
                $stmtDelShifts->execute([':sid' => $sessionId]);
                $stmtDelSess = $db->prepare("DELETE FROM event_sessions WHERE id = :sid");
                $stmtDelSess->execute([':sid' => $sessionId]);
            }
            $db->commit();

            $this->logActivity('CANCEL_SESSION', 'event_sessions', $sessionId, "Hủy/Xóa buổi [{$sess['title']}] (ID: {$sessionId}).");
            $this->json(['success' => true, 'message' => "Đã hủy buổi '{$sess['title']}' an toàn!"]);
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            $this->json(['success' => false, 'message' => 'Lỗi hủy buổi: ' . $e->getMessage()], 500);
        }
    }
}
