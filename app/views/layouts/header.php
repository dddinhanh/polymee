<?php
/**
 * PolyMee - Header Layout
 * FPT Polytechnic Brand Theme (Orange #F26F21 & Deep Navy #0F172A)
 */
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="vi" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'PolyMee') ?> - FPT Polytechnic</title>
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- FontAwesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS with Custom FPoly Theme -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        fpoly: {
                            50: '#fff7ed',
                            100: '#ffedd5',
                            200: '#fed7aa',
                            500: '#f97316',
                            primary: '#F26F21',
                            hover: '#d95a12',
                            dark: '#c2410c',
                            navy: '#0F172A',
                            surface: '#1E293B'
                        }
                    }
                }
            }
        }
    </script>
    
    <!-- Custom CSS -->
    <?php $pubDirHeader = realpath(__DIR__ . '/../../../public') ?: (__DIR__ . '/../../../public'); ?>
    <link rel="stylesheet" href="/assets/css/tokens.css?v=<?= @filemtime($pubDirHeader . '/assets/css/tokens.css') ?: 1 ?>">
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= @filemtime($pubDirHeader . '/assets/css/style.css') ?: 1 ?>">
    <?php $headerCsrf = $csrfToken ?? (class_exists('SessionHelper') ? SessionHelper::getCsrfToken() : ''); ?>
    <meta name="csrf-token" content="<?= htmlspecialchars((string)$headerCsrf, ENT_QUOTES, 'UTF-8') ?>">
    <script>window.POLYMEE_CSRF_TOKEN = <?= json_encode((string)$headerCsrf, JSON_UNESCAPED_UNICODE) ?>;</script>
</head>
<body class="flex flex-col min-h-screen text-slate-800 antialiased selection:bg-orange-500 selection:text-white">

<?php
// Chuẩn hóa tên trang đơn duy nhất theo chuẩn thiết kế PolyMee
$cleanHeaderTitle = 'Lịch hoạt động';
if (!empty($pageHeading)) {
    $cleanHeaderTitle = $pageHeading;
} elseif (!empty($pageTitle)) {
    if (str_contains($pageTitle, 'Trang chủ') || str_contains($pageTitle, 'Sự Kiện') || str_contains($pageTitle, 'Sự kiện')) {
        $cleanHeaderTitle = 'Quản lý sự kiện';
    } elseif (str_contains($pageTitle, 'Lịch Làm Việc') || str_contains($pageTitle, 'Lịch Trực') || str_contains($pageTitle, 'Lịch trực')) {
        $cleanHeaderTitle = 'Công việc của tôi';
    } elseif (str_contains($pageTitle, 'Dashboard Quản Trị') || str_contains($pageTitle, 'Admin')) {
        $cleanHeaderTitle = 'Quản trị hệ thống';
    } elseif (str_contains($pageTitle, 'Đăng Nhập')) {
        $cleanHeaderTitle = 'Đăng nhập';
    } elseif (str_contains($pageTitle, 'Đăng Ký')) {
        $cleanHeaderTitle = 'Đăng ký';
    } else {
        $cleanHeaderTitle = $pageTitle;
    }
}
?>

