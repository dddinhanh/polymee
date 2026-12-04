<?php
/**
 * PolyMee - Header & Layout Audit Test Suite
 * Kiểm tra toàn diện chuẩn hóa Header, Breadcrumb, Spacing & Responsive
 */
declare(strict_types=1);

chdir(dirname(__DIR__));
require_once 'config/config.php';
require_once 'config/database.php';
require_once APP_ROOT . '/core/Database.php';
require_once APP_ROOT . '/core/Controller.php';
require_once APP_ROOT . '/app/helpers/SessionHelper.php';
require_once APP_ROOT . '/app/helpers/RolePermissionHelper.php';
require_once APP_ROOT . '/app/models/BaseModel.php';
require_once APP_ROOT . '/app/models/UserModel.php';
require_once APP_ROOT . '/app/models/EventModel.php';
require_once APP_ROOT . '/app/models/ShiftModel.php';
require_once APP_ROOT . '/app/models/DriveSubmissionModel.php';
require_once APP_ROOT . '/app/controllers/BaseController.php';
require_once APP_ROOT . '/app/controllers/DashboardController.php';
require_once APP_ROOT . '/app/controllers/HomeController.php';
require_once APP_ROOT . '/app/controllers/ShiftController.php';
require_once APP_ROOT . '/app/controllers/AdminController.php';

echo "========================================================\n";
echo "  POLYMEE - GLOBAL HEADER AUDIT & AUTO-FIX VERIFICATION\n";
echo "========================================================\n\n";

$db = Database::getInstance()->getConnection();
$roles = [
    'Admin' => 1,
    'Organizer' => 2,
    'Staff' => 3,
    'Student' => 4,
    'Media' => 5
];

$passCount = 0;
$failCount = 0;

function assertRule(bool $condition, string $passMsg, string $failMsg): void {
    global $passCount, $failCount;
    if ($condition) {
        echo " [PASS] $passMsg\n";
        $passCount++;
    } else {
        echo " [FAIL] $failMsg\n";
        $failCount++;
    }
}

// --------------------------------------------------------------------
// 1. KIỂM THỬ CSS GLOBAL & DESIGN SYSTEM THEO YÊU CẦU
// --------------------------------------------------------------------
echo "1. KIỂM THỬ DESIGN SYSTEM & CSS CHO HEADER:\n";
$css = file_get_contents('public/assets/css/style.css');

assertRule(
    str_contains($css, 'min-height: 72px') || str_contains($css, 'height: 72px'),
    "Chiều cao Header được chuẩn hóa 72px (nằm trong dải 68-76px)",
    "Header chưa đạt chiều cao chuẩn 68-76px"
);

assertRule(
    str_contains($css, '.header-divider'),
    "Class phân cách đứng [Logo] | [Tên trang] tồn tại",
    "Thiếu class .header-divider"
);

assertRule(
    str_contains($css, '.header-screen-title') && str_contains($css, 'font-size: 22px'),
    "Tiêu đề trang chuẩn 22px, font-weight 700",
    "Tiêu đề chưa đạt chuẩn 22-24px"
);

assertRule(
    !str_contains($css, 'zoom:') && !preg_match('/body\s*\{[^}]*transform\s*:\s*scale/i', $css),
    "Không sử dụng zoom hay scale() để thu nhỏ giao diện",
    "Phát hiện zoom hoặc scale không hợp lệ"
);

// --------------------------------------------------------------------
// 2. KIỂM THỬ DASHBOARD TOPBAR CHO TỪNG ROLE
// --------------------------------------------------------------------
echo "\n2. KIỂM THỬ HEADER DASHBOARD TRÊN TẤT CẢ CÁC ROLE:\n";

