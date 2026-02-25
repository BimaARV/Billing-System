<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pageTitle = 'Cek Pembayaran';
$invoiceModel = new Invoice();
$db = Database::getInstance()->getConnection();

$stats           = $invoiceModel->getStats();
$pendingPayments = $invoiceModel->getPendingPayments();

// Riwayat: JOIN users agar name/email tersedia
$processedStmt = $db->query("
    SELECT i.*, u.name, u.email, u.phone
    FROM invoices i
    LEFT JOIN users u ON i.user_id = u.id
    WHERE i.payment_status IN ('approved','rejected')
    ORDER BY i.updated_at DESC LIMIT 15
");
$processedPayments = $processedStmt->fetchAll();

$rejectedCount = (int)$db->query("SELECT COUNT(*) FROM invoices WHERE payment_status='rejected'")->fetchColumn();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>🔍 Cek Pembayaran</h1>
    <p>Verifikasi bukti pembayaran dari pelanggan</p>
</div>

<!-- Stats -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr); margin-bottom:20px;">
    <div class="stat-card" style="border-top:4px solid #3b82f6;">
        <div class="stat-icon">🔍</div>
        <div class="stat-value" style="color:#3b82f6;"><?= count($pendingPayments) ?></div>
        <div class="stat-label">Menunggu Verifikasi</div>
    </div>
    <div class="stat-card" style="border-top:4px solid #10b981;">
        <div class="stat-icon">✅</div>
        <div class="stat-value" style="color:#10b981;"><?= $stats['paid'] ?></div>
        <div class="stat-label">Disetujui</div>
    </div>
    <div class="stat-card" style="border-top:4px solid #ef4444;">
        <div class="stat-icon">❌</div>
        <div class="stat-value" style="color:#ef4444;"><?= $rejectedCount ?></div>
        <div class="stat-label">Ditolak</div>
    </div>
</div>