<!-- Main Navigation Bar - Header Chuẩn Hóa [Logo] | [Tên trang] -->
<header class="sticky top-0 z-40 bg-white border-b border-slate-200/80 shadow-sm" style="min-height: 72px; height: 72px;">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-full">
        <div class="flex items-center justify-between h-full">
            
            <!-- Left: [Logo FPT Polytechnic] | [Tên trang] -->
            <div class="flex items-center gap-3.5 min-w-0">
                <a href="/" class="flex items-center flex-shrink-0" title="FPT Polytechnic">
                    <img src="/assets/images/fpt_polytechnic_logo.png" alt="FPT Polytechnic Logo" class="h-8 w-auto object-contain">
                </a>
                <span class="w-px h-6 bg-slate-300 flex-shrink-0" aria-hidden="true"></span>
                <h1 class="text-[22px] font-bold text-slate-900 tracking-tight truncate leading-tight">
                    <?= htmlspecialchars($cleanHeaderTitle) ?>
                </h1>
            </div>

            <!-- Right: Action Controls & Nav Links -->
            <div class="flex items-center gap-2.5 sm:gap-3 flex-shrink-0">
                <!-- Nav Links Desktop -->
                <nav class="hidden md:flex items-center gap-1 mr-1">
                    <a href="/dashboard" class="px-3.5 rounded-full text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800 transition-colors flex items-center gap-1.5" style="height: 36px;">
                        <i class="fa-solid fa-calendar-week text-xs"></i>
                        <span>Bảng lịch</span>
                    </a>
                    <a href="/" class="px-3 rounded-lg text-xs font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors flex items-center gap-1.5" style="height: 36px;">
                        <span>Sự kiện</span>
                    </a>
                    <a href="/shift/myShifts" class="px-3 rounded-lg text-xs font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors flex items-center gap-1.5" style="height: 36px;">
                        <span>Công việc của tôi</span>
                    </a>
                    <?php if (($currentUser['role_name'] ?? '') === 'Admin' || (int)($currentUser['role_id'] ?? 0) === 1): ?>
                    <a href="/admin/dashboard" class="px-3 rounded-lg text-xs font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors flex items-center gap-1.5" style="height: 36px;">
                        <span>Quản trị</span>
                    </a>
                    <?php endif; ?>
                </nav>

                <!-- Trợ lý AI -->
                <button type="button" onclick="toggleAiWidget()" class="inline-flex items-center gap-1.5 px-3 rounded-full bg-white hover:bg-slate-50 text-slate-900 text-xs font-semibold border border-slate-200 transition-colors flex-shrink-0" style="height: 36px;">
                    <i class="fa-regular fa-comment-dots text-xs"></i>
                    <span class="hidden sm:inline">Trợ lý AI</span>
                </button>

                <!-- User Profile & Auth Controls -->
                <?php if (!empty($currentUser['id']) && (int)$currentUser['id'] > 0 && ($currentUser['role_name'] ?? '') !== 'Guest'): ?>
                <div class="relative flex-shrink-0" id="userSwitcherDropdown">
                    <button type="button" onclick="toggleDropdown('demoUserMenu')" class="flex items-center gap-2 pl-2 pr-3 py-1.5 bg-slate-100 hover:bg-slate-200 rounded-full text-xs font-semibold text-slate-700 transition border border-slate-200" style="height: 38px;">
                        <span class="w-6 h-6 rounded-full bg-orange-500 text-white flex items-center justify-center font-bold text-[11px] flex-shrink-0">
                            <?= mb_substr($currentUser['full_name'] ?? 'U', 0, 1) ?>
                        </span>
                        <div class="text-left hidden sm:block max-w-[120px] truncate">
                            <span class="font-bold text-slate-800 leading-tight block text-xs truncate"><?= htmlspecialchars($currentUser['full_name'] ?? 'Khách') ?></span>
                        </div>
                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 ml-0.5"></i>
                    </button>

                    <!-- Dropdown Content -->
                    <div id="demoUserMenu" class="hidden absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-slate-200 py-2 z-50">
                        <div class="px-4 py-2 border-b border-slate-100">
                            <p class="text-xs font-bold text-slate-800 leading-tight block truncate"><?= htmlspecialchars($currentUser['full_name']) ?></p>
                            <p class="text-[10px] text-slate-500 mt-0.5 truncate"><?= htmlspecialchars($currentUser['email'] ?? '') ?></p>
                            <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-orange-100 text-orange-700">
                                <?= htmlspecialchars($currentUser['role_name'] ?? 'CTV') ?>
                            </span>
                        </div>
                        
                        <div class="py-1">
                            <a href="/dashboard" class="flex items-center gap-2.5 px-4 py-2 text-xs text-slate-700 hover:bg-orange-50 hover:text-orange-600 transition-colors">
                                <i class="fa-solid fa-gauge text-slate-400"></i>
                                <span>Bảng Điều Khiển</span>
                            </a>
                        </div>
                        
                        <div class="border-t border-slate-100 py-1">
                            <a href="/auth/logout" class="flex items-center gap-2.5 px-4 py-2 text-xs text-rose-600 hover:bg-rose-50 font-bold transition-colors">
                                <i class="fa-solid fa-power-off text-rose-500"></i>
                                <span>Đăng Xuất</span>
                            </a>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <a href="/auth/login" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition shadow-xs flex-shrink-0" style="height: 38px;">
                    <i class="fa-solid fa-arrow-right-to-bracket text-xs"></i>
                    <span>Đăng Nhập</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>

<!-- Flash Message Notifications -->
<?php if (!empty($flash)): ?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
    <?php 
    $isSuccess = ($flash['type'] === 'success');
    $bgColor = $isSuccess ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800';
    $icon = $isSuccess ? 'fa-circle-check text-emerald-500' : 'fa-circle-exclamation text-rose-500';
    ?>
    <div class="flex items-center justify-between p-4 rounded-xl border <?= $bgColor ?> shadow-sm animate-in fade-in">
        <div class="flex items-center gap-3">
            <i class="fa-solid <?= $icon ?> text-lg"></i>
            <span class="text-sm font-semibold"><?= htmlspecialchars($flash['message']) ?></span>
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="text-slate-400 hover:text-[#C7C7CC] p-1">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
</div>
<?php endif; ?>

<!-- Main Content Area -->
<main class="flex-grow">
