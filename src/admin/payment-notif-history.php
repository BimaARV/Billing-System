<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pageTitle = 'Riwayat Notifikasi Pembayaran';
$notifModel = new PaymentNotification();
$page       = max(1, (int)($_GET['page'] ?? 1));
$history    = $notifModel->getHistory($page, 20);

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>📜 Riwayat Notifikasi Pembayaran</h1>
    <p>Riwayat lengkap notifikasi yang dikirim ke pihak ketiga</p>
</div>

<div style="margin-bottom:16px;">
    <a href="/admin/third-party.php" class="btn btn-secondary">← Kembali ke Third Party</a>
</div>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Penerima</th>
                    <th>Invoice</th>
                    <th>Jumlah</th>
                    <th>Tgl Bayar</th>
                    <th>Metode</th>
                    <th>Via</th>
                    <th>Status</th>
                    <th>Dikirim</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($history)): ?>
                <tr><td colspan="8" style="text-align:center; color:#94a3b8; padding:32px;">Belum ada riwayat notifikasi</td></tr>
                <?php else: ?>
                <?php foreach ($history as $h): ?>
                <tr>
                    <td>
                        <div style="font-weight:500;"><?= clean($h['contact_name'] ?? '-') ?></div>
                        <?php if ($h['company']): ?>
                        <div style="font-size:12px; color:#94a3b8;"><?= clean($h['company']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= clean($h['invoice_number'] ?? '-') ?></td>
                    <td><strong><?= formatRupiah($h['amount']) ?></strong></td>
                    <td><?= formatDate($h['payment_date']) ?></td>
                    <td><?= clean($h['payment_method'] ?? '-') ?></td>
                    <td><?= $h['send_via'] === 'email' ? '📧 Email' : '📱 WhatsApp' ?></td>
                    <td>
                        <span class="badge badge-<?= $h['status'] === 'sent' ? 'paid' : 'rejected' ?>">
                            <?= $h['status'] === 'sent' ? '✅ Terkirim' : '❌ Gagal' ?>
                        </span>
                        <?php if ($h['status'] === 'failed' && $h['error_message']): ?>
                        <div style="font-size:11px; color:#ef4444; margin-top:2px;"><?= clean($h['error_message']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:12px; color:#94a3b8;"><?= formatDate($h['created_at']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
