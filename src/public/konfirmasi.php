<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$invoiceNumber = sanitize($_GET['invoice'] ?? '');
$appName = getenv('APP_NAME') ?: 'BNB - Billing Notify Bima';

$invoice = null;
$error   = '';

if ($invoiceNumber) {
    $invoiceModel = new Invoice();
    $invoice = $invoiceModel->getByNumber($invoiceNumber);
    if (!$invoice) {
        $error = 'Invoice tidak ditemukan: ' . htmlspecialchars($invoiceNumber, ENT_QUOTES);
    }
}

// Tentukan status tampilan
$isPaid     = $invoice && $invoice['status'] === 'paid' && $invoice['payment_status'] === 'approved';
$isPending  = $invoice && $invoice['payment_status'] === 'pending';
$isRejected = $invoice && $invoice['payment_status'] === 'rejected';
$showForm   = $invoice && !$isPaid && !$isPending; // Tampilkan form jika belum bayar ATAU ditolak
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pembayaran - <?= clean($appName) ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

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

        .container {
            width: 100%;
            max-width: 600px;
        }

        .header {
            text-align: center;
            margin-bottom: 24px;
            color: white;
        }

        .header a {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-size: 14px;
        }

        .header a:hover {
            color: white;
        }

        .header h1 {
            font-size: 22px;
            font-weight: 700;
            margin-top: 12px;
        }

        .card {
            background: white;
            border-radius: 20px;
            padding: 32px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            margin-bottom: 16px;
        }

        .invoice-info {}

        .invoice-info h2 {
            font-size: 16px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 16px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 14px;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            color: #64748b;
        }

        .info-value {
            font-weight: 500;
            max-width: 60%;
            text-align: right;
        }

        .amount-big {
            font-size: 26px;
            font-weight: 700;
            color: #10b981;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 100px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-unpaid {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-paid {
            background: #d1fae5;
            color: #065f46;
        }

        .badge-pending {
            background: #dbeafe;
            color: #1e40af;
        }

        .badge-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge-overdue {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Upload area */
        .upload-zone {
            border: 2px dashed #cbd5e1;
            border-radius: 16px;
            padding: 32px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            background: #f8fafc;
            position: relative;
        }

        .upload-zone:hover,
        .upload-zone.drag-over {
            border-color: #667eea;
            background: #f5f3ff;
        }

        .upload-zone input[type="file"] {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .upload-icon {
            font-size: 40px;
            margin-bottom: 8px;
        }

        .upload-text {
            font-size: 15px;
            color: #374151;
            font-weight: 500;
        }

        .upload-hint {
            font-size: 12px;
            color: #94a3b8;
            margin-top: 6px;
        }

        /* Preview */
        #previewContainer {
            margin-top: 16px;
            display: none;
        }

        #imagePreview {
            max-width: 100%;
            max-height: 250px;
            object-fit: contain;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }

        .file-info {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px;
            margin-top: 8px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Buttons */
        .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            margin-top: 12px;
        }

        .btn-submit {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }

        .btn-submit:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }

        .btn-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-back {
            background: #f1f5f9;
            color: #475569;
        }

        .btn-back:hover {
            background: #e2e8f0;
        }

        /* Status messages */
        .status-card {
            border-radius: 16px;
            padding: 24px;
            text-align: center;
            margin-bottom: 16px;
        }

        .status-paid {
            background: #d1fae5;
            border: 2px solid #6ee7b7;
        }

        .status-pending {
            background: #dbeafe;
            border: 2px solid #93c5fd;
        }

        .status-rejected {
            background: #fee2e2;
            border: 2px solid #fca5a5;
        }

        .status-icon {
            font-size: 48px;
            margin-bottom: 12px;
        }

        .status-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .status-msg {
            font-size: 14px;
            color: #374151;
        }

        .progress-bar {
            background: #e5e7eb;
            border-radius: 100px;
            height: 6px;
            margin-top: 20px;
        }

        .progress-fill {
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 100px;
            height: 100%;
            transition: width 0.3s;
        }

        .spinner {
            display: inline-block;
            width: 18px;
            height: 18px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 13px;
            margin-bottom: 16px;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <a href="/index.php">← Kembali ke Cek Tagihan</a>
            <h1>💳 Konfirmasi Pembayaran</h1>
        </div>

        <?php if ($error): ?>
            <div class="card">
                <div style="text-align:center; color:#ef4444; padding:20px;">
                    <div style="font-size:48px; margin-bottom:12px;">❌</div>
                    <h3><?= $error ?></h3>
                    <a href="/index.php" style="display:inline-block; margin-top:16px; color:#667eea;">← Cari invoice lain</a>
                </div>
            </div>

        <?php elseif (!$invoice): ?>
            <div class="card">
                <div style="text-align:center; color:#94a3b8; padding:24px;">
                    <div style="font-size:48px; margin-bottom:12px;">🔍</div>
                    <h3>Silakan cari invoice terlebih dahulu</h3>
                    <a href="/index.php" style="display:inline-block; margin-top:12px; color:#667eea;">← Cek Tagihan</a>
                </div>
            </div>

        <?php else: ?>

            <!-- Invoice Details -->
            <div class="card invoice-info">
                <h2>📄 Detail Invoice</h2>
                <div class="info-row"><span class="info-label">No. Invoice</span><span class="info-value"><strong><?= clean($invoice['invoice_number']) ?></strong></span></div>
                <div class="info-row"><span class="info-label">Nama</span><span class="info-value"><?= clean($invoice['name']) ?></span></div>
                <div class="info-row"><span class="info-label">Email</span><span class="info-value"><?= clean($invoice['email']) ?></span></div>
                <?php if ($invoice['description']): ?>
                    <div class="info-row"><span class="info-label">Keterangan</span><span class="info-value"><?= clean($invoice['description']) ?></span></div>
                <?php endif; ?>
                <div class="info-row">
                    <span class="info-label">Jumlah Tagihan</span>
                    <span class="info-value amount-big"><?= formatRupiah($invoice['amount']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Jatuh Tempo</span>
                    <span class="info-value">
                        <?= formatDate($invoice['due_date']) ?>
                        <?php if (isOverdue($invoice['due_date'], $invoice['status'])): ?>
                            <span class="badge badge-overdue">Terlambat</span>
                        <?php endif; ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Status</span>
                    <span class="info-value">
                        <span class="badge badge-<?= $invoice['status'] ?>">
                            <?= $invoice['status'] === 'paid' ? '✅ Paid' : '⏳ Unpaid' ?>
                        </span>
                    </span>
                </div>
            </div>

            <?php if ($isPaid): ?>
                <!-- SUDAH BAYAR & DISETUJUI -->
                <div class="card">
                    <div class="status-card status-paid">
                        <div class="status-icon">✅</div>
                        <div class="status-title" style="color:#065f46;">Pembayaran Dikonfirmasi!</div>
                        <div class="status-msg">Pembayaran Anda telah diverifikasi dan dikonfirmasi. Terima kasih atas pembayaran Anda!</div>
                    </div>
                    <a href="/index.php" class="btn btn-back">← Cek Invoice Lain</a>
                </div>

            <?php elseif ($isPending): ?>
                <!-- MENUNGGU VERIFIKASI -->
                <div class="card">
                    <div class="status-card status-pending">
                        <div class="status-icon">🔍</div>
                        <div class="status-title" style="color:#1e40af;">Menunggu Verifikasi Admin</div>
                        <div class="status-msg">Bukti pembayaran Anda sudah kami terima dan sedang dalam proses verifikasi. Mohon tunggu konfirmasi dari admin.</div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width:60%;"></div>
                        </div>
                    </div>
                    <a href="/index.php" class="btn btn-back">← Cek Invoice Lain</a>
                </div>

            <?php else: ?>

                <!-- INFO REKENING BANK -->
                <?php if (!$isPaid && !$isPending): ?>
                    <div class="card" style="background:linear-gradient(135deg,#f0fdf4,#dcfce7); border:1.5px solid #86efac;">
                        <h3 style="font-size:15px; font-weight:700; color:#065f46; margin-bottom:16px;">🏦 Transfer ke Rekening Berikut</h3>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">

                            <!-- BNI -->
                            <div style="background:white; border-radius:12px; padding:16px; border:1px solid #bbf7d0;">
                                <div style="display:flex; align-items:center; gap:8px; margin-bottom:10px;">
                                    <div style="width:36px; height:36px; background:#f97316; border-radius:8px; display:flex; align-items:center; justify-content:center; color:white; font-weight:700; font-size:12px;">BNI</div>
                                    <span style="font-weight:700; color:#1e293b; font-size:14px;">Bank BNI</span>
                                </div>
                                <div style="font-size:20px; font-weight:800; letter-spacing:3px; color:#1e293b; margin-bottom:4px;">
                                    <?= getenv('BANK_BNI_NUMBER') ?: '-' ?>
                                </div>
                                <div style="font-size:12px; color:#64748b;">a.n. <?= htmlspecialchars(getenv('BANK_BNI_NAME') ?: 'BNB Billing', ENT_QUOTES) ?></div>
                                <button onclick="copyToClipboard('<?= getenv('BANK_BNI_NUMBER') ?: '' ?>', this)"
                                    style="margin-top:10px; background:#f0fdf4; border:1px solid #86efac; color:#065f46; padding:5px 12px; border-radius:6px; font-size:12px; cursor:pointer; width:100%;">
                                    📋 Salin Nomor
                                </button>
                            </div>

                            <!-- JAGO -->
                            <div style="background:white; border-radius:12px; padding:16px; border:1px solid #bbf7d0;">
                                <div style="display:flex; align-items:center; gap:8px; margin-bottom:10px;">
                                    <div style="width:36px; height:36px; background:#4ade80; border-radius:8px; display:flex; align-items:center; justify-content:center; color:white; font-weight:700; font-size:11px;">JAGO</div>
                                    <span style="font-weight:700; color:#1e293b; font-size:14px;">Bank JAGO</span>
                                </div>
                                <div style="font-size:20px; font-weight:800; letter-spacing:3px; color:#1e293b; margin-bottom:4px;">
                                    <?= getenv('BANK_JAGO_NUMBER') ?: '-' ?>
                                </div>
                                <div style="font-size:12px; color:#64748b;">a.n. <?= htmlspecialchars(getenv('BANK_JAGO_NAME') ?: 'BNB Billing', ENT_QUOTES) ?></div>
                                <button onclick="copyToClipboard('<?= getenv('BANK_JAGO_NUMBER') ?: '' ?>', this)"
                                    style="margin-top:10px; background:#f0fdf4; border:1px solid #86efac; color:#065f46; padding:5px 12px; border-radius:6px; font-size:12px; cursor:pointer; width:100%;">
                                    📋 Salin Nomor
                                </button>
                            </div>

                        </div>
                        <p style="font-size:12px; color:#059669; margin-top:12px; margin-bottom:0; text-align:center;">
                            ⚠️ Transfer nominal sesuai tagihan, lalu upload bukti di bawah ini
                        </p>
                    </div>
                <?php endif; ?>

                <!-- FORM UPLOAD (unpaid atau rejected) -->
                <div class="card">
                    <?php if ($isRejected): ?>
                        <div class="alert-error">❌ <strong>Pembayaran sebelumnya ditolak.</strong> Silakan upload ulang bukti pembayaran yang valid.</div>
                    <?php endif; ?>

                    <h3 style="font-size:16px; font-weight:700; color:#1e293b; margin-bottom:6px;">📤 Upload Bukti Pembayaran</h3>
                    <p style="font-size:13px; color:#64748b; margin-bottom:20px;">Upload foto/screenshot bukti transfer atau pembayaran Anda</p>

                    <div id="alertMsg" class="alert-error" style="display:none;"></div>

                    <div class="upload-zone" id="uploadZone">
                        <input type="file" id="fileInput" accept="image/jpeg,image/png,application/pdf" onchange="handleFileSelect(this)">
                        <div class="upload-icon">📎</div>
                        <div class="upload-text">Klik atau drag & drop file di sini</div>
                        <div class="upload-hint">JPG, PNG, atau PDF • Maksimal 5MB</div>
                    </div>

                    <!-- Preview -->
                    <div id="previewContainer">
                        <img id="imagePreview" src="" alt="Preview">
                        <div class="file-info" id="fileInfo"></div>
                    </div>

                    <!-- Submit Button -->
                    <button class="btn btn-submit" id="btnSubmit" onclick="submitPayment()" disabled>
                        🚀 Kirim Bukti Pembayaran
                    </button>
                    <a href="/index.php" class="btn btn-back">← Batal</a>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>

    <script>
        const invoiceId = <?= $invoice ? $invoice['id'] : 'null' ?>;
        let selectedFile = null;

        function handleFileSelect(input) {
            if (!input.files || !input.files[0]) return;

            const file = input.files[0];
            selectedFile = file;

            // Validasi ukuran (5MB)
            if (file.size > 5 * 1024 * 1024) {
                showAlert('File terlalu besar. Maksimal 5MB.');
                input.value = '';
                selectedFile = null;
                return;
            }

            // Tampilkan preview
            const preview = document.getElementById('imagePreview');
            const info = document.getElementById('fileInfo');
            const container = document.getElementById('previewContainer');

            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
            }

            info.innerHTML = `📄 ${file.name} <span style="color:#94a3b8;">(${(file.size / 1024).toFixed(1)} KB)</span>`;
            container.style.display = 'block';
            document.getElementById('btnSubmit').disabled = false;
            hideAlert();
        }

        // Drag & drop
        const zone = document.getElementById('uploadZone');
        if (zone) {
            zone.addEventListener('dragover', (e) => {
                e.preventDefault();
                zone.classList.add('drag-over');
            });
            zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
            zone.addEventListener('drop', (e) => {
                e.preventDefault();
                zone.classList.remove('drag-over');
                const input = document.getElementById('fileInput');
                input.files = e.dataTransfer.files;
                handleFileSelect(input);
            });
        }

        async function submitPayment() {
            if (!selectedFile || !invoiceId) return;

            const btn = document.getElementById('btnSubmit');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner"></span> Mengupload...';

            const formData = new FormData();
            formData.append('invoice_id', invoiceId);
            formData.append('payment_proof', selectedFile);

            try {
                const res = await fetch('/api/upload-payment.php', {
                    method: 'POST',
                    body: formData
                });
                const json = await res.json();

                if (json.success) {
                    // Tampilkan success
                    document.querySelector('.card:last-of-type').innerHTML = `
                <div class="status-card status-pending">
                    <div class="status-icon">🎉</div>
                    <div class="status-title" style="color:#1e40af;">Bukti Pembayaran Terkirim!</div>
                    <div class="status-msg">Terima kasih! Bukti pembayaran Anda sedang diproses. Kami akan mengirimkan konfirmasi via email atau WhatsApp.</div>
                    <div class="progress-bar"><div class="progress-fill" style="width:60%;"></div></div>
                </div>
                <a href="/index.php" class="btn btn-back" style="display:flex; margin-top:12px;">← Kembali ke Beranda</a>
            `;
                } else {
                    showAlert('❌ ' + (json.message || 'Upload gagal'));
                    btn.disabled = false;
                    btn.innerHTML = '🚀 Kirim Bukti Pembayaran';
                }
            } catch (err) {
                showAlert('❌ Gagal terhubung ke server. Coba lagi.');
                btn.disabled = false;
                btn.innerHTML = '🚀 Kirim Bukti Pembayaran';
            }
        }

        function showAlert(msg) {
            const el = document.getElementById('alertMsg');
            el.textContent = msg;
            el.style.display = 'block';
        }

        function hideAlert() {
            const el = document.getElementById('alertMsg');
            if (el) el.style.display = 'none';
        }

        function copyToClipboard(text, btn) {
            if (!text) return;
            navigator.clipboard.writeText(text).then(() => {
                const orig = btn.innerHTML;
                btn.innerHTML = '✅ Tersalin!';
                btn.style.background = '#d1fae5';
                setTimeout(() => {
                    btn.innerHTML = orig;
                    btn.style.background = '#f0fdf4';
                }, 2000);
            }).catch(() => {
                // Fallback untuk browser lama
                const el = document.createElement('textarea');
                el.value = text;
                document.body.appendChild(el);
                el.select();
                document.execCommand('copy');
                document.body.removeChild(el);
                btn.innerHTML = '✅ Tersalin!';
                setTimeout(() => {
                    btn.innerHTML = '📋 Salin Nomor';
                }, 2000);
            });
        }
    </script>
</body>

</html>