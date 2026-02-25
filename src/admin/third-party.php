<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pageTitle = 'Third Party Contacts';
$thirdPartyModel = new ThirdParty();
$templateModel   = new NotificationTemplate();
$paymentNotif    = new PaymentNotification();

$contacts  = $thirdPartyModel->getAll();
$templates = $templateModel->getAll('payment');
$history   = $paymentNotif->getHistory(1, 10);

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>🤝 Third Party Contacts</h1>
    <p>Kelola kontak pihak ketiga dan kirim notifikasi pembayaran</p>
</div>

<div style="display:flex; gap:12px; margin-bottom:24px; flex-wrap:wrap;">
    <button class="btn btn-success" onclick="openModal('modalAddContact')">➕ Tambah Kontak</button>
    <button class="btn btn-primary" onclick="openModal('modalSendPaymentNotif')">💸 Kirim Notif Pembayaran</button>
</div>

<!-- Contacts List -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-header">
        <h2>📋 Daftar Kontak (<?= count($contacts) ?>)</h2>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Perusahaan</th>
                    <th>Email</th>
                    <th>WhatsApp</th>
                    <th>Tipe</th>
                    <th>Catatan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($contacts)): ?>
                <tr><td colspan="7" style="text-align:center; color:#94a3b8; padding:32px;">Belum ada kontak</td></tr>
                <?php else: ?>
                <?php foreach ($contacts as $c): ?>
                <tr>
                    <td><strong><?= clean($c['name']) ?></strong></td>
                    <td><?= clean($c['company'] ?? '-') ?></td>
                    <td><?= clean($c['email'] ?? '-') ?></td>
                    <td><?= clean($c['phone'] ?? '-') ?></td>
                    <td><span class="badge badge-info"><?= ucfirst($c['type']) ?></span></td>
                    <td style="max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                        <?= clean($c['notes'] ?? '-') ?>
                    </td>
                    <td style="white-space:nowrap;">
                        <button class="btn btn-sm btn-primary" onclick='openSendNotif(<?= htmlspecialchars(json_encode($c)) ?>)'>💸 Kirim</button>
                        <button class="btn btn-sm btn-info" onclick='editContact(<?= htmlspecialchars(json_encode($c)) ?>)'>✏️</button>
                        <button class="btn btn-sm btn-danger" onclick="deleteContact(<?= $c['id'] ?>, '<?= clean($c['name']) ?>')">🗑️</button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Payment History -->
