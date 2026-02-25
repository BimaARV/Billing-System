<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pageTitle  = 'Setup WhatsApp (WAHA)';
$wahaUrl    = getenv('WAHA_API_URL') ?: 'http://waha:3000';
$session    = getenv('WAHA_SESSION') ?: 'default';
// URL dashboard WAHA dari sisi browser (localhost, bukan nama service docker)
$dashUrl    = 'http://localhost:3000/dashboard';

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>📱 Setup WhatsApp</h1>
    <p>Hubungkan WhatsApp Anda ke sistem BNB melalui WAHA</p>
</div>

<!-- Status Card -->
<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">

    <div class="card">
        <div class="card-header">
            <h2>📡 Status Koneksi</h2>
            <button class="btn btn-sm btn-secondary" onclick="checkStatus()">🔄 Refresh</button>
        </div>
        <div class="card-body">
            <div id="statusArea" style="text-align:center; padding:16px;">
                <div style="font-size:36px;">⏳</div>
                <div style="color:#94a3b8; margin-top:8px;">Mengecek status...</div>
            </div>

            <div id="actionButtons" style="display:none; margin-top:16px; display:flex; flex-direction:column; gap:8px;">
                <a href="<?= $dashUrl ?>" target="_blank" class="btn btn-info" style="justify-content:center;">
                    🌐 Buka Dashboard WAHA
                </a>
                <button class="btn btn-warning" onclick="restartSession()">🔄 Restart Session</button>
                <button class="btn btn-danger" onclick="logoutSession()" id="btnLogout">🚪 Logout WhatsApp</button>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>📲 Scan QR Code</h2>
            <button class="btn btn-sm btn-primary" onclick="loadQR()">🔃 Load QR</button>
        </div>
        <div class="card-body">
            <div id="qrArea" style="text-align:center; padding:8px;">
                <div style="font-size:36px; margin-bottom:8px;">📷</div>
                <p style="color:#64748b; font-size:13px;">Klik "Load QR" untuk memuat QR Code</p>
                <p style="color:#94a3b8; font-size:12px; margin-top:8px;">
                    Atau buka langsung:<br>
                    <a href="<?= $dashUrl ?>" target="_blank" style="color:#667eea;"><?= $dashUrl ?></a>
                </p>
            </div>
            <div id="qrImage" style="text-align:center; display:none;">
                <img id="qrImg" src="" alt="QR Code" style="max-width:280px; border-radius:8px; border:1px solid #e2e8f0;">
                <p style="font-size:12px; color:#64748b; margin-top:8px;">Scan dengan WhatsApp di HP Anda</p>
                <button class="btn btn-sm btn-secondary" onclick="loadQR()" style="margin-top:4px;">🔃 Perbarui QR</button>
            </div>
        </div>
    </div>
</div>

<!-- Panduan -->
<div class="card">
    <div class="card-header"><h2>📖 Cara Menghubungkan WhatsApp</h2></div>
    <div class="card-body">
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:16px;">
            <div style="text-align:center; padding:16px; background:#f8fafc; border-radius:10px;">
                <div style="font-size:32px; margin-bottom:8px;">1️⃣</div>
                <div style="font-weight:600; margin-bottom:6px;">Cek Status</div>
                <div style="font-size:13px; color:#64748b;">Pastikan status WAHA <strong>RUNNING</strong> (bukan STOPPED)</div>
            </div>
            <div style="text-align:center; padding:16px; background:#f8fafc; border-radius:10px;">
                <div style="font-size:32px; margin-bottom:8px;">2️⃣</div>
                <div style="font-weight:600; margin-bottom:6px;">Load QR</div>
                <div style="font-size:13px; color:#64748b;">Klik tombol "Load QR" atau buka Dashboard WAHA</div>
            </div>
            <div style="text-align:center; padding:16px; background:#f8fafc; border-radius:10px;">
                <div style="font-size:32px; margin-bottom:8px;">3️⃣</div>
                <div style="font-weight:600; margin-bottom:6px;">Scan QR</div>
                <div style="font-size:13px; color:#64748b;">Buka WhatsApp → Perangkat Tertaut → Tautkan Perangkat</div>
            </div>
            <div style="text-align:center; padding:16px; background:#f8fafc; border-radius:10px;">
                <div style="font-size:32px; margin-bottom:8px;">4️⃣</div>
                <div style="font-weight:600; margin-bottom:6px;">Selesai!</div>
                <div style="font-size:13px; color:#64748b;">Status berubah jadi <strong style="color:#10b981;">WORKING</strong> ✅</div>
            </div>
        </div>

        <div class="alert alert-warning" style="margin-top:16px;">
            ⚠️ <strong>Penting:</strong> QR Code expired dalam ~60 detik. Jika expired, klik "Load QR" lagi untuk mendapatkan QR baru.
        </div>

        <div class="alert alert-info" style="margin-top:8px;">
            ℹ️ Jika tidak bisa scan dari halaman ini, buka langsung dashboard WAHA di:
            <strong><a href="<?= $dashUrl ?>" target="_blank"><?= $dashUrl ?></a></strong>
            <br>Login: <code>admin</code> / <code><?= getenv('WAHA_DASHBOARD_PASSWORD') ?: '(lihat .env WAHA_DASHBOARD_PASSWORD)' ?></code>
        </div>
    </div>
