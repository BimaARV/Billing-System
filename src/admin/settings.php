<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pageTitle = 'Pengaturan & Diagnosa';
include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>⚙️ Pengaturan & Diagnosa</h1>
    <p>Test koneksi email, WhatsApp, dan konfigurasi sistem</p>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">

<!-- Email Diagnosa -->
<div class="card">
    <div class="card-header"><h2>📧 Diagnosa Email SMTP</h2></div>
    <div class="card-body">

        <!-- Konfigurasi saat ini -->
        <div id="emailConfig" style="background:#f8fafc; border-radius:10px; padding:14px; margin-bottom:16px; font-size:13px;">
            <div style="color:#94a3b8;">Memuat konfigurasi...</div>
        </div>

        <!-- Test Koneksi -->
        <button class="btn btn-info" onclick="testConnection()" style="width:100%; margin-bottom:10px;">
            🔌 Test Koneksi SMTP
        </button>

        <!-- Kirim Email Test -->
        <div class="form-group">
            <label class="form-label">Kirim Email Test ke:</label>
            <div style="display:flex; gap:8px;">
                <input type="email" id="testEmailTo" class="form-control" placeholder="contoh@gmail.com">
                <button class="btn btn-success" onclick="sendTestEmail()" style="white-space:nowrap;">📤 Kirim</button>
            </div>
        </div>

        <div id="emailTestResult" style="margin-top:12px;"></div>

        <!-- Panduan -->
        <details style="margin-top:16px;">
            <summary style="cursor:pointer; font-weight:600; color:#667eea; font-size:13px;">📖 Panduan Gmail App Password</summary>
            <div style="margin-top:10px; font-size:13px; color:#374151; line-height:1.8;">
                <ol style="padding-left:18px;">
                    <li>Aktifkan <strong>2-Step Verification</strong> di Google Account</li>
                    <li>Buka: <a href="https://myaccount.google.com/apppasswords" target="_blank" style="color:#667eea;">myaccount.google.com/apppasswords</a></li>
                    <li>Pilih app: <strong>Mail</strong>, device: <strong>Other</strong></li>
                    <li>Salin 16 karakter password yang muncul</li>
                    <li>Isi di <code>.env</code>: <code>EMAIL_PASSWORD=xxxx xxxx xxxx xxxx</code></li>
                    <li>Restart container: <code>docker-compose restart web</code></li>
                </ol>
                <div style="background:#fef3c7; border-radius:8px; padding:10px; margin-top:8px;">
                    ⚠️ Gunakan App Password, BUKAN password Gmail biasa
                </div>
            </div>
        </details>
    </div>
</div>

<!-- WhatsApp Diagnosa -->
<div class="card">
    <div class="card-header"><h2>📱 Status WhatsApp (WAHA)</h2></div>
    <div class="card-body">
        <div id="wahaStatus" style="background:#f8fafc; border-radius:10px; padding:16px; margin-bottom:16px; text-align:center;">
            <div style="color:#94a3b8;">Mengecek status...</div>
        </div>
        <a href="/admin/waha-setup.php" class="btn btn-primary" style="width:100%; justify-content:center; margin-bottom:10px;">
            📱 Buka Halaman Setup WhatsApp
        </a>
        <div style="font-size:13px; color:#64748b;">
            <strong>WAHA URL:</strong> <code><?= getenv('WAHA_API_URL') ?: 'http://waha:3000' ?></code><br>
            <strong>Session:</strong> <code><?= getenv('WAHA_SESSION') ?: 'default' ?></code><br>
            <strong>API Key:</strong> <code><?= getenv('WAHA_API_KEY') ? str_repeat('*', strlen(getenv('WAHA_API_KEY')) - 4) . substr(getenv('WAHA_API_KEY'), -4) : 'Belum diset' ?></code>
        </div>
    </div>
</div>

<!-- Info Sistem -->
<div class="card">
    <div class="card-header"><h2>🖥️ Info Sistem</h2></div>
    <div class="card-body" style="font-size:13px;">
        <table style="width:100%; border-collapse:collapse;">
            <tr><td style="padding:7px 0; color:#64748b; border-bottom:1px solid #f1f5f9; width:140px;">PHP Version</td><td style="border-bottom:1px solid #f1f5f9;"><?= PHP_VERSION ?></td></tr>
            <tr><td style="padding:7px 0; color:#64748b; border-bottom:1px solid #f1f5f9;">App Name</td><td style="border-bottom:1px solid #f1f5f9;"><?= clean(getenv('APP_NAME') ?: '-') ?></td></tr>
            <tr><td style="padding:7px 0; color:#64748b; border-bottom:1px solid #f1f5f9;">App Env</td><td style="border-bottom:1px solid #f1f5f9;"><?= clean(getenv('APP_ENV') ?: '-') ?></td></tr>
            <tr><td style="padding:7px 0; color:#64748b; border-bottom:1px solid #f1f5f9;">Timezone</td><td style="border-bottom:1px solid #f1f5f9;"><?= date_default_timezone_get() ?></td></tr>
            <tr><td style="padding:7px 0; color:#64748b; border-bottom:1px solid #f1f5f9;">Uploads Dir</td><td style="border-bottom:1px solid #f1f5f9;">
                <?php
                $dir = '/var/www/html/public/uploads/payment-proofs';
                echo is_writable($dir) ? '<span style="color:#10b981;">✅ Writable</span>' : '<span style="color:#ef4444;">❌ Not Writable</span>';
                ?>
            </td></tr>
            <tr><td style="padding:7px 0; color:#64748b; border-bottom:1px solid #f1f5f9;">Logs Dir</td><td style="border-bottom:1px solid #f1f5f9;">
                <?php
                $logDir = '/var/www/html/logs';
                echo is_writable($logDir) ? '<span style="color:#10b981;">✅ Writable</span>' : '<span style="color:#ef4444;">❌ Not Writable</span>';
                ?>
            </td></tr>
            <tr><td style="padding:7px 0; color:#64748b;">Vendor/PHPMailer</td><td>
                <?= file_exists('/var/www/html/vendor/autoload.php') ? '<span style="color:#10b981;">✅ Terinstall</span>' : '<span style="color:#ef4444;">❌ Tidak ada</span>' ?>
            </td></tr>
        </table>
    </div>
