<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pageTitle = 'Kelola Admin';
$db        = Database::getInstance()->getConnection();
$me        = currentAdmin();

// Ambil semua admin
$admins = $db->query("SELECT id, username, last_login, created_at FROM admin_users ORDER BY id ASC")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>🔐 Kelola Admin</h1>
    <p>Kelola akun admin dan reset password</p>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">

    <!-- Daftar Admin -->
    <div class="card">
        <div class="card-header">
            <h2>👤 Daftar Admin (<?= count($admins) ?>)</h2>
            <button class="btn btn-primary btn-sm" onclick="openModal('modalAddAdmin')">➕ Tambah Admin</button>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Login Terakhir</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admins as $admin): ?>
                    <tr>
                        <td>
                            <div style="font-weight:600;">
                                <?= clean($admin['username']) ?>
                                <?php if ($admin['id'] == $me['id']): ?>
                                <span class="badge badge-info" style="margin-left:4px;">Anda</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td style="font-size:12px; color:#64748b;">
                            <?= $admin['last_login'] ? formatDate($admin['last_login']) : 'Belum pernah' ?>
                        </td>
                        <td style="font-size:12px; color:#94a3b8;"><?= formatDate($admin['created_at']) ?></td>
                        <td style="white-space:nowrap;">
                            <button class="btn btn-warning btn-sm"
                                onclick="openResetModal(<?= $admin['id'] ?>, '<?= clean($admin['username']) ?>')">
                                🔑 Reset Password
                            </button>
                            <?php if ($admin['id'] != $me['id']): ?>
                            <button class="btn btn-danger btn-sm"
                                onclick="deleteAdmin(<?= $admin['id'] ?>, '<?= clean($admin['username']) ?>')">
                                🗑️
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Ganti Password Sendiri -->
    <div class="card">
        <div class="card-header">
            <h2>🔒 Ganti Password Saya</h2>
        </div>
        <div class="card-body">
            <div id="selfChangeResult"></div>
            <div class="form-group">
                <label class="form-label">Password Lama</label>
                <input type="password" id="oldPassword" class="form-control" placeholder="Masukkan password lama">
            </div>
            <div class="form-group">
                <label class="form-label">Password Baru</label>
                <input type="password" id="newPassword" class="form-control" placeholder="Minimal 6 karakter">
            </div>
            <div class="form-group">
                <label class="form-label">Konfirmasi Password Baru</label>
                <input type="password" id="confirmPassword" class="form-control" placeholder="Ulangi password baru">
            </div>
            <button class="btn btn-success" onclick="changeMyPassword()" style="width:100%;">
                🔒 Simpan Password Baru
            </button>
        </div>
    </div>
</div>

<!-- Modal Tambah Admin -->
<div class="modal-overlay" id="modalAddAdmin">
    <div class="modal">
        <div class="modal-header">
            <h3>➕ Tambah Admin Baru</h3>
            <button class="modal-close" onclick="closeModal('modalAddAdmin')">✕</button>
        </div>
        <div class="modal-body">
            <div id="addAdminResult"></div>
            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" id="newUsername" class="form-control" placeholder="Contoh: admin2"
                       oninput="this.value=this.value.toLowerCase().replace(/[^a-z0-9_]/g,'')">
                <small style="color:#94a3b8; font-size:12px;">Hanya huruf kecil, angka, dan underscore</small>
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" id="newAdminPassword" class="form-control" placeholder="Minimal 6 karakter">
            </div>
            <div class="form-group">
                <label class="form-label">Konfirmasi Password</label>
                <input type="password" id="newAdminPasswordConfirm" class="form-control" placeholder="Ulangi password">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('modalAddAdmin')">Batal</button>
            <button class="btn btn-primary" onclick="addAdmin()">➕ Tambah Admin</button>
        </div>
    </div>
</div>

<!-- Modal Reset Password Admin Lain -->
<div class="modal-overlay" id="modalResetPassword">
    <div class="modal">
        <div class="modal-header">
            <h3>🔑 Reset Password Admin</h3>
            <button class="modal-close" onclick="closeModal('modalResetPassword')">✕</button>
        </div>
        <div class="modal-body">
            <div id="resetResult"></div>
            <p style="color:#64748b; margin-bottom:16px; font-size:14px;">
                Reset password untuk: <strong id="resetTargetName"></strong>
            </p>
            <input type="hidden" id="resetTargetId">
            <div class="form-group">
                <label class="form-label">Password Baru</label>
                <input type="password" id="resetNewPassword" class="form-control" placeholder="Minimal 6 karakter">
            </div>
            <div class="form-group">
                <label class="form-label">Konfirmasi Password Baru</label>
                <input type="password" id="resetConfirmPassword" class="form-control" placeholder="Ulangi password">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('modalResetPassword')">Batal</button>
            <button class="btn btn-warning" onclick="submitResetPassword()">🔑 Reset Password</button>
        </div>
    </div>
</div>

<script>
function openResetModal(id, username) {
    document.getElementById('resetTargetId').value = id;
    document.getElementById('resetTargetName').textContent = username;
    document.getElementById('resetNewPassword').value = '';
    document.getElementById('resetConfirmPassword').value = '';
    document.getElementById('resetResult').innerHTML = '';
    openModal('modalResetPassword');
}

