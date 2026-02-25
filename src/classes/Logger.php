<?php
/**
 * Logger Class
 * Log error dan info ke file
 */
class Logger {
    private static string $logDir = '/var/www/html/logs';

    public static function error(string $message): void {
        self::write('ERROR', $message);
    }

    public static function info(string $message): void {
        self::write('INFO', $message);
    }

    public static function warning(string $message): void {
        self::write('WARNING', $message);
    }

    private static function write(string $level, string $message): void {
        // Coba buat direktori jika belum ada
        if (!is_dir(self::$logDir)) {
            @mkdir(self::$logDir, 0777, true);
        }

        // Coba fix permission jika tidak writable
        if (is_dir(self::$logDir) && !is_writable(self::$logDir)) {
            @chmod(self::$logDir, 0777);
        }

        $logFile = self::$logDir . '/app_' . date('Y-m-d') . '.log';
        $timestamp = date('Y-m-d H:i:s');
        $entry = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;

        // Gunakan @ untuk suppress error jika tetap tidak bisa write
        // (jangan sampai crash aplikasi hanya karena log gagal)
        @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);

        // Fallback ke error_log PHP jika file tidak bisa ditulis
        if (!is_writable($logFile) && !is_writable(self::$logDir)) {
            error_log("[BILLING][{$level}] {$message}");
        }
    }
}
