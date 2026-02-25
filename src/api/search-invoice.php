<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$invoiceNumber = sanitize($_GET['invoice_number'] ?? '');

if (empty($invoiceNumber)) {
    jsonResponse(['success' => false, 'message' => 'Nomor invoice diperlukan'], 400);
}

try {
    $invoiceModel = new Invoice();
    $invoice = $invoiceModel->getByNumber($invoiceNumber);

    if (!$invoice) {
        jsonResponse(['success' => false, 'message' => 'Invoice tidak ditemukan'], 404);
    }

    // Sanitize output
    jsonResponse([
        'success' => true,
        'invoice' => [
            'id'             => $invoice['id'],
            'invoice_number' => $invoice['invoice_number'],
            'name'           => $invoice['name'],
            'email'          => $invoice['email'],
            'phone'          => $invoice['phone'],
            'amount'         => $invoice['amount'],
            'amount_formatted' => formatRupiah($invoice['amount']),
            'description'    => $invoice['description'],
            'due_date'       => $invoice['due_date'],
            'due_date_formatted' => formatDate($invoice['due_date']),
            'status'         => $invoice['status'],
            'payment_status' => $invoice['payment_status'],
            'is_overdue'     => isOverdue($invoice['due_date'], $invoice['status']),
        ]
    ]);

} catch (Exception $e) {
    Logger::error("Search invoice error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Terjadi kesalahan server'], 500);
}
