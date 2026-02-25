<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pageTitle = 'Pengumuman / Broadcast';
$announcementModel = new Announcement();
$userModel = new User();
$templateModel = new NotificationTemplate();

$announcements = $announcementModel->getAll();
$allUsers      = $userModel->getAll('', 1, 1000);
$templates     = $templateModel->getAll('broadcast');

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>📢 Pengumuman / Broadcast</h1>
    <p>Kirim pengumuman massal ke pelanggan via Email dan WhatsApp</p>
</div>

<div style="display:flex; gap:16px; margin-bottom:24px; flex-wrap:wrap;">
    <button class="btn btn-primary" onclick="openModal('modalCreateAnnouncement')">➕ Buat Pengumuman</button>
    <a href="/admin/notification-templates.php" class="btn btn-secondary">📝 Kelola Template</a>
</div>

<!-- Announcements List -->
<div class="card">
    <div class="card-header">
        <h2>📋 Riwayat Pengumuman</h2>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Tipe</th>
                    <th>Target</th>
                    <th>Via</th>
                    <th>Status</th>
                    <th>Terkirim</th>
                    <th>Gagal</th>
                    <th>Waktu</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($announcements)): ?>
                <tr><td colspan="9" style="text-align:center; color:#94a3b8; padding:32px;">Belum ada pengumuman</td></tr>
                <?php else: ?>
                <?php foreach ($announcements as $ann): ?>
                <tr>
                    <td><strong><?= clean($ann['title']) ?></strong></td>
                    <td><span class="badge badge-<?= $ann['type'] ?>"><?= ucfirst($ann['type']) ?></span></td>
                    <td>
                        <?= match($ann['target']) {
                            'all'      => '🌐 Semua',
                            'unpaid'   => '⏳ Belum Bayar',
                            'overdue'  => '🔴 Terlambat',
                            'specific' => '👤 Spesifik',
                            default    => $ann['target']
                        } ?>
                    </td>
                    <td>
                        <?php if ($ann['send_via'] === 'both'): ?>📧+📱
                        <?php elseif ($ann['send_via'] === 'email'): ?>📧
                        <?php else: ?>📱<?php endif; ?>
                    </td>
                    <td>
                        <span class="badge badge-<?= $ann['status'] === 'sent' ? 'paid' : ($ann['status'] === 'scheduled' ? 'pending' : 'unpaid') ?>">
                            <?= match($ann['status']) { 'sent' => '✅ Terkirim', 'scheduled' => '⏰ Terjadwal', default => '📝 Draft' } ?>
                        </span>
                    </td>
                    <td style="color:#10b981; font-weight:600;"><?= $ann['success_count'] ?? 0 ?></td>
                    <td style="color:#ef4444; font-weight:600;"><?= $ann['failed_count'] ?? 0 ?></td>
                    <td style="font-size:12px; color:#94a3b8;">
                        <?= $ann['sent_at'] ? formatDate($ann['sent_at']) : formatDate($ann['created_at']) ?>
                    </td>
                    <td>
                        <?php if ($ann['status'] !== 'sent'): ?>
                        <button class="btn btn-sm btn-success" onclick="sendNow(<?= $ann['id'] ?>, '<?= clean($ann['title']) ?>')">🚀 Kirim</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Buat Pengumuman -->
