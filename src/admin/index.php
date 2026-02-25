<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pageTitle = 'Dashboard';
$invoice = new Invoice();
$user    = new User();
$wa      = new WhatsAppService();

$stats        = $invoice->getStats();
$totalUsers   = $user->count();
$recentInvoices = $invoice->getRecent(8);
$pendingPayments = $invoice->getPendingPayments();
$waConfigured    = $wa->isConfigured();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>📊 Dashboard</h1>
    <p>Selamat datang, <?= clean(currentAdmin()['username']) ?>! Berikut ringkasan sistem billing.</p>
</div>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">📄</div>
        <div class="stat-value"><?= number_format($stats['total']) ?></div>
        <div class="stat-label">Total Invoice</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">✅</div>
        <div class="stat-value" style="color:#10b981"><?= number_format($stats['paid']) ?></div>
        <div class="stat-label">Invoice Lunas</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">⏳</div>
        <div class="stat-value" style="color:#f59e0b"><?= number_format($stats['unpaid']) ?></div>
        <div class="stat-label">Belum Bayar</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">🔍</div>
        <div class="stat-value" style="color:#3b82f6"><?= number_format($stats['pending']) ?></div>
        <div class="stat-label">Menunggu Verif</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">🔴</div>
        <div class="stat-value" style="color:#ef4444"><?= number_format($stats['overdue']) ?></div>
        <div class="stat-label">Overdue</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">👥</div>
        <div class="stat-value"><?= number_format($totalUsers) ?></div>
        <div class="stat-label">Total Pelanggan</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">💰</div>
        <div class="stat-value" style="color:#10b981; font-size:16px"><?= formatRupiah($stats['total_paid']) ?></div>
        <div class="stat-label">Total Pendapatan</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">📱</div>
        <div class="stat-value" style="font-size:16px"><?= $waConfigured ? '✅ ON' : '❌ OFF' ?></div>
        <div class="stat-label">WhatsApp Status</div>
    </div>
</div>

<!-- Quick Actions -->
<div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-bottom:24px;">
    <div class="card">
        <div class="card-header">
            <h2>⚡ Quick Actions</h2>
        </div>
        <div class="card-body" style="display:flex; flex-direction:column; gap:10px;">
            <a href="/admin/invoices.php?action=create" class="btn btn-primary">➕ Buat Invoice Baru</a>
            <a href="/admin/users.php?action=create" class="btn btn-success">👤 Tambah Pelanggan</a>
            <a href="/admin/cek-pembayaran.php" class="btn btn-info">🔍 Cek Pembayaran</a>
            <a href="/admin/pengumuman.php?action=create" class="btn btn-warning">📢 Buat Pengumuman</a>
        </div>
    </div>

    <?php if (!empty($pendingPayments)): ?>
    <div class="card" style="border: 2px solid #3b82f6;">
        <div class="card-header" style="background:#dbeafe;">
            <h2>🔔 Perlu Verifikasi (<?= count($pendingPayments) ?>)</h2>
            <a href="/admin/cek-pembayaran.php" class="btn btn-sm btn-info">Lihat Semua</a>
        </div>
        <div class="card-body" style="padding:0; max-height:200px; overflow-y:auto;">
            <?php foreach (array_slice($pendingPayments, 0, 5) as $p): ?>
            <div style="padding:12px 16px; border-bottom:1px solid #f1f5f9; display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <div style="font-size:13px; font-weight:600;"><?= clean($p['invoice_number']) ?></div>
                    <div style="font-size:12px; color:#64748b;"><?= clean($p['name']) ?></div>
                </div>
                <span style="font-size:12px; font-weight:600; color:#10b981;"><?= formatRupiah($p['amount']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php else: ?>
    <div class="card">
        <div class="card-header"><h2>🔔 Notifikasi</h2></div>
        <div class="card-body" style="text-align:center; color:#94a3b8; padding:40px;">
            <div style="font-size:36px; margin-bottom:8px;">✅</div>
            <p>Tidak ada pembayaran menunggu verifikasi</p>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Recent Invoices -->
<div class="card">
    <div class="card-header">
        <h2>📋 Invoice Terbaru</h2>
        <a href="/admin/invoices.php" class="btn btn-sm btn-secondary">Lihat Semua</a>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>No. Invoice</th>
                    <th>Pelanggan</th>
                    <th>Jumlah</th>
                    <th>Jatuh Tempo</th>
                    <th>Status</th>
                    <th>Pembayaran</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentInvoices)): ?>
                <tr><td colspan="6" style="text-align:center; color:#94a3b8; padding:32px;">Belum ada invoice</td></tr>
                <?php else: ?>
                <?php foreach ($recentInvoices as $inv): ?>
                <tr>
                    <td><strong><?= clean($inv['invoice_number']) ?></strong></td>
                    <td>
                        <div><?= clean($inv['name']) ?></div>
                        <div style="font-size:12px; color:#94a3b8;"><?= clean($inv['email']) ?></div>
                    </td>
                    <td><strong><?= formatRupiah($inv['amount']) ?></strong></td>
                    <td>
                        <?= formatDate($inv['due_date']) ?>
                        <?php if (isOverdue($inv['due_date'], $inv['status'])): ?>
                        <span class="badge badge-overdue" style="margin-left:4px;">Terlambat</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge badge-<?= $inv['status'] ?>">
                            <?= $inv['status'] === 'paid' ? '✅ Lunas' : '⏳ Belum Bayar' ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($inv['payment_status']): ?>
                        <span class="badge badge-<?= $inv['payment_status'] ?>">
                            <?= match($inv['payment_status']) {
                                'pending'  => '🔍 Pending',
                                'approved' => '✅ Disetujui',
                                'rejected' => '❌ Ditolak',
                                default    => $inv['payment_status']
                            } ?>
                        </span>
                        <?php else: ?>
                        <span style="color:#94a3b8; font-size:12px;">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