async function addAdmin() {
    const username = document.getElementById('newUsername').value.trim();
    const password = document.getElementById('newAdminPassword').value;
    const confirm  = document.getElementById('newAdminPasswordConfirm').value;
    const resEl    = document.getElementById('addAdminResult');

    if (!username || !password) {
        resEl.innerHTML = '<div class="alert alert-danger">Username dan password wajib diisi.</div>';
        return;
    }
    if (password.length < 6) {
        resEl.innerHTML = '<div class="alert alert-danger">Password minimal 6 karakter.</div>';
        return;
    }
    if (password !== confirm) {
        resEl.innerHTML = '<div class="alert alert-danger">Konfirmasi password tidak cocok.</div>';
        return;
    }

    const data = new FormData();
    data.append('action', 'add');
    data.append('username', username);
    data.append('password', password);

    const res  = await fetch('/api/admin-users.php', { method: 'POST', body: data });
    const json = await res.json();

    if (json.success) {
        resEl.innerHTML = '<div class="alert alert-success">✅ Admin berhasil ditambahkan!</div>';
        showToast('✅ Admin ' + username + ' berhasil ditambahkan!', 'success');
        setTimeout(() => location.reload(), 1500);
    } else {
        resEl.innerHTML = '<div class="alert alert-danger">❌ ' + (json.message || 'Gagal') + '</div>';
    }
}

async function submitResetPassword() {
    const id       = document.getElementById('resetTargetId').value;
    const password = document.getElementById('resetNewPassword').value;
    const confirm  = document.getElementById('resetConfirmPassword').value;
    const resEl    = document.getElementById('resetResult');

    if (!password) { resEl.innerHTML = '<div class="alert alert-danger">Password tidak boleh kosong.</div>'; return; }
    if (password.length < 6) { resEl.innerHTML = '<div class="alert alert-danger">Password minimal 6 karakter.</div>'; return; }
    if (password !== confirm) { resEl.innerHTML = '<div class="alert alert-danger">Konfirmasi password tidak cocok.</div>'; return; }

    confirmDialog({
        title: 'Reset Password',
        message: 'Yakin ingin reset password admin ini?',
        icon: '🔑', type: 'warning', okText: 'Ya, Reset'
    }, async (ok) => {
        if (!ok) return;
        const data = new FormData();
        data.append('action', 'reset_password');
        data.append('admin_id', id);
        data.append('password', password);

        const res  = await fetch('/api/admin-users.php', { method: 'POST', body: data });
        const json = await res.json();

        if (json.success) {
            closeModal('modalResetPassword');
            showToast('✅ Password berhasil direset!', 'success');
        } else {
            resEl.innerHTML = '<div class="alert alert-danger">❌ ' + (json.message || 'Gagal') + '</div>';
        }
    });
}

async function changeMyPassword() {
    const oldPw  = document.getElementById('oldPassword').value;
    const newPw  = document.getElementById('newPassword').value;
    const confPw = document.getElementById('confirmPassword').value;
    const resEl  = document.getElementById('selfChangeResult');

    if (!oldPw || !newPw) { resEl.innerHTML = '<div class="alert alert-danger">Semua kolom wajib diisi.</div>'; return; }
    if (newPw.length < 6) { resEl.innerHTML = '<div class="alert alert-danger">Password baru minimal 6 karakter.</div>'; return; }
    if (newPw !== confPw)  { resEl.innerHTML = '<div class="alert alert-danger">Konfirmasi password tidak cocok.</div>'; return; }

    confirmDialog({
        title: 'Ganti Password',
        message: 'Yakin ingin mengganti password Anda?',
        icon: '🔒', type: 'primary', okText: 'Ya, Ganti Password'
    }, async (ok) => {
        if (!ok) return;
        const data = new FormData();
        data.append('action', 'change_my_password');
        data.append('old_password', oldPw);
        data.append('new_password', newPw);

        const res  = await fetch('/api/admin-users.php', { method: 'POST', body: data });
        const json = await res.json();

        if (json.success) {
            resEl.innerHTML = '<div class="alert alert-success">✅ Password berhasil diubah!</div>';
            document.getElementById('oldPassword').value = '';
            document.getElementById('newPassword').value = '';
            document.getElementById('confirmPassword').value = '';
            showToast('✅ Password berhasil diubah!', 'success');
        } else {
            resEl.innerHTML = '<div class="alert alert-danger">❌ ' + (json.message || 'Gagal') + '</div>';
        }
    });
}

async function deleteAdmin(id, username) {
    confirmDialog({
        title:   'Hapus Admin',
        message: `Yakin hapus admin "${username}"? Tindakan ini tidak dapat dibatalkan.`,
        icon:    '🗑️', type: 'danger', okText: 'Ya, Hapus'
    }, async (ok) => {
        if (!ok) return;
        const data = new FormData();
        data.append('action', 'delete');
        data.append('admin_id', id);

        const res  = await fetch('/api/admin-users.php', { method: 'POST', body: data });
        const json = await res.json();

        if (json.success) {
            showToast('🗑️ Admin dihapus', 'warning');
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast('❌ ' + (json.message || 'Gagal hapus'), 'error');
        }
    });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
