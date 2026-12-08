<?php
session_start();
require_once __DIR__ . '/../config/config.php';

// Moi truong local hien loi de hoc tap; production chi ghi log, khong lo SQL/duong dan.
$appEnv = defined('APP_ENV') ? APP_ENV : 'local';
if ($appEnv === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

require_once __DIR__ . '/../app/core/helpers.php';

spl_autoload_register(function (string $class): void {
    $directories = [
        __DIR__ . '/../app/core/',
        __DIR__ . '/../app/controllers/',
        __DIR__ . '/../app/controllers/admin/',
        __DIR__ . '/../app/models/',
        __DIR__ . '/../app/services/',
    ];
    foreach ($directories as $dir) {
        $file = $dir . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
new App();
