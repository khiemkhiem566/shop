<?php
// Thông tin kết nối CSDL - chỉnh tại duy nhất file này.
// Đổi APP_ENV thành production trên máy chủ thật (hoặc đặt biến môi trường APP_ENV).
if (!defined('APP_ENV')) define('APP_ENV', getenv('APP_ENV') ?: 'local');
define('DB_HOST', 'localhost');
define('DB_NAME', 'shop_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Tự nhận địa chỉ hiện tại (bao gồm cổng như :8888), không cần sửa khi đổi cổng.
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
$scheme = $https ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/shop/public/index.php'));
$scriptDir = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');
define('BASE_URL', $scheme . '://' . $host . $scriptDir . '/');

define('UPLOAD_ALLOWED_EXT', ['jpg', 'jpeg', 'png', 'webp']);
define('UPLOAD_MAX_SIZE', 2 * 1024 * 1024);
define('UPLOAD_MIN_SIDE', 300);
define('UPLOAD_MAX_SIDE', 5000);
define('UPLOAD_MAX_IMAGES', 8);
define('IMAGE_MAIN_WIDTH', 1200);
define('IMAGE_THUMB_WIDTH', 400);

