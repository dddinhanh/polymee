<?php
/**
 * PolyMee - Built-in PHP Server Router (cho `php -S 127.0.0.1:8080 -t public public/router.php`)
 * Mô phỏng lại .htaccess: phục vụ file tĩnh trực tiếp, còn lại chuyển qua index.php
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
