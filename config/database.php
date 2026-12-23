<?php
/**
 * PolyMee - Cấu hình kết nối Cơ sở dữ liệu (PDO)
 * Môn học: WEB212 - Phát triển dự án website với AI (FPT Polytechnic)
 */

declare(strict_types=1);

// Chế độ CSDL ưu tiên: 'mysql' (Docker MySQL), tự động dự phòng sang 'sqlite' nếu không kết nối được MySQL.
// Vẫn hỗ trợ ép buộc qua biến môi trường DB_CONNECTION ('mysql', 'sqlite', hoặc 'sqlsrv').
define('DB_CONNECTION', getenv('DB_CONNECTION') ?: 'mysql');

// Tự động chuyển sang SQLite dự phòng nếu MySQL không khả dụng (Docker chưa chạy)
define(
    'DB_FALLBACK_TO_SQLITE',
    filter_var(
        getenv('DB_FALLBACK_TO_SQLITE') !== false ? getenv('DB_FALLBACK_TO_SQLITE') : 'true',
        FILTER_VALIDATE_BOOLEAN
    )
);

// Thời gian chờ tối đa (giây) khi thử kết nối MySQL trước khi chuyển sang SQLite
define('DB_MYSQL_TIMEOUT', (int)(getenv('DB_MYSQL_TIMEOUT') ?: 2));

// Cấu hình SQLite (tệp lưu trong thư mục database)
define('DB_SQLITE_PATH', APP_ROOT . '/database/polymee.sqlite');

// Cấu hình MySQL (cho Docker hoặc XAMPP / MAMP)
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_DATABASE', getenv('DB_DATABASE') ?: 'polymee_db');
define('DB_USERNAME', getenv('DB_USERNAME') ?: 'root');
define('DB_PASSWORD', getenv('DB_PASSWORD') ?: '');

// Cấu hình Microsoft SQL Server (khi dùng sqlsrv)
define('DB_SQLSRV_HOST', getenv('DB_SQLSRV_HOST') ?: '127.0.0.1');
define('DB_SQLSRV_PORT', getenv('DB_SQLSRV_PORT') ?: '14331');
define('DB_SQLSRV_DB', getenv('DB_SQLSRV_DB') ?: 'Polymeet');
define('DB_SQLSRV_USER', getenv('DB_SQLSRV_USER') ?: 'sa');
define('DB_SQLSRV_PASS', getenv('DB_SQLSRV_PASS') ?: 'ThayBangMatKhauManh123!');
