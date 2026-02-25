<?php

/**
 * WhatsAppService Class
 * Kirim pesan WhatsApp via WAHA (WhatsApp HTTP API)
 * Docs: https://waha.devlike.pro
 */
class WhatsAppService
{
    private string $apiUrl;
    private string $apiKey;
    private string $session;
    private PDO    $db;

    public function __construct()
    {
        $this->apiUrl  = rtrim(getenv('WAHA_API_URL') ?: 'http://waha:3000', '/');
        $this->apiKey  = getenv('WAHA_API_KEY') ?: '';
        $this->session = getenv('WAHA_SESSION') ?: 'default';
        $this->db      = Database::getInstance()->getConnection();
    }

    /**
     * Cek apakah WAHA aktif dan session sudah terhubung ke WhatsApp
     */
    public function isConnected(): bool
    {
        try {
            $status = $this->getSessionStatus();
            return isset($status['status']) && $status['status'] === 'WORKING';
        } catch (\Exception $e) {
            return false;
        }
    }


    /**
     * Alias - cek apakah WAHA API key sudah dikonfigurasi
     */
    public function isConfigured(): bool
    {
        return !empty($this->apiKey) && !empty($this->apiUrl);
    }

    /**
     * Ambil status session WAHA
     */
    public function getSessionStatus(): array
    {
        $response = $this->request('GET', "/api/sessions/{$this->session}");
        return $response ?? [];
    }

