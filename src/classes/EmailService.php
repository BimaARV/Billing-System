<?php

/**
 * EmailService - PHPMailer SMTP
 * Error selalu ditulis ke error_log Apache (docker logs billing_web)
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailerException;

class EmailService
{
    private string $host;
    private int    $port;
    private string $username;
    private string $password;
    private string $fromEmail;
    private string $fromName;
    private PDO    $db;

    public function __construct()
    {
        $this->host      = getenv('EMAIL_HOST')     ?: 'smtp.gmail.com';
        $this->port      = (int)(getenv('EMAIL_PORT') ?: 587);
        $this->username  = getenv('EMAIL_USERNAME') ?: '';
        $this->password  = getenv('EMAIL_PASSWORD') ?: '';
        $this->fromEmail = '';
        $this->fromName  = '';
        $this->db        = Database::getInstance()->getConnection();

        // Parse EMAIL_FROM: support "Name <email>" dan "email" dan "Name email"
        $from = trim(getenv('EMAIL_FROM') ?: '');
        if (preg_match('/^(.+?)\s*<([^>]+)>$/', $from, $m)) {
            $this->fromName  = trim($m[1]);
            $this->fromEmail = trim($m[2]);
        } elseif (filter_var($from, FILTER_VALIDATE_EMAIL)) {
            $this->fromEmail = $from;
        } else {
            $this->fromEmail = $this->username;
            if ($from && !empty($from)) {
                error_log("[BNB-EMAIL] WARNING: Format EMAIL_FROM salah: '{$from}'. Gunakan: 'Nama <email@domain.com>'. Fallback ke username.");
            }
        }
    }

    public function isConfigured(): bool
    {
        return !empty($this->username)
            && !empty($this->password)
            && strpos($this->username, 'your@') === false
            && strpos($this->password, 'your-app') === false;
    }

    /**
     * Kirim notifikasi status invoice
     * $type: 'approved' | 'rejected' | 'paid' | 'unpaid' | 'overdue'
     */
    public function sendInvoiceNotification(array $invoice, string $type = 'approved'): bool
    {
        $subjects = [
            'approved' => '✅ Payment Confirmed - ' . $invoice['invoice_number'],
            'rejected' => '❌ Payment Rejected - '     . $invoice['invoice_number'],
            'paid'     => '✅ Invoice Paid - '           . $invoice['invoice_number'],
            'unpaid'   => '🔔 Invoice Unpaid - ' . $invoice['invoice_number'],
            'overdue'  => '⚠️ Invoice Overdue - '    . $invoice['invoice_number'],
        ];

        $subject = $subjects[$type] ?? ('📄 Update Invoice - ' . $invoice['invoice_number']);
        $body    = $this->buildInvoiceBody($invoice, $type);
        $sent    = $this->send($invoice['email'], $invoice['name'], $subject, $body);

        $this->logNotification($invoice['id'], 'email', $sent ? 'sent' : 'failed', $body);
        return $sent;
    }

    /** Kirim broadcast */
    public function sendBroadcast(string $toEmail, string $toName, string $subject, string $message): bool
    {
        return $this->send($toEmail, $toName, $subject, $this->textToHtml($message));
    }

    /** Kirim notifikasi third party */
    public function sendPaymentNotification(string $toEmail, string $toName, string $subject, string $message): bool
    {
        return $this->send($toEmail, $toName, $subject, $this->textToHtml($message));
    }

    /** Core SMTP sender */
    public function send(string $toEmail, string $toName, string $subject, string $htmlBody): bool
    {
        $autoload = '/var/www/html/vendor/autoload.php';
        if (!file_exists($autoload)) {
            error_log('[BNB-EMAIL] ERROR: vendor/autoload.php tidak ditemukan');
            return false;
        }
        require_once $autoload;

        if (!$this->isConfigured()) {
            error_log('[BNB-EMAIL] WARNING: EMAIL_USERNAME/PASSWORD belum diset di .env');
            return false;
        }

        try {
            $mail = new PHPMailer(true);

            $mail->SMTPDebug   = 2;
            $mail->Debugoutput = function ($str, $level) {
                if (str_contains($str, 'ERROR') || str_contains($str, 'FAIL') || str_contains($str, 'denied')) {
                    error_log('[BNB-SMTP] ' . trim($str));
                }
            };

            $mail->isSMTP();
            $mail->Host      = $this->host;
            $mail->SMTPAuth  = true;
            $mail->Username  = $this->username;
            $mail->Password  = $this->password;
            $mail->Port      = $this->port;
            $mail->CharSet   = 'UTF-8';
            $mail->Timeout   = 30;
            $mail->SMTPSecure = $this->port === 465
                ? PHPMailer::ENCRYPTION_SMIME
                : PHPMailer::ENCRYPTION_STARTTLS;

            $mail->setFrom(
                $this->fromEmail ?: $this->username,
                $this->fromName  ?: (getenv('APP_NAME') ?: 'BNB Billing')
            );
            $mail->addAddress($toEmail, $toName);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $this->wrapTemplate($htmlBody, $subject);
            $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody));

            $mail->send();
            error_log("[BNB-EMAIL] Terkirim ke {$toEmail}: {$subject}");
            return true;
        } catch (MailerException $e) {
            error_log("[BNB-EMAIL] ERROR MailerException ke {$toEmail}: " . $e->getMessage());
            return false;
        } catch (\Exception $e) {
            error_log("[BNB-EMAIL] ERROR Exception ke {$toEmail}: " . $e->getMessage());
            return false;
        }
    }

    /** Test koneksi SMTP */
    public function testConnection(): array
    {
        $autoload = '/var/www/html/vendor/autoload.php';
        if (!file_exists($autoload)) {
            return ['success' => false, 'message' => 'PHPMailer tidak terinstall (vendor/autoload.php tidak ada)'];
        }
        require_once $autoload;

        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => 'EMAIL_USERNAME / EMAIL_PASSWORD belum diisi di .env'];
        }

        $debugLog = [];
        try {
            $mail = new PHPMailer(true);
            $mail->SMTPDebug   = 3;
            $mail->Debugoutput = function ($str, $level) use (&$debugLog) {
                $debugLog[] = trim($str);
            };
            $mail->isSMTP();
            $mail->Host       = $this->host;
            $mail->SMTPAuth   = true;
            $mail->Username   = $this->username;
            $mail->Password   = $this->password;
            $mail->Port       = $this->port;
            $mail->SMTPSecure = $this->port === 465 ? PHPMailer::ENCRYPTION_SMIME : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Timeout    = 15;

            $mail->smtpConnect(['ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ]]);
            $mail->smtpClose();

            return [
                'success' => true,
                'message' => "✅ Koneksi SMTP ke {$this->host}:{$this->port} berhasil!",
                'config'  => ['host' => $this->host, 'port' => $this->port, 'username' => $this->username, 'from' => $this->fromEmail],
                'debug'   => array_slice($debugLog, -5),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => "❌ Gagal: " . $e->getMessage(),
                'config'  => ['host' => $this->host, 'port' => $this->port, 'username' => $this->username],
                'debug'   => array_slice($debugLog, -10),
            ];
        }
    }

    // =========================================================
    // PRIVATE HELPERS
    // =========================================================

    /**
     * Build isi email berdasarkan tipe status
     * Tipe: approved | rejected | paid | unpaid | overdue
     */
    private function buildInvoiceBody(array $invoice, string $type): string
    {
        $appUrl = rtrim(getenv('APP_URL') ?: 'http://localhost:8080', '/');
        $amount = 'Rp ' . number_format((float)$invoice['amount'], 0, ',', '.');
        $name   = htmlspecialchars($invoice['name']           ?? '', ENT_QUOTES);
        $inv    = htmlspecialchars($invoice['invoice_number'] ?? '', ENT_QUOTES);
        $due    = htmlspecialchars($invoice['due_date']       ?? '', ENT_QUOTES);
        $desc   = htmlspecialchars($invoice['description']    ?? '-', ENT_QUOTES);

        // ---- Konfigurasi per tipe ----
        $configs = [
            'approved' => [
                'icon'    => '✅',
                'color'   => '#10b981',
                'bgColor' => '#d1fae5',
                'title'   => 'Payment Confirmed!',
                'greeting' => "Dear <strong>{$name}</strong>,",
                'message' => 'Your payment has been <strong>successfully confirmed</strong> Thank you for your payment!',
                'cta'        => null,
                'show_bank'  => false,
            ],
            'rejected'  => [
                'icon'    => '❌',
                'color'   => '#ef4444',
                'bgColor' => '#fee2e2',
                'title'   => 'Payment Rejected',
                'greeting' => "Dear <strong>{$name}</strong>,",
                'message' => 'Your payment has been <strong>rejected</strong> The proof may be unclear or the amount does not match.<br><br>Please re-upload a valid payment proof.',
                'cta'     => ['url' => "{$appUrl}?invoice={$inv}", 'label' => '📤 Upload Ulang Bukti Bayar'],
            ],
            'paid'      => [
                'icon'    => '✅',
                'color'   => '#10b981',
                'bgColor' => '#d1fae5',
                'title'   => 'Invoice Paid',
                'greeting' => "Dear <strong>{$name}</strong>,",
                'message' => 'Your invoice has been marked as <strong>PAID</strong>. Thank you for your payment! 🎉',
                'cta'     => null,
            ],
            'unpaid'    => [
                'icon'      => '🔔',
                'color'     => '#f59e0b',
                'bgColor'   => '#fef3c7',
                'title'     => 'Tagihan Menunggu Pembayaran',
                'greeting'  => "Dear <strong>{$name}</strong>,",
                'message'   => 'We remind you that you have an invoice that is <strong>not yet paid</strong>. Please make the payment before the due date.',
                'cta'       => ['url' => "{$appUrl}?invoice={$inv}", 'label' => '💳 Bayar Sekarang'],
                'show_bank' => true,
            ],
            'overdue'   => [
                'icon'      => '⚠️',
                'color'     => '#dc2626',
                'bgColor'   => '#fee2e2',
                'title'     => 'Invoice Overdue!',
                'greeting'  => "Dear <strong>{$name}</strong>,",
                'message'   => 'Your invoice has <strong>exceeded the due date</strong>. Please make the payment immediately to avoid penalties or further actions.',
                'cta'       => ['url' => "{$appUrl}?invoice={$inv}", 'label' => '⚡ Bayar Sekarang'],
                'show_bank' => true,
            ],
        ];

        $cfg = $configs[$type] ?? [
            'icon'    => '📄',
            'color'   => '#667eea',
            'bgColor' => '#ede9fe',
            'title'   => 'Update Invoice',
            'greeting' => "Halo <strong>{$name}</strong>,",
            'message' => 'Ada update terkait invoice Anda.',
            'cta'     => null,
        ];

        // ---- Badge status ----
        $statusBadges = [
            'approved' => "<span style='background:#d1fae5;color:#065f46;padding:4px 12px;border-radius:100px;font-size:12px;font-weight:700;'>✅ CONFIRMED</span>",
            'rejected' => "<span style='background:#fee2e2;color:#991b1b;padding:4px 12px;border-radius:100px;font-size:12px;font-weight:700;'>❌ REJECTED</span>",
            'paid'     => "<span style='background:#d1fae5;color:#065f46;padding:4px 12px;border-radius:100px;font-size:12px;font-weight:700;'>✅ PAID</span>",
            'unpaid'   => "<span style='background:#fef3c7;color:#92400e;padding:4px 12px;border-radius:100px;font-size:12px;font-weight:700;'>⏳ UNPAID</span>",
            'overdue'  => "<span style='background:#fee2e2;color:#991b1b;padding:4px 12px;border-radius:100px;font-size:12px;font-weight:700;'>⚠️ OVERDUE</span>",
        ];
        $badge = $statusBadges[$type] ?? '';

        // ---- CTA button ----
        $ctaHtml = '';
        if (!empty($cfg['cta'])) {
            $ctaHtml = "
            <div style='text-align:center;margin-top:24px;'>
                <a href='{$cfg['cta']['url']}'
                   style='background:{$cfg['color']};color:white;padding:13px 28px;
                          border-radius:10px;text-decoration:none;font-weight:700;font-size:14px;
                          display:inline-block;'>
                    {$cfg['cta']['label']}
                </a>
            </div>";
        }

        // ---- Info rekening bank (hanya untuk unpaid & overdue) ----
        $bankInfoHtml = '';
        if (!empty($cfg['show_bank'])) {
            $bniNum   = getenv('BANK_BNI_NUMBER')   ?: '-';
            $bniName  = getenv('BANK_BNI_NAME')     ?: 'BNB Billing';
            $jagoNum  = getenv('BANK_JAGO_NUMBER')  ?: '-';
            $jagoName = getenv('BANK_JAGO_NAME')    ?: 'BNB Billing';
            $bankInfoHtml = "
            <div style='margin-top:24px;background:#f0fdf4;border-radius:12px;padding:20px;border:1px solid #bbf7d0;'>
                <div style='font-weight:700;color:#065f46;margin-bottom:14px;font-size:13px;letter-spacing:0.5px;'>
                    🏦 Informasi Rekening Pembayaran
                </div>
                <table style='width:100%;font-size:13px;border-collapse:collapse;'>
                    <tr style='border-bottom:1px solid #d1fae5;'>
                        <td style='padding:9px 0;color:#64748b;width:110px;vertical-align:top;'>Bank BNI</td>
                        <td style='padding:9px 0;'>
                            <div style='font-weight:700;font-size:16px;letter-spacing:2px;color:#1e293b;'>{$bniNum}</div>
                            <div style='color:#64748b;font-size:12px;margin-top:2px;'>a.n. {$bniName}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style='padding:9px 0;color:#64748b;vertical-align:top;'>Bank JAGO</td>
                        <td style='padding:9px 0;'>
                            <div style='font-weight:700;font-size:16px;letter-spacing:2px;color:#1e293b;'>{$jagoNum}</div>
                            <div style='color:#64748b;font-size:12px;margin-top:2px;'>a.n. {$jagoName}</div>
                        </td>
                    </tr>
                </table>
                <p style='font-size:12px;color:#64748b;margin-top:12px;margin-bottom:0;border-top:1px solid #d1fae5;padding-top:10px;'>
                    ⚠️ Pastikan nominal transfer sesuai tagihan. Setelah transfer, upload bukti pembayaran melalui link di atas.
                </p>
            </div>";
        }

        return "
        <!-- Header status -->
        <div style='text-align:center;margin-bottom:28px;'>
            <div style='font-size:56px;margin-bottom:8px;'>{$cfg['icon']}</div>
            <h2 style='color:{$cfg['color']};margin:0 0 10px;font-size:22px;'>{$cfg['title']}</h2>
            {$badge}
        </div>

        <!-- Greeting + message -->
        <p style='font-size:15px;margin-bottom:6px;'>{$cfg['greeting']}</p>
        <p style='color:#374151;line-height:1.7;margin-bottom:24px;font-size:14px;'>{$cfg['message']}</p>

        <!-- Detail invoice -->
        <div style='background:{$cfg['bgColor']};border-radius:12px;padding:20px;border-left:4px solid {$cfg['color']};margin-bottom:16px;'>
            <div style='font-weight:700;color:#374151;margin-bottom:14px;font-size:13px;text-transform:uppercase;letter-spacing:0.5px;'>📋 Detail Invoice</div>
            <table style='width:100%;font-size:14px;border-collapse:collapse;'>
                <tr>
                    <td style='padding:8px 0;color:#64748b;width:130px;border-bottom:1px solid rgba(0,0,0,0.06);'>No. Invoice</td>
                    <td style='padding:8px 0;font-weight:700;border-bottom:1px solid rgba(0,0,0,0.06);'>{$inv}</td>
                </tr>
                <tr>
                    <td style='padding:8px 0;color:#64748b;border-bottom:1px solid rgba(0,0,0,0.06);'>Amount</td>
                    <td style='padding:8px 0;font-weight:700;color:{$cfg['color']};font-size:18px;border-bottom:1px solid rgba(0,0,0,0.06);'>{$amount}</td>
                </tr>
                <tr>
                    <td style='padding:8px 0;color:#64748b;border-bottom:1px solid rgba(0,0,0,0.06);'>Due Date</td>
                    <td style='padding:8px 0;border-bottom:1px solid rgba(0,0,0,0.06);'>{$due}</td>
                </tr>
                <tr>
                    <td style='padding:8px 0;color:#64748b;'>Description</td>
                    <td style='padding:8px 0;'>{$desc}</td>
                </tr>
            </table>
        </div>

        {$bankInfoHtml}

        {$ctaHtml}

        <p style='font-size:12px;color:#94a3b8;margin-top:20px;'>
            If you have any questions, please contact us.<br>
            Please do not reply to this email directly.
        </p>";
    }

    private function wrapTemplate(string $body, string $subject): string
    {
        $appName = htmlspecialchars(getenv('APP_NAME') ?: 'BNB Billing', ENT_QUOTES);
        $year    = date('Y');
        return "<!DOCTYPE html><html lang='id'><head><meta charset='UTF-8'>
<meta name='viewport' content='width=device-width,initial-scale=1'>
<title>{$subject}</title></head>
<body style='margin:0;padding:0;background:#f1f5f9;font-family:\"Segoe UI\",Arial,sans-serif;'>
<table width='100%' cellpadding='0' cellspacing='0' style='background:#f1f5f9;padding:32px 0;'>
<tr><td align='center'>
<table width='600' cellpadding='0' cellspacing='0'
       style='background:white;border-radius:16px;overflow:hidden;
              box-shadow:0 4px 20px rgba(0,0,0,0.08);max-width:600px;width:100%;'>
  <tr>
    <td style='background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);
               padding:28px 32px;text-align:center;'>
      <h1 style='color:white;margin:0;font-size:22px;letter-spacing:0.5px;'>💳 {$appName}</h1>
    </td>
  </tr>
  <tr><td style='padding:32px;'>{$body}</td></tr>
  <tr>
    <td style='background:#f8fafc;padding:18px 32px;text-align:center;
               border-top:1px solid #e5e7eb;'>
      <p style='color:#94a3b8;font-size:12px;margin:0;'>
        Automatic email from {$appName} &copy; {$year}.<br>Do not reply to this email.
      </p>
    </td>
  </tr>
</table>
</td></tr></table>
</body></html>";
    }

    private function textToHtml(string $text): string
    {
        if (str_contains($text, '<html') || str_contains($text, '<div')) return $text;
        return nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));
    }

    private function logNotification(int $invoiceId, string $type, string $status, string $message): void
    {
        try {
            $this->db->prepare("INSERT INTO notifications (invoice_id, type, status, message) VALUES (?,?,?,?)")
                ->execute([$invoiceId, $type, $status, substr(strip_tags($message), 0, 500)]);
        } catch (\Exception $e) {
            error_log('[BNB-EMAIL] Log notif gagal: ' . $e->getMessage());
        }
    }
}
