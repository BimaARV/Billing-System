<?php
/**
 * Bootstrap - Load semua class dan helper
 * BNB - Billing Notify Bima
 */

// ==== VENDOR AUTOLOAD (PHPMailer, dll) ====
$vendorAutoload = '/var/www/html/vendor/autoload.php';
if (file_exists($vendorAutoload)) {
    require_once $vendorAutoload;
}

// ==== AUTOLOADER CLASS ====
spl_autoload_register(function(string $class): void {
    $file = __DIR__ . '/../classes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// ==== HELPERS ====
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

// ==== TIMEZONE ====
date_default_timezone_set('Asia/Jakarta');

// ==== SESSION ====
if (session_status() === PHP_SESSION_NONE) {
    $lifetime = (int)(getenv('SESSION_LIFETIME') ?: 7200);
    $name     = getenv('SESSION_NAME') ?: 'BNB_SESSION';
    ini_set('session.gc_maxlifetime', $lifetime);
    session_name($name);
    session_start();
}

// ==== ERROR REPORTING (sembunyikan di production) ====
if (getenv('APP_ENV') === 'production') {
    error_reporting(0);
    ini_set('display_errors', '0');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0'); // Log saja, jangan tampilkan ke browser
    ini_set('log_errors', '1');
}
