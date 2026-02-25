<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

header('Content-Type: application/json');

$result = [];

// 1. Cek env vars
$result['env'] = [
    'EMAIL_HOST'     => getenv('EMAIL_HOST') ?: 'KOSONG',
    'EMAIL_PORT'     => getenv('EMAIL_PORT') ?: 'KOSONG',
    'EMAIL_USERNAME' => getenv('EMAIL_USERNAME') ?: 'KOSONG',
    'EMAIL_PASSWORD' => getenv('EMAIL_PASSWORD') ? str_repeat('*', strlen(getenv('EMAIL_PASSWORD')) - 2) . substr(getenv('EMAIL_PASSWORD'), -2) : 'KOSONG',
    'EMAIL_FROM'     => getenv('EMAIL_FROM') ?: 'KOSONG',
];

// 2. Cek vendor
$result['vendor_exists']    = file_exists('/var/www/html/vendor/autoload.php');
$result['phpmailer_exists'] = class_exists('PHPMailer\PHPMailer\PHPMailer');

if ($result['vendor_exists']) {
    require_once '/var/www/html/vendor/autoload.php';
    $result['phpmailer_exists'] = class_exists('PHPMailer\PHPMailer\PHPMailer');
}

// 3. Cek isConfigured()
$email = new EmailService();
$result['is_configured'] = $email->isConfigured();

// 4. Cek users di DB
$db    = Database::getInstance()->getConnection();
$users = $db->query("SELECT id, name, email FROM users LIMIT 5")->fetchAll();
$result['users_count'] = count($db->query("SELECT id FROM users")->fetchAll());
$result['users_sample'] = $users;

// 5. Cek announcements
$anns = $db->query("SELECT id, title, target, send_via, status FROM announcements ORDER BY id DESC LIMIT 3")->fetchAll();
$result['announcements'] = $anns;

// 6. Coba kirim langsung (bypass BroadcastService)
$to = $_GET['to'] ?? '';
if ($to && filter_var($to, FILTER_VALIDATE_EMAIL)) {
    error_log('[DEBUG-EMAIL] Mencoba kirim ke: ' . $to);
    $sent = $email->send($to, 'Test', 'Debug Test', '<p>Test dari debug endpoint</p>');
    $result['direct_send'] = $sent ? 'BERHASIL' : 'GAGAL';
    error_log('[DEBUG-EMAIL] Hasil: ' . ($sent ? 'BERHASIL' : 'GAGAL'));
}

echo json_encode($result, JSON_PRETTY_PRINT);
