<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$action = sanitize($_POST['action'] ?? '');
$userModel = new User();

try {
    switch ($action) {
        case 'create':
            $name  = sanitize($_POST['name'] ?? '');
            $email = sanitize($_POST['email'] ?? '');
            $phone = sanitize($_POST['phone'] ?? '');
            $addr  = sanitize($_POST['address'] ?? '');

            if (empty($name) || empty($email) || empty($phone)) {
                jsonResponse(['success' => false, 'message' => 'Nama, email, dan telepon wajib diisi'], 400);
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                jsonResponse(['success' => false, 'message' => 'Format email tidak valid'], 400);
            }
            if ($userModel->getByEmail($email)) {
                jsonResponse(['success' => false, 'message' => 'Email sudah terdaftar'], 400);
            }

            $id = $userModel->create(['name' => $name, 'email' => $email, 'phone' => $phone, 'address' => $addr]);
            jsonResponse(['success' => true, 'id' => $id, 'message' => 'Pelanggan berhasil ditambahkan']);

        case 'update':
            $id    = (int)($_POST['id'] ?? 0);
            $name  = sanitize($_POST['name'] ?? '');
            $email = sanitize($_POST['email'] ?? '');
            $phone = sanitize($_POST['phone'] ?? '');
            $addr  = sanitize($_POST['address'] ?? '');

            if (!$id || empty($name) || empty($email)) {
                jsonResponse(['success' => false, 'message' => 'Data tidak lengkap'], 400);
            }

            $userModel->update($id, ['name' => $name, 'email' => $email, 'phone' => $phone, 'address' => $addr]);
            jsonResponse(['success' => true, 'message' => 'Pelanggan berhasil diupdate']);

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) jsonResponse(['success' => false, 'message' => 'ID tidak valid'], 400);
            $userModel->delete($id);
            jsonResponse(['success' => true, 'message' => 'Pelanggan berhasil dihapus']);

        default:
            jsonResponse(['success' => false, 'message' => 'Action tidak valid'], 400);
    }
} catch (Exception $e) {
    Logger::error("Users API error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Terjadi kesalahan server'], 500);
}
