<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pageTitle = 'Manajemen Invoice';
$invoiceModel = new Invoice();
$userModel    = new User();

$search         = sanitize($_GET['search'] ?? '');
$filterStatus   = sanitize($_GET['status'] ?? '');
$page           = max(1, (int)($_GET['page'] ?? 1));
$limit          = 20;

$filters = array_filter(['search' => $search, 'status' => $filterStatus]);
$invoices   = $invoiceModel->getAll($filters, $page, $limit);
$total      = $invoiceModel->count($filters);
$pagination = paginate($total, $page, $limit);

// Semua user untuk dropdown
$allUsers = $userModel->getAll('', 1, 1000);

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>📄 Manajemen Invoice</h1>
    <p>Kelola invoice dan tagihan pelanggan</p>
</div>

<div class="card">
    <div class="card-header">
        <form style="display:flex; gap:8px; flex:1; flex-wrap:wrap; margin-bottom:0;" method="GET">
            <input type="text" name="search" class="form-control" style="flex:1; min-width:200px;"
                   placeholder="🔍 Cari no. invoice, nama..." value="<?= clean($search) ?>">
            <select name="status" class="form-control" style="width:160px;">
                <option value="">Semua Status</option>
                <option value="unpaid" <?= $filterStatus === 'unpaid' ? 'selected' : '' ?>>Belum Bayar</option>
                <option value="paid" <?= $filterStatus === 'paid' ? 'selected' : '' ?>>Sudah Bayar</option>
            </select>
            <button type="submit" class="btn btn-primary">Cari</button>
            <?php if ($search || $filterStatus): ?>
            <a href="/admin/invoices.php" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>
        <button class="btn btn-success" onclick="openModal('modalAddInvoice')">➕ Buat Invoice</button>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>No. Invoice</th>
                    <th>Pelanggan</th>
                    <th>Jumlah</th>
                    <th>Jatuh Tempo</th>
                    <th>Status</th>
                    <th>Pembayaran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($invoices)): ?>
                <tr><td colspan="7" style="text-align:center; color:#94a3b8; padding:32px;">Tidak ada invoice ditemukan</td></tr>
                <?php else: ?>
                <?php foreach ($invoices as $inv): ?>
                <tr>
                    <td><strong><?= clean($inv['invoice_number']) ?></strong></td>
                    <td>
                        <div style="font-weight:500;"><?= clean($inv['name']) ?></div>
                        <div style="font-size:12px; color:#94a3b8;"><?= clean($inv['email']) ?></div>
                    </td>
                    <td><strong style="color:#10b981;"><?= formatRupiah($inv['amount']) ?></strong></td>
                    <td>
                        <?= formatDate($inv['due_date']) ?>
                        <?php if (isOverdue($inv['due_date'], $inv['status'])): ?>
                        <div><span class="badge badge-overdue">Terlambat</span></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge badge-<?= $inv['status'] ?>">
                            <?= $inv['status'] === 'paid' ? '✅ Lunas' : '⏳ Belum Bayar' ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($inv['payment_status']): ?>
                        <span class="badge badge-<?= $inv['payment_status'] ?>">
                            <?= match($inv['payment_status']) {
                                'pending'  => '🔍 Pending',
                                'approved' => '✅ Disetujui',
                                'rejected' => '❌ Ditolak',
                                default    => $inv['payment_status']
                            } ?>
                        </span>
                        <?php else: ?>
                        <span style="color:#94a3b8; font-size:12px;">-</span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap;">
                        <button class="btn btn-sm btn-info" onclick='editInvoice(<?= htmlspecialchars(json_encode($inv)) ?>)'>✏️</button>
                        <button class="btn btn-sm btn-danger" onclick="deleteInvoice(<?= $inv['id'] ?>, '<?= clean($inv['invoice_number']) ?>')">🗑️</button>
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
            <a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&status=<?= $filterStatus ?>" class="page-btn">← Prev</a>
            <?php endif; ?>
            <?php for ($i = max(1, $page-2); $i <= min($pagination['total_pages'], $page+2); $i++): ?>
            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= $filterStatus ?>" class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
            <?php if ($pagination['has_next']): ?>
            <a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&status=<?= $filterStatus ?>" class="page-btn">Next →</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah Invoice -->