</div>

<script>
const STATUS_LABELS = {
    'WORKING':    { text: '✅ Terhubung (WORKING)', color: '#10b981', bg: '#d1fae5' },
    'SCAN_QR_CODE': { text: '📷 Menunggu Scan QR', color: '#f59e0b', bg: '#fef3c7' },
    'STARTING':   { text: '⏳ Sedang Starting...', color: '#3b82f6', bg: '#dbeafe' },
    'STOPPED':    { text: '🔴 Tidak Aktif (STOPPED)', color: '#ef4444', bg: '#fee2e2' },
    'FAILED':     { text: '❌ Gagal', color: '#ef4444', bg: '#fee2e2' },
};

async function checkStatus() {
    const area = document.getElementById('statusArea');
    area.innerHTML = '<div style="font-size:32px;">⏳</div><div style="color:#94a3b8; margin-top:8px;">Mengecek...</div>';

    try {
        const res  = await fetch('/api/waha-status.php');
        const json = await res.json();

        const s     = json.status || 'STOPPED';
        const label = STATUS_LABELS[s] || { text: '❓ ' + s, color: '#64748b', bg: '#f1f5f9' };

        area.innerHTML = `
            <div style="background:${label.bg}; border-radius:10px; padding:20px; margin-bottom:12px;">
                <div style="font-size:28px; margin-bottom:6px;">${label.text.split(' ')[0]}</div>
                <div style="font-weight:700; color:${label.color}; font-size:15px;">${label.text.substring(label.text.indexOf(' ')+1)}</div>
                <div style="font-size:12px; color:#64748b; margin-top:6px;">Session: <code><?= $session ?></code></div>
            </div>
            ${json.connected ? '<div style="font-size:13px; color:#10b981;">✅ WhatsApp siap mengirim pesan!</div>' 
                : '<div style="font-size:13px; color:#f59e0b;">⚠️ WhatsApp belum terhubung. Scan QR terlebih dahulu.</div>'}
        `;

        document.getElementById('actionButtons').style.display = 'flex';

        // Auto load QR jika menunggu scan
        if (s === 'SCAN_QR_CODE') {
            setTimeout(loadQR, 1000);
        }
    } catch (err) {
        area.innerHTML = `
            <div style="color:#ef4444; text-align:center; padding:10px;">
                <div style="font-size:32px;">❌</div>
                <div style="margin-top:8px; font-weight:600;">WAHA tidak dapat dijangkau</div>
                <div style="font-size:12px; color:#94a3b8; margin-top:4px;">Pastikan container billing_waha berjalan</div>
            </div>`;
    }
}

async function loadQR() {
    const area = document.getElementById('qrArea');
    const imgDiv = document.getElementById('qrImage');
    area.style.display = 'block';
    imgDiv.style.display = 'none';
    area.innerHTML = '<div style="font-size:32px;">⏳</div><div style="color:#94a3b8; margin-top:8px;">Memuat QR Code...</div>';

    try {
        const res  = await fetch('/api/waha-qr.php?action=qr');
        const json = await res.json();

        if (json.success && json.qr) {
            area.style.display = 'none';
            imgDiv.style.display = 'block';
            document.getElementById('qrImg').src = json.qr;

            // Auto refresh QR setiap 30 detik
            setTimeout(loadQR, 30000);
        } else {
            area.innerHTML = `
                <div style="font-size:28px; margin-bottom:8px;">⚠️</div>
                <div style="font-size:13px; color:#92400e; background:#fef3c7; border-radius:8px; padding:12px;">
                    ${json.message || 'QR tidak tersedia'}<br><br>
                    <strong>Coba buka langsung:</strong><br>
                    <a href="<?= $dashUrl ?>" target="_blank" style="color:#667eea;"><?= $dashUrl ?></a>
                </div>
                <button class="btn btn-primary" onclick="loadQR()" style="margin-top:12px;">🔃 Coba Lagi</button>
            `;
        }
    } catch (err) {
        area.innerHTML = `<div style="color:#ef4444;">Gagal memuat QR. WAHA mungkin belum siap.</div>
                          <button class="btn btn-secondary" onclick="loadQR()" style="margin-top:8px;">🔃 Coba Lagi</button>`;
    }
}

async function restartSession() {
    if (!confirm('Restart session WhatsApp? Anda perlu scan QR ulang.')) return;
    const res  = await fetch('/api/waha-qr.php', { method: 'POST', body: new URLSearchParams({ action: 'restart' }) });
    const json = await res.json();
    alert(json.message);
    setTimeout(checkStatus, 2000);
}

async function logoutSession() {
    if (!confirm('Logout WhatsApp? Nomor akan terputus dari sistem.')) return;
    const res  = await fetch('/api/waha-qr.php', { method: 'POST', body: new URLSearchParams({ action: 'logout' }) });
    const json = await res.json();
    alert(json.message);
    setTimeout(checkStatus, 1500);
}

// Auto check saat halaman load
checkStatus();

// Auto refresh status setiap 10 detik
setInterval(checkStatus, 10000);
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