    /**
     * Ambil QR code untuk scan (format base64 image)
     * Handle 422 jika session sudah berjalan
     */
    public function getQrCode(): array
    {
        try {
            $status = $this->getSessionStatus();
            $currentStatus = $status['status'] ?? 'STOPPED';

            // Jika session sudah WORKING, tidak perlu QR
            if ($currentStatus === 'WORKING') {
                return ['success' => false, 'message' => 'WhatsApp sudah terhubung! Tidak perlu scan QR.', 'already_connected' => true];
            }

            // Jika session STOPPED atau tidak ada, buat session baru
            if ($currentStatus === 'STOPPED' || empty($status) || isset($status['error'])) {
                $createResult = $this->request('POST', '/api/sessions', ['name' => $this->session]);
                // 422 = session already exists tapi stopped, coba start saja
                if (isset($createResult['statusCode']) && $createResult['statusCode'] == 422) {
                    $this->request('POST', "/api/sessions/{$this->session}/start");
                }
                sleep(2); // Tunggu session init
            }

            // Jika session ada tapi STOPPED, start dulu
            if ($currentStatus === 'STOPPED') {
                $this->request('POST', "/api/sessions/{$this->session}/start");
                sleep(2);
            }

            // Ambil QR - coba beberapa endpoint
            $qr = $this->request('GET', "/api/{$this->session}/auth/qr");
            if (isset($qr['value'])) {
                return ['success' => true, 'qr' => $qr['value']];
            }

            // Endpoint alternatif
            $qr2 = $this->request('GET', "/api/default/auth/qr");
            if (isset($qr2['value'])) {
                return ['success' => true, 'qr' => $qr2['value']];
            }

            return [
                'success' => false,
                'message' => "QR belum tersedia (status: {$currentStatus}). Tunggu beberapa detik lalu refresh, atau buka dashboard WAHA langsung."
            ];
        } catch (\Exception $e) {
            Logger::error("WAHA getQR error: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Kirim notifikasi status invoice ke pelanggan via WhatsApp
     * $type: 'approved' | 'rejected' | 'paid' | 'unpaid' | 'overdue'
     */
    public function sendInvoiceNotification(array $invoice, string $type = 'approved'): bool
    {
        $phone = $this->formatPhone($invoice['phone'] ?? '');
        if (!$phone) {
            Logger::warning("WA: nomor tidak valid untuk invoice {$invoice['invoice_number']}");
            return false;
        }

        $message = $this->buildWhatsAppMessage($invoice, $type);
        $sent    = $this->sendMessage($phone, $message);
        $this->logNotification($invoice['id'], 'whatsapp', $sent ? 'sent' : 'failed', $message);
        return $sent;
    }

    /**
     * Buat pesan WhatsApp sesuai tipe status
     * Format markdown WhatsApp: *bold*, _italic_
     */
    private function buildWhatsAppMessage(array $invoice, string $type): string
    {
        $appName  = getenv('APP_NAME') ?: 'BNB Billing';
        $appUrl   = rtrim(getenv('APP_URL') ?: 'http://localhost:8080', '/');
        $amount   = 'Rp ' . number_format((float)$invoice['amount'], 0, ',', '.');
        $invNum   = $invoice['invoice_number'];
        $name     = $invoice['name'];
        $due      = $invoice['due_date'];
        $desc     = !empty($invoice['description']) ? $invoice['description'] : '-';
        $link     = "{$appUrl}?invoice={$invNum}";

        // Info rekening dari .env
        $bniNum   = getenv('BANK_BNI_NUMBER')  ?: '-';
        $bniName  = getenv('BANK_BNI_NAME')    ?: 'BNB Billing';
        $jagoNum  = getenv('BANK_JAGO_NUMBER') ?: '-';
        $jagoName = getenv('BANK_JAGO_NAME')   ?: 'BNB Billing';
        $bankInfo = "

🏦 *Rekening Pembayaran:*
"
            . "• *Bank BNI*
"
            . "  No. Rek : *{$bniNum}*
"
            . "  a.n.    : {$bniName}

"
            . "• *Bank JAGO*
"
            . "  No. Rek : *{$jagoNum}*
"
            . "  a.n.    : {$jagoName}

"
            . "⚠️ _Pastikan nominal transfer sesuai tagihan._";

        // Detail block yang sama untuk semua tipe
        $detail = "📋 *Detail Invoice:*
"
            . "• No. Invoice : *{$invNum}*
"
            . "• Amount     : *{$amount}*
"
            . "• Due Date: {$due}
"
            . "• Description : {$desc}";

        switch ($type) {

            case 'approved':
            case 'paid':
                return "✅ *Payment Confirmed!*

"
                    . "Dear *{$name}*,

"
                    . "Your payment has been *successfully confirmed*. "
                    . "Thank you for your payment!

"
                    . $detail . "

"
                    . "_— {$appName}_";

            case 'rejected':
                return "❌ *Payment Rejected*

"
                    . "Dear *{$name}*,

"
                    . "Your payment proof has been *rejected*.
"
                    . "The proof may be unclear or the amount does not match.

"
                    . $detail . "

"
                    . "📤 *Please re-upload* a valid payment proof:
"
                    . "{$link}

"
                    . "_— {$appName}_";

            case 'unpaid':
                return "🔔 *Payment Reminder*\n\n"
                    . "Dear *{$name}*,\n\n"
                    . "We remind you that you still have an *unpaid invoice*. "
                    . "Please make the payment before the due date.\n\n"
                    . $detail
                    . $bankInfo . "\n\n"
                    . "💳 *Pay & upload proof:*\n"
                    . "{$link}\n\n"
                    . "_— {$appName}_";

            case 'overdue':
                return "⚠️ *Invoice Overdue!*\n\n"
                    . "Dear *{$name}*,\n\n"
                    . "Your invoice has *exceeded the due date* ({$due}). "
                    . "Please make the payment immediately to avoid further penalties.\n\n"
                    . $detail
                    . $bankInfo . "\n\n"
                    . "⚡ *Pay & upload proof:*\n"
                    . "{$link}\n\n"
                    . "_— {$appName}_";

            default:
                return "📄 *Update Invoice*

"
                    . "Dear *{$name}*,

"
                    . "There is an update regarding your invoice.

"
                    . $detail . "

"
                    . "_— {$appName}_";
        }
    }

    /**
     * Kirim broadcast ke satu nomor
     */
    public function sendBroadcast(string $phone, string $message): bool
    {
        $formatted = $this->formatPhone($phone);
        if (!$formatted) return false;
        return $this->sendMessage($formatted, $message);
    }

    /**
     * Kirim notifikasi ke third party
     */
    public function sendPaymentNotification(string $phone, string $message): bool
    {
        $formatted = $this->formatPhone($phone);
        if (!$formatted) return false;
        return $this->sendMessage($formatted, $message);
    }

    /**
     * Core: Kirim pesan teks via WAHA API
     */
    public function sendMessage(string $chatId, string $message): bool
    {
        if (!$this->apiKey) {
            Logger::warning("WhatsApp: WAHA_API_KEY belum diset di .env");
            return false;
        }

        // Pastikan chatId format benar (harus ada @c.us)
        if (!str_contains($chatId, '@')) {
            $chatId = $chatId . '@c.us';
        }

        $payload = [
            'chatId'  => $chatId,
            'text'    => $message,
            'session' => $this->session,
        ];

        $result = $this->request('POST', '/api/sendText', $payload);

        if ($result && !isset($result['error'])) {
            Logger::info("WA terkirim ke {$chatId}");
            return true;
        }

        $errMsg = $result['message'] ?? $result['error'] ?? 'Unknown error';
        Logger::error("WA gagal ke {$chatId}: {$errMsg}");
        return false;
    }

    /**
     * Format nomor HP Indonesia ke format WAHA (628xxx)
     */
    public function formatPhone(string $phone): string
    {
        if (empty($phone)) return '';

        // Hapus semua non-digit
        $phone = preg_replace('/\D/', '', $phone);

        // Konversi ke format internasional Indonesia
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        } elseif (str_starts_with($phone, '8')) {
            $phone = '62' . $phone;
        } elseif (str_starts_with($phone, '+62')) {
            $phone = substr($phone, 1); // hapus +
        }
        // Jika sudah 62xxx, biarkan

        // Validasi minimal 10 digit
        if (strlen($phone) < 10) return '';

        return $phone;
    }

    /**
     * HTTP Request ke WAHA API
     */
    public function request(string $method, string $endpoint, array $body = []): ?array
    {
        $url = $this->apiUrl . $endpoint;

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
        ];

        if ($this->apiKey) {
            $headers[] = 'X-Api-Key: ' . $this->apiKey;
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

        if (!empty($body) && in_array($method, ['POST', 'PUT', 'PATCH'])) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            Logger::error("WAHA curl error [{$method} {$endpoint}]: {$curlErr}");
            return null;
        }

        if ($httpCode >= 500) {
            Logger::error("WAHA server error {$httpCode} [{$method} {$endpoint}]");
            return null;
        }

        $decoded = json_decode($response, true);
        return $decoded ?? [];
    }

    /**
     * Log ke tabel notifications
     */
    private function logNotification(int $invoiceId, string $type, string $status, string $message): void
    {
        try {
            $this->db->prepare("INSERT INTO notifications (invoice_id, type, status, message) VALUES (?, ?, ?, ?)")
                ->execute([$invoiceId, $type, $status, substr($message, 0, 1000)]);
        } catch (\Exception $e) {
            Logger::error("Log WA notif gagal: " . $e->getMessage());
        }
    }
}