<!-- Pending Payments Table -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-header" style="background:#dbeafe; border-bottom:1px solid #bfdbfe;">
        <h2>⏳ Menunggu Verifikasi (<?= count($pendingPayments) ?>)</h2>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>No. Invoice</th>
                    <th>Pelanggan</th>
                    <th>Jumlah</th>
                    <th>Jatuh Tempo</th>
                    <th>Upload Pada</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pendingPayments)): ?>
                <tr>
                    <td colspan="6" style="text-align:center; padding:48px; color:#94a3b8;">
                        <div style="font-size:48px; margin-bottom:12px;">✅</div>
                        <p>Tidak ada pembayaran yang menunggu verifikasi</p>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($pendingPayments as $inv): ?>
                <tr>
                    <td><strong><?= clean($inv['invoice_number']) ?></strong></td>
                    <td>
                        <div style="font-weight:500;"><?= clean($inv['name'] ?? '-') ?></div>
                        <div style="font-size:12px; color:#64748b;"><?= clean($inv['email'] ?? '') ?></div>
                        <div style="font-size:12px; color:#64748b;"><?= clean($inv['phone'] ?? '') ?></div>
                    </td>
                    <td><strong style="color:#10b981; font-size:15px;"><?= formatRupiah($inv['amount']) ?></strong></td>
                    <td><?= formatDate($inv['due_date']) ?></td>
                    <td style="font-size:12px; color:#94a3b8;"><?= formatDate($inv['updated_at']) ?></td>
                    <td>
                        <button class="btn btn-primary btn-sm"
                            onclick='showPaymentDetail(<?= htmlspecialchars(json_encode([
                                'id'             => $inv['id'],
                                'invoice_number' => $inv['invoice_number'],
                                'name'           => $inv['name'] ?? '',
                                'email'          => $inv['email'] ?? '',
                                'phone'          => $inv['phone'] ?? '',
                                'amount'         => $inv['amount'],
                                'due_date'       => $inv['due_date'],
                                'description'    => $inv['description'] ?? '',
                                'payment_proof'  => $inv['payment_proof'] ?? '',
                            ]), ENT_QUOTES) ?>)'>
                            📄 Detail Pembayaran
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Riwayat Verifikasi -->
<div class="card">
    <div class="card-header">
        <h2>📋 Riwayat Verifikasi Terbaru</h2>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>No. Invoice</th>
                    <th>Pelanggan</th>
                    <th>Jumlah</th>
                    <th>Status</th>
                    <th>Diproses</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($processedPayments)): ?>
                <tr><td colspan="5" style="text-align:center; color:#94a3b8; padding:32px;">Belum ada riwayat</td></tr>
                <?php else: ?>
                <?php foreach ($processedPayments as $inv): ?>
                <tr>
                    <td><strong><?= clean($inv['invoice_number']) ?></strong></td>
                    <td><?= clean($inv['name'] ?? '-') ?></td>
                    <td><?= formatRupiah($inv['amount']) ?></td>
                    <td>
                        <span class="badge badge-<?= $inv['payment_status'] ?>">
                            <?= $inv['payment_status'] === 'approved' ? '✅ Disetujui' : '❌ Ditolak' ?>
                        </span>
                    </td>
                    <td style="font-size:12px; color:#94a3b8;"><?= formatDate($inv['updated_at']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Detail Pembayaran -->
<div class="modal-overlay" id="modalPaymentDetail">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3>💳 Detail Pembayaran</h3>
            <button class="modal-close" onclick="closeModal('modalPaymentDetail')">✕</button>
        </div>
        <div class="modal-body" id="paymentDetailBody"></div>
        <div class="modal-footer" id="paymentDetailFooter"></div>
    </div>
</div>

<!-- Modal Fullscreen Image -->
<div id="modalFullImg" onclick="this.style.display='none'" style="
    display:none; position:fixed; inset:0; z-index:9998;
    background:rgba(0,0,0,0.92); cursor:zoom-out;
    align-items:center; justify-content:center;
">
    <img id="fullImg" src="" style="max-width:95vw; max-height:95vh; object-fit:contain; border-radius:8px;">
    <span style="position:absolute; top:16px; right:20px; color:white; font-size:28px; cursor:pointer;">✕</span>
</div>

<script>
let currentInvoiceId = null;

function showPaymentDetail(invoice) {
    currentInvoiceId = invoice.id;

    const proof    = invoice.payment_proof || '';
    // Path relatif dari DocumentRoot = /var/www/html/public
    // jadi URL: /uploads/payment-proofs/xxx.jpg
    const proofUrl = proof ? '/uploads/payment-proofs/' + encodeURIComponent(proof) : '';
    const isPdf    = proof.toLowerCase().endsWith('.pdf');

    let proofHtml = '';
    if (!proof) {
        proofHtml = '<div style="text-align:center; color:#94a3b8; padding:32px;"><div style="font-size:40px;">📭</div><p style="margin-top:8px;">Belum ada bukti</p></div>';
    } else if (isPdf) {
        proofHtml = `
            <div style="background:#f8fafc; border:2px dashed #e2e8f0; border-radius:12px; padding:32px; text-align:center;">
                <div style="font-size:52px; margin-bottom:8px;">📄</div>
                <p style="color:#64748b; margin-bottom:16px; font-size:14px;">File PDF - klik untuk membuka</p>
                <a href="${proofUrl}" target="_blank" class="btn btn-primary">🔗 Buka PDF</a>
                <a href="${proofUrl}" download class="btn btn-secondary" style="margin-left:8px;">⬇️ Download</a>
            </div>`;
    } else {
        proofHtml = `
            <div style="text-align:center;">
                <img src="${proofUrl}"
                    alt="Bukti Pembayaran"
                    style="max-width:100%; max-height:320px; object-fit:contain; border-radius:10px;
                           border:1px solid #e2e8f0; cursor:zoom-in; display:block; margin:0 auto;"
                    onclick="openFullImg('${proofUrl}')"
                    onerror="this.outerHTML='<div style=\'color:#ef4444; padding:20px; text-align:center;\'>⚠️ Gambar tidak dapat dimuat.<br><a href=\'${proofUrl}\' target=\'_blank\'>Coba buka langsung</a></div>'">
                <p style="font-size:12px; color:#94a3b8; margin-top:8px;">Klik gambar untuk memperbesar</p>
                <a href="${proofUrl}" download class="btn btn-sm btn-secondary" style="margin-top:6px;">⬇️ Download</a>
            </div>`;
    }

    const amountFmt = 'Rp ' + Number(invoice.amount).toLocaleString('id-ID');

    document.getElementById('paymentDetailBody').innerHTML = `
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px;">
            <div>
                <h4 style="color:#667eea; margin-bottom:14px; font-size:14px; text-transform:uppercase; letter-spacing:0.5px;">📋 Info Invoice</h4>
                <table style="width:100%; font-size:13.5px; border-collapse:collapse;">
                    <tr><td style="padding:7px 0; color:#64748b; width:110px; border-bottom:1px solid #f1f5f9;">No. Invoice</td><td style="border-bottom:1px solid #f1f5f9; font-weight:600;">${invoice.invoice_number}</td></tr>
                    <tr><td style="padding:7px 0; color:#64748b; border-bottom:1px solid #f1f5f9;">Pelanggan</td><td style="border-bottom:1px solid #f1f5f9; font-weight:600;">${invoice.name || '-'}</td></tr>
                    <tr><td style="padding:7px 0; color:#64748b; border-bottom:1px solid #f1f5f9;">Email</td><td style="border-bottom:1px solid #f1f5f9;">${invoice.email || '-'}</td></tr>
                    <tr><td style="padding:7px 0; color:#64748b; border-bottom:1px solid #f1f5f9;">Telepon</td><td style="border-bottom:1px solid #f1f5f9;">${invoice.phone || '-'}</td></tr>
                    <tr><td style="padding:7px 0; color:#64748b; border-bottom:1px solid #f1f5f9;">Jumlah</td><td style="border-bottom:1px solid #f1f5f9; font-weight:700; color:#10b981; font-size:16px;">${amountFmt}</td></tr>
                    <tr><td style="padding:7px 0; color:#64748b; border-bottom:1px solid #f1f5f9;">Jatuh Tempo</td><td style="border-bottom:1px solid #f1f5f9;">${invoice.due_date}</td></tr>
                    <tr><td style="padding:7px 0; color:#64748b;">Keterangan</td><td>${invoice.description || '-'}</td></tr>
                </table>
            </div>
            <div>
                <h4 style="color:#667eea; margin-bottom:14px; font-size:14px; text-transform:uppercase; letter-spacing:0.5px;">📸 Bukti Pembayaran</h4>
                ${proofHtml}
            </div>
        </div>`;

    document.getElementById('paymentDetailFooter').innerHTML = `
        <button class="btn btn-secondary" onclick="closeModal('modalPaymentDetail')">Tutup</button>
        <button class="btn btn-danger" onclick="rejectPayment(${invoice.id})">❌ Tolak Pembayaran</button>
        <button class="btn btn-success" onclick="approvePayment(${invoice.id})">✅ Konfirmasi Lunas</button>`;

    openModal('modalPaymentDetail');
}

function openFullImg(src) {
    document.getElementById('fullImg').src = src;
    document.getElementById('modalFullImg').style.display = 'flex';
}

async function approvePayment(id) {
    confirmDialog({
        title:   'Konfirmasi Pembayaran',
        message: 'Setujui pembayaran ini sebagai LUNAS?\n\nNotifikasi otomatis akan dikirim ke pelanggan via email & WhatsApp.',
        icon:    '✅',
        type:    'success',
        okText:  'Ya, Konfirmasi Lunas',
    }, async (ok) => {
        if (!ok) return;

        const data = new FormData();
        data.append('invoice_id', id);

        const res  = await fetch('/api/approve-payment.php', { method: 'POST', body: data });
        const json = await res.json();

        if (json.success) {
            closeModal('modalPaymentDetail');
            showToast('✅ Pembayaran dikonfirmasi! Notifikasi terkirim.', 'success');
            setTimeout(() => location.reload(), 2000);
        } else {
            showToast('❌ Gagal: ' + (json.message || 'Error'), 'error');
        }
    });
}

async function rejectPayment(id) {
    confirmDialog({
        title:   'Tolak Pembayaran',
        message: 'Yakin ingin MENOLAK bukti pembayaran ini?\n\nPelanggan akan diberitahu dan dapat mengupload ulang.',
        icon:    '❌',
        type:    'danger',
        okText:  'Ya, Tolak',
    }, async (ok) => {
        if (!ok) return;

        const data = new FormData();
        data.append('invoice_id', id);

        const res  = await fetch('/api/reject-payment.php', { method: 'POST', body: data });
        const json = await res.json();

        if (json.success) {
            closeModal('modalPaymentDetail');
            showToast('❌ Pembayaran ditolak. Notifikasi terkirim.', 'warning');
            setTimeout(() => location.reload(), 2000);
        } else {
            showToast('❌ Gagal: ' + (json.message || 'Error'), 'error');
        }
    });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