<div class="modal-overlay" id="modalAddInvoice">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3>➕ Buat Invoice Baru</h3>
            <button class="modal-close" onclick="closeModal('modalAddInvoice')">✕</button>
        </div>
        <div class="modal-body">
            <form id="formAddInvoice">
                <div class="form-group">
                    <label class="form-label">Pilih Pelanggan *</label>
                    <select name="user_id" class="form-control" onchange="fillUserData(this)" required>
                        <option value="">-- Pilih Pelanggan --</option>
                        <?php foreach ($allUsers as $u): ?>
                        <option value="<?= $u['id'] ?>"
                            data-name="<?= clean($u['name']) ?>"
                            data-email="<?= clean($u['email']) ?>"
                            data-phone="<?= clean($u['phone']) ?>">
                            <?= clean($u['name']) ?> (<?= clean($u['email']) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Nama *</label>
                        <input type="text" name="name" id="add_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" id="add_email" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Telepon *</label>
                        <input type="text" name="phone" id="add_phone" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jumlah (Rp) *</label>
                        <input type="number" name="amount" class="form-control" min="0" step="1000" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jatuh Tempo *</label>
                        <input type="date" name="due_date" class="form-control" required>
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Keterangan</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('modalAddInvoice')">Batal</button>
            <button class="btn btn-success" onclick="submitAddInvoice()">💾 Buat Invoice</button>
        </div>
    </div>
</div>

<!-- Modal Edit Invoice -->
<div class="modal-overlay" id="modalEditInvoice">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3>✏️ Edit Invoice</h3>
            <button class="modal-close" onclick="closeModal('modalEditInvoice')">✕</button>
        </div>
        <div class="modal-body">
            <form id="formEditInvoice">
                <input type="hidden" name="id" id="einv_id">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Nama</label>
                        <input type="text" name="name" id="einv_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="einv_email" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Telepon</label>
                        <input type="text" name="phone" id="einv_phone" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jumlah (Rp)</label>
                        <input type="number" name="amount" id="einv_amount" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jatuh Tempo</label>
                        <input type="date" name="due_date" id="einv_due" class="form-control" required>
                    </div>
                    <div class="form-group" style="grid-column:1/-1">
                        <label class="form-label">Keterangan</label>
                        <textarea name="description" id="einv_desc" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('modalEditInvoice')">Batal</button>
            <button class="btn btn-primary" onclick="submitEditInvoice()">💾 Update</button>
        </div>
    </div>
</div>

<script>
function fillUserData(select) {
    const opt = select.options[select.selectedIndex];
    if (!opt.value) return;
    document.getElementById('add_name').value  = opt.dataset.name || '';
    document.getElementById('add_email').value = opt.dataset.email || '';
    document.getElementById('add_phone').value = opt.dataset.phone || '';
}

function editInvoice(inv) {
    document.getElementById('einv_id').value     = inv.id;
    document.getElementById('einv_name').value   = inv.name;
    document.getElementById('einv_email').value  = inv.email;
    document.getElementById('einv_phone').value  = inv.phone;
    document.getElementById('einv_amount').value = inv.amount;
    document.getElementById('einv_due').value    = inv.due_date;
    document.getElementById('einv_desc').value   = inv.description || '';
    openModal('modalEditInvoice');
}

async function submitAddInvoice() {
    const form = document.getElementById('formAddInvoice');
    const data = new FormData(form);
    data.append('action', 'create');

    const res = await fetch('/api/invoices.php', { method: 'POST', body: data });
    const json = await res.json();
    if (json.success) location.reload();
    else alert('Error: ' + (json.message || 'Gagal'));
}

async function submitEditInvoice() {
    const form = document.getElementById('formEditInvoice');
    const data = new FormData(form);
    data.append('action', 'update');

    const res = await fetch('/api/invoices.php', { method: 'POST', body: data });
    const json = await res.json();
    if (json.success) location.reload();
    else alert('Error: ' + (json.message || 'Gagal'));
}

function deleteInvoice(id, number) {
    if (!confirm(`Hapus invoice ${number}?`)) return;
    const data = new FormData();
    data.append('action', 'delete');
    data.append('id', id);
    fetch('/api/invoices.php', { method: 'POST', body: data })
        .then(r => r.json())
        .then(j => { if (j.success) location.reload(); else alert('Gagal: ' + j.message); });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
