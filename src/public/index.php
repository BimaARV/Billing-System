<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$appName = getenv('APP_NAME') ?: 'BNB - Billing Notify Bima';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= clean($appName) ?> - Cek Tagihan</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body {
    font-family: 'Segoe UI', system-ui, sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.container { width: 100%; max-width: 560px; }
.header { text-align: center; margin-bottom: 28px; color: white; }
.header .icon {
    width: 70px; height: 70px;
    background: rgba(255,255,255,0.2);
    border-radius: 18px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 34px;
    margin-bottom: 12px;
}
.header h1 { font-size: 24px; font-weight: 700; }
.header p { opacity: 0.85; font-size: 14px; margin-top: 6px; }
.card {
    background: white;
    border-radius: 20px;
    padding: 32px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.15);
    margin-bottom: 16px;
}
label { display:block; font-size:13px; font-weight:500; color:#374151; margin-bottom:6px; }
input[type="text"] {
    width:100%; padding:14px 16px; border:2px solid #e5e7eb; border-radius:12px;
    font-size:15px; transition:all 0.2s; color:#1e293b;
}
input[type="text"]:focus { outline:none; border-color:#667eea; box-shadow:0 0 0 4px rgba(102,126,234,0.1); }
.btn {
    display:flex; align-items:center; justify-content:center; gap:8px;
    width:100%; padding:14px; border:none; border-radius:12px;
    font-size:15px; font-weight:600; cursor:pointer; transition:all 0.2s; margin-top:12px;
}
.btn-purple { background: linear-gradient(135deg, #667eea, #764ba2); color:white; }
.btn-purple:hover { opacity:0.9; transform:translateY(-1px); }
.btn-green  { background: #10b981; color:white; }
.btn-green:hover { background:#059669; }
.info-row { display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f1f5f9; font-size:14px; }
.info-row:last-child { border-bottom:none; }
.info-label { color:#64748b; }
.info-value { font-weight:500; text-align:right; }
.badge { display:inline-block; padding:4px 12px; border-radius:100px; font-size:12px; font-weight:600; }
.badge-paid    { background:#d1fae5; color:#065f46; }
.badge-unpaid  { background:#fef3c7; color:#92400e; }
.badge-pending { background:#dbeafe; color:#1e40af; }
.badge-rejected{ background:#fee2e2; color:#991b1b; }
.badge-overdue { background:#fee2e2; color:#991b1b; }
.msg-success { background:#d1fae5; color:#065f46; border:1px solid #a7f3d0; border-radius:12px; padding:16px; margin-bottom:16px; font-size:14px; }
.msg-info    { background:#dbeafe; color:#1e40af; border:1px solid #93c5fd; border-radius:12px; padding:16px; margin-bottom:16px; font-size:14px; }
.msg-error   { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; border-radius:12px; padding:16px; margin-bottom:16px; font-size:14px; }
.hidden { display:none !important; }
#resultCard { display:none; }
.spinner { display:inline-block; width:18px; height:18px; border:3px solid rgba(255,255,255,0.3); border-top-color:white; border-radius:50%; animation:spin 0.6s linear infinite; }
@keyframes spin { to { transform:rotate(360deg); } }
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <div class="icon">💳</div>
        <h1><?= clean($appName) ?></h1>
        <p>Cek tagihan dan konfirmasi pembayaran Anda</p>
    </div>

    <!-- Search Form -->
    <div class="card">
        <div style="margin-bottom:16px;">
            <label>Nomor Invoice</label>
            <input type="text" id="invoiceInput" placeholder="Contoh: INV-202501-0001"
                   oninput="this.value = this.value.toUpperCase()"
                   onkeypress="if(event.key==='Enter') searchInvoice()">
        </div>
        <button class="btn btn-purple" onclick="searchInvoice()" id="btnSearch">
            🔍 Cek Tagihan
        </button>
        <div id="searchError" class="msg-error hidden" style="margin-top:12px;"></div>
    </div>

    <!-- Result Card -->
    <div class="card" id="resultCard">
        <div id="resultContent"></div>
    </div>
</div>

<script>
let currentInvoice = null;

async function searchInvoice() {
    const input = document.getElementById('invoiceInput').value.trim();
    const btn   = document.getElementById('btnSearch');
    const errEl = document.getElementById('searchError');

    if (!input) {
        errEl.textContent = '❌ Masukkan nomor invoice terlebih dahulu';
        errEl.classList.remove('hidden');
        return;
    }

    errEl.classList.add('hidden');
    btn.innerHTML = '<span class="spinner"></span> Mencari...';
    btn.disabled  = true;

    try {
        const res  = await fetch('/api/search-invoice.php?invoice_number=' + encodeURIComponent(input));
        const json = await res.json();

        btn.innerHTML = '🔍 Cek Tagihan';
        btn.disabled  = false;

        if (json.success) {
            currentInvoice = json.invoice;
            renderResult(json.invoice);
        } else {
            errEl.textContent = '❌ ' + (json.message || 'Invoice tidak ditemukan');
            errEl.classList.remove('hidden');
            document.getElementById('resultCard').style.display = 'none';
        }
    } catch (err) {
        btn.innerHTML = '🔍 Cek Tagihan';
        btn.disabled  = false;
        errEl.textContent = '❌ Gagal terhubung ke server. Coba lagi.';
        errEl.classList.remove('hidden');
    }
}

function renderResult(inv) {
    const isOverdue  = inv.is_overdue;
    const isPaid     = inv.status === 'paid' && inv.payment_status !== 'rejected';
    const isPending  = inv.payment_status === 'pending';
    const isRejected = inv.payment_status === 'rejected';

    let statusBadge = inv.status === 'paid'
        ? '<span class="badge badge-paid">✅ Lunas</span>'
        : (isOverdue ? '<span class="badge badge-overdue">🔴 Terlambat</span>' : '<span class="badge badge-unpaid">⏳ Belum Bayar</span>');

    let paymentBadge = '';
    if (inv.payment_status === 'pending')  paymentBadge = '<span class="badge badge-pending">🔍 Menunggu Verifikasi</span>';
    if (inv.payment_status === 'approved') paymentBadge = '<span class="badge badge-paid">✅ Disetujui</span>';
    if (inv.payment_status === 'rejected') paymentBadge = '<span class="badge badge-rejected">❌ Ditolak</span>';

    let statusMsg = '';
    if (isPaid && inv.payment_status === 'approved') {
        statusMsg = '<div class="msg-success">✅ <strong>Pembayaran Anda sudah dikonfirmasi!</strong> Terima kasih telah melakukan pembayaran.</div>';
    } else if (isPending) {
        statusMsg = '<div class="msg-info">🔍 <strong>Bukti pembayaran sedang diverifikasi.</strong> Admin akan segera memproses konfirmasi Anda. Mohon tunggu.</div>';
    } else if (isRejected) {
        statusMsg = '<div class="msg-error">❌ <strong>Pembayaran Anda ditolak.</strong> Silakan upload ulang bukti pembayaran yang valid.</div>';
    }

    const html = `
        <h3 style="font-size:16px; font-weight:700; color:#1e293b; margin-bottom:20px;">📄 Detail Invoice</h3>
        ${statusMsg}
        <div class="info-row"><span class="info-label">No. Invoice</span><span class="info-value">${esc(inv.invoice_number)}</span></div>
        <div class="info-row"><span class="info-label">Nama</span><span class="info-value">${esc(inv.name)}</span></div>
        <div class="info-row"><span class="info-label">Email</span><span class="info-value">${esc(inv.email)}</span></div>
        <div class="info-row"><span class="info-label">Keterangan</span><span class="info-value">${esc(inv.description || '-')}</span></div>
        <div class="info-row"><span class="info-label">Jumlah Tagihan</span><span class="info-value" style="color:#10b981; font-size:16px; font-weight:700;">${esc(inv.amount_formatted)}</span></div>
        <div class="info-row"><span class="info-label">Jatuh Tempo</span><span class="info-value">${esc(inv.due_date_formatted)}</span></div>
        <div class="info-row"><span class="info-label">Status</span><span class="info-value">${statusBadge}</span></div>
        ${paymentBadge ? `<div class="info-row"><span class="info-label">Status Bayar</span><span class="info-value">${paymentBadge}</span></div>` : ''}
        
        ${!isPaid && !isPending ? `
        <div style="margin-top:20px; padding-top:16px; border-top:2px solid #f1f5f9;">
            <a href="/konfirmasi.php?invoice=${encodeURIComponent(inv.invoice_number)}" class="btn btn-green">
                💳 Konfirmasi Pembayaran
            </a>
        </div>` : ''}
    `;

    document.getElementById('resultContent').innerHTML = html;
    document.getElementById('resultCard').style.display = 'block';
    document.getElementById('resultCard').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function esc(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// Auto search jika ada parameter di URL
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('invoice')) {
    document.getElementById('invoiceInput').value = urlParams.get('invoice');
    searchInvoice();
}
</script>
</body>
</html>
