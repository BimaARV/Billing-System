<?php
/**
 * Script init: pastikan admin user ada dengan password yang benar
 * Dijalankan sekali saat container start via entrypoint
 */

$dbHost = getenv('DB_HOST') ?: 'db';
$dbName = getenv('DB_NAME') ?: 'billing_db';
$dbUser = getenv('DB_USER') ?: 'billing_user';
$dbPass = getenv('DB_PASS') ?: 'billing_password';

$maxRetry = 10;
$pdo = null;

for ($i = 0; $i < $maxRetry; $i++) {
    try {
        $pdo = new PDO(
            "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
            $dbUser, $dbPass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        break;
    } catch (Exception $e) {
        echo "[init-admin] DB not ready, retry " . ($i+1) . "/{$maxRetry}...\n";
        sleep(3);
    }
}

if (!$pdo) {
    echo "[init-admin] Could not connect to DB. Skipping admin init.\n";
    exit(0);
}

// Cek apakah admin sudah ada
$stmt = $pdo->query("SELECT id, password FROM admin_users WHERE username = 'admin' LIMIT 1");
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

$defaultPassword = 'BNBadmin2026';
$newHash = password_hash($defaultPassword, PASSWORD_BCRYPT);

if (!$admin) {
    // Buat admin baru
    $pdo->prepare("INSERT INTO admin_users (username, password) VALUES ('admin', ?)")
        ->execute([$newHash]);
    echo "[init-admin] Admin user created. Login: admin / {$defaultPassword}\n";
} else {
    // Cek apakah hash valid
    if (!password_verify($defaultPassword, $admin['password'])) {
        // Hash tidak cocok dengan defaultPassword - mungkin hash lama/salah
        // Hanya update jika hash terlihat invalid (length tidak normal)
        if (strlen($admin['password']) < 50) {
            $pdo->prepare("UPDATE admin_users SET password = ? WHERE username = 'admin'")
                ->execute([$newHash]);
            echo "[init-admin] Admin password hash fixed. Login: admin / {$defaultPassword}\n";
        } else {
            echo "[init-admin] Admin exists with custom password. Skipping.\n";
        }
    } else {
        echo "[init-admin] Admin OK.\n";
    }
}
