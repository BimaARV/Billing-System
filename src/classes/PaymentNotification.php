<?php
/**
 * PaymentNotification Class
 * Kirim notifikasi pembayaran ke pihak ketiga
 */
class PaymentNotification {
    private PDO $db;
    private EmailService $emailService;
    private WhatsAppService $whatsAppService;

    public function __construct() {
        $this->db              = Database::getInstance()->getConnection();
        $this->emailService    = new EmailService();
        $this->whatsAppService = new WhatsAppService();
    }

    /**
     * Kirim notifikasi pembayaran
     */
    public function send(array $data): array {
        $thirdParty = (new ThirdParty())->getById((int)$data['third_party_id']);
        if (!$thirdParty) {
            return ['success' => false, 'message' => 'Kontak tidak ditemukan'];
        }

        // Build pesan
        $message = $this->buildMessage($data, $thirdParty);
        $subject = $data['subject'] ?? 'Konfirmasi Pembayaran - ' . ($data['invoice_number'] ?? '');

        $sent  = false;
        $error = null;

        if ($data['send_via'] === 'email') {
            if (empty($thirdParty['email'])) {
                return ['success' => false, 'message' => 'Email kontak tidak tersedia'];
            }
            $sent = $this->emailService->sendPaymentNotification(
                $thirdParty['email'], $thirdParty['name'], $subject, $message
            );
            if (!$sent) $error = 'Email gagal dikirim';
        } elseif ($data['send_via'] === 'whatsapp') {
            if (empty($thirdParty['phone'])) {
                return ['success' => false, 'message' => 'Nomor WhatsApp kontak tidak tersedia'];
            }
            $sent = $this->whatsAppService->sendPaymentNotification($thirdParty['phone'], $message);
            if (!$sent) $error = 'WhatsApp gagal dikirim';
        }

        // Log ke database
        $logId = $this->log($data, $thirdParty, $sent ? 'sent' : 'failed', $error);

        return [
            'success' => $sent,
            'message' => $sent ? 'Notifikasi berhasil dikirim' : ($error ?? 'Gagal mengirim'),
            'log_id'  => $logId,
        ];
    }

    /**
     * Ambil riwayat notifikasi
     */
    public function getHistory(int $page = 1, int $limit = 20): array {
        $offset = ($page - 1) * $limit;
        $stmt = $this->db->prepare("
            SELECT pn.*, tpc.name as contact_name, tpc.company
            FROM payment_notifications pn
            LEFT JOIN third_party_contacts tpc ON pn.third_party_id = tpc.id
            ORDER BY pn.created_at DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Build pesan dari data
     */
    private function buildMessage(array $data, array $thirdParty): string {
        $appName = getenv('APP_NAME') ?: 'Billing System';

        // Jika ada custom message, gunakan itu
        if (!empty($data['custom_message'])) {
            $message = $data['custom_message'];
        } else {
            // Gunakan template default
            $message = "[PESAN OTOMATIS - TIDAK PERLU DIBALAS]\n\n"
                . "Yth. {recipient_name},\n\n"
                . "Kami informasikan bahwa pembayaran telah dilakukan:\n\n"
                . "Invoice/Ref: {invoice_number}\n"
                . "Jumlah: {amount}\n"
                . "Tanggal Bayar: {payment_date}\n"
                . "Metode: {payment_method}\n"
                . "No. Referensi: {reference_number}\n\n"
                . "Terima kasih.\n\n"
                . "---\nPesan ini dikirim otomatis oleh sistem {company_name}.";
        }

        // Replace variabel
        $replacements = [
            '{recipient_name}'  => $thirdParty['name'],
            '{company}'         => $thirdParty['company'] ?? '',
            '{invoice_number}'  => $data['invoice_number'] ?? '-',
            '{amount}'          => 'Rp ' . number_format($data['amount'] ?? 0, 0, ',', '.'),
            '{payment_date}'    => $data['payment_date'] ?? date('Y-m-d'),
            '{payment_method}'  => $data['payment_method'] ?? '-',
            '{reference_number}' => $data['reference_number'] ?? '-',
            '{custom_message}'  => '',
            '{company_name}'    => $appName,
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $message);
    }

    /**
     * Log ke database
     */
    private function log(array $data, array $thirdParty, string $status, ?string $error): int {
        $stmt = $this->db->prepare("
            INSERT INTO payment_notifications 
            (third_party_id, invoice_number, amount, payment_date, payment_method, reference_number, custom_message, send_via, status, sent_at, error_message, created_by)
            VALUES (:third_party_id, :invoice_number, :amount, :payment_date, :payment_method, :reference_number, :custom_message, :send_via, :status, :sent_at, :error_message, :created_by)
        ");
        $stmt->execute([
            'third_party_id'   => $data['third_party_id'],
            'invoice_number'   => $data['invoice_number'] ?? null,
            'amount'           => $data['amount'],
            'payment_date'     => $data['payment_date'],
            'payment_method'   => $data['payment_method'] ?? null,
            'reference_number' => $data['reference_number'] ?? null,
            'custom_message'   => $data['custom_message'] ?? null,
            'send_via'         => $data['send_via'],
            'status'           => $status,
            'sent_at'          => $status === 'sent' ? date('Y-m-d H:i:s') : null,
            'error_message'    => $error,
            'created_by'       => $data['created_by'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }
}