</div>

<!-- Quick Links -->
<div class="card">
    <div class="card-header"><h2>🔗 Quick Links</h2></div>
    <div class="card-body" style="display:flex; flex-direction:column; gap:8px;">
        <a href="http://localhost:3000/dashboard" target="_blank" class="btn btn-secondary">📱 WAHA Dashboard</a>
        <a href="http://localhost:8081" target="_blank" class="btn btn-secondary">🗄️ phpMyAdmin</a>
        <a href="/admin/backup.php" class="btn btn-secondary">💾 Backup & Export</a>
        <a href="/admin/admin-users.php" class="btn btn-secondary">🔐 Kelola Admin</a>
    </div>
</div>

</div>

<script>
// Load email config
fetch('/api/test-email.php')
    .then(r => r.json())
    .then(json => {
        const c = json;
        const configured = c.configured;
        document.getElementById('emailConfig').innerHTML = `
            <div style="display:grid; grid-template-columns:auto 1fr; gap:6px 12px; font-size:13px;">
                <span style="color:#64748b;">Status</span>
                <span>${configured ? '<span style="color:#10b981; font-weight:600;">✅ Terkonfigurasi</span>' : '<span style="color:#ef4444; font-weight:600;">❌ Belum diset</span>'}</span>
                <span style="color:#64748b;">Host</span><span><code>${c.host || '-'}</code></span>
                <span style="color:#64748b;">Port</span><span><code>${c.port || '-'}</code></span>
                <span style="color:#64748b;">Username</span><span><code>${c.username || '-'}</code></span>
                <span style="color:#64748b;">From</span><span><code>${c.from || '-'}</code></span>
            </div>`;
    });

// Load WAHA status
fetch('/api/waha-status.php')
    .then(r => r.json())
    .then(json => {
        const s = json.status || 'UNKNOWN';
        const colors = { WORKING: '#10b981', SCAN_QR_CODE: '#f59e0b', STOPPED: '#ef4444' };
        const icons  = { WORKING: '✅', SCAN_QR_CODE: '📷', STOPPED: '🔴' };
        document.getElementById('wahaStatus').innerHTML = `
            <div style="font-size:28px;">${icons[s] || '❓'}</div>
            <div style="font-weight:700; color:${colors[s] || '#64748b'}; margin-top:6px;">${s}</div>
            <div style="font-size:12px; color:#94a3b8; margin-top:4px;">${json.connected ? 'WhatsApp terhubung' : 'WhatsApp belum terhubung'}</div>`;
    })
    .catch(() => {
        document.getElementById('wahaStatus').innerHTML = '<div style="color:#ef4444;">❌ WAHA tidak dapat dijangkau</div>';
    });

async function testConnection() {
    const resEl = document.getElementById('emailTestResult');
    resEl.innerHTML = '<div class="alert alert-info">🔌 Testing koneksi SMTP...</div>';

    const data = new FormData();
    data.append('action', 'test_connection');
    const res  = await fetch('/api/test-email.php', { method: 'POST', body: data });
    const json = await res.json();

    if (json.success) {
        resEl.innerHTML = `<div class="alert alert-success">${json.message}</div>`;
    } else {
        let debugInfo = '';
        if (json.debug && json.debug.length > 0) {
            debugInfo = `<pre style="font-size:11px; background:#fee2e2; padding:10px; border-radius:6px; margin-top:8px; overflow-x:auto; white-space:pre-wrap;">${json.debug.join('\n')}</pre>`;
        }
        resEl.innerHTML = `<div class="alert alert-danger">${json.message}${debugInfo}</div>`;
    }
}

async function sendTestEmail() {
    const to    = document.getElementById('testEmailTo').value.trim();
    const resEl = document.getElementById('emailTestResult');

    if (!to) { resEl.innerHTML = '<div class="alert alert-danger">Masukkan email tujuan</div>'; return; }

    resEl.innerHTML = '<div class="alert alert-info">📤 Mengirim email test...</div>';

    const data = new FormData();
    data.append('action', 'send_test');
    data.append('to_email', to);
    const res  = await fetch('/api/test-email.php', { method: 'POST', body: data });
    const json = await res.json();

    resEl.innerHTML = `<div class="alert alert-${json.success ? 'success' : 'danger'}">${json.message}</div>`;

    if (!json.success) {
        resEl.innerHTML += `<div class="alert alert-warning" style="font-size:12px; font-family:monospace;">
            Lihat detail error di terminal:<br>
            <code>docker-compose logs billing_web | grep BNB-EMAIL</code>
        </div>`;
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
