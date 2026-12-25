<?php
/**
 * Copy file này thành `config/google_oauth.local.php` (file local bị gitignore)
 * hoặc khai báo GOOGLE_CLIENT_ID trực tiếp trong file `.env` ở thư mục gốc.
 */

declare(strict_types=1);

define('GOOGLE_CLIENT_ID', 'your-google-client-id.apps.googleusercontent.com');
define('GOOGLE_ALLOWED_DOMAINS', '');
