<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$db     = Database::getInstance()->getConnection();
$me     = currentAdmin();
$action = sanitize($_POST['action'] ?? '');

switch ($action) {

    case 'add':
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            jsonResponse(['success' => false, 'message' => 'Username dan password wajib diisi']);
        }
        if (strlen($password) < 6) {
            jsonResponse(['success' => false, 'message' => 'Password minimal 6 karakter']);
        }
        if (!preg_match('/^[a-z0-9_]+$/', $username)) {
            jsonResponse(['success' => false, 'message' => 'Username hanya boleh huruf kecil, angka, underscore']);
        }

        // Cek duplikat
        $check = $db->prepare("SELECT id FROM admin_users WHERE username = ?");
        $check->execute([$username]);
        if ($check->fetch()) {
            jsonResponse(['success' => false, 'message' => "Username '{$username}' sudah digunakan"]);
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $db->prepare("INSERT INTO admin_users (username, password) VALUES (?, ?)")
           ->execute([$username, $hash]);

        Logger::info("Admin baru ditambahkan: {$username} oleh {$me['username']}");
        jsonResponse(['success' => true, 'message' => 'Admin berhasil ditambahkan']);

    case 'reset_password':
        $adminId  = (int)($_POST['admin_id'] ?? 0);
        $password = $_POST['password'] ?? '';

        if (!$adminId || strlen($password) < 6) {
            jsonResponse(['success' => false, 'message' => 'Data tidak valid']);
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $db->prepare("UPDATE admin_users SET password = ? WHERE id = ?")
           ->execute([$hash, $adminId]);

        Logger::info("Password admin ID:{$adminId} direset oleh {$me['username']}");
        jsonResponse(['success' => true, 'message' => 'Password berhasil direset']);

    case 'change_my_password':
        $oldPw = $_POST['old_password'] ?? '';
        $newPw = $_POST['new_password'] ?? '';

        if (empty($oldPw) || strlen($newPw) < 6) {
            jsonResponse(['success' => false, 'message' => 'Data tidak valid']);
        }

        // Verifikasi password lama
        $stmt = $db->prepare("SELECT password FROM admin_users WHERE id = ?");
        $stmt->execute([$me['id']]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($oldPw, $admin['password'])) {
            jsonResponse(['success' => false, 'message' => 'Password lama tidak cocok']);
        }

        $hash = password_hash($newPw, PASSWORD_BCRYPT);
        $db->prepare("UPDATE admin_users SET password = ? WHERE id = ?")
           ->execute([$hash, $me['id']]);

        Logger::info("Admin {$me['username']} mengganti password sendiri");
        jsonResponse(['success' => true, 'message' => 'Password berhasil diubah']);

    case 'delete':
        $adminId = (int)($_POST['admin_id'] ?? 0);

        if ($adminId == $me['id']) {
            jsonResponse(['success' => false, 'message' => 'Tidak bisa menghapus akun sendiri']);
        }

        // Pastikan minimal ada 1 admin
        $count = (int)$db->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
        if ($count <= 1) {
            jsonResponse(['success' => false, 'message' => 'Harus ada minimal 1 admin aktif']);
        }

        $db->prepare("DELETE FROM admin_users WHERE id = ?")->execute([$adminId]);
        Logger::info("Admin ID:{$adminId} dihapus oleh {$me['username']}");
        jsonResponse(['success' => true, 'message' => 'Admin dihapus']);

    default:
        jsonResponse(['success' => false, 'message' => 'Action tidak valid'], 400);
}
