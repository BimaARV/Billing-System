<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$action = sanitize($_POST['action'] ?? '');
$backup = new Backup();

try {
    switch ($action) {
        case 'database':
            $result = $backup->createDatabaseBackup();
            if ($result['success']) {
                $result['url'] = '/uploads/backups/' . $result['filename'];
            }
            jsonResponse($result);

        case 'export_csv':
            $filters = [
                'date_from' => sanitize($_POST['date_from'] ?? ''),
                'date_to'   => sanitize($_POST['date_to'] ?? ''),
                'status'    => sanitize($_POST['status'] ?? ''),
            ];
            $result = $backup->exportInvoiceCsv(array_filter($filters));
            if ($result['success']) {
                $result['url'] = '/uploads/backups/' . $result['filename'];
            }
            jsonResponse($result);

        case 'delete':
            $filename = sanitize($_POST['filename'] ?? '');
            if (empty($filename)) {
                jsonResponse(['success' => false, 'message' => 'Nama file tidak valid'], 400);
            }
            $deleted = $backup->deleteBackup($filename);
            jsonResponse(['success' => $deleted, 'message' => $deleted ? 'File dihapus' : 'Gagal hapus file']);

        default:
            jsonResponse(['success' => false, 'message' => 'Action tidak valid'], 400);
    }
} catch (Exception $e) {
    Logger::error("Backup API error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
}
