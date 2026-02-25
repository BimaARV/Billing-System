<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$action = sanitize($_POST['action'] ?? '');
$model  = new ThirdParty();

try {
    switch ($action) {
        case 'create':
            $id = $model->create([
                'name'    => sanitize($_POST['name'] ?? ''),
                'email'   => sanitize($_POST['email'] ?? ''),
                'phone'   => sanitize($_POST['phone'] ?? ''),
                'company' => sanitize($_POST['company'] ?? ''),
                'type'    => sanitize($_POST['type'] ?? 'other'),
                'notes'   => sanitize($_POST['notes'] ?? ''),
            ]);
            jsonResponse(['success' => true, 'id' => $id]);

        case 'update':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) jsonResponse(['success' => false, 'message' => 'ID tidak valid'], 400);
            $model->update($id, [
                'name'    => sanitize($_POST['name'] ?? ''),
                'email'   => sanitize($_POST['email'] ?? ''),
                'phone'   => sanitize($_POST['phone'] ?? ''),
                'company' => sanitize($_POST['company'] ?? ''),
                'type'    => sanitize($_POST['type'] ?? 'other'),
                'notes'   => sanitize($_POST['notes'] ?? ''),
            ]);
            jsonResponse(['success' => true, 'message' => 'Kontak berhasil diupdate']);

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) jsonResponse(['success' => false, 'message' => 'ID tidak valid'], 400);
            $model->delete($id);
            jsonResponse(['success' => true, 'message' => 'Kontak berhasil dihapus']);

        default:
            jsonResponse(['success' => false, 'message' => 'Action tidak valid'], 400);
    }
} catch (Exception $e) {
    Logger::error("Third party API error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Terjadi kesalahan server'], 500);
}
