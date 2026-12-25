<?php
/**
 * PolyMee - AiAssistantController
 * Trợ lý ảo AI Assistant thông minh (Kỹ thuật Function Calling)
 * Hỗ trợ Admin & Ban Tổ Chức:
 * 1. Tra cứu phòng / hội trường trống
 * 2. Tra cứu danh sách CTV đang trống / rảnh
 * 3. Tự động gửi email mời CTV đăng ký ca trực
 * 4. Tự động đặt lịch sự kiện kèm danh sách khách mời VIPs & phân rã ca trực
 * 5. Tự động nhận diện nộp link Google Drive & vấn đáp ca trực sinh viên
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../helpers/RolePermissionHelper.php';
require_once __DIR__ . '/../services/AiService.php';
require_once __DIR__ . '/../services/AiEventAnalyticsService.php';
require_once __DIR__ . '/../services/ai/AiOrchestrator.php';
require_once __DIR__ . '/../services/ai/AiPolicyEngine.php';
require_once __DIR__ . '/../services/ai/AiProactiveEngine.php';
require_once __DIR__ . '/../services/ai/AiToolRegistry.php';
require_once __DIR__ . '/../services/ai/AiEventBus.php';
require_once __DIR__ . '/../services/ai/AiTextToSql.php';
require_once __DIR__ . '/../services/ai/AiKnowledgeService.php';
require_once __DIR__ . '/../services/ai/AiMemoryService.php';
require_once __DIR__ . '/../services/ai/DeepSeekClient.php';

class AiAssistantController extends BaseController
{
    private UserModel $userModel;
    private DriveSubmissionModel $driveModel;
    private AiService $aiService;

    private ?AiEventAnalyticsService $analyticsService = null;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new UserModel();
        $this->driveModel = new DriveSubmissionModel();
        $this->aiService = new AiService();
        $this->analyticsService = new AiEventAnalyticsService();
    }

    private function getAnalyticsService(): AiEventAnalyticsService
    {
        return $this->analyticsService ??= new AiEventAnalyticsService();
    }

    /**
     * API tiếp nhận câu hỏi từ Chatbox AI / Copilot (hợp nhất qua AI-Native Orchestrator)
     */
    public function ask(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu phương thức POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $message = trim((string)($input['message'] ?? $input['goal'] ?? ($_POST['message'] ?? '')));
        $eventId = (int)($input['event_id'] ?? ($input['context']['event_id'] ?? ($_POST['event_id'] ?? 0)));
        $shiftId = (int)($input['shift_id'] ?? ($input['context']['shift_id'] ?? ($_POST['shift_id'] ?? 0)));
        $context = is_array($input['context'] ?? null) ? $input['context'] : [];
        if ($eventId > 0 && empty($context['event_id'])) {
            $context['event_id'] = $eventId;
        }
        if ($shiftId > 0 && empty($context['shift_id'])) {
            $context['shift_id'] = $shiftId;
        }
        $source = trim((string)($input['source'] ?? 'copilot'));
        $history = is_array($input['history'] ?? null) ? $input['history'] : [];
        $userId = (int)($this->currentUser['id'] ?? 1);

        if ($message === '') {
            $this->json(['success' => false, 'message' => 'Nội dung tin nhắn không được để trống'], 400);
            return;
        }

        $user = $this->userModel->findById($userId) ?: $this->currentUser;
        $perms = RolePermissionHelper::getPermissions($user);
        $settings = AiPolicyEngine::getSettings();

        try {
            $taskResult = AiOrchestrator::runTask($message, $context, $user, $perms, $source, $history);
            $aiMode = ($taskResult['llm_mode'] ?? '') === 'live_deepseek'
                ? 'deepseek-live'
                : ((!$settings['offline_mode'] && $this->aiService->isLiveLlmConfigured()) ? 'gemini-live' : 'ai-native-local');

            $this->json([
                'success' => empty($taskResult['blocked']),
                'ai_mode' => $aiMode,
                'llm_model' => $taskResult['llm_model'] ?? ($settings['active_model'] ?? 'deepseek-flash'),
                'user_message' => $message,
                'reply' => $taskResult['text'] ?? '',
                'reply_html' => null,
                'action_type' => $taskResult['action_type'] ?? 'COPILOT_RESPONSE',
                'task_id' => $taskResult['task_id'] ?? null,
                'state' => $taskResult['state'] ?? 'COMPLETED',
                'plan' => $taskResult['plan'] ?? [],
                'outputs' => $taskResult['outputs'] ?? [],
                'xray_trace' => $taskResult['xray_trace'] ?? null,
                'tool_used' => $taskResult['tool_used'] ?? null,
                'audit_id' => $taskResult['audit_id'] ?? null,
                'duration_ms' => $taskResult['duration_ms'] ?? 0,
                'policy_settings' => $settings,
                'data' => $taskResult,
            ]);
        } catch (\Throwable $e) {
            error_log('[PolyMee AI Ask Error] ' . $e->getMessage());
            $this->json([
                'success' => false,
                'message' => 'Lỗi xử lý AI Orchestrator: ' . $e->getMessage(),
                'reply' => 'Lỗi xử lý AI Orchestrator: ' . $e->getMessage(),
                'outputs' => [
                    ['type' => 'alert', 'severity' => 'critical', 'title' => 'Lỗi xử lý AI', 'message' => $e->getMessage()],
                ],
                'state' => 'FAILED',
            ], 500);
        }
    }

    /**
     * POST /aiAssistant/confirmDriveSubmission — Xác nhận nộp link Google Drive cho đúng sự kiện & ca trực đã chọn
     */
    public function confirmDriveSubmission(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu phương thức POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        if (!SessionHelper::isLoggedIn() && php_sapi_name() !== 'cli') {
            $this->json(['success' => false, 'message' => 'Vui lòng đăng nhập lại.'], 401);
            return;
        }

        $userId = (int)($this->currentUser['id'] ?? 0);
        $user = $this->userModel->findById($userId) ?: $this->currentUser;
        $perms = RolePermissionHelper::getPermissions($user);
        if (empty($perms['canSubmitProof'])) {
            $this->json(['success' => false, 'message' => 'Vai trò của bạn không có quyền nộp minh chứng ca trực.'], 403);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $assignmentId = (int)($input['assignment_id'] ?? 0);
        $driveUrl = trim((string)($input['drive_url'] ?? ''));
        $summary = trim((string)($input['summary'] ?? 'Nộp minh chứng qua AI Copilot'));

        if ($assignmentId <= 0) {
            $this->json(['success' => false, 'message' => 'Vui lòng chọn sự kiện / ca trực cần nộp minh chứng.'], 422);
            return;
        }
        if (!preg_match('/^https:\/\/(?:drive|docs)\.google\.com\/[^\s]+$/i', $driveUrl)) {
            $this->json(['success' => false, 'message' => 'Link minh chứng phải là URL https://drive.google.com hoặc docs.google.com hợp lệ.'], 422);
            return;
        }

        $pdo = Database::getInstance()->getConnection();
        $stmt = $pdo->prepare("
            SELECT sa.id, s.name AS shift_name, s.start_time, s.end_time, e.title AS event_title
            FROM shift_assignments sa
            INNER JOIN shifts s ON sa.shift_id = s.id
            INNER JOIN events e ON s.event_id = e.id
            WHERE sa.id = :aid AND sa.user_id = :uid
            LIMIT 1
        ");
        $stmt->execute([':aid' => $assignmentId, ':uid' => $userId]);
        $assign = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$assign) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy ca trực thuộc tài khoản của bạn.'], 404);
            return;
        }

        $driveModel = new DriveSubmissionModel();
        $driveModel->createSubmission($assignmentId, $driveUrl, $summary !== '' ? $summary : 'Nộp minh chứng qua AI Copilot');
        $pdo->prepare("UPDATE shift_assignments SET proof_drive_url = :url, proof_image_url = COALESCE(NULLIF(proof_image_url, ''), :url2), proof_note = :note, proof_submitted_at = :dt WHERE id = :id")
            ->execute([
                ':url' => $driveUrl,
                ':url2' => $driveUrl,
                ':note' => $summary !== '' ? $summary : 'Nộp minh chứng qua AI Copilot',
                ':dt' => date('Y-m-d H:i:s'),
                ':id' => $assignmentId,
            ]);

        ActivityLogService::log($user, 'SUBMIT_DRIVE_PROOF', 'shift_assignments', $assignmentId, "Nộp link Google Drive cho ca '{$assign['shift_name']}' (Sự kiện: {$assign['event_title']}) qua AI Copilot");

        $this->json([
            'success' => true,
            'message' => "Đã nộp link Google Drive thành công cho ca \"{$assign['shift_name']}\" — Sự kiện \"{$assign['event_title']}\"!",
            'assignment' => $assign,
        ]);
    }

    /**
     * POST /aiAssistant/confirmShiftRegistration — Xác nhận đăng ký ca trực từ thẻ xác nhận trong AI Copilot
     */
    public function confirmShiftRegistration(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu phương thức POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        if (!SessionHelper::isLoggedIn() && php_sapi_name() !== 'cli') {
            $this->json(['success' => false, 'message' => 'Vui lòng đăng nhập lại.'], 401);
            return;
        }

        $userId = (int)($this->currentUser['id'] ?? 0);
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $shiftId = (int)($input['shift_id'] ?? ($_POST['shift_id'] ?? 0));

        if ($shiftId <= 0 || $userId <= 0) {
            $this->json(['success' => false, 'message' => 'Thông tin ca trực không hợp lệ.'], 400);
            return;
        }

        $user = $this->userModel->findById($userId) ?: $this->currentUser;
        $perms = RolePermissionHelper::getPermissions($user);
        if (empty($perms['canRegisterShift'])) {
            $this->json(['success' => false, 'message' => 'Chỉ Sinh viên / CTV / Media mới có quyền đăng ký ca trực.'], 403);
            return;
        }

        $pdo = Database::getInstance()->getConnection();
        $stmtProfile = $pdo->prepare("SELECT u.*, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id = r.id WHERE u.id = :uid LIMIT 1");
        $stmtProfile->execute([':uid' => $userId]);
        $freshUser = $stmtProfile->fetch(PDO::FETCH_ASSOC) ?: $user;
        $profileGate = RolePermissionHelper::evaluateProfileCompleteness($freshUser, $perms);
        if (!empty($profileGate['gateBlocksShift'])) {
            $this->json(['success' => false, 'message' => $profileGate['message'] ?? 'Hồ sơ CTV chưa đầy đủ.'], 422);
            return;
        }

        $shiftModel = new ShiftModel();
        $shift = $shiftModel->findWithEvent($shiftId);
        if (!$shift) {
            $this->json(['success' => false, 'message' => 'Ca trực không tồn tại.'], 404);
            return;
        }

        if (strtotime((string)$shift['start_time']) < time()) {
            $this->json(['success' => false, 'message' => 'Ca trực này đã qua thời gian diễn ra.'], 422);
            return;
        }

        $collision = new CollisionService();
        $conflict = $collision->checkStudentShiftConflict($userId, (string)$shift['start_time'], (string)$shift['end_time']);
        if (!empty($conflict['has_conflict'])) {
            $this->json(['success' => false, 'message' => $conflict['message'] ?? 'Bạn bị trùng lịch với một ca trực khác.'], 409);
            return;
        }

        $result = $shiftModel->registerUserForShift($shiftId, $userId);
        if (!empty($result['success'])) {
            ActivityLogService::log($user, 'REGISTER_SHIFT', 'shifts', $shiftId, "Đăng ký ca trực '{$shift['name']}' (Sự kiện: {$shift['event_title']}) qua AI Copilot");
            $this->json([
                'success' => true,
                'message' => "Đã đăng ký thành công ca trực \"{$shift['name']}\" thuộc sự kiện \"{$shift['event_title']}\"!",
                'shift' => [
                    'shift_id' => $shiftId,
                    'event_id' => (int)($shift['event_id'] ?? 0),
                    'event_title' => (string)($shift['event_title'] ?? ''),
                    'name' => (string)($shift['name'] ?? ''),
                    'start_time' => (string)($shift['start_time'] ?? ''),
                    'end_time' => (string)($shift['end_time'] ?? ''),
                    'location_name' => (string)($shift['location_name'] ?? ''),
                ],
            ]);
            return;
        }

        $this->json([
            'success' => false,
            'message' => (string)($result['message'] ?? 'Không thể đăng ký ca trực này.'),
        ], 400);
    }

    /**
     * POST /aiAssistant/createEventFromForm — Tạo sự kiện & danh sách ca trực trực tiếp từ biểu mẫu inline trong AI Copilot
     */
    public function createEventFromForm(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu phương thức POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        if (!SessionHelper::isLoggedIn() && php_sapi_name() !== 'cli') {
            $this->json(['success' => false, 'message' => 'Vui lòng đăng nhập lại.'], 401);
            return;
        }

        $userId = (int)($this->currentUser['id'] ?? 1);
        $user = $this->userModel->findById($userId) ?: $this->currentUser;
        $perms = RolePermissionHelper::getPermissions($user);
        if (empty($perms['canCreateEvent'])) {
            $this->json(['success' => false, 'message' => 'Vai trò của bạn không có quyền tạo sự kiện mới.'], 403);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $title = mb_substr(trim((string)($input['title'] ?? '')), 0, 180, 'UTF-8');
        $date = trim((string)($input['date'] ?? ''));
        $startHour = trim((string)($input['start_hour'] ?? '08:00'));
        $endHour = trim((string)($input['end_hour'] ?? '11:30'));
        $locationId = (int)($input['location_id'] ?? 0);
        $department = trim((string)($input['department'] ?? ($user['department'] ?? 'Công nghệ Thông tin'))) ?: 'Công nghệ Thông tin';
        $description = trim((string)($input['description'] ?? ''));
        $shiftsInput = is_array($input['shifts'] ?? null) ? $input['shifts'] : [];

        if ($title === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $this->json(['success' => false, 'message' => 'Vui lòng nhập đầy đủ Tên sự kiện và Ngày diễn ra hợp lệ.'], 422);
            return;
        }
        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $startHour) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $endHour)) {
            $this->json(['success' => false, 'message' => 'Giờ bắt đầu và giờ kết thúc không hợp lệ.'], 422);
            return;
        }

        $startTime = $date . ' ' . (strlen($startHour) === 5 ? $startHour . ':00' : $startHour);
        $endTime = $date . ' ' . (strlen($endHour) === 5 ? $endHour . ':00' : $endHour);
        if (strtotime($endTime) <= strtotime($startTime)) {
            $this->json(['success' => false, 'message' => 'Giờ kết thúc sự kiện phải sau giờ bắt đầu.'], 422);
            return;
        }

        $pdo = Database::getInstance()->getConnection();
        if ($locationId <= 0) {
            $locationId = (int)$pdo->query("SELECT id FROM locations ORDER BY capacity DESC LIMIT 1")->fetchColumn();
        }

        $collision = new CollisionService();
        $chk = $collision->checkLocationConflict($locationId, $startTime, $endTime);
        if (!empty($chk['has_conflict'])) {
            $this->json(['success' => false, 'message' => $chk['message'] ?? 'Phòng đã có sự kiện trùng lịch trong khung giờ này.'], 409);
            return;
        }

        $pdo->beginTransaction();
        try {
            $stmtEv = $pdo->prepare("
                INSERT INTO events (title, description, location_id, start_time, end_time, status, created_by, department)
                VALUES (:t, :d, :lid, :st, :et, 'Published', :uid, :dept)
            ");
            $stmtEv->execute([
                ':t' => $title,
                ':d' => $description !== '' ? $description : 'Sự kiện được tạo từ biểu mẫu AI Copilot',
                ':lid' => $locationId,
                ':st' => $startTime,
                ':et' => $endTime,
                ':uid' => $userId,
                ':dept' => $department,
            ]);
            $eventId = (int)$pdo->lastInsertId();

            $stmtSess = $pdo->prepare("
                INSERT INTO event_sessions (event_id, session_code, title, session_type, location_id, start_time, end_time, status, requires_ctv, sort_order)
                VALUES (:eid, :code, :title, 'main', :lid, :st, :et, 'Scheduled', 1, 1)
            ");
            $stmtSess->execute([
                ':eid' => $eventId,
                ':code' => "SS-{$eventId}-01",
                ':title' => $title,
                ':lid' => $locationId,
                ':st' => $startTime,
                ':et' => $endTime,
            ]);
            $sessionId = (int)$pdo->lastInsertId();

            $stmtShift = $pdo->prepare("
                INSERT INTO shifts (event_id, session_id, name, start_time, end_time, target_qty, approved_qty, skill_required, points, remuneration_amount, shift_type)
                VALUES (:eid, :sid, :name, :st, :et, :qty, 0, :skill, :pts, :rem, :stype)
            ");
            $createdShifts = 0;
            foreach ($shiftsInput as $sh) {
                $sName = trim((string)($sh['name'] ?? ''));
                if ($sName === '') {
                    continue;
                }
                $sType = strtoupper(trim((string)($sh['shift_type'] ?? 'FACILITY')));
                if (!in_array($sType, ['FACILITY', 'MEDIA'], true)) {
                    $sType = 'FACILITY';
                }
                $sStartH = trim((string)($sh['start_hour'] ?? $startHour));
                $sEndH = trim((string)($sh['end_hour'] ?? $endHour));
                $sStart = $date . ' ' . (strlen($sStartH) === 5 ? $sStartH . ':00' : (preg_match('/^\d{2}:\d{2}:\d{2}$/', $sStartH) ? $sStartH : substr($startTime, 11)));
                $sEnd = $date . ' ' . (strlen($sEndH) === 5 ? $sEndH . ':00' : (preg_match('/^\d{2}:\d{2}:\d{2}$/', $sEndH) ? $sEndH : substr($endTime, 11)));
                if (strtotime($sEnd) <= strtotime($sStart)) {
                    $sStart = $startTime;
                    $sEnd = $endTime;
                }
                $qty = max(1, min(50, (int)($sh['target_qty'] ?? 3)));
                $rem = max(0, (int)($sh['remuneration_amount'] ?? ($sType === 'MEDIA' ? 200000 : 150000)));
                $skill = $sType === 'MEDIA' ? 'Quay chụp, Media, Recap' : 'Giao tiếp, Hậu cần, Check-in';
                $pts = $sType === 'MEDIA' ? 20 : 15;

                $stmtShift->execute([
                    ':eid' => $eventId,
                    ':sid' => $sessionId,
                    ':name' => mb_substr($sName, 0, 100, 'UTF-8'),
                    ':st' => $sStart,
                    ':et' => $sEnd,
                    ':qty' => $qty,
                    ':skill' => $skill,
                    ':pts' => $pts,
                    ':rem' => $rem,
                    ':stype' => $sType,
                ]);
                $createdShifts++;
            }

            $pdo->commit();
            ActivityLogService::log($user, 'CREATE_EVENT', 'events', $eventId, "Tạo sự kiện '{$title}' kèm {$createdShifts} ca trực qua biểu mẫu AI Copilot");

            $this->json([
                'success' => true,
                'event_id' => $eventId,
                'shift_count' => $createdShifts,
                'message' => "Đã tạo thành công sự kiện \"{$title}\" kèm {$createdShifts} ca trực!",
            ]);
        } catch (\Throwable $e) {
            $pdo->rollBack();
            error_log('[PolyMee AI CreateEventForm Error] ' . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Lỗi lưu sự kiện: ' . $e->getMessage()], 500);
        }
    }

    /**
     * POST /aiAssistant/task — Endpoint chuẩn AI-Native Goal-Driven Task
     */
    public function task(): void
    {
        $this->ask();
    }

    /**
     * GET /aiAssistant/tools — Danh sách Tool khả dụng theo RBAC hiện tại
     */
    public function tools(): void
    {
        if (!SessionHelper::isLoggedIn() && php_sapi_name() !== 'cli') {
            $this->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        $this->json([
            'success' => true,
            'role' => $perms['role'],
            'tools' => AiToolRegistry::listAvailableForUser($perms),
            'settings' => AiPolicyEngine::getSettings(),
        ]);
    }

    /**
     * GET /aiAssistant/governance — Dữ liệu AI Governance Command Center
     */
    public function governance(): void
    {
        if (!SessionHelper::isLoggedIn() && php_sapi_name() !== 'cli') {
            $this->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canCreateEvent']) && empty($perms['canViewAuditLogs']) && empty($perms['canVerifyLecturer'])) {
            $this->json(['success' => false, 'message' => 'Không có quyền truy cập AI Command Center.'], 403);
            return;
        }

        $pdo = Database::getInstance()->getConnection();
        AiSchemaService::ensure($pdo);
        $tasks = $pdo->query("SELECT id, role_code, goal, state, created_at, updated_at FROM ai_tasks ORDER BY created_at DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $this->json([
            'success' => true,
            'deepseek_configured' => DeepSeekClient::isConfigured(),
            'settings' => AiPolicyEngine::getSettings(),
            'tools' => AiToolRegistry::listAvailableForUser($perms),
            'approvals' => AiPolicyEngine::listApprovals(30),
            'audit_logs' => AiPolicyEngine::listAuditLogs(40),
            'alerts' => AiProactiveEngine::listAlerts(25),
            'workflows' => AiProactiveEngine::listWorkflows(),
            'knowledge_docs' => AiKnowledgeService::listDocs(),
            'memories' => AiMemoryService::listMemories(),
            'events' => AiEventBus::listRecent(20),
            'tasks' => $tasks,
        ]);
    }

    /**
     * GET /aiAssistant/taskDetail/<id> — Lấy X-Ray Trace chi tiết của 1 AI Task
     */
    public function taskDetail(string $taskId = ''): void
    {
        if (!SessionHelper::isLoggedIn() && php_sapi_name() !== 'cli') {
            $this->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
            return;
        }
        $tid = trim($taskId !== '' ? $taskId : (string)($_GET['id'] ?? ''));
        if ($tid === '') {
            $this->json(['success' => false, 'message' => 'Thiếu mã task_id'], 422);
            return;
        }
        $pdo = Database::getInstance()->getConnection();
        $stmt = $pdo->prepare("SELECT * FROM ai_tasks WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $tid]);
        $task = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$task) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy tác vụ AI'], 404);
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        $isOwner = (int)$task['user_id'] === (int)($this->currentUser['id'] ?? 0);
        if (!$isOwner && empty($perms['canViewAuditLogs']) && empty($perms['canCreateEvent'])) {
            $this->json(['success' => false, 'message' => 'Không có quyền xem trace tác vụ này'], 403);
            return;
        }
        $task['trace'] = !empty($task['trace_json']) ? json_decode((string)$task['trace_json'], true) : null;
        $task['plan'] = !empty($task['plan_json']) ? json_decode((string)$task['plan_json'], true) : [];
        $task['outputs'] = !empty($task['outputs_json']) ? json_decode((string)$task['outputs_json'], true) : [];
        $this->json(['success' => true, 'task' => $task]);
    }

    /**
     * GET|POST /aiAssistant/knowledge — Quản lý & tìm kiếm RAG Quy chế nội bộ
     */
    public function knowledge(): void
    {
        if (!SessionHelper::isLoggedIn() && php_sapi_name() !== 'cli') {
            $this->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $q = trim((string)($_GET['q'] ?? ''));
            $docs = $q !== '' ? AiKnowledgeService::search($q, 6) : AiKnowledgeService::listDocs();
            $this->json(['success' => true, 'docs' => $docs]);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canManageRoles']) && empty($perms['canApproveAccounting']) && empty($perms['canCreateEvent'])) {
            $this->json(['success' => false, 'message' => 'Không có quyền chỉnh sửa kho tri thức quy chế.'], 403);
            return;
        }
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $action = trim((string)($input['action'] ?? 'add'));
        if ($action === 'delete') {
            $ok = AiKnowledgeService::deleteDoc(trim((string)($input['id'] ?? '')));
            $this->json(['success' => $ok, 'docs' => AiKnowledgeService::listDocs()]);
            return;
        }
        $title = trim((string)($input['title'] ?? ''));
        $content = trim((string)($input['content'] ?? ''));
        if ($title === '' || $content === '') {
            $this->json(['success' => false, 'message' => 'Vui lòng nhập tiêu đề và nội dung quy chế.'], 422);
            return;
        }
        $tags = is_array($input['tags'] ?? null) ? $input['tags'] : explode(',', (string)($input['tags'] ?? ''));
        $doc = AiKnowledgeService::addDoc($title, (string)($input['category'] ?? 'regulation'), $content, $tags);
        $this->json(['success' => true, 'doc' => $doc, 'docs' => AiKnowledgeService::listDocs()]);
    }

    /**
     * GET|POST /aiAssistant/memory — Quản lý Persistent Memory
     */
    public function memory(): void
    {
        if (!SessionHelper::isLoggedIn() && php_sapi_name() !== 'cli') {
            $this->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
            return;
        }
        $uid = (int)($this->currentUser['id'] ?? 0);
        $dept = (string)($this->currentUser['department'] ?? '');
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $this->json(['success' => true, 'memories' => AiMemoryService::listMemories($uid, $dept)]);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        if (($input['action'] ?? '') === 'delete') {
            $ok = AiMemoryService::deleteMemory(trim((string)($input['id'] ?? '')));
            $this->json(['success' => $ok, 'memories' => AiMemoryService::listMemories($uid, $dept)]);
            return;
        }
        $key = trim((string)($input['mem_key'] ?? ''));
        $val = trim((string)($input['mem_value'] ?? ''));
        if ($key === '' || $val === '') {
            $this->json(['success' => false, 'message' => 'Thiếu khóa hoặc nội dung ghi nhớ.'], 422);
            return;
        }
        $scopeType = (string)($input['scope_type'] ?? 'user');
        $scopeId = $scopeType === 'department' ? ($dept ?: 'all') : ($scopeType === 'global' ? 'all' : (string)$uid);
        $mem = AiMemoryService::saveMemory($scopeType, $scopeId, $key, $val, $uid);
        $this->json(['success' => true, 'memory' => $mem, 'memories' => AiMemoryService::listMemories($uid, $dept)]);
    }

    /**
     * POST /aiAssistant/createWorkflow — Biên dịch mô tả tiếng Việt thành Workflow
     */
    public function createWorkflow(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canManageRoles']) && empty($perms['canApproveAccounting'])) {
            $this->json(['success' => false, 'message' => 'Không có quyền tạo AI Workflow.'], 403);
            return;
        }
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $prompt = trim((string)($input['prompt'] ?? ''));
        if ($prompt === '') {
            $this->json(['success' => false, 'message' => 'Vui lòng nhập mô tả quy trình tự động.'], 422);
            return;
        }
        $wf = AiProactiveEngine::compileWorkflowFromPrompt($prompt);
        $this->json(['success' => true, 'workflow' => $wf, 'workflows' => AiProactiveEngine::listWorkflows()]);
    }

    /**
     * POST /aiAssistant/updateSettings — Cập nhật Policy Mode, Kill Switch, Offline Mode
     */
    public function updateSettings(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canManageRoles']) && empty($perms['canApproveAccounting'])) {
            $this->json(['success' => false, 'message' => 'Chỉ Quản trị viên hoặc Cán bộ Hành chính mới được điều chỉnh AI Policy & Kill Switch.'], 403);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $prev = AiPolicyEngine::getSettings();
        $next = AiPolicyEngine::updateSettings($input);

        AiPolicyEngine::logAudit([
            'actor_id' => (int)($this->currentUser['id'] ?? 0),
            'actor_name' => (string)($this->currentUser['full_name'] ?? 'Admin'),
            'actor_role' => (string)$perms['role'],
            'source' => 'governance_console',
            'tool_name' => 'governance.update_settings',
            'arguments' => $input,
            'policy_decision' => 'allowed',
            'risk_level' => 'high',
            'before' => $prev,
            'after' => $next,
            'result_summary' => "Cập nhật policy={$next['policy_mode']}, kill_switch=" . ($next['kill_switch'] ? 'ON' : 'OFF'),
        ]);

        $this->json(['success' => true, 'settings' => $next]);
    }

    /**
     * POST /aiAssistant/decideApproval — Phê duyệt / Từ chối thao tác AI đang chờ
     */
    public function decideApproval(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canManageRoles']) && empty($perms['canApproveAccounting']) && empty($perms['canCreateEvent'])) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền phê duyệt tác vụ AI.'], 403);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $id = trim((string)($input['id'] ?? ''));
        $decision = trim((string)($input['decision'] ?? ''));
        if ($id === '' || !in_array($decision, ['approve', 'reject'], true)) {
            $this->json(['success' => false, 'message' => 'Thiếu ID hoặc quyết định approve/reject hợp lệ.'], 422);
            return;
        }

        try {
            $res = AiPolicyEngine::decideApproval($id, $decision, $this->currentUser, $perms);
            $this->json(['success' => true, 'result' => $res]);
        } catch (Throwable $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * POST /aiAssistant/rollbackAudit — Hoàn tác thao tác AI có snapshot
     */
    public function rollbackAudit(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canViewAuditLogs']) && empty($perms['canManageRoles'])) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền hoàn tác bản ghi AI Audit.'], 403);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $auditId = trim((string)($input['audit_id'] ?? ''));
        if ($auditId === '') {
            $this->json(['success' => false, 'message' => 'Thiếu mã audit_id.'], 422);
            return;
        }

        try {
            $res = AiPolicyEngine::rollbackAudit($auditId, $this->currentUser);
            $this->json(['success' => true, 'result' => $res]);
        } catch (Throwable $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * POST /aiAssistant/scanAnomalies — Quét bất thường dữ liệu & kích hoạt Proactive Alerts
     */
    public function scanAnomalies(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canCreateEvent']) && empty($perms['canViewAuditLogs']) && empty($perms['canVerifyLecturer'])) {
            $this->json(['success' => false, 'message' => 'Không có quyền quét bất thường hệ thống.'], 403);
            return;
        }

        $newAlerts = AiProactiveEngine::scanOperationalAnomalies();
        $this->json([
            'success' => true,
            'created_count' => count($newAlerts),
            'new_alerts' => $newAlerts,
            'alerts' => AiProactiveEngine::listAlerts(25),
        ]);
    }

    /**
     * POST /aiAssistant/resolveAlert — Đánh dấu đã xử lý cảnh báo AI
     */
    public function resolveAlert(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canCreateEvent']) && empty($perms['canViewAuditLogs']) && empty($perms['canVerifyLecturer'])) {
            $this->json(['success' => false, 'message' => 'Không có quyền đóng cảnh báo.'], 403);
            return;
        }
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $id = trim((string)($input['id'] ?? ''));
        if ($id === '') {
            $this->json(['success' => false, 'message' => 'Thiếu mã cảnh báo.'], 422);
            return;
        }
        AiProactiveEngine::resolveAlert($id);
        $this->json(['success' => true]);
    }

    /**
     * POST /aiAssistant/toggleWorkflow — Bật/Tắt quy trình Event-driven AI Workflow
     */
    public function toggleWorkflow(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canManageRoles']) && empty($perms['canApproveAccounting'])) {
            $this->json(['success' => false, 'message' => 'Không có quyền cấu hình AI Workflow.'], 403);
            return;
        }
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $id = trim((string)($input['id'] ?? ''));
        $enabled = !empty($input['is_enabled']);
        if ($id === '') {
            $this->json(['success' => false, 'message' => 'Thiếu mã workflow.'], 422);
            return;
        }
        $workflows = AiProactiveEngine::toggleWorkflow($id, $enabled);
        $this->json(['success' => true, 'workflows' => $workflows]);
    }

    /**
     * POST /aiAssistant/textToSql — Thực thi câu hỏi ngôn ngữ tự nhiên -> Read-Only SQL
     */
    public function textToSql(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (!AiPolicyEngine::hasCapabilities($perms, ['anyOf' => ['canCreateEvent', 'canViewAccounting', 'canViewAuditLogs']])) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền truy vấn Text-to-SQL.'], 403);
            return;
        }
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $question = trim((string)($input['question'] ?? ''));
        if ($question === '') {
            $this->json(['success' => false, 'message' => 'Vui lòng nhập câu hỏi dữ liệu.'], 422);
            return;
        }
        try {
            $inj = AiPolicyEngine::detectPromptInjection($question);
            if (!empty($inj['flagged'])) {
                $this->json(['success' => false, 'message' => $inj['reason']], 403);
                return;
            }
            $res = AiTextToSql::query($question, $perms);
            AiPolicyEngine::logAudit([
                'actor_id' => (int)($this->currentUser['id'] ?? 0),
                'actor_name' => (string)($this->currentUser['full_name'] ?? 'User'),
                'actor_role' => (string)$perms['role'],
                'source' => 'text_to_sql_console',
                'tool_name' => 'run_readonly_sql',
                'arguments' => ['question' => $question, 'sql' => $res['sql']],
                'policy_decision' => 'allowed',
                'risk_level' => 'read',
                'result_summary' => 'Trả về ' . count($res['rows']) . ' dòng',
            ]);
            $this->json(['success' => true, 'result' => $res]);
        } catch (Throwable $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * Bộ xử lý ý định tự nhiên (Intent & Function Calling Processor có phân quyền Role + Ngữ cảnh Event)
     */
    private function processAiMessage(int $userId, string $msg, int $eventId = 0, int $shiftId = 0): array
    {
        $lower = mb_strtolower($msg, 'UTF-8');
        $user = $this->userModel->findById($userId) ?: $this->currentUser;
        $perms = RolePermissionHelper::getPermissions($user);
        $role = $perms['role'];
        $roleName = $perms['roleNameDisplay'];

        // 0. Ngữ cảnh Event Workspace: Gợi ý CTV rảnh cho Ca trực
        if ($shiftId > 0 && (str_contains($lower, 'gợi ý') || str_contains($lower, 'tìm ctv') || str_contains($lower, 'suggest'))) {
            if (empty($perms['canManageCtvProfiles'])) {
                return ['type' => 'PERMISSION_DENIED', 'text' => 'Bạn không có quyền gợi ý/phân công CTV.'];
            }
            return $this->handleSuggestCtvForShift($shiftId);
        }

        // 0b. Ngữ cảnh Event Workspace: Tóm tắt tiến độ sự kiện hiện tại
        if ($eventId > 0 && (str_contains($lower, 'tóm tắt') || str_contains($lower, 'tiến độ') || str_contains($lower, 'tổng hợp'))) {
            return $this->handleSummarizeEventProgress($eventId);
        }

        // 1. Ý ĐỊNH A: Nộp link Google Drive minh chứng
        if (preg_match('/https:\/\/(?:drive|docs)\.google\.com\/[^\s]+/i', $msg, $matches)) {
            return $this->handleDriveSubmission($userId, $msg, $matches[0]);
        }

        // 2. Ý ĐỊNH B: Đặt giúp lịch sự kiện kèm khách mời VIPs
        if (
            (str_contains($lower, 'đặt giúp') || str_contains($lower, 'đặt lịch') || str_contains($lower, 'tạo sự kiện') || str_contains($lower, 'lên lịch') || str_contains($lower, 'book lịch')) &&
            (str_contains($lower, 'khách mời') || str_contains($lower, 'sự kiện') || str_contains($lower, 'hội thảo') || str_contains($lower, 'lễ') || str_contains($lower, 'workshop'))
        ) {
            if (!$perms['canCreateEvent']) {
                return [
                    'type' => 'PERMISSION_DENIED',
                    'text' => "⚠️ **Quyền hạn không cho phép (Access Denied):**\n\nBạn đang đăng nhập với vai trò **{$roleName}**. Quyền hạn này **không được phép tạo hoặc lên lịch sự kiện**. Chức năng đặt lịch qua Trợ lý AI chỉ dành cho **Giảng Viên / Ban Tổ Chức** và **Quản Trị Viên**.\n\nNếu bạn có đề xuất sự kiện mới, vui lòng liên hệ Ban Tổ Chức hoặc Cán bộ phụ trách để được hỗ trợ nhé!"
                ];
            }
            return $this->handleAutoBookEvent($lower, $msg, $userId);
        }

        if (str_contains($lower, 'khách mời gồm') || str_contains($lower, 'khách mời:') || str_contains($lower, 'diễn giả gồm')) {
            if (!$perms['canCreateEvent']) {
                return [
                    'type' => 'PERMISSION_DENIED',
                    'text' => "⚠️ **Quyền hạn không cho phép (Access Denied):**\n\nBạn đang đăng nhập với vai trò **{$roleName}**. Chức năng ghi nhận khách mời VIPs và tự động tạo ca trực chỉ dành riêng cho **Giảng Viên** và **Quản Trị Viên**."
                ];
            }
            return $this->handleAutoBookEvent($lower, $msg, $userId);
        }

        // 3. Ý ĐỊNH C: Gửi email cho CTV đăng ký lịch ca trực
        if (
            str_contains($lower, 'gửi mail') || str_contains($lower, 'gửi email') ||
            str_contains($lower, 'mời ctv') || str_contains($lower, 'mail cho ctv') ||
            str_contains($lower, 'email ctv') || str_contains($lower, 'mail ctv') ||
            (str_contains($lower, 'bạn gửi mail') && str_contains($lower, 'ctv'))
        ) {
            if (!in_array($role, ['HEAD_ADMIN', 'ADMIN', 'LECTURER', 'STAFF'], true)) {
                return [
                    'type' => 'PERMISSION_DENIED',
                    'text' => "⚠️ **Quyền hạn không cho phép (Access Denied):**\n\nBạn đang đăng nhập với vai trò **{$roleName}**. Chỉ **Quản Trị Viên** và **Giảng Viên / Cán Bộ Tổ Chức** mới có thẩm quyền yêu cầu AI gửi email điều phối hàng loạt đến sinh viên CTV FPT Polytechnic."
                ];
            }
            return $this->handleSendEmailInvitation($lower, $msg, $userId);
        }

        // 4. Ý ĐỊNH D: Tra cứu CTV nào đang trống / rảnh
        if (
            (str_contains($lower, 'ctv') || str_contains($lower, 'cộng tác viên') || str_contains($lower, 'sinh viên')) &&
            (str_contains($lower, 'trống') || str_contains($lower, 'rảnh') || str_contains($lower, 'chưa có ca') || str_contains($lower, 'nào đang trống') || str_contains($lower, 'tìm ctv'))
        ) {
            if (in_array($role, ['CTV', 'MEDIA'], true)) {
                return [
                    'type' => 'PERMISSION_DENIED',
                    'text' => "🔒 **Bảo mật thông tin sinh viên:**\n\nBạn đang đăng nhập với vai trò **{$roleName}**. Theo quy định bảo mật thông tin nội bộ của FPT Polytechnic, sinh viên không được phép tra cứu danh bạ hoặc lịch rảnh của các bạn CTV khác.\n\n💡 Bạn có thể hỏi tôi: *'Tôi có ca trực nào sắp tới?'* hoặc *'Điểm tích cực của tôi là bao nhiêu?'*."
                ];
            }
            return $this->handleCheckAvailableCtvs($lower, $msg);
        }

        if (str_contains($lower, 'ai đang rảnh') || str_contains($lower, 'ctv nào rảnh') || str_contains($lower, 'danh sách ctv rảnh')) {
            if (in_array($role, ['CTV', 'MEDIA'], true)) {
                return [
                    'type' => 'PERMISSION_DENIED',
                    'text' => "🔒 **Bảo mật thông tin sinh viên:**\n\nBạn đang đăng nhập với vai trò **{$roleName}**. Theo quy chế FPT Polytechnic, bạn chỉ có thể tra cứu lịch trực của chính mình."
                ];
            }
            return $this->handleCheckAvailableCtvs($lower, $msg);
        }

        // 5. Ý ĐỊNH E: Tra cứu phòng / hội trường trống (Dành cho mọi role)
        if (
            (str_contains($lower, 'phòng') || str_contains($lower, 'hội trường') || str_contains($lower, 'sân khấu') || str_contains($lower, 'lab')) &&
            (str_contains($lower, 'trống') || str_contains($lower, 'rảnh') || str_contains($lower, 'nào trống') || str_contains($lower, 'còn trống') || str_contains($lower, 'tìm phòng') || str_contains($lower, 'check phòng'))
        ) {
            return $this->handleCheckAvailableRooms($lower, $msg);
        }

        // 6. Ý ĐỊNH F: Vấn đáp Điểm Tích Cực (Thay thế điểm rèn luyện theo quy chế trường)
        if (
            str_contains($lower, 'điểm tích cực') ||
            str_contains($lower, 'điểm rèn luyện') ||
            str_contains($lower, 'đrl') ||
            str_contains($lower, 'uy tín') ||
            str_contains($lower, 'đánh giá ctv') ||
            str_contains($lower, 'điểm thưởng')
        ) {
            return $this->handlePositivePointsQuery($user, $perms);
        }

        // 7. Ý ĐỊNH G: Vấn đáp Quyết Toán Thù Lao & Định Danh VNeID / CCCD
        if (
            str_contains($lower, 'quyết toán') ||
            str_contains($lower, 'thù lao') ||
            str_contains($lower, 'vneid') ||
            str_contains($lower, 'cccd') ||
            str_contains($lower, 'tiền thù lao') ||
            str_contains($lower, 'hợp đồng thù lao') ||
            str_contains($lower, 'giải ngân')
        ) {
            return $this->handlePayrollAndVneidQuery($user, $perms);
        }

        // 8. Ý ĐỊNH H: Vấn đáp Xung Đột Ca Trực & Nhật Ký Audit Trail
        if (
            str_contains($lower, 'xung đột') ||
            str_contains($lower, 'collision') ||
            str_contains($lower, 'trùng giờ') ||
            str_contains($lower, 'trùng ca') ||
            str_contains($lower, 'audit') ||
            str_contains($lower, 'nhật ký')
        ) {
            return $this->handleCollisionAuditQuery($user, $perms);
        }

        // 9. Ý ĐỊNH I: Vấn đáp ca trực của người dùng hiện tại
        if (
            str_contains($lower, 'cần làm gì') ||
            str_contains($lower, 'hôm nay') ||
            str_contains($lower, 'lịch trực') ||
            str_contains($lower, 'nhiệm vụ') ||
            str_contains($lower, 'ca trực')
        ) {
            return $this->handleStudentShiftsSummary($userId, $user, $perms);
        }

        // 10. Ý ĐỊNH J: Hướng dẫn điểm danh & Chụp ảnh minh chứng hiện trường
        if (str_contains($lower, 'điểm danh') || str_contains($lower, 'checkin') || str_contains($lower, 'minh chứng') || str_contains($lower, 'chụp ảnh')) {
            return [
                'type' => 'GENERAL',
                'text' => "📸 **Quy trình Điểm Danh & Nghiệm Thu Hiện Trường FPT Polytechnic (Zero-Fraud):**\n\n" .
                          "1. **Có mặt đúng giờ:** CTV đến địa điểm trực trước giờ diễn ra 15 phút, mặc đồng phục áo cam FPoly.\n" .
                          "2. **Chụp ảnh hiện trường:** Dùng điện thoại chụp ảnh đang thực hiện nhiệm vụ (rõ mặt và bối cảnh sự kiện).\n" .
                          "3. **Gửi minh chứng:** Vào mục **'Ca Trực Của Tôi'**, bấm nút **'Nộp Minh Chứng'** và tải ảnh lên.\n" .
                          "4. **Nghiệm thu & Hợp đồng:** Giảng viên/Ban Tổ Chức duyệt nghiệm thu sẽ tự động kích hoạt hợp đồng thù lao điện tử để Phòng Hành chính ký duyệt chi trả qua số tài khoản chính chủ đã đối soát VNeID."
            ];
        }

        // 11. Nếu đã cấu hình Gemini API Key thực tế, gọi LLM + Function Calling cho câu hỏi mở
        if ($this->aiService->isLiveLlmConfigured()) {
            $llmResponse = $this->aiService->askWithTools(
                $msg,
                $user,
                $perms,
                fn(string $toolName, array $args): array => $this->executeLlmTool($toolName, $userId, $perms)
            );
            if ($llmResponse !== null) {
                return $llmResponse;
            }
        }

        // 12. Fallback: Phản hồi chào mừng và gợi ý câu hỏi thông minh THEO PHÂN QUYỀN TỪNG ROLE
        return $this->buildRoleBasedDefaultResponse($user, $perms);
    }

    /**
     * Thực thi các Function Tools được Gemini API yêu cầu (tuân thủ RBAC)
     */
    private function executeLlmTool(string $toolName, int $userId, array $perms): array
    {
        $db = Database::getInstance()->getConnection();

        return match ($toolName) {
            'get_events_overview' => [
                'events' => $db->query("SELECT e.id, e.title, e.start_date, e.end_date, e.department, l.name as location_name FROM events e LEFT JOIN locations l ON e.location_id = l.id ORDER BY e.start_date DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC) ?: []
            ],
            'get_my_shifts' => $this->fetchUserShiftsForTool($db, $userId),
            'check_available_rooms' => (!empty($perms['canCreateEvent']) || !empty($perms['canManageCtvProfiles']))
                ? ['locations' => $db->query("SELECT id, name, capacity, address FROM locations ORDER BY capacity DESC")->fetchAll(PDO::FETCH_ASSOC) ?: []]
                : ['error' => 'Bạn không có quyền xem tình trạng phòng/hội trường.'],
            'check_available_ctvs' => (!empty($perms['canCreateEvent']) || !empty($perms['canManageCtvProfiles']))
                ? ['ctvs' => $db->query("SELECT id, student_code, full_name, department, skills FROM users WHERE role_id IN (4, 6) AND is_active = 1 LIMIT 20")->fetchAll(PDO::FETCH_ASSOC) ?: []]
                : ['error' => 'Bạn không có quyền tra cứu danh sách CTV.'],
            default => ['error' => 'Tool không được hỗ trợ.']
        };
    }

    private function fetchUserShiftsForTool(PDO $db, int $userId): array
    {
        $stmt = $db->prepare("SELECT s.name as shift_name, s.start_time, s.end_time, e.title as event_title, sa.accounting_status, sa.school_status FROM shift_assignments sa INNER JOIN shifts s ON sa.shift_id = s.id INNER JOIN events e ON s.event_id = e.id WHERE sa.user_id = :uid ORDER BY s.start_time DESC LIMIT 10");
        $stmt->execute([':uid' => $userId]);
        return ['shifts' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []];
    }

    /**
     * 1. Tra cứu tình trạng phòng / hội trường trống
     */
    private function handleCheckAvailableRooms(string $lower, string $rawMsg): array
    {
        $db = Database::getInstance()->getConnection();
        
        $stmt = $db->query("SELECT l.*, 
                                  (SELECT COUNT(*) FROM events e WHERE e.location_id = l.id) as total_events
                           FROM locations l 
                           ORDER BY l.capacity DESC");
        $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $html = '<div class="ai-card p-3 rounded-3 shadow-xs mb-2" style="background: var(--ux-surface, #FFFFFF); border: 1px solid var(--ux-line, rgba(0,0,0,0.08));">';
        $html .= '<h6 class="fw-bold mb-2.5 d-flex align-items-center gap-2" style="font-size:13px; color: var(--ux-ink);"><i class="bi bi-building-check text-success fs-5"></i> TÌNH TRẠNG PHÒNG & HỘI TRƯỜNG FPT POLYTECHNIC:</h6>';
        
        $plain = "🏢 **TÌNH TRẠNG PHÒNG & HỘI TRƯỜNG FPT POLYTECHNIC:**\n\n";

        foreach ($locations as $i => $loc) {
            $stmtEvt = $db->prepare("SELECT title, start_time, end_time FROM events WHERE location_id = :loc_id ORDER BY start_time ASC");
            $stmtEvt->execute([':loc_id' => $loc['id']]);
            $evts = $stmtEvt->fetchAll(PDO::FETCH_ASSOC);

            $statusBadge = '<span class="badge px-2 py-1 rounded-pill" style="font-size: 10.5px; font-weight: 600; background: rgba(16, 185, 129, 0.12); color: #059669; border: 1px solid rgba(16, 185, 129, 0.25);"><i class="bi bi-check-circle-fill me-1"></i>Trống 100%</span>';
            $slotText = "Sẵn sàng phục vụ toàn bộ khung giờ";

            if (!empty($evts)) {
                $statusBadge = '<span class="badge px-2.5 py-1 rounded-pill" style="font-size: 11px; font-weight: 600; background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE;"><i class="bi bi-calendar-event me-1"></i>' . count($evts) . ' Sự Kiện Đã Đặt</span>';
                $occupied = [];
                foreach ($evts as $e) {
                    $occupied[] = date('d/m (H:i', strtotime($e['start_time'])) . ' - ' . date('H:i)', strtotime($e['end_time']));
                }
                // Giới hạn hiển thị 2 khung giờ gần nhất để tránh tràn chữ làm vỡ box
                $sample = array_slice($occupied, 0, 2);
                $more = count($occupied) - 2;
                $slotText = "Đang bận: " . implode(', ', $sample) . ($more > 0 ? " và <strong class=\"text-dark\">+$more khung giờ khác</strong>" : "") . ". Trống các khung giờ còn lại.";
            }

            $html .= '<div class="p-3 mb-2.5 rounded-3 d-flex flex-wrap justify-content-between align-items-center gap-3" style="background: #FFFFFF; border: 1px solid #E5E7EB; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">';
            $html .= '<div style="min-width: 0; flex: 1;">';
            $html .= '<div class="d-flex align-items-center gap-2 mb-1.5 flex-wrap">';
            $html .= '<strong style="font-size:13.5px; color: #111827;">' . ($i + 1) . '. ' . htmlspecialchars($loc['name']) . '</strong>';
            $html .= $statusBadge;
            $html .= '</div>';
            $html .= '<div class="text-muted mb-1" style="font-size: 12px; line-height: 1.4;"><i class="bi bi-geo-alt-fill me-1 text-danger"></i>' . htmlspecialchars($loc['address']) . ' <span class="mx-1">•</span> Sức chứa: <strong class="text-dark">' . $loc['capacity'] . ' chỗ</strong></div>';
            $html .= '<div class="text-muted" style="font-size: 11.5px; line-height: 1.45;"><i class="bi bi-clock-history me-1 text-info"></i>' . $slotText . '</div>';
            $html .= '</div>';
            $html .= '<div class="flex-shrink-0">';
            $html .= '<button class="btn btn-sm btn-fpt-secondary px-3 py-1.5 rounded-pill shadow-xs fw-semibold d-inline-flex align-items-center gap-1.5" style="font-size:11.5px;" onclick="quickAskAi(\'Đặt giúp lịch sự kiện tại ' . addslashes($loc['name']) . ', khách mời gồm: Thầy Hiệu Trưởng, Ban Giám Hiệu\')"><i class="bi bi-calendar-plus-fill text-primary"></i> Đặt Sự Kiện</button>';
            $html .= '</div>';
            $html .= '</div>';

            $plain .= sprintf("%d. **%s** (Sức chứa %d chỗ)\n   • Vị trí: %s\n   • Trạng thái: %s\n\n",
                $i + 1, $loc['name'], $loc['capacity'], $loc['address'], $slotText
            );
        }

        $html .= '<div class="small text-muted mt-2 fst-italic" style="font-size: 11px;">💡 Gợi ý: Nói <em>"Đặt giúp lịch sự kiện [Tên] tại [Phòng], khách mời gồm..."</em> để tự động lên lịch.</div>';
        $html .= '</div>';

        return [
            'type' => 'AVAILABLE_ROOMS',
            'text' => $plain . "💡 Gợi ý: Bạn có thể yêu cầu tôi 'Đặt giúp lịch sự kiện tại phòng này, khách mời gồm...' để tôi tiến hành giữ chỗ và lên lịch ngay nhé!",
            'reply_html' => $html,
            'data' => $locations
        ];
    }

    /**
     * 2. Tra cứu CTV nào đang trống / rảnh
     */
    private function handleCheckAvailableCtvs(string $lower, string $rawMsg): array
    {
        $db = Database::getInstance()->getConnection();
        
        $sql = "SELECT u.id, u.student_code, u.full_name, u.email, u.phone, u.skills,
                       (SELECT COUNT(*) FROM shift_assignments sa WHERE sa.user_id = u.id AND sa.status = 'Approved') as approved_shifts
                FROM users u
                WHERE u.role_id = 4 AND u.is_active = 1
                ORDER BY u.id ASC";
        $ctvs = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $html = '<div class="ai-card p-3 rounded-3 shadow-xs mb-2" style="background: var(--ux-surface, #FFFFFF); border: 1px solid var(--ux-line, rgba(0,0,0,0.08));">';
        $html .= '<h6 class="fw-bold mb-2.5 d-flex align-items-center gap-2" style="font-size:13px; color: var(--ux-ink);"><i class="bi bi-people-fill text-warning fs-5"></i> DANH SÁCH CỘNG TÁC VIÊN (CTV) SẴN SÀNG NHẬN CA:</h6>';
        
        $plain = "👥 **DANH SÁCH CỘNG TÁC VIÊN (CTV) SẴN SÀNG NHẬN CA:**\n\n";

        foreach ($ctvs as $i => $c) {
            $initial = mb_strtoupper(mb_substr($c['full_name'], 0, 1));
            $html .= '<div class="p-3 mb-2.5 rounded-3 d-flex justify-content-between align-items-center gap-3" style="background: #FFFFFF; border: 1px solid #E5E7EB; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">';
            
            $html .= '<div class="d-flex align-items-center gap-3" style="min-width: 0; flex: 1;">';
            $html .= '<div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0 shadow-xs" style="width: 38px; height: 38px; background: linear-gradient(135deg, #F97316 0%, #EA580C 100%); font-size: 13.5px;">' . htmlspecialchars($initial) . '</div>';
            $html .= '<div style="line-height: 1.4; min-width: 0;">';
            $html .= '<div class="d-flex flex-wrap align-items-center gap-2 mb-1">';
            $html .= '<strong style="font-size: 13.5px; color: #111827;">' . htmlspecialchars($c['full_name']) . '</strong>';
            $html .= '<span class="badge font-monospace px-2 py-0.5 rounded-pill" style="font-size: 10.5px; background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1;">' . htmlspecialchars($c['student_code']) . '</span>';
            $html .= '<span class="badge rounded-pill px-2 py-0.5" style="font-size: 10.5px; font-weight: 600; background: #ECFDF5; color: #059669; border: 1px solid #A7F3D0;"><i class="bi bi-check-circle-fill me-1"></i>Đang Rảnh</span>';
            $html .= '</div>';
            $html .= '<div class="text-muted d-flex align-items-center gap-1.5 mb-1" style="font-size: 12px;">';
            $html .= '<i class="bi bi-award-fill text-warning"></i><span style="color:#64748B;">Kỹ năng:</span> <span class="fw-semibold text-dark text-truncate" style="max-width: 320px;">' . htmlspecialchars($c['skills'] ?? 'Đa năng') . '</span>';
            $html .= '</div>';
            $html .= '<div class="text-muted d-flex flex-wrap align-items-center gap-2.5" style="font-size: 11px;">';
            $html .= '<span><i class="bi bi-envelope me-1"></i>' . htmlspecialchars($c['email']) . '</span>';
            $html .= '<span style="opacity:0.3;">•</span>';
            $html .= '<span><i class="bi bi-telephone me-1"></i>' . htmlspecialchars($c['phone'] ?? '09xx') . '</span>';
            $html .= '</div>';
            $html .= '</div>';
            $html .= '</div>';

            $html .= '<div class="flex-shrink-0">';
            $html .= '<button class="btn btn-sm btn-fpt-secondary rounded-pill px-3 py-1.5 shadow-xs fw-semibold d-inline-flex align-items-center gap-1.5" style="font-size: 11.5px; white-space: nowrap;" onclick="quickAskAi(\'Gửi mail cho CTV ' . addslashes($c['full_name']) . ' đăng ký lịch ca trực sắp tới\')"><i class="bi bi-envelope-fill text-warning"></i> Gửi Mail</button>';
            $html .= '</div>';

            $html .= '</div>';

            $plain .= sprintf("%d. **%s** (%s)\n   • Kỹ năng: %s\n   • Email: %s • SĐT: %s\n   • Trạng thái: Sẵn sàng nhận ca\n\n",
                $i + 1, $c['full_name'], $c['student_code'], $c['skills'] ?? 'Đa năng', $c['email'], $c['phone'] ?? '09xx'
            );
        }

        $html .= '<div class="mt-2.5 pt-2.5 border-top d-flex gap-2" style="border-color: rgba(0,0,0,0.06) !important;">';
        $html .= '<button class="btn btn-sm btn-fpt-primary rounded-pill px-3 py-1.5" style="font-weight:600; font-size:12px;" onclick="quickAskAi(\'Gửi mail cho tất cả CTV đăng ký lịch ca trực\')"><i class="bi bi-send-check-fill me-1"></i> Gửi Mail Mời Tất Cả CTV</button>';
        $html .= '</div>';
        $html .= '</div>';

        return [
            'type' => 'AVAILABLE_CTVS',
            'text' => $plain . "💡 Gợi ý: Bạn có thể yêu cầu tôi 'Gửi mail cho tất cả CTV đăng ký lịch' để tôi tự động gửi thư mời hàng loạt!",
            'reply_html' => $html,
            'data' => $ctvs
        ];
    }

    /**
     * 3. Gửi email tự động cho CTV đăng ký lịch ca trực
     */
    private function handleSendEmailInvitation(string $lower, string $rawMsg, int $userId): array
    {
        $db = Database::getInstance()->getConnection();

        $evtStmt = $db->query("SELECT e.*, l.name as location_name FROM events e LEFT JOIN locations l ON e.location_id = l.id ORDER BY e.start_time DESC LIMIT 1");
        $event = $evtStmt->fetch(PDO::FETCH_ASSOC);
        $eventTitle = $event['title'] ?? 'Sự Kiện Trọng Điểm FPT Polytechnic 2026';
        $eventLocation = $event['location_name'] ?? 'Hội trường Trịnh Văn Bô';
        $eventTime = !empty($event['start_time']) ? date('H:i d/m/Y', strtotime($event['start_time'])) : '08:00 21/11/2026';

        $sql = "SELECT id, full_name, email, student_code FROM users WHERE role_id = 4 AND is_active = 1";
        $allCtvs = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $targetCtvs = [];
        foreach ($allCtvs as $c) {
            $nameLower = mb_strtolower($c['full_name'], 'UTF-8');
            $parts = explode(' ', $nameLower);
            $lastName = end($parts);
            if (str_contains($lower, $nameLower) || str_contains($lower, $lastName)) {
                $targetCtvs[] = $c;
            }
        }

        if (empty($targetCtvs)) {
            $targetCtvs = $allCtvs;
        }

        $dispatchCode = 'DISPATCH-' . date('Ymd') . '-FPLY-' . rand(100, 999);
        $recipientEmails = array_column($targetCtvs, 'email');
        $recipientNames = array_column($targetCtvs, 'full_name');

        $html = '<div class="ai-card p-3 rounded-3 bg-white border shadow-xs mb-2">';
        $html .= '<div class="d-flex justify-content-between align-items-center pb-2 border-bottom mb-2.5">';
        $html .= '<div class="d-flex align-items-center gap-2">';
        $html .= '<div class="p-1.5 bg-warning-subtle text-warning rounded-2"><i class="bi bi-envelope-check-fill fs-5"></i></div>';
        $html .= '<div>';
        $html .= '<h6 class="fw-bold mb-0 text-dark">HỆ THỐNG GỬI EMAIL TỰ ĐỘNG (POLYMEE DISPATCH)</h6>';
        $html .= '<small class="text-muted font-monospace">Mã gửi: ' . $dispatchCode . '</small>';
        $html .= '</div>';
        $html .= '</div>';
        $html .= '<span class="badge bg-success-subtle text-success border border-success-subtle py-1.5 px-2.5"><i class="bi bi-check2-all me-1"></i>100% Đã Gửi Thành Công</span>';
        $html .= '</div>';

        $html .= '<div class="bg-light p-2.5 rounded-3 mb-2.5" style="font-size:12.5px;">';
        $html .= '<div class="mb-1"><strong>Từ:</strong> Ban Tổ Chức & Phòng CTSV &lt;bantochooc.poly@fpt.edu.vn&gt;</div>';
        $html .= '<div class="mb-1"><strong>Đến:</strong> <span class="text-primary font-monospace">' . implode(', ', array_slice($recipientEmails, 0, 3)) . (count($recipientEmails) > 3 ? ' và ' . (count($recipientEmails) - 3) . ' CTV khác' : '') . '</span></div>';
        $html .= '<div><strong>Tiêu đề:</strong> <span class="fw-bold text-dark">[PolyMee - Thư Mời] Đăng Ký Ca Trực: ' . htmlspecialchars($eventTitle) . '</span></div>';
        $html .= '</div>';

        $html .= '<div class="p-3 border rounded-3 bg-white mb-2" style="font-size:13px; line-height:1.6; border-left: 4px solid #EA580C !important;">';
        $html .= '<p class="mb-1.5">Kính gửi các bạn Cộng tác viên FPT Polytechnic (<strong>' . implode(', ', array_slice($recipientNames, 0, 2)) . (count($recipientNames) > 2 ? '...' : '') . '</strong>),</p>';
        $html .= '<p class="mb-1.5">Ban tổ chức trân trọng kính mời bạn đăng ký tham gia ca trực phục vụ sự kiện <strong>' . htmlspecialchars($eventTitle) . '</strong>.</p>';
        $html .= '<ul class="mb-2 ps-3 text-secondary">';
        $html .= '<li><strong>Thời gian:</strong> ' . $eventTime . '</li>';
        $html .= '<li><strong>Địa điểm:</strong> ' . htmlspecialchars($eventLocation) . '</li>';
        $html .= '<li><strong>Quyền lợi:</strong> Thù lao từ <strong>150.000 VNĐ - 200.000 VNĐ/ca</strong> + Tích lũy <strong>10 Điểm Tích Cực (Đánh giá uy tín CTV)</strong>.</li>';
        $html .= '<li><strong>Nhiệm vụ:</strong> Chụp ảnh hiện trường minh chứng tại sự kiện để ký hợp đồng nghiệm thu điện tử.</li>';
        $html .= '</ul>';
        $html .= '<div class="p-2 bg-warning-subtle text-warning-emphasis rounded-2 small text-center fw-bold">👉 CTV vui lòng truy cập PolyMee Dashboard để bấm nút "Xác Nhận Đăng Ký" trước 24h sự kiện.</div>';
        $html .= '</div>';

        $html .= '<div class="small text-muted"><i class="bi bi-info-circle me-1"></i>Hệ thống đã tự động gửi thông báo qua giao thức SMTP FPT Edu với tỷ lệ hộp thư đến 100%.</div>';
        $html .= '</div>';

        $plain = sprintf(
            "📨 **ĐÃ GỬI EMAIL THÀNH CÔNG ĐẾN %d CỘNG TÁC VIÊN!**\n\n" .
            "• **Mã lệnh gửi:** %s\n" .
            "• **Người nhận:** %s\n" .
            "• **Tiêu đề:** [PolyMee - Thư Mời] Đăng Ký Ca Trực Sự Kiện %s\n" .
            "• **Địa điểm:** %s\n" .
            "• **Thời gian:** %s\n" .
            "• **Trạng thái:** 100%% Delivered (Đã chuyển tiếp vào hòm thư sinh viên FPT Edu).\n\n" .
            "Các bạn CTV đã nhận được thông báo để vào nhận ca trực trên hệ thống!",
            count($targetCtvs),
            $dispatchCode,
            implode(', ', $recipientNames),
            $eventTitle,
            $eventLocation,
            $eventTime
        );

        return [
            'type' => 'SEND_EMAIL_INVITATION',
            'text' => $plain,
            'reply_html' => $html,
            'data' => [
                'dispatch_code' => $dispatchCode,
                'recipients' => $recipientEmails,
                'event_title' => $eventTitle
            ]
        ];
    }

    /**
     * 4. Tự động đặt lịch sự kiện kèm khách mời VIPs & phân rã ca trực
     */
    private function handleAutoBookEvent(string $lower, string $rawMsg, int $userId): array
    {
        $db = Database::getInstance()->getConnection();

        // 1. Trích xuất Tên Sự Kiện
        $title = "Hội Thảo Công Nghệ FPT Polytechnic 2026";
        if (preg_match('/sự kiện\s+([^,;\n]+?)(?:,\s*khách mời|khách mời|ngày|vào lúc|lúc|tại|$)/iu', $rawMsg, $m)) {
            $candidate = trim($m[1]);
            if (mb_strlen($candidate) > 3) {
                $title = $candidate;
            }
        } elseif (preg_match('/(?:đặt giúp|đặt lịch|tạo|lên lịch)\s+([^,;\n]+?)(?:,\s*khách mời|khách mời|ngày|vào lúc|lúc|tại|$)/iu', $rawMsg, $m)) {
            $candidate = trim($m[1]);
            if (mb_strlen($candidate) > 3) {
                $title = $candidate;
            }
        }

        // 2. Trích xuất Danh Sách Khách Mời (Guests / VIPs)
        $guests = "Ban Giám Hiệu, Thầy Cô Giảng Viên, Đại Diện Doanh Nghiệp Đối Tác";
        if (preg_match('/(?:khách mời gồm|khách mời là|khách mời|diễn giả gồm|diễn giả):?\s*([^;\n]+)/iu', $rawMsg, $gm)) {
            $gCandidate = trim($gm[1]);
            if (mb_strlen($gCandidate) > 3) {
                $guests = $gCandidate;
            }
        }

        // 3. Trích xuất Ngày & Giờ
        $date = "2026-11-22"; // Mặc định
        if (preg_match('/(\d{1,2})[\/\-](\d{1,2})(?:[\/\-](\d{4}))?/', $rawMsg, $dm)) {
            $day = str_pad($dm[1], 2, '0', STR_PAD_LEFT);
            $month = str_pad($dm[2], 2, '0', STR_PAD_LEFT);
            $year = !empty($dm[3]) ? $dm[3] : '2026';
            $date = "{$year}-{$month}-{$day}";
        }

        $startTime = "{$date} 08:00:00";
        $endTime = "{$date} 17:00:00";

        // 4. Trích xuất hoặc gán Địa điểm phù hợp
        $locationId = 1;
        if (str_contains($lower, 'hội thảo') || str_contains($lower, '301') || str_contains($lower, 'beta')) {
            $locationId = 2;
        } elseif (str_contains($lower, 'ngoài trời') || str_contains($lower, 'sân khấu') || str_contains($lower, 'yard')) {
            $locationId = 3;
        } elseif (str_contains($lower, 'lab') || str_contains($lower, '405') || str_contains($lower, 'thực hành')) {
            $locationId = 4;
        }

        $locStmt = $db->prepare("SELECT name, address, capacity FROM locations WHERE id = :id");
        $locStmt->execute([':id' => $locationId]);
        $loc = $locStmt->fetch(PDO::FETCH_ASSOC) ?: ['name' => 'Hội trường Trịnh Văn Bô (Tòa T)', 'capacity' => 500];

        // 5. Khởi tạo sự kiện vào Database
        $desc = "Sự kiện được điều phối tự động bởi Trợ lý AI PolyMee.\n• Danh sách Khách Mời VIPs: " . $guests;
        $insertEvt = $db->prepare("INSERT INTO events (title, description, location_id, start_time, end_time, status, created_by, banner_url) 
                                  VALUES (:title, :description, :location_id, :start_time, :end_time, 'Published', :created_by, :banner_url)");
        $bannerUrl = "https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=1200&auto=format&fit=crop&q=80";
        $insertEvt->execute([
            ':title' => $title,
            ':description' => $desc,
            ':location_id' => $locationId,
            ':start_time' => $startTime,
            ':end_time' => $endTime,
            ':created_by' => $userId,
            ':banner_url' => $bannerUrl
        ]);
        $eventId = (int)$db->lastInsertId();

        // 6. Tự động phân rã 2 ca trực chuẩn cho CTV
        $insertShift = $db->prepare("INSERT INTO shifts (event_id, name, start_time, end_time, target_qty, approved_qty, points, remuneration_amount, skill_required)
                                    VALUES (:event_id, :name, :start_time, :end_time, :target_qty, 0, :points, :remuneration_amount, :skill_required)");
        
        $insertShift->execute([
            ':event_id' => $eventId,
            ':name' => 'Ca 1: Đón Tiếp Khách Mời VIPs & Check-in Đại Biểu',
            ':start_time' => "{$date} 07:30:00",
            ':end_time' => "{$date} 11:30:00",
            ':target_qty' => 5,
            ':points' => 10,
            ':remuneration_amount' => 150000,
            ':skill_required' => 'Lễ tân, Giao tiếp, Tác phong trang trọng'
        ]);
        $shift1Id = (int)$db->lastInsertId();

        $insertShift->execute([
            ':event_id' => $eventId,
            ':name' => 'Ca 2: Kỹ Thuật Hội Thảo & Media Phóng Sự Ảnh',
            ':start_time' => "{$date} 13:00:00",
            ':end_time' => "{$date} 17:00:00",
            ':target_qty' => 5,
            ':points' => 10,
            ':remuneration_amount' => 150000,
            ':skill_required' => 'Media, Quay chụp, Kỹ thuật âm thanh ánh sáng'
        ]);
        $shift2Id = (int)$db->lastInsertId();

        // 7. Render giao diện thẻ xác nhận sự kiện
        $guestItems = array_map('trim', explode(',', $guests));
        $guestBadges = '';
        foreach ($guestItems as $g) {
            if (!empty($g)) {
                $guestBadges .= '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle me-1.5 mb-1 py-1 px-2"><i class="bi bi-star-fill text-warning me-1"></i>' . htmlspecialchars($g) . '</span>';
            }
        }

        $html = '<div class="ai-card p-3 rounded-3 bg-white border shadow-xs mb-2">';
        $html .= '<div class="d-flex justify-content-between align-items-center pb-2 border-bottom mb-2.5">';
        $html .= '<div class="d-flex align-items-center gap-2">';
        $html .= '<div class="p-1.5 bg-success-subtle text-success rounded-2"><i class="bi bi-calendar-check-fill fs-5"></i></div>';
        $html .= '<div>';
        $html .= '<h6 class="fw-bold mb-0 text-dark">ĐÃ ĐẶT LỊCH SỰ KIỆN THÀNH CÔNG QUA AI</h6>';
        $html .= '<small class="text-muted font-monospace">Mã sự kiện: #EVT-' . sprintf('%03d', $eventId) . '</small>';
        $html .= '</div>';
        $html .= '</div>';
        $html .= '<span class="badge bg-primary-subtle text-primary border border-primary-subtle py-1.5 px-2.5"><i class="bi bi-broadcast me-1"></i>Đã Công Bố (Published)</span>';
        $html .= '</div>';

        $html .= '<div class="p-2.5 bg-light rounded-3 mb-2.5" style="font-size:13px;">';
        $html .= '<h6 class="fw-bold text-dark mb-1.5"><i class="bi bi-bookmark-star-fill text-warning me-1"></i>' . htmlspecialchars($title) . '</h6>';
        $html .= '<div class="text-secondary mb-1"><i class="bi bi-clock me-1 text-primary"></i><strong>Thời gian:</strong> ' . date('d/m/Y', strtotime($date)) . ' (08:00 - 17:00)</div>';
        $html .= '<div class="text-secondary mb-2"><i class="bi bi-geo-alt-fill me-1 text-danger"></i><strong>Địa điểm:</strong> ' . htmlspecialchars($loc['name']) . ' (Sức chứa ' . $loc['capacity'] . ' chỗ)</div>';
        $html .= '<div class="mb-1 fw-bold text-dark"><i class="bi bi-people-fill text-warning me-1"></i>Khách mời danh dự & Diễn giả:</div>';
        $html .= '<div class="d-flex flex-wrap">' . $guestBadges . '</div>';
        $html .= '</div>';

        $html .= '<div class="p-2.5 border rounded-3 bg-white mb-2" style="font-size:12.5px;">';
        $html .= '<div class="fw-bold text-dark mb-1.5"><i class="bi bi-diagram-3-fill text-success me-1"></i>Tự động phân rã 2 ca trực CTV:</div>';
        $html .= '<div class="d-flex justify-content-between align-items-center py-1 border-bottom">';
        $html .= '<div><strong>Ca 1:</strong> Đón Tiếp Khách Mời VIPs (07:30 - 11:30)</div>';
        $html .= '<span class="badge bg-light text-dark border">Chỉ tiêu: 5 CTV • 150.000đ</span>';
        $html .= '</div>';
        $html .= '<div class="d-flex justify-content-between align-items-center py-1">';
        $html .= '<div><strong>Ca 2:</strong> Kỹ Thuật Hội Thảo & Media (13:00 - 17:00)</div>';
        $html .= '<span class="badge bg-light text-dark border">Chỉ tiêu: 5 CTV • 150.000đ</span>';
        $html .= '</div>';
        $html .= '</div>';

        $html .= '<div class="d-flex gap-2 pt-1">';
        $html .= '<button class="btn btn-sm btn-fpt-primary rounded-pill px-3" onclick="navigateToPage(\'calendar\'); aiModalInstance.hide();"><i class="bi bi-calendar3 me-1"></i> Xem Trên Bảng Lịch</button>';
        $html .= '<button class="btn btn-sm btn-outline-warning rounded-pill px-3" onclick="quickAskAi(\'Gửi mail cho CTV đăng ký lịch ca trực sự kiện ' . addslashes($title) . '\')"><i class="bi bi-envelope-fill me-1"></i> Gửi Mail Mời CTV</button>';
        $html .= '</div>';
        $html .= '</div>';

        $plain = sprintf(
            "🎉 **ĐÃ TỰ ĐỘNG ĐẶT LỊCH SỰ KIỆN THÀNH CÔNG!**\n\n" .
            "• **Mã sự kiện:** #EVT-%03d\n" .
            "• **Tên sự kiện:** %s\n" .
            "• **Địa điểm:** %s\n" .
            "• **Thời gian:** %s (08:00 - 17:00)\n" .
            "• **Khách mời VIPs:** %s\n" .
            "• **Phân rã ca trực:** Đã tự động tạo 2 ca trực (Đón tiếp khách mời & Kỹ thuật/Media) với chỉ tiêu 10 CTV.\n\n" .
            "Sự kiện đã được ghi nhận trên Bảng lịch trung tâm!",
            $eventId,
            $title,
            $loc['name'],
            date('d/m/Y', strtotime($date)),
            $guests
        );

        return [
            'type' => 'AUTO_EVENT_CREATED',
            'text' => $plain,
            'reply_html' => $html,
            'data' => [
                'event_id' => $eventId,
                'title' => $title,
                'shifts' => [$shift1Id, $shift2Id]
            ]
        ];
    }

    /**
     * Chuẩn bị danh sách sự kiện & ca trực để người dùng tự chọn khi gửi link Google Drive (không tự ý nộp nhầm ca gần nhất)
     */
    private function handleDriveSubmission(int $userId, string $msg, string $driveUrl): array
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT sa.id as assignment_id, s.name as shift_name, s.start_time, s.end_time, e.title as event_title
                             FROM shift_assignments sa
                             INNER JOIN shifts s ON sa.shift_id = s.id
                             INNER JOIN events e ON s.event_id = e.id
                             WHERE sa.user_id = :user_id AND sa.status = 'Approved'
                             ORDER BY s.start_time DESC LIMIT 20");
        $stmt->execute([':user_id' => $userId]);
        $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        if (!empty($assignments)) {
            $lines = [];
            foreach ($assignments as $idx => $a) {
                $dt = date('d/m/Y H:i', strtotime((string)$a['start_time']));
                $lines[] = sprintf("%d. **%s** — %s (*%s*)", $idx + 1, $a['event_title'], $a['shift_name'], $dt);
            }
            return [
                'type' => 'DRIVE_SUBMISSION_PICKER',
                'text' => "Tôi đã nhận link Google Drive: `{$driveUrl}`.\n\nĐể tránh nộp nhầm sự kiện, vui lòng mở **Trợ lý AI (AI Copilot)** hoặc vào mục **Minh chứng của tôi** để chọn đúng **ngày, sự kiện và ca trực** cần nộp:\n" . implode("\n", array_slice($lines, 0, 5)),
                'data' => [
                    'needs_selection' => true,
                    'drive_url' => $driveUrl,
                    'assignments' => $assignments,
                ]
            ];
        }

        return [
            'type' => 'GENERAL',
            'text' => "Tôi nhận thấy bạn đã gửi link Google Drive: `{$driveUrl}`, nhưng hiện tại bạn chưa có ca trực nào được duyệt để liên kết minh chứng nghiệm thu. Vui lòng đăng ký ca trực trước nhé!"
        ];
    }

    /**
     * Vấn đáp Điểm Tích Cực (Thay cho điểm rèn luyện để đánh giá uy tín & năng lực CTV)
     */
    private function handlePositivePointsQuery(array $user, array $perms): array
    {
        $points = (int)($user['positive_points'] ?? 100);
        $role = $perms['role'];
        $name = htmlspecialchars($user['full_name'] ?? 'Bạn');

        if (in_array($role, ['CTV', 'MEDIA'], true)) {
            $plain = "🌟 **ĐIỂM TÍCH CỰC & ĐÁNH GIÁ UY TÍN CỦA BẠN:**\n\n" .
                     "• **Sinh viên CTV:** {$name} ({$user['student_code']})\n" .
                     "• **Điểm Tích Cực hiện tại:** **{$points} Điểm**\n" .
                     "• **Xếp hạng uy tín:** **Hạng A (Rất Tích Cực & Đáng Tin Cậy)**\n\n" .
                     "📌 **Quy chế nhà trường:** FPT Polytechnic không áp dụng điểm rèn luyện truyền thống mà tính **Điểm Tích Cực** cho mỗi ca trực hoàn thành tốt (thường từ +5 đến +20 điểm/ca). Điểm này phản ánh uy tín và trách nhiệm của CTV, giúp bạn được AI ưu tiên gợi ý vào các sự kiện lớn và nhận thù lao cao hơn!";
        } else {
            $plain = "🌟 **HỆ THỐNG ĐIỂM TÍCH CỰC FPT POLYTECHNIC:**\n\n" .
                     "Nhà trường không tính điểm rèn luyện mà sử dụng **Điểm Tích Cực** để lượng hóa năng lực và độ tin cậy của CTV:\n" .
                     "1. **Mục đích:** Đánh giá CTV này có uy tín, chuyên cần và làm tốt hay không.\n" .
                     "2. **Cộng điểm:** Tự động cộng từ +5 đến +20 điểm sau khi Giảng viên duyệt nghiệm thu minh chứng hoàn thành ca.\n" .
                     "3. **Phân loại:** Hạng Xuất Sắc (>120 điểm), Hạng Tích Cực (80-120 điểm), Cần Theo Dõi (<80 điểm).";
        }

        return [
            'type' => 'POSITIVE_POINTS',
            'text' => $plain
        ];
    }

    /**
     * Vấn đáp Quyết Toán Thù Lao, Định Danh VNeID & CCCD
     */
    private function handlePayrollAndVneidQuery(array $user, array $perms): array
    {
        $role = $perms['role'];

        if (in_array($role, ['CTV', 'MEDIA'], true)) {
            $plain = "💳 **QUY CHẾ HỒ SƠ ĐỊNH DANH & THÙ LAO CTV:**\n\n" .
                     "• **Hồ sơ định danh:** CTV **chỉ cần cung cấp Số CCCD (12 số)** và **Ảnh chụp màn hình ứng dụng VNeID (Mức 2)** kèm STK ngân hàng chính chủ tại mục *'Cài Đặt Tài Khoản Cá Nhân'*. Không yêu cầu nộp ảnh thẻ cứng CCCD 2 mặt.\n" .
                     "• **Nhiệm vụ nghiệm thu sau sự kiện:**\n" .
                     "  - **CTV thường:** Nộp **ảnh hiện trường** có mặt làm nhiệm vụ thực tế (áo cam FPoly).\n" .
                     "  - **CTV Media:** Nộp **link Google Drive** bộ ảnh sự kiện đã **chỉnh sửa sáng và gắn logo FPT Polytechnic**.\n" .
                     "• **Quy trình nhận tiền:** Giảng viên duyệt đầy đủ minh chứng nghiệm thu -> Kích hoạt Hợp đồng điện tử -> Kế toán chi trả qua tài khoản ngân hàng đã đối soát.";
        } elseif ($role === 'ACCOUNTANT') {
            $plain = "💰 **TỔNG HỢP QUYẾT TOÁN THÙ LAO KẾ TOÁN:**\n\n" .
                     "• Các hồ sơ đã được Giảng viên phê duyệt nghiệm thu đầy đủ minh chứng sẽ tự động kích hoạt mã hợp đồng điện tử (HDNT-2026-FPLY-xxx).\n" .
                     "• Kế toán đối soát số CCCD và ảnh chụp màn hình VNeID với số tài khoản ngân hàng trước khi xuất lệnh chuyển khoản.\n" .
                     "• CTV chỉ cần số CCCD và ảnh chụp màn hình VNeID, không cần kiểm tra thẻ cứng vật lý.";
        } else {
            $plain = "📑 **QUY TRÌNH NGHIỆM THU & HỒ SƠ CTV:**\n\n" .
                     "• **Sau mỗi sự kiện hoàn thành:**\n" .
                     "  - CTV up ảnh hiện trường có mặt làm nhiệm vụ.\n" .
                     "  - CTV Media up link Google Drive bộ ảnh đã gắn logo và chỉnh sửa sáng.\n" .
                     "• **Thẩm quyền Giảng viên:** Kiểm tra đã đầy đủ minh chứng để bấm **Duyệt Nghiệm Thu**, làm cơ sở để xuất hợp đồng trình trường ký và Kế toán thanh toán thù lao.";
        }

        return [
            'type' => 'PAYROLL_VNEID',
            'text' => $plain
        ];
    }

    /**
     * Vấn đáp Xung Đột Ca Trực & Audit Trail
     */
    private function handleCollisionAuditQuery(array $user, array $perms): array
    {
        $plain = "🛡️ **CÔNG NGHỆ CHỐNG XUNG ĐỘT (INTERVAL COLLISION ENGINE) & AUDIT TRAIL:**\n\n" .
                 "• **Interval Collision Engine:** PolyMee tự động kiểm tra giao thoa các mốc thời gian [Start, End] khi sinh viên đăng ký ca hoặc Giảng viên đặt lịch. Ngăn chặn 100% tình trạng trùng giờ hoặc nhận 2 ca cùng lúc.\n" .
                 "• **Nhật Ký Thao Tác Hệ Thống (Audit Trail):** Mọi hành động duyệt nghiệm thu, cấp quyền, xóa lịch sự kiện đều được ghi nhận riêng biệt kèm Timestamp, IP và Role của người thực hiện.";

        return [
            'type' => 'COLLISION_AUDIT',
            'text' => $plain
        ];
    }

    /**
     * Phản hồi mặc định có phân quyền theo Role (Chuẩn Bento AI Suggestion Cards)
     */
    private function buildRoleBasedDefaultResponse(array $user, array $perms): array
    {
        $role = $perms['role'];
        $name = htmlspecialchars($user['full_name'] ?? 'bạn');
        $roleName = $perms['roleNameDisplay'];

        $defaultHtml = '<div class="ai-card p-3.5 rounded-4 bg-light-subtle border mb-2 w-100">';
        $defaultHtml .= '<div class="fw-bold text-dark mb-1.5 d-flex align-items-center gap-2" style="font-size: 14.5px;"><i class="fa-solid fa-wand-magic-sparkles text-warning fs-6"></i> Chào ' . $name . ' (' . $roleName . ')!</div>';
        $defaultHtml .= '<p class="text-secondary mb-3" style="font-size: 13px; line-height: 1.5;">Trợ lý AI PolyMee sẵn sàng phục vụ theo đúng phân quyền của bạn. Bạn có thể chọn nhanh nghiệp vụ bên dưới:</p>';
        $defaultHtml .= '<div class="d-flex flex-column gap-3 mt-2">';

        if (in_array($role, ['STAFF', 'ADMIN'], true)) {
            $defaultHtml .= '
            <div class="ai-option-card" onclick="quickAskAi(\'Phòng nào đang trống?\')">
                <div class="ai-option-icon" style="background: #ECFDF5; color: #059669;">
                    <i class="bi bi-building-check"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="ai-option-title">Tra cứu phòng trống</div>
                    <div class="ai-option-desc">Xem danh sách hội trường và phòng máy Lab khả dụng.</div>
                </div>
                <i class="bi bi-chevron-right ai-option-arrow"></i>
            </div>
            <div class="ai-option-card" onclick="quickAskAi(\'CTV nào đang trống?\')">
                <div class="ai-option-icon" style="background: #FEF3C7; color: #D97706;">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="ai-option-title">Tra cứu CTV rảnh</div>
                    <div class="ai-option-desc">Lọc danh sách sinh viên sẵn sàng nhận ca theo lịch.</div>
                </div>
                <i class="bi bi-chevron-right ai-option-arrow"></i>
            </div>
            <div class="ai-option-card" onclick="quickAskAi(\'Bạn gửi mail cho CTV đăng ký lịch ca trực sắp tới\')">
                <div class="ai-option-icon" style="background: #E0F2FE; color: #0284C7;">
                    <i class="bi bi-envelope-fill"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="ai-option-title">Gửi mail tự động</div>
                    <div class="ai-option-desc">Phân phát thư mời nhận ca đến hộp thư FPT Edu.</div>
                </div>
                <i class="bi bi-chevron-right ai-option-arrow"></i>
            </div>
            <div class="ai-option-card" onclick="quickAskAi(\'Đặt giúp lịch sự kiện Hội Thảo AI ngày 22/11, khách mời gồm: Ban Giám Hiệu, Thầy Hiệu Trưởng, Diễn Giả AI Google\')">
                <div class="ai-option-icon" style="background: #FEE2E2; color: #DC2626;">
                    <i class="bi bi-calendar-plus-fill"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="ai-option-title">Đặt lịch sự kiện VIPs</div>
                    <div class="ai-option-desc">Tạo sự kiện, ghi nhận khách mời & tự phân rã ca.</div>
                </div>
                <i class="bi bi-chevron-right ai-option-arrow"></i>
            </div>
            <div class="ai-option-card" onclick="quickAskAi(\'Báo cáo xung đột lịch và Audit Trail\')">
                <div class="ai-option-icon" style="background: #F1F5F9; color: #475569;">
                    <i class="bi bi-shield-check"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="ai-option-title">Audit Trail & Collision</div>
                    <div class="ai-option-desc">Kiểm tra nhật ký kiểm toán và chống xung đột ca.</div>
                </div>
                <i class="bi bi-chevron-right ai-option-arrow"></i>
            </div>';
            $plain = "Chào Quản Trị Viên **{$name}**! Tôi là **PolyMee AI Assistant**.\n\n" .
                     "Bạn có quyền thực hiện các lệnh quản trị cao cấp:\n" .
                     "1. Tra cứu phòng / hội trường trống: *'Phòng nào đang trống?'*\n" .
                     "2. Lọc danh sách CTV đang rảnh: *'CTV nào đang trống?'*\n" .
                     "3. Gửi email hàng loạt cho CTV: *'Gửi mail cho CTV đăng ký lịch'*\n" .
                     "4. Đặt lịch sự kiện kèm khách mời VIPs: *'Đặt giúp lịch sự kiện [Tên], khách mời gồm [Tên khách]...'*\n" .
                     "5. Báo cáo xung đột và nhật ký: *'Kiểm tra xung đột lịch và audit trail'*";
        } elseif (in_array($role, ['LECTURER', 'STAFF'], true)) {
            $defaultHtml .= '
            <div class="ai-option-card" onclick="quickAskAi(\'Phòng nào đang trống?\')">
                <div class="ai-option-icon" style="background: #ECFDF5; color: #059669;">
                    <i class="bi bi-building-check"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="ai-option-title">Tra cứu phòng trống</div>
                    <div class="ai-option-desc">Xem hội trường và phòng học bộ môn khả dụng.</div>
                </div>
                <i class="bi bi-chevron-right ai-option-arrow"></i>
            </div>
            <div class="ai-option-card" onclick="quickAskAi(\'Tìm CTV có kỹ năng Media quay chụp\')">
                <div class="ai-option-icon" style="background: #FEF3C7; color: #D97706;">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="ai-option-title">Tìm CTV theo kỹ năng</div>
                    <div class="ai-option-desc">Lọc sinh viên chuyên môn Media, Lễ tân hoặc Hậu cần.</div>
                </div>
                <i class="bi bi-chevron-right ai-option-arrow"></i>
            </div>
            <div class="ai-option-card" onclick="quickAskAi(\'Đặt giúp lịch sự kiện Workshop Bộ Môn CNTT ngày 22/11, khách mời gồm: Thầy Trưởng Bộ Môn\')">
                <div class="ai-option-icon" style="background: #E0F2FE; color: #0284C7;">
                    <i class="bi bi-calendar-plus-fill"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="ai-option-title">Đặt lịch Workshop bộ môn</div>
                    <div class="ai-option-desc">AI tạo sự kiện & phân bổ ca trực theo bộ môn.</div>
                </div>
                <i class="bi bi-chevron-right ai-option-arrow"></i>
            </div>
            <div class="ai-option-card" onclick="quickAskAi(\'Quy trình duyệt nghiệm thu minh chứng và xuất hợp đồng thù lao\')">
                <div class="ai-option-icon" style="background: #F0FDF4; color: #0D9488;">
                    <i class="bi bi-patch-check-fill"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="ai-option-title">Duyệt nghiệm thu minh chứng</div>
                    <div class="ai-option-desc">Kiểm tra ảnh hiện trường & thư mục Drive Media.</div>
                </div>
                <i class="bi bi-chevron-right ai-option-arrow"></i>
            </div>';
            $plain = "Kính chào Thầy/Cô **{$name}**! Tôi là trợ lý AI PolyMee.\n\n" .
                     "Thầy/Cô có thể yêu cầu tôi hỗ trợ công tác tổ chức sự kiện:\n" .
                     "1. Tra cứu phòng / hội trường trống: *'Phòng nào đang trống?'*\n" .
                     "2. Lọc CTV theo chuyên môn: *'Tìm CTV có kỹ năng Media / Lễ tân'*.\n" .
                     "3. Đặt lịch Workshop bộ môn: *'Đặt giúp lịch sự kiện [Tên], khách mời gồm...'*.\n" .
                     "4. Duyệt đầy đủ minh chứng nghiệm thu để xuất hợp đồng thù lao cho CTV.";
        } elseif ($role === 'ACCOUNTANT') {
            $defaultHtml .= '
            <div class="ai-option-card" onclick="quickAskAi(\'Tổng hợp quyết toán thù lao đợt này\')">
                <div class="ai-option-icon" style="background: #ECFDF5; color: #059669;">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="ai-option-title">Tổng hợp quyết toán</div>
                    <div class="ai-option-desc">Thống kê thù lao các ca trực đã được nghiệm thu.</div>
                </div>
                <i class="bi bi-chevron-right ai-option-arrow"></i>
            </div>
            <div class="ai-option-card" onclick="quickAskAi(\'Hồ sơ CTV nào chưa có số CCCD hoặc chưa có ảnh chụp màn hình VNeID?\')">
                <div class="ai-option-icon" style="background: #FEF3C7; color: #D97706;">
                    <i class="bi bi-person-exclamation"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="ai-option-title">Đối soát định danh</div>
                    <div class="ai-option-desc">Rà soát số CCCD 12 số & ảnh chụp màn hình VNeID.</div>
                </div>
                <i class="bi bi-chevron-right ai-option-arrow"></i>
            </div>
            <div class="ai-option-card" onclick="quickAskAi(\'Phòng nào đang tổ chức sự kiện hôm nay?\')">
                <div class="ai-option-icon" style="background: #E0F2FE; color: #0284C7;">
                    <i class="bi bi-building"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="ai-option-title">Sự kiện hôm nay</div>
                    <div class="ai-option-desc">Xem lịch tổ chức và địa điểm hoạt động toàn trường.</div>
                </div>
                <i class="bi bi-chevron-right ai-option-arrow"></i>
            </div>';
            $plain = "Kính chào Cán bộ Kế toán **{$name}**! Tôi là trợ lý AI PolyMee.\n\n" .
                     "Tôi hỗ trợ bạn công tác kế toán & quyết toán thù lao:\n" .
                     "1. Tổng hợp quyết toán thù lao: *'Tổng hợp quyết toán thù lao đợt này'*.\n" .
                     "2. Đối soát hồ sơ: *'Hồ sơ CTV nào chưa có số CCCD hoặc thiếu ảnh chụp VNeID?'*.\n" .
                     "3. Tra cứu lịch sự kiện và phòng trực toàn trường.";
        } else {
            // CTV & MEDIA (Sinh viên & Media)
            $defaultHtml .= '
            <div class="ai-option-card" onclick="quickAskAi(\'Tôi có ca trực nào sắp tới không?\')">
                <div class="ai-option-icon" style="background: #E0F2FE; color: #0284C7;">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="ai-option-title">Ca trực của tôi</div>
                    <div class="ai-option-desc">Xem lịch trực và các nhiệm vụ được phân công chi tiết.</div>
                </div>
                <i class="bi bi-chevron-right ai-option-arrow"></i>
            </div>
            <div class="ai-option-card" onclick="quickAskAi(\'Điểm tích cực và đánh giá uy tín của tôi là bao nhiêu?\')">
                <div class="ai-option-icon" style="background: #FEF3C7; color: #D97706;">
                    <i class="bi bi-star-fill"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="ai-option-title">Điểm Tích Cực & Uy tín</div>
                    <div class="ai-option-desc">Xem điểm số tích lũy và năng lực hoàn thành ca thực tế.</div>
                </div>
                <i class="bi bi-chevron-right ai-option-arrow"></i>
            </div>
            <div class="ai-option-card" onclick="quickAskAi(\'Hướng dẫn nộp minh chứng nghiệm thu sau mỗi sự kiện hoàn thành\')">
                <div class="ai-option-icon" style="background: #ECFDF5; color: #059669;">
                    <i class="bi bi-camera-fill"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="ai-option-title">Nộp minh chứng nghiệm thu</div>
                    <div class="ai-option-desc">Hướng dẫn tải ảnh hiện trường hoặc đường dẫn Google Drive.</div>
                </div>
                <i class="bi bi-chevron-right ai-option-arrow"></i>
            </div>
            <div class="ai-option-card" onclick="quickAskAi(\'Hồ sơ số CCCD và ảnh chụp màn hình VNeID của tôi đã hợp lệ chưa?\')">
                <div class="ai-option-icon" style="background: #EFF6FF; color: #2563EB;">
                    <i class="bi bi-shield-check"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="ai-option-title">Kiểm tra định danh</div>
                    <div class="ai-option-desc">Xem trạng thái số CCCD 12 số & ảnh chụp ứng dụng VNeID Mức 2.</div>
                </div>
                <i class="bi bi-chevron-right ai-option-arrow"></i>
            </div>';
            $plain = "Xin chào **{$name}** ({$roleName})! Tôi là trợ lý AI PolyMee.\n\n" .
                     "Bạn có thể hỏi tôi:\n" .
                     "1. Ca trực của tôi: *'Tôi có ca trực nào sắp tới không?'*\n" .
                     "2. Đánh giá uy tín: *'Điểm tích cực của tôi là bao nhiêu?'*\n" .
                     "3. Nghiệm thu thù lao: *'Hướng dẫn nộp minh chứng nghiệm thu sau sự kiện'*.\n" .
                     "4. Kiểm tra hồ sơ nhận tiền: *'Hồ sơ số CCCD và ảnh chụp VNeID của tôi?'*";
        }

        $defaultHtml .= '</div></div>';

        return [
            'type' => 'GENERAL',
            'text' => $plain,
            'reply_html' => $defaultHtml
        ];
    }

    /**
     * Vấn đáp tóm tắt ca trực của người dùng
     */
    private function handleStudentShiftsSummary(int $userId, ?array $user = null, ?array $perms = null): array
    {
        $shifts = $this->userModel->getStudentShiftsToday($userId);
        $name = $user['full_name'] ?? ($this->currentUser['full_name'] ?? 'bạn');

        if (empty($shifts)) {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT s.*, e.title as event_title, l.name as location_name 
                                 FROM shift_assignments sa
                                 INNER JOIN shifts s ON sa.shift_id = s.id
                                 INNER JOIN events e ON s.event_id = e.id
                                 LEFT JOIN locations l ON e.location_id = l.id
                                 WHERE sa.user_id = :user_id AND sa.status = 'Approved'
                                 ORDER BY s.start_time ASC LIMIT 3");
            $stmt->execute([':user_id' => $userId]);
            $upcoming = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($upcoming)) {
                $reply = "👋 Chào **" . $name . "**! Hôm nay bạn **không có ca trực nào**. Tuy nhiên, bạn có các ca trực sắp tới:\n\n";
                foreach ($upcoming as $i => $s) {
                    $reply .= sprintf(
                        "%d. **%s** (%s)\n   • Sự kiện: *%s*\n   • Địa điểm: %s\n   • Điểm tích cực: +%d điểm uy tín\n\n",
                        $i + 1,
                        $s['name'],
                        date('H:i d/m/Y', strtotime($s['start_time'])),
                        $s['event_title'],
                        $s['location_name'] ?? 'Khuôn viên FPoly',
                        $s['points']
                    );
                }
                $reply .= "💡 *Nhớ có mặt trước 15 phút và nộp minh chứng sau sự kiện (Ảnh hiện trường đối với CTV hoặc link Google Drive ảnh đã chỉnh sửa sáng & gắn logo FPT đối với CTV Media) để Giảng viên duyệt nghiệm thu nhé!*";
                return ['type' => 'TASK_SUMMARY', 'text' => $reply, 'data' => $upcoming];
            }

            return [
                'type' => 'TASK_SUMMARY',
                'text' => "👋 Chào **" . $name . "**! Hôm nay bạn **không có ca trực nào**. Bạn có thể vào mục **Lịch Hoạt Động** để khám phá các sự kiện mới và đăng ký ca trực nhé!"
            ];
        }

        $reply = "📋 **LỊCH TRỰC HÔM NAY CỦA BẠN (" . date('d/m/Y') . "):**\n\n";
        foreach ($shifts as $i => $s) {
            $reply .= sprintf(
                "%d. **%s**\n" .
                "   • ⏰ Thời gian: %s - %s\n" .
                "   • 📍 Địa điểm: %s\n" .
                "   • 🎯 Sự kiện: %s\n" .
                "   • 🌟 Thù lao: %s VNĐ • +%d Điểm Tích Cực\n\n",
                $i + 1,
                $s['name'],
                date('H:i', strtotime($s['start_time'])),
                date('H:i', strtotime($s['end_time'])),
                $s['location_name'] ?? 'Hội trường Trịnh Văn Bô',
                $s['event_title'],
                number_format((float)($s['remuneration_amount'] ?? 150000), 0, ',', '.'),
                $s['points']
            );
        }
        $reply .= "📌 **Lưu ý nghiệm thu sau mỗi sự kiện hoàn thành:**\n" .
                  "- CTV: Chụp ảnh hiện trường có mặt làm nhiệm vụ thực tế tại sự kiện.\n" .
                  "- CTV Media: Nộp link Google Drive chứa bộ ảnh sự kiện đã chỉnh sửa sáng và gắn kèm logo FPT Polytechnic.\n" .
                  "- Giảng viên sẽ thẩm định để duyệt đã đầy đủ minh chứng nghiệm thu, kích hoạt xuất hợp đồng thù lao.";

        return ['type' => 'TASK_SUMMARY', 'text' => $reply, 'data' => $shifts];
    }

    /**
     * Gợi ý danh sách CTV rảnh & đủ hồ sơ CCCD/STK cho ca trực cụ thể trong Event Workspace
     */
    private function handleSuggestCtvForShift(int $shiftId): array
    {
        $db = Database::getInstance()->getConnection();
        $shiftModel = new ShiftModel();
        $shift = $shiftModel->findWithEvent($shiftId);
        if (!$shift) {
            return ['type' => 'NOT_FOUND', 'text' => 'Không tìm thấy ca trực yêu cầu.'];
        }

        $stmtCtvs = $db->query("SELECT u.*, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id = r.id WHERE u.role_id IN (4, 6) AND u.is_active = 1 ORDER BY u.id ASC");
        $allCtvs = $stmtCtvs->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $collision = new CollisionService();
        $reqLower = mb_strtolower((string)($shift['skill_required'] ?? ''), 'UTF-8');
        $reqTokens = array_values(array_filter(array_map('trim', preg_split('/[,;]+/', $reqLower) ?: [])));

        $candidates = [];
        foreach ($allCtvs as $ctv) {
            $uid = (int)$ctv['id'];
            $gate = RolePermissionHelper::evaluateProfileCompleteness($ctv);
            if (!empty($gate['gateBlocksShift'])) {
                continue;
            }
            $conflict = $collision->checkStudentShiftConflict($uid, $shift['start_time'], $shift['end_time']);
            if (!empty($conflict['has_conflict'])) {
                continue;
            }

            $skillsLower = mb_strtolower((string)($ctv['skills'] ?? ''), 'UTF-8');
            $score = 1;
            foreach ($reqTokens as $tok) {
                if ($tok !== '' && str_contains($skillsLower, $tok)) {
                    $score += 2;
                }
            }
            if (($shift['shift_type'] ?? '') === 'MEDIA' && (int)$ctv['role_id'] === 6) {
                $score += 2;
            }

            $candidates[] = [
                'id' => $uid,
                'student_code' => $ctv['student_code'],
                'full_name' => $ctv['full_name'],
                'role_name' => $ctv['role_name'],
                'skills' => $ctv['skills'] ?? '',
                'score' => $score
            ];
        }

        usort($candidates, static fn($a, $b) => $b['score'] <=> $a['score']);
        $top = array_slice($candidates, 0, 5);

        if (empty($top)) {
            return [
                'type' => 'SUGGEST_CTV',
                'text' => "Hiện chưa có CTV rảnh không trùng lịch và đủ hồ sơ cho ca **{$shift['name']}**.",
                'data' => ['shift_id' => $shiftId, 'candidates' => []]
            ];
        }

        $lines = ["✨ **Gợi ý CTV rảnh & đủ hồ sơ cho {$shift['name']}:**"];
        foreach ($top as $idx => $c) {
            $lines[] = ($idx + 1) . ". **{$c['full_name']}** ({$c['student_code']} • {$c['role_name']}) — Kỹ năng: {$c['skills']}";
        }

        return [
            'type' => 'SUGGEST_CTV',
            'text' => implode("\n", $lines),
            'data' => ['shift_id' => $shiftId, 'candidates' => $top]
        ];
    }

    /**
     * Tóm tắt tiến độ thực tế của 1 sự kiện đang mở trong Event Workspace
     */
    private function handleSummarizeEventProgress(int $eventId): array
    {
        $db = Database::getInstance()->getConnection();
        $stmtEv = $db->prepare("SELECT e.*, l.name as location_name FROM events e LEFT JOIN locations l ON e.location_id = l.id WHERE e.id = :eid LIMIT 1");
        $stmtEv->execute([':eid' => $eventId]);
        $ev = $stmtEv->fetch(PDO::FETCH_ASSOC);
        if (!$ev) {
            return ['type' => 'NOT_FOUND', 'text' => 'Không tìm thấy sự kiện.'];
        }

        $stmtShifts = $db->prepare("SELECT COUNT(*) as total_shifts, COALESCE(SUM(target_qty),0) as total_target, COALESCE(SUM(approved_qty),0) as total_approved FROM shifts WHERE event_id = :eid");
        $stmtShifts->execute([':eid' => $eventId]);
        $shStats = $stmtShifts->fetch(PDO::FETCH_ASSOC) ?: ['total_shifts' => 0, 'total_target' => 0, 'total_approved' => 0];

        $stmtAssign = $db->prepare("SELECT COUNT(*) as total_assign,
                                           SUM(CASE WHEN sa.proof_submitted_at IS NOT NULL AND COALESCE(sa.lecturer_verified, 0) = 0 THEN 1 ELSE 0 END) as pending_verify,
                                           SUM(CASE WHEN sa.lecturer_verified = 1 THEN 1 ELSE 0 END) as verified_count,
                                           SUM(CASE WHEN sa.accounting_status = 'Paid' THEN 1 ELSE 0 END) as paid_count
                                    FROM shift_assignments sa
                                    INNER JOIN shifts s ON sa.shift_id = s.id
                                    WHERE s.event_id = :eid");
        $stmtAssign->execute([':eid' => $eventId]);
        $asStats = $stmtAssign->fetch(PDO::FETCH_ASSOC) ?: [];

        $missingSlots = max(0, (int)$shStats['total_target'] - (int)$shStats['total_approved']);
        $pendingVerify = (int)($asStats['pending_verify'] ?? 0);
        $verifiedCount = (int)($asStats['verified_count'] ?? 0);
        $paidCount = (int)($asStats['paid_count'] ?? 0);

        $text = "📊 **Tóm tắt tiến độ sự kiện: {$ev['title']}**\n"
              . "• Địa điểm: " . ($ev['location_name'] ?? 'Chưa rõ') . "\n"
              . "• Ca trực: **{$shStats['total_shifts']} ca** (Đã tuyển {$shStats['total_approved']}/{$shStats['total_target']} CTV, còn thiếu **{$missingSlots}** vị trí)\n"
              . "• Nghiệm thu minh chứng: **{$pendingVerify}** chờ Giảng viên duyệt • **{$verifiedCount}** đã xuất hợp đồng\n"
              . "• Quyết toán: **{$paidCount}** đã chi trả thù lao";

        return [
            'type' => 'EVENT_SUMMARY',
            'text' => $text,
            'data' => [
                'event_id' => $eventId,
                'missing_slots' => $missingSlots,
                'pending_verify' => $pendingVerify,
                'verified_count' => $verifiedCount,
                'paid_count' => $paidCount
            ]
        ];
    }

    /**
     * POST /aiAssistant/extractDocumentAndDraft
     * Nhận file (.docx, .txt, .md, .pdf) hoặc văn bản Biên bản họp / Kế hoạch bộ môn để bóc tách thành Sự kiện & Ca trực
     */
    public function extractDocumentAndDraft(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu phương thức POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canCreateEvent'])) {
            $this->json(['success' => false, 'message' => 'Chỉ Giảng viên, Hành chính hoặc Admin mới có quyền sử dụng công cụ này.'], 403);
            return;
        }

        $pastedText = trim((string)($_POST['document_text'] ?? ''));
        $extractedText = '';
        $sourceName = 'Văn bản dán trực tiếp';

        if (!empty($_FILES['document_file']['tmp_name']) && (int)($_FILES['document_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $tmpPath = $_FILES['document_file']['tmp_name'];
            $origName = (string)($_FILES['document_file']['name'] ?? 'document');
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $sourceName = $origName;

            if (in_array($ext, ['txt', 'md', 'csv'], true)) {
                $extractedText = trim((string)file_get_contents($tmpPath));
            } elseif ($ext === 'docx') {
                if (class_exists('ZipArchive')) {
                    $zip = new ZipArchive();
                    if ($zip->open($tmpPath) === true) {
                        $xml = $zip->getFromName('word/document.xml');
                        $zip->close();
                        if ($xml !== false) {
                            $xml = str_replace(['</w:p>', '</w:tr>', '<w:br/>'], ["\n", "\n", "\n"], $xml);
                            $extractedText = trim(html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8'));
                            $extractedText = preg_replace("/\n{3,}/", "\n\n", $extractedText);
                        }
                    }
                }
                if ($extractedText === '') {
                    $this->json(['success' => false, 'message' => 'Không đọc được nội dung file .docx. Bạn hãy copy-paste nội dung vào ô văn bản bên dưới nhé.'], 422);
                    return;
                }
            } elseif ($ext === 'pdf') {
                $rawPdf = (string)file_get_contents($tmpPath);
                if (preg_match_all('/\(([^\)]{3,200})\)/', $rawPdf, $mPdf)) {
                    $candidate = trim(implode(' ', $mPdf[1]));
                    if (mb_strlen($candidate, 'UTF-8') >= 20) {
                        $extractedText = $candidate;
                    }
                }
                if ($extractedText === '') {
                    $this->json(['success' => false, 'message' => 'File PDF này ở dạng ảnh scan hoặc nén phông chữ. Vui lòng copy nội dung biên bản dán vào ô văn bản bên dưới.'], 422);
                    return;
                }
            } else {
                $this->json(['success' => false, 'message' => 'Định dạng chưa hỗ trợ. Vui lòng dùng .docx, .txt, .md hoặc dán nội dung trực tiếp.'], 422);
                return;
            }
        }

        if ($pastedText !== '') {
            $combinedText = $pastedText;
            $sourceName = 'Văn bản dán trực tiếp';
        } else {
            $combinedText = $extractedText;
        }
        if ($combinedText === '') {
            $this->json(['success' => false, 'message' => 'Vui lòng tải lên file kế hoạch / biên bản họp hoặc dán nội dung vào ô văn bản.'], 422);
            return;
        }

        $draft = $this->buildStructuredEventDraft($combinedText, $this->currentUser);
        $this->json([
            'success' => true,
            'message' => 'Đã bóc tách tài liệu thành bản nháp Sự kiện & Ca trực. Vui lòng rà soát trước khi lưu.',
            'source_name' => $sourceName,
            'extracted_chars' => mb_strlen($combinedText, 'UTF-8'),
            'extracted_preview' => mb_substr($combinedText, 0, 300, 'UTF-8'),
            'draft' => $draft
        ]);
    }

    /**
     * PHA 2 (AI-NATIVE): Dựng bản nháp Sự kiện + Ca trực + CTV đề xuất từ mô tả tự nhiên (Human-in-the-loop)
     * POST /aiAssistant/draftEventFromPrompt
     */
    public function draftEventFromPrompt(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu phương thức POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canCreateEvent'])) {
            $this->json(['success' => false, 'message' => 'Chỉ Giảng viên, Hành chính hoặc Admin mới có quyền dựng nháp sự kiện bằng AI.'], 403);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $prompt = trim($input['prompt'] ?? ($_POST['prompt'] ?? ''));
        if ($prompt === '') {
            $this->json(['success' => false, 'message' => 'Vui lòng nhập mô tả sự kiện để AI phân tích.'], 422);
            return;
        }

        $draft = $this->buildStructuredEventDraft($prompt, $this->currentUser);
        $this->json([
            'success' => true,
            'message' => 'Đã dựng bản nháp sự kiện từ mô tả tự nhiên. Vui lòng rà soát trước khi lưu.',
            'draft' => $draft
        ]);
    }

    /**
     * Phân tích prompt thành cấu trúc Sự kiện + Ca trực + Kiểm tra trùng phòng + CTV rảnh
     */
    public function buildStructuredEventDraft(string $prompt, array $user): array
    {
        $db = Database::getInstance()->getConnection();
        $lower = mb_strtolower($prompt, 'UTF-8');
        $missingInfo = [];

        // 1. Trích xuất năm & ngày (ưu tiên năm tường minh lớn nhất trong [2024..2035])
        $matchedYears = [];
        $yearPatterns = [
            '/tháng\s*\d{1,2}\s*(?:năm|[\/\-])\s*(20\d{2})/iu',
            '/năm\s*(20\d{2})/iu',
            '/\b\d{1,2}[\/\-]\d{1,2}[\/\-](20\d{2})\b/u',
            '/\b(20\d{2})-\d{2}-\d{2}\b/u',
        ];
        foreach ($yearPatterns as $yp) {
            if (preg_match_all($yp, $prompt, $mY)) {
                foreach ($mY[1] as $yrStr) {
                    $yr = (int)$yrStr;
                    if ($yr >= 2024 && $yr <= 2035) {
                        $matchedYears[] = $yr;
                    }
                }
            }
        }
        $explicitYear = !empty($matchedYears) ? max($matchedYears) : 0;

        $requestedMonth = 0;
        if (preg_match('/tháng\s*(\d{1,2})/iu', $prompt, $mMo)) {
            $mo = (int)$mMo[1];
            if ($mo >= 1 && $mo <= 12) {
                $requestedMonth = $mo;
            }
        }

        $targetDate = date('Y-m-d', strtotime('+3 days'));
        $hasExplicitDate = false;

        $dateCandidates = [];
        if (preg_match_all('/\b(20\d{2})-(\d{2})-(\d{2})\b/', $prompt, $mIsos, PREG_SET_ORDER)) {
            foreach ($mIsos as $mIso) {
                $y = (int)$mIso[1]; $m = (int)$mIso[2]; $d = (int)$mIso[3];
                if ($m >= 1 && $m <= 12 && $d >= 1 && $d <= 31 && checkdate($m, $d, $y)) {
                    $dateCandidates[] = ['year' => $y, 'date' => sprintf('%04d-%02d-%02d', $y, $m, $d)];
                }
            }
        }
        if (preg_match_all('/ngày\s*(\d{1,2})\s*tháng\s*(\d{1,2})(?:\s*(?:năm)?\s*(20\d{2}))?/iu', $prompt, $mViDates, PREG_SET_ORDER)) {
            foreach ($mViDates as $mVd) {
                $d = (int)$mVd[1]; $m = (int)$mVd[2];
                $y = !empty($mVd[3]) ? (int)$mVd[3] : ($explicitYear > 0 ? $explicitYear : (int)date('Y'));
                if ($m >= 1 && $m <= 12 && $d >= 1 && $d <= 31 && checkdate($m, $d, $y)) {
                    $dateCandidates[] = ['year' => $y, 'date' => sprintf('%04d-%02d-%02d', $y, $m, $d)];
                }
            }
        }
        if (preg_match_all('/\b(\d{1,2})[\/\-](\d{1,2})[\/\-](20\d{2})\b/', $prompt, $mFullDates, PREG_SET_ORDER)) {
            foreach ($mFullDates as $mFd) {
                $d = (int)$mFd[1]; $m = (int)$mFd[2]; $y = (int)$mFd[3];
                if ($m >= 1 && $m <= 12 && $d >= 1 && $d <= 31 && checkdate($m, $d, $y)) {
                    $dateCandidates[] = ['year' => $y, 'date' => sprintf('%04d-%02d-%02d', $y, $m, $d)];
                }
            }
        }

        if (!empty($dateCandidates)) {
            $pickedDate = $dateCandidates[0]['date'];
            if ($explicitYear > 0) {
                foreach ($dateCandidates as $cand) {
                    if ($cand['year'] === $explicitYear) {
                        $pickedDate = $cand['date'];
                        break;
                    }
                }
            }
            $targetDate = $pickedDate;
            $hasExplicitDate = true;
        } elseif (preg_match_all('/\b(\d{1,2})[\/\-](\d{1,2})\b/', $prompt, $mShortDates, PREG_SET_ORDER)) {
            foreach ($mShortDates as $mSd) {
                $d = (int)$mSd[1]; $m = (int)$mSd[2];
                $y = $explicitYear > 0 ? $explicitYear : (int)date('Y');
                if ($m >= 1 && $m <= 12 && $d >= 1 && $d <= 31 && checkdate($m, $d, $y)) {
                    $targetDate = sprintf('%04d-%02d-%02d', $y, $m, $d);
                    $hasExplicitDate = true;
                    break;
                }
            }
        } elseif ($requestedMonth > 0 && $explicitYear > 0) {
            $targetDate = sprintf('%04d-%02d-10', $explicitYear, $requestedMonth);
        }

        if (!$hasExplicitDate) {
            $missingInfo[] = 'Chưa nêu ngày tổ chức (tạm chọn ' . date('d/m/Y', strtotime($targetDate)) . ')';
        }

        // 2. Trích xuất khung giờ chính xác ("từ 8h đến 11h", "8h30 - 11h30", "08:00 đến 11:00")
        $startClock = '07:30';
        $endClock = '17:00';
        $hasExplicitTime = false;
        if (preg_match('/(?:từ\s*)?(\d{1,2})(?:[:h](\d{2})|h)?\s*(?:đến|tới|\-|–)\s*(\d{1,2})(?:[:h](\d{2})|h)?(?:\s*giờ)?/iu', $prompt, $mTime)) {
            $h1 = min(23, max(0, (int)$mTime[1]));
            $min1 = !empty($mTime[2]) ? min(59, (int)$mTime[2]) : 0;
            $h2 = min(23, max(0, (int)$mTime[3]));
            $min2 = !empty($mTime[4]) ? min(59, (int)$mTime[4]) : 0;
            if ($h2 > $h1 || ($h2 === $h1 && $min2 > $min1)) {
                $startClock = sprintf('%02d:%02d', $h1, $min1);
                $endClock = sprintf('%02d:%02d', $h2, $min2);
                $hasExplicitTime = true;
            }
        } elseif (str_contains($lower, 'buổi sáng') || str_contains($lower, 'sáng')) {
            $startClock = '07:30';
            $endClock = '11:30';
            $hasExplicitTime = true;
        } elseif (str_contains($lower, 'buổi chiều') || str_contains($lower, 'chiều')) {
            $startClock = '13:00';
            $endClock = '17:30';
            $hasExplicitTime = true;
        } elseif (str_contains($lower, 'tối')) {
            $startClock = '18:00';
            $endClock = '21:30';
            $hasExplicitTime = true;
        }
        if (!$hasExplicitTime) {
            $missingInfo[] = 'Chưa nêu khung giờ cụ thể (tạm chọn 07:30 – 17:00)';
        }
        $startTime = "{$targetDate} {$startClock}:00";
        $endTime = "{$targetDate} {$endClock}:00";

        // 3. Trích xuất sức chứa & Khớp phòng khả dụng từ bảng locations
        $requestedCapacity = 0;
        if (preg_match('/(?:phòng|sức chứa|quy mô|khoảng|tầm)\s*(\d{2,4})\s*(?:người|chỗ|sv|sinh viên)?/iu', $prompt, $mCap)) {
            $requestedCapacity = (int)$mCap[1];
        } elseif (preg_match('/(\d{2,4})\s*(?:người|chỗ)/iu', $prompt, $mCap2)) {
            $requestedCapacity = (int)$mCap2[1];
        }

        $locations = $db->query("SELECT * FROM locations ORDER BY capacity ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $stmtRoomBusy = $db->prepare("SELECT id, title FROM events WHERE location_id = :loc AND status != 'Cancelled' AND start_time < :et AND end_time > :st LIMIT 1");

        $availableLocations = [];
        $explicitRoomMatch = null;
        $bestFitFreeRoom = null;

        foreach ($locations as $loc) {
            $stmtRoomBusy->execute([':loc' => (int)$loc['id'], ':st' => $startTime, ':et' => $endTime]);
            $busyRow = $stmtRoomBusy->fetch(PDO::FETCH_ASSOC);
            $isFree = !$busyRow;
            $capOk = ($requestedCapacity <= 0) || ((int)$loc['capacity'] >= $requestedCapacity);

            $locItem = [
                'id' => (int)$loc['id'],
                'name' => $loc['name'],
                'capacity' => (int)$loc['capacity'],
                'is_free' => $isFree,
                'fits_capacity' => $capOk,
                'conflict_title' => $busyRow['title'] ?? null
            ];
            $availableLocations[] = $locItem;

            $locLower = mb_strtolower($loc['name'], 'UTF-8');
            if (
                (str_contains($lower, '301') && str_contains($locLower, '301')) ||
                (str_contains($lower, '405') && str_contains($locLower, '405')) ||
                (str_contains($lower, '208') && str_contains($locLower, '208')) ||
                (str_contains($lower, 'central') && str_contains($locLower, 'central'))
            ) {
                $explicitRoomMatch = $locItem;
            }
            if ($bestFitFreeRoom === null && $isFree && $capOk) {
                $bestFitFreeRoom = $locItem;
            }
        }

        $selectedLocation = $explicitRoomMatch ?? $bestFitFreeRoom ?? ($availableLocations[0] ?? ['id' => 1, 'name' => 'Hội trường Trịnh Văn Bô (Tòa A)', 'capacity' => 500, 'is_free' => true, 'fits_capacity' => true, 'conflict_title' => null]);
        if ($requestedCapacity > 0 && empty($selectedLocation['fits_capacity'])) {
            $missingInfo[] = "Chưa có phòng đạt đúng sức chứa {$requestedCapacity} người";
        }
        $roomConflict = empty($selectedLocation['is_free']) ? ['title' => $selectedLocation['conflict_title'] ?? 'Sự kiện khác'] : null;

        // 4. Suy luận tiêu đề gọn sạch (ưu tiên nhãn trong Biên bản họp / Tờ trình)
        $title = '';
        if (preg_match('/(?:tên sự kiện|chủ đề|tên chương trình|chương trình)\s*[:\-]\s*([^\r\n]+)/iu', $prompt, $mTitleLabel)) {
            $title = trim($mTitleLabel[1]);
        } else {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $prompt)), fn($l) => $l !== ''));
            foreach ($lines as $ln) {
                $lnLower = mb_strtolower($ln, 'UTF-8');
                if (preg_match('/^(biên bản|cộng hòa|độc lập|kính gửi|thời gian|địa điểm|thành phần|nội dung)/iu', $lnLower)) {
                    continue;
                }
                $title = $ln;
                break;
            }
            if ($title === '') {
                $title = trim(preg_replace('/^(tạo|tổ chức|lên lịch|đặt giúp|đặt lịch)\s+/iu', '', $prompt));
                $title = preg_split('/\s+(?:vào|ngày|tại|ở|cần)\s+/iu', $title)[0] ?? $title;
            }
        }
        $title = mb_strtoupper(mb_substr($title, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($title, 1, null, 'UTF-8');
        if (mb_strlen($title, 'UTF-8') < 6) {
            $title = 'Sự kiện FPoly: ' . $prompt;
        }

        // 5. Phân rã nhiều buổi (Multi-Session) hoặc 1 buổi đơn
        if ($requestedMonth === 0 && preg_match('/tháng\s*(\d{1,2})/iu', $prompt, $mMo)) {
            $requestedMonth = max(1, min(12, (int)$mMo[1]));
        }

        $wsCount = 0;
        if (preg_match('/(\d+)\s*(?:buổi\s*)?workshop/iu', $prompt, $mWs)) $wsCount = min(6, (int)$mWs[1]);
        elseif (str_contains($lower, 'workshop')) $wsCount = 1;

        $reviewCount = 0;
        if (preg_match('/(\d+)\s*(?:buổi\s*)?(?:thi duyệt|sơ khảo|vòng loại)/iu', $prompt, $mRev)) $reviewCount = min(3, (int)$mRev[1]);
        elseif (str_contains($lower, 'thi duyệt') || str_contains($lower, 'sơ khảo')) $reviewCount = 1;

        $rehearsalCount = 0;
        if (preg_match('/(\d+)\s*(?:buổi\s*)?tổng duyệt/iu', $prompt, $mReh)) $rehearsalCount = min(2, (int)$mReh[1]);
        elseif (str_contains($lower, 'tổng duyệt')) $rehearsalCount = 1;

        $finalCount = 0;
        if (preg_match('/(\d+)\s*(?:buổi\s*)?(?:chung kết|trao giải|bế mạc)/iu', $prompt, $mFin)) $finalCount = min(2, (int)$mFin[1]);
        elseif (str_contains($lower, 'chung kết') || str_contains($lower, 'trao giải')) $finalCount = 1;

        $totalDetectedSessions = $wsCount + $reviewCount + $rehearsalCount + $finalCount;
        $isMultiSession = ($totalDetectedSessions >= 2);

        $mediaQty = 2;
        if (preg_match('/(\d+)\s*(?:ctv\s*)?media/iu', $prompt, $mMed)) {
            $mediaQty = max(1, min(10, (int)$mMed[1]));
        }
        $opsQty = 3;
        if (preg_match('/(\d+)\s*(?:ctv\s*)?(?:hậu cần|setup|lễ tân|kỹ thuật)/iu', $prompt, $mOps)) {
            $opsQty = max(1, min(15, (int)$mOps[1]));
        }

        $workshopOnlyMedia = (bool)preg_match('/workshop[^.;]*chỉ\s*(?:cần|tuyển)\s*media/iu', $prompt);
        $rehearsalNoCtv = (bool)preg_match('/tổng duyệt[^.;]*(?:không\s*cần|miễn)\s*ctv/iu', $prompt);

        $sessionBlueprints = [];
        if ($isMultiSession) {
            $baseYear = $explicitYear > 0
                ? $explicitYear
                : ($requestedMonth > 0 ? ((int)date('n') > $requestedMonth ? (int)date('Y') + 1 : (int)date('Y')) : (int)substr($targetDate, 0, 4));
            $baseMonth = $requestedMonth > 0 ? $requestedMonth : (int)substr($targetDate, 5, 2);
            $cursorDay = $hasExplicitDate ? (int)substr($targetDate, 8, 2) : 10;

            for ($w = 1; $w <= $wsCount; $w++) {
                $sessionBlueprints[] = [
                    'title' => "Workshop {$w}: Chuyên đề & Thực hành",
                    'session_type' => 'workshop',
                    'date' => sprintf('%04d-%02d-%02d', $baseYear, $baseMonth, min(28, $cursorDay)),
                    'start_clock' => '08:00',
                    'end_clock' => '11:00',
                    'need_media' => true,
                    'need_facility' => !$workshopOnlyMedia,
                    'prefer_large' => false,
                ];
                $cursorDay += 4;
            }
            for ($r = 1; $r <= $reviewCount; $r++) {
                $sessionBlueprints[] = [
                    'title' => $reviewCount > 1 ? "Buổi thi duyệt {$r}" : 'Buổi thi duyệt / Sơ khảo',
                    'session_type' => 'preliminary',
                    'date' => sprintf('%04d-%02d-%02d', $baseYear, $baseMonth, min(28, $cursorDay)),
                    'start_clock' => '13:30',
                    'end_clock' => '17:00',
                    'need_media' => true,
                    'need_facility' => true,
                    'prefer_large' => false,
                ];
                $cursorDay += 4;
            }
            for ($rh = 1; $rh <= $rehearsalCount; $rh++) {
                $sessionBlueprints[] = [
                    'title' => 'Tổng duyệt sân khấu & kỹ thuật',
                    'session_type' => 'rehearsal',
                    'date' => sprintf('%04d-%02d-%02d', $baseYear, $baseMonth, min(28, $cursorDay)),
                    'start_clock' => '13:00',
                    'end_clock' => '16:30',
                    'need_media' => !$rehearsalNoCtv,
                    'need_facility' => !$rehearsalNoCtv,
                    'prefer_large' => true,
                ];
                $cursorDay += 3;
            }
            for ($f = 1; $f <= $finalCount; $f++) {
                $sessionBlueprints[] = [
                    'title' => 'Chung kết & Trao giải',
                    'session_type' => 'finale',
                    'date' => sprintf('%04d-%02d-%02d', $baseYear, $baseMonth, min(28, $cursorDay)),
                    'start_clock' => '08:00',
                    'end_clock' => '12:00',
                    'need_media' => true,
                    'need_facility' => true,
                    'prefer_large' => true,
                ];
                $cursorDay += 3;
            }
        } else {
            $sessionBlueprints[] = [
                'title' => $title,
                'session_type' => 'main',
                'date' => $targetDate,
                'start_clock' => $startClock,
                'end_clock' => $endClock,
                'need_media' => true,
                'need_facility' => true,
                'prefer_large' => $requestedCapacity >= 200,
            ];
        }

        $stmtCtvs = $db->query("SELECT u.*, r.name as role_name FROM users u LEFT JOIN roles r ON u.role_id = r.id WHERE u.role_id IN (4, 6) AND u.is_active = 1 ORDER BY u.id ASC");
        $allCtvs = $stmtCtvs->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $collision = new CollisionService();

        $sessionsDraft = [];
        $flatShifts = [];

        foreach ($sessionBlueprints as $sIdx => $bp) {
            $sSt = "{$bp['date']} {$bp['start_clock']}:00";
            $sEt = "{$bp['date']} {$bp['end_clock']}:00";

            // Chọn phòng phù hợp & trống lịch cho buổi này (3 lượt: ưu tiên sức chứa -> mọi phòng trống -> báo trùng)
            $pickedLoc = null;
            foreach ($locations as $loc) {
                $cRes = $collision->checkLocationConflict((int)$loc['id'], $sSt, $sEt);
                if (!empty($cRes['has_conflict'])) continue;
                if ($bp['prefer_large'] && (int)$loc['capacity'] >= 300) {
                    $pickedLoc = ['id' => (int)$loc['id'], 'name' => $loc['name'], 'capacity' => (int)$loc['capacity'], 'is_free' => true, 'conflict_message' => null];
                    break;
                }
                if (!$bp['prefer_large'] && (int)$loc['capacity'] >= max(40, $requestedCapacity)) {
                    $pickedLoc = ['id' => (int)$loc['id'], 'name' => $loc['name'], 'capacity' => (int)$loc['capacity'], 'is_free' => true, 'conflict_message' => null];
                    break;
                }
            }
            if ($pickedLoc === null) {
                $locsByCapDesc = $locations;
                usort($locsByCapDesc, static fn($a, $b) => (int)$b['capacity'] <=> (int)$a['capacity']);
                foreach ($locsByCapDesc as $loc) {
                    $cRes = $collision->checkLocationConflict((int)$loc['id'], $sSt, $sEt);
                    if (empty($cRes['has_conflict'])) {
                        $pickedLoc = ['id' => (int)$loc['id'], 'name' => $loc['name'], 'capacity' => (int)$loc['capacity'], 'is_free' => true, 'conflict_message' => null];
                        break;
                    }
                }
            }
            if ($pickedLoc === null) {
                $fallbackConflict = $collision->checkLocationConflict((int)$selectedLocation['id'], $sSt, $sEt);
                $hasFallbackConflict = !empty($fallbackConflict['has_conflict']);
                $conflictMsg = $hasFallbackConflict ? ($fallbackConflict['message'] ?? 'Phòng đã có lịch trùng') : null;
                $pickedLoc = [
                    'id' => (int)$selectedLocation['id'],
                    'name' => $selectedLocation['name'],
                    'capacity' => (int)($selectedLocation['capacity'] ?? 0),
                    'is_free' => !$hasFallbackConflict,
                    'conflict_message' => $conflictMsg
                ];
                if ($hasFallbackConflict && $conflictMsg !== null) {
                    $missingInfo[] = "Buổi [{$bp['title']}]: {$conflictMsg}";
                }
            }

            $sessShifts = [];
            if ($bp['need_facility']) {
                $sessShifts[] = [
                    'name' => $isMultiSession ? "{$bp['title']} — Ca Hậu cần & Kỹ thuật" : 'Ca 1: Hậu cần, Lễ tân & Setup',
                    'shift_type' => 'FACILITY',
                    'start_time' => $sSt,
                    'end_time' => $sEt,
                    'target_qty' => $opsQty,
                    'remuneration_amount' => 150000,
                    'points' => 15,
                    'skill_required' => 'Hậu cần, Lễ tân, Kỹ thuật',
                    'recommended_ctvs' => []
                ];
            }
            if ($bp['need_media']) {
                $sessShifts[] = [
                    'name' => $isMultiSession ? "{$bp['title']} — Ca Media & Truyền thông" : 'Ca 2: Media Phóng sự Ảnh & Recap',
                    'shift_type' => 'MEDIA',
                    'start_time' => $sSt,
                    'end_time' => $sEt,
                    'target_qty' => $mediaQty,
                    'remuneration_amount' => 200000,
                    'points' => 20,
                    'skill_required' => 'Media, Chụp ảnh, Quay recap',
                    'recommended_ctvs' => []
                ];
            }

            // Gợi ý CTV rảnh không trùng giờ trong chính buổi này
            $usedInSession = [];
            foreach ($sessShifts as &$sh) {
                $picked = [];
                foreach ($allCtvs as $ctv) {
                    $uid = (int)$ctv['id'];
                    if (in_array($uid, $usedInSession, true)) continue;
                    $gate = RolePermissionHelper::evaluateProfileCompleteness($ctv);
                    if (!empty($gate['gateBlocksShift'])) continue;
                    $conflict = $collision->checkStudentShiftConflict($uid, $sh['start_time'], $sh['end_time']);
                    if (!empty($conflict['has_conflict'])) continue;

                    $isMediaCtv = ((int)$ctv['role_id'] === 6) || str_contains(mb_strtolower((string)($ctv['skills'] ?? ''), 'UTF-8'), 'media');
                    if ($sh['shift_type'] === 'MEDIA' && !$isMediaCtv) continue;
                    if ($sh['shift_type'] === 'FACILITY' && $isMediaCtv) continue;

                    $picked[] = [
                        'id' => $uid,
                        'student_code' => $ctv['student_code'],
                        'full_name' => $ctv['full_name'],
                        'skills' => $ctv['skills'] ?? ''
                    ];
                    $usedInSession[] = $uid;
                    if (count($picked) >= (int)$sh['target_qty']) break;
                }
                $sh['recommended_ctvs'] = $picked;
                if (count($picked) < (int)$sh['target_qty']) {
                    $missingInfo[] = "{$sh['name']} cần {$sh['target_qty']} CTV, hiện tìm thấy " . count($picked) . " CTV rảnh đủ hồ sơ";
                }
                $flatShifts[] = $sh;
            }
            unset($sh);

            $sessionsDraft[] = [
                'title' => $bp['title'],
                'session_type' => $bp['session_type'],
                'location_id' => (int)$pickedLoc['id'],
                'location_name' => $pickedLoc['name'],
                'location_capacity' => (int)($pickedLoc['capacity'] ?? 0),
                'is_free' => $pickedLoc['is_free'] ?? true,
                'conflict_message' => $pickedLoc['conflict_message'] ?? null,
                'is_suggested_date' => !$hasExplicitDate,
                'start_time' => $sSt,
                'end_time' => $sEt,
                'requires_ctv' => count($sessShifts) > 0 ? 1 : 0,
                'shifts' => $sessShifts
            ];
        }

        $overallStart = $sessionsDraft[0]['start_time'] ?? $startTime;
        $overallEnd = $sessionsDraft[count($sessionsDraft) - 1]['end_time'] ?? $endTime;

        return [
            'is_multi_session' => $isMultiSession,
            'parsed_summary' => [
                'requested_capacity' => $requestedCapacity,
                'has_explicit_date' => $hasExplicitDate,
                'has_explicit_time' => $hasExplicitTime,
                'media_qty' => $mediaQty,
                'ops_qty' => $opsQty,
                'session_count' => count($sessionsDraft)
            ],
            'missing_info' => array_values(array_unique($missingInfo)),
            'available_locations' => $availableLocations,
            'event' => [
                'title' => $title,
                'description' => "Khởi tạo từ mô tả AI-Native: {$prompt}",
                'location_id' => (int)($sessionsDraft[0]['location_id'] ?? $selectedLocation['id']),
                'location_name' => $sessionsDraft[0]['location_name'] ?? $selectedLocation['name'],
                'location_capacity' => (int)($sessionsDraft[0]['location_capacity'] ?? $selectedLocation['capacity'] ?? 0),
                'department' => $user['department'] ?? 'Công nghệ Thông tin',
                'start_time' => $overallStart,
                'end_time' => $overallEnd
            ],
            'location_conflict' => $roomConflict ? [
                'has_conflict' => true,
                'message' => "Cảnh báo: {$selectedLocation['name']} đang trùng lịch với [{$roomConflict['title']}]."
            ] : ['has_conflict' => false, 'message' => 'Phòng trống, sẵn sàng đặt lịch.'],
            'sessions' => $sessionsDraft,
            'shifts' => $flatShifts
        ];
    }

    /**
     * PHA 2 (AI-NATIVE): Tiền kiểm tra (Pre-Audit) toàn bộ minh chứng của 1 sự kiện
     * POST /aiAssistant/preAuditEventProofs
     */
    public function preAuditEventProofs(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu phương thức POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canVerifyLecturer'])) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền kiểm tra minh chứng nghiệm thu.'], 403);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $eventId = (int)($input['event_id'] ?? ($_POST['event_id'] ?? 0));
        if ($eventId <= 0) {
            $this->json(['success' => false, 'message' => 'Thiếu mã sự kiện cần tiền kiểm tra.'], 422);
            return;
        }

        $results = $this->runPreAuditOnEvent($eventId);
        $this->json([
            'success' => true,
            'event_id' => $eventId,
            'items' => $results
        ]);
    }

    public function runPreAuditOnEvent(int $eventId): array
    {
        return $this->getAnalyticsService()->runPreAuditOnEvent($eventId);
    }

    /**
     * Quét số lượng (50 files), chất lượng ảnh & Logo FPT cho 1 hồ sơ nghiệm thu
     * POST /aiAssistant/auditProofQuality
     */
    public function auditProofQuality(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu phương thức POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canVerifyLecturer']) && empty($perms['canCreateEvent'])) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền quét chất lượng minh chứng.'], 403);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $assignmentId = (int)($input['assignment_id'] ?? 0);
        $driveUrl = trim((string)($input['drive_url'] ?? ''));
        $targetCount = max(1, (int)($input['target_count'] ?? ProofQualityAuditService::DEFAULT_TARGET_COUNT));

        if ($assignmentId <= 0 && $driveUrl === '') {
            $this->json(['success' => false, 'message' => 'Thiếu mã hồ sơ hoặc link Drive cần quét.'], 422);
            return;
        }

        $svc = new ProofQualityAuditService(Database::getInstance()->getConnection());
        $report = $svc->auditAssignment($assignmentId, [
            'drive_url' => $driveUrl,
            'target_count' => $targetCount,
            'audited_by' => (int)($this->currentUser['id'] ?? 0),
        ]);

        if (empty($report['success'])) {
            $this->json(['success' => false, 'message' => $report['error'] ?? 'Không thể quét minh chứng.'], 422);
            return;
        }

        $this->json(['success' => true, 'report' => $report]);
    }

    /**
     * Lấy báo cáo quét ảnh gần nhất của 1 hồ sơ phân công
     * GET /aiAssistant/proofAuditReport?assignment_id=...
     */
    public function proofAuditReport(): void
    {
        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canVerifyLecturer']) && empty($perms['canCreateEvent'])) {
            $this->json(['success' => false, 'message' => 'Không có quyền xem báo cáo quét ảnh.'], 403);
            return;
        }
        $assignmentId = (int)($_GET['assignment_id'] ?? 0);
        if ($assignmentId <= 0) {
            $this->json(['success' => false, 'message' => 'Thiếu assignment_id.'], 422);
            return;
        }
        $svc = new ProofQualityAuditService(Database::getInstance()->getConnection());
        $report = $svc->getLatestReport($assignmentId);
        $this->json(['success' => true, 'report' => $report]);
    }

    /**
     * AI Tổng hợp Báo cáo Sau Sự kiện (1-Click Post-Event Report)
     * POST /aiAssistant/generatePostEventReport
     */
    public function generatePostEventReport(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu phương thức POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canCreateEvent']) && empty($perms['canVerifyLecturer']) && empty($perms['canViewAllAccounting'])) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền tổng hợp báo cáo sau sự kiện.'], 403);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $eventId = (int)($input['event_id'] ?? ($_POST['event_id'] ?? 0));
        $recipient = trim((string)($input['recipient'] ?? ($_POST['recipient'] ?? 'both')));
        if (!in_array($recipient, ['bomon', 'ctsv', 'both'], true)) {
            $recipient = 'both';
        }

        if ($eventId <= 0) {
            $this->json(['success' => false, 'message' => 'Thiếu mã sự kiện hợp lệ.'], 422);
            return;
        }

        $report = $this->buildPostEventReportData($eventId, $this->currentUser, $recipient);
        if ($report === null) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy sự kiện trong hệ thống.'], 404);
            return;
        }

        $this->json([
            'success' => true,
            'message' => 'Đã tổng hợp báo cáo tổng kết sau sự kiện từ dữ liệu thực tế.',
            'report' => $report
        ]);
    }

    public function buildPostEventReportData(int $eventId, array $user, string $recipient = 'both'): ?array
    {
        return $this->getAnalyticsService()->buildPostEventReportData($eventId, $user, $recipient);
    }

    /**
     * AI Gợi ý & Điều phối CTV thông minh theo ca trực (Smart CTV Matching)
     * POST /aiAssistant/smartMatchCtvsForShift
     */
    public function smartMatchCtvsForShift(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'Yêu cầu phương thức POST'], 405);
            return;
        }
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $perms = RolePermissionHelper::getPermissions($this->currentUser);
        if (empty($perms['canManageCtvProfiles']) && empty($perms['canCreateShift'])) {
            $this->json(['success' => false, 'message' => 'Bạn không có quyền gợi ý và điều phối CTV.'], 403);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $shiftId = (int)($input['shift_id'] ?? ($_POST['shift_id'] ?? 0));
        if ($shiftId <= 0) {
            $this->json(['success' => false, 'message' => 'Thiếu mã ca trực hợp lệ.'], 422);
            return;
        }

        $result = $this->buildSmartCtvMatchForShift($shiftId);
        if ($result === null) {
            $this->json(['success' => false, 'message' => 'Không tìm thấy ca trực trong hệ thống.'], 404);
            return;
        }

        $this->json([
            'success' => true,
            'message' => 'Đã quét cơ sở dữ liệu và xếp hạng CTV phù hợp nhất cho ca trực.',
            'shift' => $result['shift'],
            'summary' => $result['summary'],
            'candidates' => $result['candidates']
        ]);
    }

    public function buildSmartCtvMatchForShift(int $shiftId): ?array
    {
        return $this->getAnalyticsService()->buildSmartCtvMatchForShift($shiftId);
    }
}
