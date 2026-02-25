<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$wa      = new WhatsAppService();
$session = getenv('WAHA_SESSION') ?: 'default';
$action  = sanitize($_POST['action'] ?? $_GET['action'] ?? 'status');

switch ($action) {
    case 'qr':
        $result = $wa->getQrCode();
        jsonResponse($result);
        break;

    case 'restart':
        // Stop session jika sedang jalan
        $wa->request('POST', "/api/sessions/{$session}/stop");
        sleep(1);

        // Start ulang
        $startResult = $wa->request('POST', "/api/sessions/{$session}/start");

        // Jika 422 (session already started), langsung return success
        if (isset($startResult['statusCode']) && $startResult['statusCode'] == 422) {
            jsonResponse(['success' => true, 'message' => 'Session sudah berjalan, coba scan QR']);
            break;
        }

        jsonResponse(['success' => true, 'message' => 'Session direstart, tunggu QR muncul (~5 detik)']);
        break;

    case 'logout':
        // Logout WhatsApp (hapus credentials scan)
        $wa->request('POST', "/api/sessions/{$session}/logout");
        sleep(1);
        jsonResponse(['success' => true, 'message' => 'WhatsApp berhasil di-logout. Scan QR ulang untuk menghubungkan kembali.']);
        break;

    case 'stop':
        $wa->request('POST', "/api/sessions/{$session}/stop");
        jsonResponse(['success' => true, 'message' => 'Session dihentikan']);
        break;

    default:
        $status = $wa->getSessionStatus();
        jsonResponse(['success' => true, 'status' => $status]);
}
