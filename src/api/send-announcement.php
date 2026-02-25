<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

header('Content-Type: application/json');

$action = sanitize($_POST['action'] ?? '');

try {
    $announcementModel = new Announcement();
    $broadcastService  = new BroadcastService();

    if ($action === 'send_now') {
        // Kirim pengumuman yang sudah ada (dari draft)
        $announcementId = (int)($_POST['announcement_id'] ?? 0);
        if (!$announcementId) {
            jsonResponse(['success' => false, 'message' => 'ID pengumuman tidak valid'], 400);
        }
        $result = $broadcastService->sendBroadcast($announcementId);
        jsonResponse($result);

    } elseif ($action === 'send' || $action === 'draft' || $action === 'scheduled') {
        $title     = sanitize($_POST['title'] ?? '');
        $message   = $_POST['message'] ?? '';
        $type      = sanitize($_POST['type'] ?? 'info');
        $target    = sanitize($_POST['target'] ?? 'all');
        $sendVia   = sanitize($_POST['send_via'] ?? 'email');
        $scheduled = sanitize($_POST['scheduled_at'] ?? '');
        $userIds   = sanitize($_POST['target_user_ids'] ?? '');

        if (empty($title) || empty($message)) {
            jsonResponse(['success' => false, 'message' => 'Judul dan pesan wajib diisi'], 400);
        }

        // Validasi enum values
        if (!in_array($type,    ['info','warning','urgent','promo']))       $type    = 'info';
        if (!in_array($target,  ['all','specific','unpaid','overdue']))     $target  = 'all';
        if (!in_array($sendVia, ['email','whatsapp','both']))               $sendVia = 'email';

        $status = 'draft';
        if ($action === 'send') $status = 'draft'; // akan langsung dikirim
        if ($action === 'scheduled' && !empty($scheduled)) $status = 'scheduled';

        $data = [
            'title'           => $title,
            'message'         => $message,
            'type'            => $type,
            'target'          => $target,
            'target_user_ids' => $target === 'specific' ? $userIds : null,
            'send_via'        => $sendVia,
            'status'          => $status,
            'scheduled_at'    => (!empty($scheduled) && $action === 'scheduled') ? $scheduled : null,
            'created_by'      => currentAdmin()['id'],
        ];

        $id = $announcementModel->create($data);

        if ($action === 'send') {
            $result  = $broadcastService->sendBroadcast($id);
            $total   = $result['results']['total']  ?? 0;
            $sent    = $result['results']['sent']   ?? 0;
            $failed  = $result['results']['failed'] ?? 0;
            $result['message'] = "Pengumuman dikirim ke {$total} penerima. Berhasil: {$sent}, Gagal: {$failed}";
            jsonResponse($result);
        } else {
            jsonResponse([
                'success' => true,
                'id'      => $id,
                'message' => $status === 'scheduled'
                    ? 'Pengumuman dijadwalkan untuk ' . $scheduled
                    : 'Draft pengumuman berhasil disimpan',
            ]);
        }

    } else {
        jsonResponse(['success' => false, 'message' => 'Action tidak valid. Gunakan: send, draft, scheduled, send_now'], 400);
    }

} catch (Exception $e) {
    Logger::error("Send announcement error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
}