<div class="card">
    <div class="card-header">
        <h2>📜 Riwayat Notifikasi Pembayaran Terbaru</h2>
        <a href="/admin/payment-notif-history.php" class="btn btn-sm btn-secondary">Lihat Semua</a>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Kontak</th>
                    <th>Invoice</th>
                    <th>Jumlah</th>
                    <th>Via</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($history)): ?>
                <tr><td colspan="6" style="text-align:center; color:#94a3b8; padding:24px;">Belum ada riwayat</td></tr>
                <?php else: ?>
                <?php foreach ($history as $h): ?>
                <tr>
                    <td>
                        <div style="font-weight:500;"><?= clean($h['contact_name']) ?></div>
                        <?php if ($h['company']): ?><div style="font-size:12px; color:#94a3b8;"><?= clean($h['company']) ?></div><?php endif; ?>
                    </td>
                    <td><?= clean($h['invoice_number'] ?? '-') ?></td>
                    <td><?= formatRupiah($h['amount']) ?></td>
                    <td><?= $h['send_via'] === 'email' ? '📧 Email' : '📱 WhatsApp' ?></td>
                    <td>
                        <span class="badge badge-<?= $h['status'] === 'sent' ? 'paid' : 'rejected' ?>">
                            <?= $h['status'] === 'sent' ? '✅ Terkirim' : '❌ Gagal' ?>
                        </span>
                    </td>
                    <td style="font-size:12px; color:#94a3b8;"><?= formatDate($h['created_at']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Kontak -->
<div class="modal-overlay" id="modalAddContact">
    <div class="modal">
        <div class="modal-header">
            <h3>➕ Tambah Kontak</h3>
            <button class="modal-close" onclick="closeModal('modalAddContact')">✕</button>
        </div>
        <div class="modal-body">
            <form id="formAddContact">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Nama *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Perusahaan</label>
                        <input type="text" name="company" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">No. WhatsApp</label>
                        <input type="text" name="phone" class="form-control" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tipe</label>
                        <select name="type" class="form-control">
                            <option value="supplier">Supplier</option>
                            <option value="vendor">Vendor</option>
                            <option value="partner">Partner</option>
                            <option value="other">Lainnya</option>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('modalAddContact')">Batal</button>
            <button class="btn btn-success" onclick="submitAddContact()">💾 Simpan</button>
        </div>
    </div>
</div>

<!-- Modal Edit Kontak -->
<div class="modal-overlay" id="modalEditContact">
    <div class="modal">
        <div class="modal-header">
            <h3>✏️ Edit Kontak</h3>
            <button class="modal-close" onclick="closeModal('modalEditContact')">✕</button>
        </div>
        <div class="modal-body">
            <form id="formEditContact">
                <input type="hidden" name="id" id="ec_id">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Nama *</label>
                        <input type="text" name="name" id="ec_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Perusahaan</label>
                        <input type="text" name="company" id="ec_company" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="ec_email" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">No. WhatsApp</label>
                        <input type="text" name="phone" id="ec_phone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tipe</label>
                        <select name="type" id="ec_type" class="form-control">
                            <option value="supplier">Supplier</option>
                            <option value="vendor">Vendor</option>
                            <option value="partner">Partner</option>
                            <option value="other">Lainnya</option>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Catatan</label>
                        <textarea name="notes" id="ec_notes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('modalEditContact')">Batal</button>
            <button class="btn btn-primary" onclick="submitEditContact()">💾 Update</button>
        </div>
    </div>
</div>

<!-- Modal Kirim Notifikasi Pembayaran -->
<div class="modal-overlay" id="modalSendPaymentNotif">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3>💸 Kirim Notifikasi Pembayaran</h3>
            <button class="modal-close" onclick="closeModal('modalSendPaymentNotif')">✕</button>
        </div>
        <div class="modal-body">
            <form id="formSendPaymentNotif">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Pilih Penerima *</label>
                        <select name="third_party_id" id="notif_recipient" class="form-control" required onchange="updateRecipientInfo(this)">
                            <option value="">-- Pilih Kontak --</option>
                            <?php foreach ($contacts as $c): ?>
                            <option value="<?= $c['id'] ?>"
                                data-email="<?= clean($c['email'] ?? '') ?>"
                                data-phone="<?= clean($c['phone'] ?? '') ?>">
                                <?= clean($c['name']) ?><?= $c['company'] ? ' (' . clean($c['company']) . ')' : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="recipientInfo" style="font-size:12px; color:#64748b; margin-top:4px;"></div>
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Kirim Via *</label>
                        <div style="display:flex; gap:16px;">
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                <input type="radio" name="send_via" value="email" required> 📧 Email Saja
                            </label>
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                <input type="radio" name="send_via" value="whatsapp"> 📱 WhatsApp Saja
                            </label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">No. Invoice/Referensi</label>
                        <input type="text" name="invoice_number" class="form-control" placeholder="INV-xxx atau REF-xxx">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jumlah Pembayaran (Rp) *</label>
                        <input type="number" name="amount" class="form-control" min="0" step="1000" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tanggal Bayar *</label>
                        <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Metode Pembayaran</label>
                        <select name="payment_method" class="form-control">
                            <option value="">-- Pilih --</option>
                            <option>Transfer Bank</option>
                            <option>Tunai</option>
                            <option>QRIS</option>
                            <option>GoPay</option>
                            <option>OVO</option>
                            <option>Dana</option>
                            <option>Cek/Giro</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">No. Referensi Transaksi</label>
                        <input type="text" name="reference_number" class="form-control" placeholder="Nomor transfer/bukti">
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <label class="form-label" style="margin-bottom:0;">Pesan (opsional - kosong = gunakan template default)</label>
                            <select onchange="loadPaymentTemplate(this.value)" class="form-control" style="width:auto; font-size:12px;">
                                <option value="">📝 Pilih Template...</option>
                                <?php foreach ($templates as $t): ?>
                                <option value="<?= $t['id'] ?>"><?= clean($t['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <textarea name="custom_message" id="paymentMessage" class="form-control" rows="5"
                            placeholder="Kosongkan untuk menggunakan template default.

Atau tulis pesan kustom bebas sesuai kebutuhan...

Variabel: {recipient_name}, {invoice_number}, {amount}, {payment_date}, {payment_method}, {reference_number}"></textarea>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('modalSendPaymentNotif')">Batal</button>
            <button class="btn btn-primary" onclick="sendPaymentNotification()">🚀 Kirim Notifikasi</button>
        </div>
    </div>
</div>

<script>
function editContact(c) {
    document.getElementById('ec_id').value      = c.id;
    document.getElementById('ec_name').value    = c.name;
    document.getElementById('ec_company').value = c.company || '';
    document.getElementById('ec_email').value   = c.email || '';
    document.getElementById('ec_phone').value   = c.phone || '';
    document.getElementById('ec_type').value    = c.type || 'other';
    document.getElementById('ec_notes').value   = c.notes || '';
    openModal('modalEditContact');
}

function openSendNotif(contact) {
    const sel = document.getElementById('notif_recipient');
    sel.value = contact.id;
    updateRecipientInfo(sel);
    openModal('modalSendPaymentNotif');
}

function updateRecipientInfo(select) {
    const opt = select.options[select.selectedIndex];
    const info = document.getElementById('recipientInfo');
    if (!opt.value) { info.textContent = ''; return; }
    const email = opt.dataset.email;
    const phone = opt.dataset.phone;
    info.innerHTML = `📧 ${email || 'Tidak ada email'} &nbsp;|&nbsp; 📱 ${phone || 'Tidak ada WhatsApp'}`;
}

async function loadPaymentTemplate(id) {
    if (!id) return;
    const res = await fetch('/api/get-templates.php?id=' + id);
    const json = await res.json();
    if (json.success && json.template) {
        document.getElementById('paymentMessage').value = json.template.message;
    }
}

async function submitAddContact() {
    const form = document.getElementById('formAddContact');
    const data = new FormData(form);
    data.append('action', 'create');

    const res = await fetch('/api/save-third-party.php', { method: 'POST', body: data });
    const json = await res.json();
    if (json.success) location.reload();
    else alert('Error: ' + json.message);
}

async function submitEditContact() {
    const form = document.getElementById('formEditContact');
    const data = new FormData(form);
    data.append('action', 'update');

    const res = await fetch('/api/save-third-party.php', { method: 'POST', body: data });
    const json = await res.json();
    if (json.success) location.reload();
    else alert('Error: ' + json.message);
}

function deleteContact(id, name) {
    if (!confirm(`Hapus kontak "${name}"?`)) return;
    const data = new FormData();
    data.append('action', 'delete');
    data.append('id', id);
    fetch('/api/save-third-party.php', { method: 'POST', body: data })
        .then(r => r.json())
        .then(j => { if (j.success) location.reload(); else alert('Gagal: ' + j.message); });
}

async function sendPaymentNotification() {
    const form = document.getElementById('formSendPaymentNotif');
    const data = new FormData(form);

    const btn = event.target;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Mengirim...';

    const res = await fetch('/api/send-payment-notification.php', { method: 'POST', body: data });
    const json = await res.json();

    btn.disabled = false;
    btn.innerHTML = '🚀 Kirim Notifikasi';

    if (json.success) {
        closeModal('modalSendPaymentNotif');
        alert('✅ ' + json.message);
        location.reload();
    } else {
        alert('❌ Error: ' + (json.message || 'Gagal mengirim'));
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
