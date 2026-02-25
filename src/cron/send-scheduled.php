<?php
/**
 * Cron Job: Proses pengumuman terjadwal
 * Jalankan setiap menit: * * * * * php /var/www/html/cron/send-scheduled.php
 */

require_once __DIR__ . '/../includes/bootstrap.php';

$announcementModel = new Announcement();
$broadcastService  = new BroadcastService();

$scheduled = $announcementModel->getScheduledReady();

if (empty($scheduled)) {
    Logger::info("Cron: Tidak ada pengumuman terjadwal yang perlu dikirim");
    exit(0);
}

foreach ($scheduled as $announcement) {
    Logger::info("Cron: Memproses pengumuman #{$announcement['id']}: {$announcement['title']}");
    
    $result = $broadcastService->sendBroadcast($announcement['id']);
    
    if ($result['success']) {
        Logger::info("Cron: Pengumuman #{$announcement['id']} berhasil dikirim");
    } else {
        Logger::error("Cron: Pengumuman #{$announcement['id']} gagal: " . ($result['message'] ?? 'Unknown error'));
    }
}
