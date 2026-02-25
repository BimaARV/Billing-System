<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$action = sanitize($_POST['action'] ?? '');
$model  = new NotificationTemplate();

try {
    switch ($action) {
        case 'create':
            $id = $model->create([
                'name'        => sanitize($_POST['name'] ?? ''),
                'description' => sanitize($_POST['description'] ?? ''),
                'subject'     => sanitize($_POST['subject'] ?? ''),
                'message'     => $_POST['message'] ?? '',
                'type'        => sanitize($_POST['type'] ?? 'payment'),
            ]);
            jsonResponse(['success' => true, 'id' => $id]);

        case 'update':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) jsonResponse(['success' => false, 'message' => 'ID tidak valid'], 400);
            $model->update($id, [
                'name'        => sanitize($_POST['name'] ?? ''),
                'description' => sanitize($_POST['description'] ?? ''),
                'subject'     => sanitize($_POST['subject'] ?? ''),
                'message'     => $_POST['message'] ?? '',
                'type'        => sanitize($_POST['type'] ?? 'payment'),
            ]);
            jsonResponse(['success' => true, 'message' => 'Template berhasil diupdate']);

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) jsonResponse(['success' => false, 'message' => 'ID tidak valid'], 400);
            $deleted = $model->delete($id);
            if ($deleted) {
                jsonResponse(['success' => true, 'message' => 'Template berhasil dihapus']);
            } else {
                jsonResponse(['success' => false, 'message' => 'Template default tidak dapat dihapus'], 400);
            }

        default:
            jsonResponse(['success' => false, 'message' => 'Action tidak valid'], 400);
    }
} catch (Exception $e) {
    Logger::error("Templates API error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Terjadi kesalahan server'], 500);
}
