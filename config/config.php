<?php
/**
 * PolyMee - Cấu hình tổng quan ứng dụng
 * Môn học: WEB212 - Phát triển dự án website với AI (FPT Polytechnic)
 */

declare(strict_types=1);

// Đường dẫn hệ thống
define('APP_ROOT', dirname(__DIR__));
define('URL_ROOT', ''); // Tự động phát hiện hoặc để rỗng cho relative URL
define('SITE_NAME', 'PolyMee - Hệ Thống Quản Trị Sự Kiện & Điều Phối CTV');

// Thông tin liên hệ FPoly
define('FPOLY_CAMPUS', 'FPT Polytechnic TP. Hồ Chí Minh');
define('FPOLY_HOTLINE', '1900 2640');

// Khóa bí mật CSRF
define('CSRF_SECRET_KEY', 'FPOLY_CSRF_TOKEN_SECRET_2026');

// Nạp biến môi trường từ tệp .env cục bộ (nếu có)
$envFile = APP_ROOT . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $envLine) {
        $envLine = trim($envLine);
        if ($envLine === '' || str_starts_with($envLine, '#') || !str_contains($envLine, '=')) {
            continue;
        }
        [$envKey, $envVal] = array_map('trim', explode('=', $envLine, 2));
        $envVal = trim($envVal, "\"'");
        if ($envKey !== '' && (getenv($envKey) === false || getenv($envKey) === '')) {
            putenv("{$envKey}={$envVal}");
            $_ENV[$envKey] = $envVal;
        }
    }
}

// Cấu hình AI Assistant (Google Gemini & DeepSeek v4)
define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: 'DEMO_KEY_OR_AI_FALLBACK');
define('GEMINI_MODEL', getenv('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite');
define('DEEPSEEK_API_KEY', getenv('DEEPSEEK_API_KEY') ?: '');
define('DEEPSEEK_BASE_URL', getenv('DEEPSEEK_BASE_URL') ?: 'https://api.deepseek.com');
define('DEEPSEEK_MODEL', getenv('DEEPSEEK_MODEL') ?: 'deepseek-flash');
define('DEEPSEEK_PRO_MODEL', getenv('DEEPSEEK_PRO_MODEL') ?: 'deepseek-v4-pro');

// Cấu hình Google Identity Services (không lưu secret/token trong Git)
if (file_exists(__DIR__ . '/google_oauth.local.php')) {
    require_once __DIR__ . '/google_oauth.local.php';
}
if (!defined('GOOGLE_CLIENT_ID')) {
    define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: '');
}
if (!defined('GOOGLE_ALLOWED_DOMAINS')) {
    // Có thể cấu hình qua env VD: "fpt.edu.vn,fpoly.edu.vn" (để rỗng nếu cho phép kiểm tra theo danh sách user DB)
    define('GOOGLE_ALLOWED_DOMAINS', getenv('GOOGLE_ALLOWED_DOMAINS') ?: '');
}

// Thiết lập múi giờ Việt Nam
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Khởi tạo phiên làm việc an toàn (chỉ khi không chạy từ PHP CLI)
if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_samesite', 'Lax');
    if ($isHttps) {
        ini_set('session.cookie_secure', '1');
    }
    session_start();
}
