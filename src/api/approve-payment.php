<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

header('Content-Type: application/json');

$invoiceId = (int)($_POST['invoice_id'] ?? 0);

if (!$invoiceId) {
    jsonResponse(['success' => false, 'message' => 'Invoice ID tidak valid'], 400);
}

try {
    $invoiceModel = new Invoice();
    $invoice = $invoiceModel->getById($invoiceId);

    if (!$invoice) {
        jsonResponse(['success' => false, 'message' => 'Invoice tidak ditemukan'], 404);
    }
    if ($invoice['payment_status'] !== 'pending') {
        jsonResponse(['success' => false, 'message' => 'Invoice tidak dalam status pending'], 400);
    }

    // Approve pembayaran
    $invoiceModel->approvePayment($invoiceId);

    // Ambil ulang data terbaru
    $invoice = $invoiceModel->getById($invoiceId);

    $results = ['email' => false, 'whatsapp' => false, 'warnings' => []];

    // Kirim Email
    try {
        $emailService = new EmailService();
        if ($emailService->isConfigured()) {
            $results['email'] = $emailService->sendInvoiceNotification($invoice, 'approved');
            if (!$results['email']) $results['warnings'][] = 'Email gagal terkirim';
        } else {
            $results['warnings'][] = 'Email belum dikonfigurasi di .env';
        }
    } catch (Exception $e) {
        Logger::error("Email approve error: " . $e->getMessage());
        $results['warnings'][] = 'Email error: ' . $e->getMessage();
    }

    // Kirim WhatsApp via WAHA
    try {
        $waService = new WhatsAppService();
        if (!empty($invoice['phone'])) {
            $results['whatsapp'] = $waService->sendInvoiceNotification($invoice, 'approved');
            if (!$results['whatsapp']) $results['warnings'][] = 'WhatsApp gagal terkirim';
        } else {
            $results['warnings'][] = 'Nomor HP pelanggan kosong';
        }
    } catch (Exception $e) {
        Logger::error("WA approve error: " . $e->getMessage());
        $results['warnings'][] = 'WhatsApp error: ' . $e->getMessage();
    }

    $admin = currentAdmin();
    Logger::info("Payment approved: #{$invoice['invoice_number']} by {$admin['username']}");

    jsonResponse([
        'success'      => true,
        'message'      => 'Pembayaran berhasil dikonfirmasi!',
        'email_sent'   => $results['email'],
        'wa_sent'      => $results['whatsapp'],
        'warnings'     => $results['warnings'],
    ]);

} catch (Exception $e) {
    Logger::error("Approve payment error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
}
