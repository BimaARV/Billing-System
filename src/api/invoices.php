<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$action       = sanitize($_POST['action'] ?? '');
$invoiceModel = new Invoice();
$userModel    = new User();

try {
    switch ($action) {
        case 'create':
            $userId  = (int)($_POST['user_id'] ?? 0);
            $name    = sanitize($_POST['name'] ?? '');
            $email   = sanitize($_POST['email'] ?? '');
            $phone   = sanitize($_POST['phone'] ?? '');
            $amount  = (float)($_POST['amount'] ?? 0);
            $dueDate = sanitize($_POST['due_date'] ?? '');
            $desc    = sanitize($_POST['description'] ?? '');

            if (!$userId || empty($name) || empty($email) || $amount <= 0 || empty($dueDate)) {
                jsonResponse(['success' => false, 'message' => 'Data tidak lengkap'], 400);
            }

            // Validasi user ada
            if (!$userModel->getById($userId)) {
                jsonResponse(['success' => false, 'message' => 'Pelanggan tidak ditemukan'], 400);
            }

            $id = $invoiceModel->create([
                'user_id'     => $userId,
                'name'        => $name,
                'email'       => $email,
                'phone'       => $phone,
                'amount'      => $amount,
                'description' => $desc,
                'due_date'    => $dueDate,
            ]);

            $invoice = $invoiceModel->getById($id);
            jsonResponse(['success' => true, 'id' => $id, 'invoice_number' => $invoice['invoice_number']]);

        case 'update':
            $id      = (int)($_POST['id'] ?? 0);
            $name    = sanitize($_POST['name'] ?? '');
            $email   = sanitize($_POST['email'] ?? '');
            $phone   = sanitize($_POST['phone'] ?? '');
            $amount  = (float)($_POST['amount'] ?? 0);
            $dueDate = sanitize($_POST['due_date'] ?? '');
            $desc    = sanitize($_POST['description'] ?? '');

            if (!$id) jsonResponse(['success' => false, 'message' => 'ID tidak valid'], 400);

            $invoiceModel->update($id, [
                'name'        => $name,
                'email'       => $email,
                'phone'       => $phone,
                'amount'      => $amount,
                'description' => $desc,
                'due_date'    => $dueDate,
            ]);

            jsonResponse(['success' => true, 'message' => 'Invoice berhasil diupdate']);

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) jsonResponse(['success' => false, 'message' => 'ID tidak valid'], 400);
            $invoiceModel->delete($id);
            jsonResponse(['success' => true, 'message' => 'Invoice berhasil dihapus']);

        default:
            jsonResponse(['success' => false, 'message' => 'Action tidak valid'], 400);
    }
} catch (Exception $e) {
    Logger::error("Invoices API error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Terjadi kesalahan server'], 500);
}
