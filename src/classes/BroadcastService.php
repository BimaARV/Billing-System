<?php
/**
 * BroadcastService Class
 * Proses pengiriman broadcast ke pelanggan
 */
class BroadcastService {
    private EmailService $emailService;
    private WhatsAppService $whatsAppService;
    private User $userModel;
    private Announcement $announcementModel;
    private PDO $db;

    public function __construct() {
        $this->emailService      = new EmailService();
        $this->whatsAppService   = new WhatsAppService();
        $this->userModel         = new User();
        $this->announcementModel = new Announcement();
        $this->db                = Database::getInstance()->getConnection();
    }

    /**
     * Proses pengiriman broadcast
     */
    public function sendBroadcast(int $announcementId): array {
        $announcement = $this->announcementModel->getById($announcementId);
        if (!$announcement) {
            return ['success' => false, 'message' => 'Pengumuman tidak ditemukan'];
        }

        $users = $this->getTargetUsers($announcement);
        if (empty($users)) {
            return ['success' => false, 'message' => 'Tidak ada penerima'];
        }

        $results = ['total' => count($users), 'sent' => 0, 'failed' => 0];

        foreach ($users as $user) {
            // Ambil invoice terkait user (jika ada)
            $invoice = $this->getUserInvoice($user['id']);
            
            // Replace variabel dalam pesan
            $message = $this->replaceVariables($announcement['message'], $user, $invoice);
            $subject = $this->replaceVariables($announcement['title'], $user, $invoice);

            // Kirim via email
            if (in_array($announcement['send_via'], ['email', 'both'])) {
                $sent = $this->emailService->sendBroadcast($user['email'], $user['name'], $subject, $message);
                $this->announcementModel->logBroadcast(
                    $announcementId, $user['id'], 'email',
                    $sent ? 'sent' : 'failed',
                    $sent ? null : 'Email gagal dikirim'
                );
                if ($sent) $results['sent']++; else $results['failed']++;
            }

            // Kirim via WhatsApp
            if (in_array($announcement['send_via'], ['whatsapp', 'both']) && !empty($user['phone'])) {
                $sent = $this->whatsAppService->sendBroadcast($user['phone'], $message);
                $this->announcementModel->logBroadcast(
                    $announcementId, $user['id'], 'whatsapp',
                    $sent ? 'sent' : 'failed',
                    $sent ? null : 'WhatsApp gagal dikirim'
                );
                if ($sent) $results['sent']++; else $results['failed']++;
            }
        }

        $this->announcementModel->markAsSent($announcementId);
        Logger::info("Broadcast {$announcementId} selesai: {$results['sent']} berhasil, {$results['failed']} gagal");

        return ['success' => true, 'results' => $results];
    }

    /**
     * Ambil daftar penerima berdasarkan target
     */
    private function getTargetUsers(array $announcement): array {
        return match ($announcement['target']) {
            'all'      => $this->userModel->getAll('', 1, 1000),
            'unpaid'   => $this->userModel->getUsersWithUnpaidInvoices(),
            'overdue'  => $this->userModel->getUsersWithOverdueInvoices(),
            'specific' => $this->getSpecificUsers($announcement['target_user_ids'] ?? ''),
            default    => [],
        };
    }

    /**
     * Ambil user spesifik by IDs
     */
    private function getSpecificUsers(string $userIds): array {
        if (empty($userIds)) return [];
        
        $ids = array_filter(array_map('intval', explode(',', $userIds)));
        if (empty($ids)) return [];

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id IN ({$placeholders})");
        $stmt->execute($ids);
        return $stmt->fetchAll();
    }

    /**
     * Ambil invoice terbaru user
     */
    private function getUserInvoice(int $userId): ?array {
        $stmt = $this->db->prepare("
            SELECT * FROM invoices 
            WHERE user_id = :user_id AND status = 'unpaid'
            ORDER BY due_date ASC LIMIT 1
        ");
        $stmt->execute(['user_id' => $userId]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Replace variabel dalam pesan
     */
    public function replaceVariables(string $message, array $user, ?array $invoice = null): string {
        $appName = getenv('APP_NAME') ?: 'Billing System';
        $appUrl  = rtrim(getenv('APP_URL') ?: 'http://localhost:8080', '/');

        $replacements = [
            '{name}'         => $user['name']  ?? '',
            '{email}'        => $user['email'] ?? '',
            '{phone}'        => $user['phone'] ?? '',
            '{company_name}' => $appName,
            '{link}'         => $appUrl, // fallback jika tidak ada invoice
        ];

        if ($invoice) {
            $invNum = $invoice['invoice_number'] ?? '';
            $replacements['{invoice_number}'] = $invNum;
            $replacements['{amount}']         = 'Rp ' . number_format($invoice['amount'] ?? 0, 0, ',', '.');
            $replacements['{due_date}']       = $invoice['due_date'] ?? '';
            $replacements['{description}']    = $invoice['description'] ?? '';
            // Link langsung ke halaman konfirmasi invoice pelanggan
            $replacements['{link}']           = $appUrl . '?invoice=' . $invNum;
        } else {
            $replacements['{invoice_number}'] = '-';
            $replacements['{amount}']         = '-';
            $replacements['{due_date}']       = '-';
            $replacements['{description}']    = '-';
            // {link} tetap appUrl jika tidak ada invoice
        }

        return str_replace(array_keys($replacements), array_values($replacements), $message);
    }
}