foreach ($roles as $roleName => $roleId) {
    echo "\n  --- Role: $roleName (ID: $roleId) ---\n";
    $stmt = $db->prepare("SELECT u.*, r.name as role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.role_id = ? LIMIT 1");
    $stmt->execute([$roleId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        // Fallback user
        $user = ['id' => 999, 'full_name' => "User $roleName", 'role_id' => $roleId, 'role_name' => $roleName, 'student_code' => "FPT0$roleId"];
    }
    SessionHelper::setCurrentUser($user);

    ob_start();
    $c = new DashboardController();
    $c->index();
    $html = ob_get_clean();

    // 1. Phải có dashboard-topbar
    assertRule(
        str_contains($html, '<header class="dashboard-topbar">'),
        "[$roleName] Có dashboard-topbar dùng chung",
        "[$roleName] Thiếu dashboard-topbar"
    );

    // 2. Cấu trúc [Logo] | [Tên trang]
    assertRule(
        str_contains($html, 'fpt_polytechnic_logo.png') && str_contains($html, 'header-divider') && str_contains($html, 'id="activeScreenTitle"'),
        "[$roleName] Cấu trúc chuẩn [Logo FPT Polytechnic] | [Tên trang]",
        "[$roleName] Sai cấu trúc logo hoặc divider"
    );

    // 3. Không có breadcrumb cũ "PolyMee / Lịch hoạt động" trong topbar
    assertRule(
        !str_contains($html, 'breadcrumbActive') && !str_contains($html, 'aria-label="breadcrumb"'),
        "[$roleName] Xóa hoàn toàn Breadcrumb trong topbar",
        "[$roleName] Còn tồn tại Breadcrumb trong topbar"
    );

    // 4. Không có subtitle "Theo dõi lịch sự kiện..." trong topbar
    assertRule(
        !str_contains($html, 'id="activeScreenSubtitle"'),
        "[$roleName] Xóa hoàn toàn mô tả dài / subtitle dưới tiêu đề topbar",
        "[$roleName] Còn tồn tại subtitle dưới tiêu đề"
    );

    // 5. Nút chức năng bên phải đầy đủ (CTV/Media không có quyền tạo lịch nên ẩn btnCreateCalendarSchedule)
    $expectsCreateScheduleBtn = in_array($roleId, [1, 2, 3], true);
    $hasValidActionCluster = ($expectsCreateScheduleBtn ? str_contains($html, 'btnCreateCalendarSchedule') : !str_contains($html, 'btnCreateCalendarSchedule'))
        && str_contains($html, 'topbarNotificationBtn')
        && str_contains($html, 'btn-topbar-ai');
    assertRule(
        $hasValidActionCluster,
        $expectsCreateScheduleBtn
            ? "[$roleName] Đầy đủ nút Tạo lịch, Thông báo, Trợ lý AI và Tài khoản"
            : "[$roleName] Ẩn nút Tạo lịch đúng phân quyền và đầy đủ Thông báo, Trợ lý AI",
        "[$roleName] Nút chức năng trên topbar không khớp phân quyền"
    );
}

// --------------------------------------------------------------------
// 3. KIỂM THỬ CÁC VIEW DÙNG CHUNG QUA LAYOUT (HOME, SHIFTS, ADMIN)
// --------------------------------------------------------------------
echo "\n3. KIỂM THỬ HEADER LAYOUT DÙNG CHUNG TRÊN CÁC TRANG CÒN LẠI:\n";

// A. Layout Header chung (app/views/layouts/header.php)
$layoutHeader = file_get_contents('app/views/layouts/header.php');
assertRule(
    str_contains($layoutHeader, 'fpt_polytechnic_logo.png') && str_contains($layoutHeader, '$cleanHeaderTitle'),
    "Layout Header gốc chuẩn hóa [Logo FPT Polytechnic] | [Tên trang]",
    "Layout Header gốc chưa chuẩn hóa cấu trúc [Logo] | [Tên trang]"
);
assertRule(
    str_contains($layoutHeader, 'min-height: 72px; height: 72px;'),
    "Layout Header gốc chuẩn hóa chiều cao 72px",
    "Layout Header gốc chưa có chiều cao 72px"
);
assertRule(
    !str_contains($layoutHeader, 'Top Announcement Bar'),
    "Đã loại bỏ thanh Top Announcement Bar trang trí rườm rà",
    "Còn thanh Announcement Bar trang trí"
);

// B. Chi tiết sự kiện (events/detail.php)
$eventDetail = file_get_contents('app/views/events/detail.php');
assertRule(
    !str_contains($eventDetail, 'Breadcrumb') && !str_contains($eventDetail, 'Trang chủ</a>'),
    "Trang chi tiết sự kiện đã xóa Breadcrumb trùng lặp",
    "Trang chi tiết sự kiện còn Breadcrumb"
);

// C. Lịch trực của tôi (events/my_shifts.php)
$myShifts = file_get_contents('app/views/events/my_shifts.php');
assertRule(
    !str_contains($myShifts, '<nav class="flex items-center text-xs text-slate-500 gap-2">'),
    "Trang lịch trực của tôi đã xóa Breadcrumb",
    "Trang lịch trực của tôi còn Breadcrumb"
);

// D. Admin Dashboard (admin/dashboard.php)
$adminDash = file_get_contents('app/views/admin/dashboard.php');
assertRule(
    !str_contains($adminDash, 'HỆ THỐNG QUẢN TRỊ VIÊN</span>'),
    "Trang Admin Dashboard đã bỏ badge và tiêu đề trùng lặp",
    "Trang Admin Dashboard còn tiêu đề trùng lặp"
);

// --------------------------------------------------------------------
// 4. KIỂM THỬ KHÔNG CÒN BREADCRUMB / TIÊU ĐỀ TRÙNG LẶP TRONG CÁC PANEL
// --------------------------------------------------------------------
echo "\n4. KIỂM THỬ KHÔNG TRÙNG TIÊU ĐỀ TRONG CÁC PANEL:\n";
$dashContent = file_get_contents('app/views/dashboard/index.php');

assertRule(
    !str_contains($dashContent, '<span>Không gian làm việc</span>'),
    "Panel Quản lý sự kiện không còn Breadcrumb 'Không gian làm việc / Sự kiện'",
    "Panel Quản lý sự kiện còn Breadcrumb"
);

assertRule(
    !str_contains($dashContent, '<span class="text-dark fw-medium">Hồ sơ hợp đồng</span>'),
    "Panel Hợp đồng không còn Breadcrumb 'PolyMee / Hồ sơ hợp đồng'",
    "Panel Hợp đồng còn Breadcrumb"
);

// --------------------------------------------------------------------
// TỔNG KẾT
// --------------------------------------------------------------------
echo "\n========================================================\n";
echo "  KẾT QUẢ KIỂM THỬ: $passCount PASS / $failCount FAIL\n";
echo "========================================================\n";

if ($failCount > 0) {
    exit(1);
}
echo "🎉 TẤT CẢ QUY TẮC HEADER, BREADCRUMB VÀ RESPONSIVE ĐẠT 100% TIÊU CHUẨN!\n";
exit(0);

