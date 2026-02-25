<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

header('Content-Type: application/json');

$thirdPartyId  = (int)($_POST['third_party_id'] ?? 0);
$invoiceNumber = sanitize($_POST['invoice_number'] ?? '');
$amount        = (float)($_POST['amount'] ?? 0);
$paymentDate   = sanitize($_POST['payment_date'] ?? date('Y-m-d'));
$paymentMethod = sanitize($_POST['payment_method'] ?? '');
$referenceNum  = sanitize($_POST['reference_number'] ?? '');
$customMessage = trim($_POST['custom_message'] ?? '');
$sendVia       = sanitize($_POST['send_via'] ?? '');

// Validasi input
$errors = [];
if (!$thirdPartyId)                         $errors[] = 'Pilih penerima';
if ($amount <= 0)                           $errors[] = 'Jumlah tidak valid';
if (empty($paymentDate))                    $errors[] = 'Tanggal pembayaran wajib diisi';
if (!in_array($sendVia, ['email','whatsapp'])) $errors[] = 'Pilih metode pengiriman: email atau whatsapp';

if (!empty($errors)) {
    jsonResponse(['success' => false, 'message' => implode(', ', $errors)], 400);
}

try {
    $notifService = new PaymentNotification();
    $result = $notifService->send([
        'third_party_id'   => $thirdPartyId,
        'invoice_number'   => $invoiceNumber,
        'amount'           => $amount,
        'payment_date'     => $paymentDate,
        'payment_method'   => $paymentMethod,
        'reference_number' => $referenceNum,
        'custom_message'   => $customMessage,
        'send_via'         => $sendVia,
        'created_by'       => currentAdmin()['id'],
    ]);

    jsonResponse($result);

} catch (Exception $e) {
    Logger::error("Send payment notif error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
}
