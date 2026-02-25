<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$invoiceId = (int)($_POST['invoice_id'] ?? 0);

if (!$invoiceId) {
    jsonResponse(['success' => false, 'message' => 'Invoice ID tidak valid'], 400);
}

if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] === UPLOAD_ERR_NO_FILE) {
    jsonResponse(['success' => false, 'message' => 'Pilih file bukti pembayaran'], 400);
}

try {
    $invoiceModel = new Invoice();
    $invoice = $invoiceModel->getById($invoiceId);

    if (!$invoice) {
        jsonResponse(['success' => false, 'message' => 'Invoice tidak ditemukan'], 404);
    }

    // Validasi status - bisa upload jika unpaid atau rejected
    if ($invoice['status'] === 'paid' && $invoice['payment_status'] === 'approved') {
        jsonResponse(['success' => false, 'message' => 'Invoice sudah lunas'], 400);
    }

    if ($invoice['payment_status'] === 'pending') {
        jsonResponse(['success' => false, 'message' => 'Pembayaran sedang dalam proses verifikasi'], 400);
    }

    // Upload file
    $uploader = new FileUpload();
    $filename = $uploader->upload($_FILES['payment_proof']);

    if ($filename === false) {
        jsonResponse(['success' => false, 'message' => implode(', ', $uploader->getErrors())], 400);
    }

    // Hapus file lama jika ada
    if (!empty($invoice['payment_proof'])) {
        $uploader->delete($invoice['payment_proof']);
    }

    // Update database
    $invoiceModel->updatePaymentProof($invoiceId, $filename);

    Logger::info("Payment proof uploaded for invoice #{$invoice['invoice_number']}: {$filename}");

    jsonResponse([
        'success'  => true,
        'message'  => 'Bukti pembayaran berhasil diupload. Menunggu verifikasi admin.',
        'filename' => $filename,
    ]);

} catch (Exception $e) {
    Logger::error("Upload payment error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
}
