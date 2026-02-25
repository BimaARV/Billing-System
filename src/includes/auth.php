<?php
/**
 * Auth Helper
 * Autentikasi admin
 */

/**
 * Require login - redirect jika belum login
 */
function requireLogin(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isLoggedIn()) {
        header('Location: /admin/login.php');
        exit;
    }
}

/**
 * Cek status login
 */
function isLoggedIn(): bool {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

/**
 * Login admin
 */
function login(string $username, string $password): bool {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM admin_users WHERE username = :username");
        $stmt->execute(['username' => $username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id']       = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['login_time']     = time();

            // Update last login
            $db->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = :id")
               ->execute(['id' => $admin['id']]);

            Logger::info("Admin login: {$username}");
            return true;
        }
    } catch (Exception $e) {
        Logger::error("Login error: " . $e->getMessage());
    }
    return false;
}

/**
 * Logout admin
 */
function logout(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $username = $_SESSION['admin_username'] ?? 'unknown';
    session_destroy();
    Logger::info("Admin logout: {$username}");
}

/**
 * Ambil data admin yang login
 */
function currentAdmin(): array {
    return [
        'id'       => $_SESSION['admin_id'] ?? 0,
        'username' => $_SESSION['admin_username'] ?? '',
    ];
}
