<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$action = sanitize($_POST['action'] ?? '');
$email  = new EmailService();

if ($action === 'test_connection') {
    $result = $email->testConnection();
    jsonResponse($result);

} elseif ($action === 'send_test') {
    $toEmail = sanitize($_POST['to_email'] ?? '');
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'message' => 'Email tujuan tidak valid']);
    }

    $appName = getenv('APP_NAME') ?: 'BNB Billing';
    $sent = $email->send(
        $toEmail, 'Test Recipient',
        "✅ Test Email dari {$appName}",
        "<h2 style='color:#667eea;'>Test Email Berhasil!</h2>
         <p>Jika Anda menerima email ini, konfigurasi SMTP sudah benar.</p>
         <p style='color:#64748b; font-size:13px;'>Dikirim pada: " . date('d/m/Y H:i:s') . "</p>"
    );

    if ($sent) {
        jsonResponse(['success' => true, 'message' => "✅ Email test berhasil dikirim ke {$toEmail}. Cek inbox (dan folder spam)."]);
    } else {
        jsonResponse(['success' => false, 'message' => "❌ Gagal mengirim. Cek docker logs untuk detail error:\ndocker-compose logs billing_web | grep BNB-EMAIL"]);
    }

} else {
    // Return current config (tanpa password)
    jsonResponse([
        'success'       => true,
        'configured'    => $email->isConfigured(),
        'host'          => getenv('EMAIL_HOST') ?: '',
        'port'          => getenv('EMAIL_PORT') ?: '',
        'username'      => getenv('EMAIL_USERNAME') ?: '',
        'from'          => getenv('EMAIL_FROM') ?: '',
    ]);
}
