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

    $invoiceModel->rejectPayment($invoiceId);
    $invoice = $invoiceModel->getById($invoiceId);

    $warnings = [];

    // Email
    try {
        $emailService = new EmailService();
        if ($emailService->isConfigured()) {
            $sent = $emailService->sendInvoiceNotification($invoice, 'rejected');
            if (!$sent) $warnings[] = 'Email gagal terkirim';
        } else {
            $warnings[] = 'Email belum dikonfigurasi';
        }
    } catch (Exception $e) {
        Logger::error("Email reject error: " . $e->getMessage());
        $warnings[] = 'Email error: ' . $e->getMessage();
    }

    // WhatsApp
    try {
        $waService = new WhatsAppService();
        if (!empty($invoice['phone'])) {
            $sent = $waService->sendInvoiceNotification($invoice, 'rejected');
            if (!$sent) $warnings[] = 'WhatsApp gagal terkirim';
        }
    } catch (Exception $e) {
        Logger::error("WA reject error: " . $e->getMessage());
        $warnings[] = 'WhatsApp error: ' . $e->getMessage();
    }

    $admin = currentAdmin();
    Logger::info("Payment rejected: #{$invoice['invoice_number']} by {$admin['username']}");

    jsonResponse([
        'success'  => true,
        'message'  => 'Pembayaran ditolak. Pelanggan telah diberitahu.',
        'warnings' => $warnings,
    ]);

} catch (Exception $e) {
    Logger::error("Reject payment error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
}
