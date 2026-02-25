<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pageTitle = 'Template Notifikasi';
$templateModel = new NotificationTemplate();
$templates = $templateModel->getAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>📝 Template Notifikasi</h1>
    <p>Kelola template pesan untuk broadcast dan notifikasi pembayaran</p>
</div>

<div style="margin-bottom:20px;">
    <button class="btn btn-success" onclick="openModal('modalAddTemplate')">➕ Buat Template</button>
</div>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Tipe</th>
                    <th>Deskripsi</th>
                    <th>Default</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($templates)): ?>
                <tr><td colspan="5" style="text-align:center; color:#94a3b8; padding:32px;">Belum ada template</td></tr>
                <?php else: ?>
                <?php foreach ($templates as $t): ?>
                <tr>
                    <td><strong><?= clean($t['name']) ?></strong></td>
                    <td><span class="badge badge-info"><?= ucfirst($t['type']) ?></span></td>
                    <td><?= clean($t['description'] ?? '-') ?></td>
                    <td><?= $t['is_default'] ? '⭐ Ya' : '-' ?></td>
                    <td style="white-space:nowrap;">
                        <button class="btn btn-sm btn-info" onclick='editTemplate(<?= htmlspecialchars(json_encode($t)) ?>)'>✏️ Edit</button>
                        <?php if (!$t['is_default']): ?>
                        <button class="btn btn-sm btn-danger" onclick="deleteTemplate(<?= $t['id'] ?>, '<?= clean($t['name']) ?>')">🗑️</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Add Template -->
<div class="modal-overlay" id="modalAddTemplate">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3>➕ Buat Template</h3>
            <button class="modal-close" onclick="closeModal('modalAddTemplate')">✕</button>
        </div>
        <div class="modal-body">
            <form id="formAddTemplate">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Nama Template *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tipe *</label>
                        <select name="type" class="form-control">
                            <option value="payment">Payment</option>
                            <option value="broadcast">Broadcast</option>
                            <option value="general">General</option>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Deskripsi</label>
                        <input type="text" name="description" class="form-control">
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Subjek Email</label>
                        <input type="text" name="subject" class="form-control">
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Pesan *</label>
                        <textarea name="message" class="form-control" rows="8" required></textarea>
                        <small style="color:#94a3b8;">Variabel: {name}, {invoice_number}, {amount}, {due_date}, {company_name}, {recipient_name}, {payment_date}, {payment_method}, {reference_number}</small>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('modalAddTemplate')">Batal</button>
            <button class="btn btn-success" onclick="submitAddTemplate()">💾 Simpan</button>
        </div>
    </div>
</div>

<!-- Modal Edit Template -->
<div class="modal-overlay" id="modalEditTemplate">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3>✏️ Edit Template</h3>
            <button class="modal-close" onclick="closeModal('modalEditTemplate')">✕</button>
        </div>
        <div class="modal-body">
            <form id="formEditTemplate">
                <input type="hidden" name="id" id="et_id">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Nama Template *</label>
                        <input type="text" name="name" id="et_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tipe</label>
                        <select name="type" id="et_type" class="form-control">
                            <option value="payment">Payment</option>
                            <option value="broadcast">Broadcast</option>
                            <option value="general">General</option>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Deskripsi</label>
                        <input type="text" name="description" id="et_description" class="form-control">
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Subjek Email</label>
                        <input type="text" name="subject" id="et_subject" class="form-control">
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Pesan *</label>
                        <textarea name="message" id="et_message" class="form-control" rows="8" required></textarea>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('modalEditTemplate')">Batal</button>
            <button class="btn btn-primary" onclick="submitEditTemplate()">💾 Update</button>
        </div>
    </div>
</div>

<script>
function editTemplate(t) {
    document.getElementById('et_id').value          = t.id;
    document.getElementById('et_name').value        = t.name;
    document.getElementById('et_type').value        = t.type;
    document.getElementById('et_description').value = t.description || '';
    document.getElementById('et_subject').value     = t.subject || '';
    document.getElementById('et_message').value     = t.message;
    openModal('modalEditTemplate');
}

async function submitAddTemplate() {
    const data = new FormData(document.getElementById('formAddTemplate'));
    data.append('action', 'create');
    const res  = await fetch('/api/templates.php', { method: 'POST', body: data });
    const json = await res.json();
    if (json.success) location.reload(); else alert('Error: ' + json.message);
}

async function submitEditTemplate() {
    const data = new FormData(document.getElementById('formEditTemplate'));
    data.append('action', 'update');
    const res  = await fetch('/api/templates.php', { method: 'POST', body: data });
    const json = await res.json();
    if (json.success) location.reload(); else alert('Error: ' + json.message);
}

function deleteTemplate(id, name) {
    if (!confirm(`Hapus template "${name}"?`)) return;
    const data = new FormData();
    data.append('action', 'delete');
    data.append('id', id);
    fetch('/api/templates.php', { method: 'POST', body: data })
        .then(r => r.json())
        .then(j => { if (j.success) location.reload(); else alert('Gagal: ' + j.message); });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