<div class="modal-overlay" id="modalCreateAnnouncement">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3>📢 Buat Pengumuman Baru</h3>
            <button class="modal-close" onclick="closeModal('modalCreateAnnouncement')">✕</button>
        </div>
        <div class="modal-body">
            <form id="formCreateAnnouncement">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Judul Pengumuman *</label>
                        <input type="text" name="title" class="form-control" placeholder="Contoh: Pengingat Pembayaran Bulanan" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tipe</label>
                        <select name="type" class="form-control">
                            <option value="info">ℹ️ Info</option>
                            <option value="warning">⚠️ Peringatan</option>
                            <option value="urgent">🚨 Urgent</option>
                            <option value="promo">🎉 Promo</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kirim Via</label>
                        <select name="send_via" class="form-control">
                            <option value="both">📧+📱 Email & WhatsApp</option>
                            <option value="email">📧 Email Saja</option>
                            <option value="whatsapp">📱 WhatsApp Saja</option>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Target Penerima</label>
                        <select name="target" class="form-control" onchange="toggleSpecificUsers(this.value)">
                            <option value="all">🌐 Semua Pelanggan</option>
                            <option value="unpaid">⏳ Pelanggan Belum Bayar</option>
                            <option value="overdue">🔴 Pelanggan Terlambat Bayar</option>
                            <option value="specific">👤 Pilih Pelanggan Tertentu</option>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column:1/-1; display:none;" id="specificUsersDiv">
                        <label class="form-label">Pilih Pelanggan</label>
                        <div style="max-height:150px; overflow-y:auto; border:1px solid #d1d5db; border-radius:8px; padding:8px;">
                            <?php foreach ($allUsers as $u): ?>
                            <label style="display:flex; align-items:center; gap:8px; padding:4px 0; cursor:pointer;">
                                <input type="checkbox" name="target_users[]" value="<?= $u['id'] ?>">
                                <?= clean($u['name']) ?> (<?= clean($u['email']) ?>)
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <label class="form-label" style="margin-bottom:0;">Pesan *</label>
                            <select onchange="loadTemplate(this.value)" class="form-control" style="width:auto; font-size:12px;">
                                <option value="">📝 Gunakan Template...</option>
                                <?php foreach ($templates as $t): ?>
                                <option value="<?= $t['id'] ?>"><?= clean($t['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <textarea name="message" id="announcementMessage" class="form-control" rows="6" required
                            placeholder="Tulis pesan pengumuman...

Variabel yang tersedia:
{name} - Nama pelanggan
{invoice_number} - No. invoice
{amount} - Jumlah tagihan
{due_date} - Jatuh tempo
{description} - Keterangan invoice
{link} - Link konfirmasi pelanggan
{company_name} - Nama aplikasi
{email} - Email pelanggan
{phone} - Telepon"></textarea>
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Jadwalkan? (kosongkan untuk kirim sekarang)</label>
                        <input type="datetime-local" name="scheduled_at" class="form-control">
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('modalCreateAnnouncement')">Batal</button>
            <button class="btn btn-primary" onclick="saveDraft()">💾 Simpan Draft</button>
            <button class="btn btn-success" onclick="sendAnnouncement()">🚀 Kirim Sekarang</button>
        </div>
    </div>
</div>

<script>
function toggleSpecificUsers(val) {
    document.getElementById('specificUsersDiv').style.display = val === 'specific' ? '' : 'none';
}

async function loadTemplate(id) {
    if (!id) return;
    const res = await fetch('/api/get-templates.php?id=' + id);
    const json = await res.json();
    if (json.success && json.template) {
        document.getElementById('announcementMessage').value = json.template.message;
    }
}

async function saveDraft() {
    await submitAnnouncement('draft');
}

async function sendAnnouncement() {
    await submitAnnouncement('send');
}

async function submitAnnouncement(action) {
    const form = document.getElementById('formCreateAnnouncement');
    const data = new FormData(form);
    data.append('action', action);

    const specificChecks = form.querySelectorAll('input[name="target_users[]"]:checked');
    const userIds = Array.from(specificChecks).map(c => c.value).join(',');
    data.set('target_user_ids', userIds);

    const scheduled = form.querySelector('[name="scheduled_at"]').value;
    if (scheduled) data.set('status', 'scheduled');

    const res = await fetch('/api/send-announcement.php', { method: 'POST', body: data });
    const json = await res.json();

    if (json.success) {
        closeModal('modalCreateAnnouncement');
        const msg = action === 'draft' ? 'Draft tersimpan!' : (json.message || 'Pengumuman berhasil dikirim!');
        alert('✅ ' + msg);
        location.reload();
    } else {
        alert('❌ Error: ' + (json.message || 'Gagal'));
    }
}

async function sendNow(id, title) {
    if (!confirm(`Kirim pengumuman "${title}" sekarang?`)) return;

    const data = new FormData();
    data.append('action', 'send_now');
    data.append('announcement_id', id);

    const res = await fetch('/api/send-announcement.php', { method: 'POST', body: data });
    const json = await res.json();

    if (json.success) {
        alert('✅ ' + (json.message || 'Pengumuman berhasil dikirim!'));
        location.reload();
    } else {
        alert('❌ Error: ' + (json.message || 'Gagal mengirim'));
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
