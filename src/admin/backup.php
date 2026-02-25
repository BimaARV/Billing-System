<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pageTitle = 'Backup & Export';
$backup    = new Backup();
$backups   = $backup->listBackups();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>💾 Backup & Export Data</h1>
    <p>Buat backup database dan export laporan ke CSV</p>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:24px;">

    <!-- Backup Database -->
    <div class="card">
        <div class="card-header">
            <h2>🗄️ Backup Database</h2>
        </div>
        <div class="card-body">
            <p style="color:#64748b; font-size:14px; margin-bottom:16px;">
                Buat file SQL dump dari seluruh database. File dapat digunakan untuk restore data.
            </p>
            <button class="btn btn-primary" onclick="createBackup()" id="btnBackup">
                💾 Buat Backup Sekarang
            </button>
            <div id="backupResult" style="margin-top:12px;"></div>
        </div>
    </div>

    <!-- Export CSV -->
    <div class="card">
        <div class="card-header">
            <h2>📊 Export Invoice ke CSV</h2>
        </div>
        <div class="card-body">
            <form id="formExport">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:12px;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Dari Tanggal</label>
                        <input type="date" name="date_from" class="form-control"
                               value="<?= date('Y-m-01') ?>">
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label">Sampai Tanggal</label>
                        <input type="date" name="date_to" class="form-control"
                               value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group" style="margin-bottom:0; grid-column:1/-1;">
                        <label class="form-label">Filter Status</label>
                        <select name="status" class="form-control">
                            <option value="">Semua Status</option>
                            <option value="paid">Lunas</option>
                            <option value="unpaid">Belum Bayar</option>
                        </select>
                    </div>
                </div>
                <button type="button" class="btn btn-success" onclick="exportCsv()">
                    📥 Export CSV
                </button>
                <div id="exportResult" style="margin-top:12px;"></div>
            </form>
        </div>
    </div>
</div>

<!-- Daftar Backup -->
<div class="card">
    <div class="card-header">
        <h2>📁 File Backup Tersimpan</h2>
        <button class="btn btn-sm btn-secondary" onclick="location.reload()">🔄 Refresh</button>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Nama File</th>
                    <th>Tipe</th>
                    <th>Ukuran</th>
                    <th>Dibuat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="backupList">
                <?php if (empty($backups)): ?>
                <tr>
                    <td colspan="5" style="text-align:center; color:#94a3b8; padding:32px;">
                        <div style="font-size:36px; margin-bottom:8px;">📭</div>
                        Belum ada file backup
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($backups as $b): ?>
                <tr>
                    <td>
                        <div style="font-weight:500; font-size:13px;"><?= clean($b['filename']) ?></div>
                    </td>
                    <td>
                        <span class="badge <?= $b['type'] === 'Database' ? 'badge-info' : 'badge-paid' ?>">
                            <?= $b['type'] === 'Database' ? '🗄️ SQL' : '📊 CSV' ?>
                        </span>
                    </td>
                    <td><?= clean($b['size_fmt']) ?></td>
                    <td style="font-size:12px; color:#94a3b8;"><?= clean($b['created']) ?></td>
                    <td style="white-space:nowrap;">
                        <a href="<?= clean($b['url']) ?>" download class="btn btn-sm btn-success">📥 Download</a>
                        <button class="btn btn-sm btn-danger" onclick="deleteBackup('<?= clean($b['filename']) ?>')">🗑️</button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
async function createBackup() {
    const btn = document.getElementById('btnBackup');
    const res_el = document.getElementById('backupResult');

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Membuat backup...';
    res_el.innerHTML = '';

    const res  = await fetch('/api/backup.php', {
        method: 'POST',
        body: new URLSearchParams({ action: 'database' })
    });
    const json = await res.json();

    btn.disabled = false;
    btn.innerHTML = '💾 Buat Backup Sekarang';

    if (json.success) {
        res_el.innerHTML = `<div class="alert alert-success">✅ Backup berhasil! <strong>${json.filename}</strong> (${json.size_fmt}) — <a href="${json.url}" download>Download</a></div>`;
        setTimeout(() => location.reload(), 2000);
    } else {
        res_el.innerHTML = `<div class="alert alert-danger">❌ ${json.message}</div>`;
    }
}

async function exportCsv() {
    const form = document.getElementById('formExport');
    const data = new FormData(form);
    data.append('action', 'export_csv');
    const res_el = document.getElementById('exportResult');
    res_el.innerHTML = '<em style="color:#94a3b8;">Memproses...</em>';

    const res  = await fetch('/api/backup.php', { method: 'POST', body: data });
    const json = await res.json();

    if (json.success) {
        res_el.innerHTML = `<div class="alert alert-success">✅ Export selesai! <strong>${json.count}</strong> invoice — <a href="${json.url}" download>📥 Download ${json.filename}</a></div>`;
        setTimeout(() => location.reload(), 2000);
    } else {
        res_el.innerHTML = `<div class="alert alert-danger">❌ ${json.message}</div>`;
    }
}

async function deleteBackup(filename) {
    if (!confirm(`Hapus file "${filename}"?`)) return;
    const data = new FormData();
    data.append('action', 'delete');
    data.append('filename', filename);

    const res  = await fetch('/api/backup.php', { method: 'POST', body: data });
    const json = await res.json();

    if (json.success) location.reload();
    else alert('Gagal: ' + json.message);
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
