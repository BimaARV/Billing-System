<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pageTitle = 'Manajemen Users';
$userModel = new User();

$search = sanitize($_GET['search'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 20;

$users = $userModel->getAll($search, $page, $limit);
$total = $userModel->count($search);
$pagination = paginate($total, $page, $limit);

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>👥 Manajemen Pelanggan</h1>
    <p>Kelola data pelanggan sistem billing</p>
</div>

<div class="card">
    <div class="card-header">
        <form class="search-bar" method="GET" style="flex:1; margin-bottom:0;">
            <input type="text" name="search" class="form-control" placeholder="🔍 Cari nama, email, atau telepon..."
                   value="<?= clean($search) ?>">
            <button type="submit" class="btn btn-primary">Cari</button>
            <?php if ($search): ?>
            <a href="/admin/users.php" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
        <button class="btn btn-success" onclick="openModal('modalAddUser')">➕ Tambah Pelanggan</button>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Telepon</th>
                    <th>Alamat</th>
                    <th>Terdaftar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                <tr><td colspan="7" style="text-align:center; color:#94a3b8; padding:32px;">
                    <?= $search ? 'Tidak ada hasil untuk "' . clean($search) . '"' : 'Belum ada pelanggan' ?>
                </td></tr>
                <?php else: ?>
                <?php foreach ($users as $i => $u): ?>
                <tr>
                    <td><?= ($page - 1) * $limit + $i + 1 ?></td>
                    <td><strong><?= clean($u['name']) ?></strong></td>
                    <td><?= clean($u['email']) ?></td>
                    <td><?= clean($u['phone']) ?></td>
                    <td style="max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                        <?= clean($u['address'] ?? '-') ?>
                    </td>
                    <td style="font-size:12px; color:#94a3b8;"><?= formatDate($u['created_at']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-info" onclick="editUser(<?= htmlspecialchars(json_encode($u)) ?>)">✏️ Edit</button>
                        <button class="btn btn-sm btn-danger" onclick="deleteUser(<?= $u['id'] ?>, '<?= clean($u['name']) ?>')">🗑️</button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pagination['total_pages'] > 1): ?>
    <div style="padding:16px 24px;">
        <div class="pagination">
            <?php if ($pagination['has_prev']): ?>
            <a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>" class="page-btn">← Prev</a>
            <?php endif; ?>
            <?php for ($i = max(1, $page-2); $i <= min($pagination['total_pages'], $page+2); $i++): ?>
            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>" class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
            <?php if ($pagination['has_next']): ?>
            <a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>" class="page-btn">Next →</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah User -->
<div class="modal-overlay" id="modalAddUser">
    <div class="modal">
        <div class="modal-header">
            <h3>➕ Tambah Pelanggan</h3>
            <button class="modal-close" onclick="closeModal('modalAddUser')">✕</button>
        </div>
        <div class="modal-body">
            <form id="formAddUser">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Nama Lengkap *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">No. Telepon/WhatsApp *</label>
                        <input type="text" name="phone" class="form-control" placeholder="08xxxxxxxxxx" required>
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Alamat</label>
                        <textarea name="address" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('modalAddUser')">Batal</button>
            <button class="btn btn-success" onclick="submitAddUser()">💾 Simpan</button>
        </div>
    </div>
</div>

<!-- Modal Edit User -->
<div class="modal-overlay" id="modalEditUser">
    <div class="modal">
        <div class="modal-header">
            <h3>✏️ Edit Pelanggan</h3>
            <button class="modal-close" onclick="closeModal('modalEditUser')">✕</button>
        </div>
        <div class="modal-body">
            <form id="formEditUser">
                <input type="hidden" name="id" id="edit_id">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Nama Lengkap *</label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">No. Telepon/WhatsApp *</label>
                        <input type="text" name="phone" id="edit_phone" class="form-control" required>
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Alamat</label>
                        <textarea name="address" id="edit_address" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('modalEditUser')">Batal</button>
            <button class="btn btn-primary" onclick="submitEditUser()">💾 Update</button>
        </div>
    </div>
</div>

<script>
function editUser(user) {
    document.getElementById('edit_id').value = user.id;
    document.getElementById('edit_name').value = user.name;
    document.getElementById('edit_email').value = user.email;
    document.getElementById('edit_phone').value = user.phone;
    document.getElementById('edit_address').value = user.address || '';
    openModal('modalEditUser');
}

async function submitAddUser() {
    const form = document.getElementById('formAddUser');
    const data = new FormData(form);
    data.append('action', 'create');

    const res = await fetch('/api/users.php', { method: 'POST', body: data });
    const json = await res.json();

    if (json.success) {
        location.reload();
    } else {
        alert('Error: ' + (json.message || 'Gagal menyimpan'));
    }
}

async function submitEditUser() {
    const form = document.getElementById('formEditUser');
    const data = new FormData(form);
    data.append('action', 'update');

    const res = await fetch('/api/users.php', { method: 'POST', body: data });
    const json = await res.json();

    if (json.success) {
        location.reload();
    } else {
        alert('Error: ' + (json.message || 'Gagal update'));
    }
}

function deleteUser(id, name) {
    if (!confirm(`Hapus pelanggan "${name}"?\n\nSemua invoice terkait akan ikut terhapus!`)) return;

    const data = new FormData();
    data.append('action', 'delete');
    data.append('id', id);

    fetch('/api/users.php', { method: 'POST', body: data })
        .then(r => r.json())
        .then(json => {
            if (json.success) location.reload();
            else alert('Gagal menghapus: ' + json.message);
        });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
