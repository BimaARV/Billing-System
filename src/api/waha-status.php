<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$wa     = new WhatsAppService();
$status = $wa->getSessionStatus();

$connected   = isset($status['status']) && $status['status'] === 'WORKING';
$sessionStatus = $status['status'] ?? 'STOPPED';

jsonResponse([
    'success'   => true,
    'connected' => $connected,
    'status'    => $sessionStatus,
    'session'   => getenv('WAHA_SESSION') ?: 'default',
    'raw'       => $status,
]);
