<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$id   = (int)($_GET['id'] ?? 0);
$type = sanitize($_GET['type'] ?? '');

try {
    $model = new NotificationTemplate();

    if ($id) {
        $template = $model->getById($id);
        if ($template) {
            jsonResponse(['success' => true, 'template' => $template]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Template tidak ditemukan'], 404);
        }
    } elseif ($type) {
        $templates = $model->getAll($type);
        jsonResponse(['success' => true, 'templates' => $templates]);
    } else {
        $templates = $model->getAll();
        jsonResponse(['success' => true, 'templates' => $templates]);
    }
} catch (Exception $e) {
    Logger::error("Get templates error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Terjadi kesalahan'], 500);
}
