<?php
/**
 * Admin Header + Navbar - BNB Billing Notify Bima
 */
$appName = getenv('APP_NAME') ?: 'BNB - Billing Notify Bima';
$currentPath = $_SERVER['PHP_SELF'] ?? '';
$flash = getFlash();

function navItem(string $href, string $icon, string $label, string $current): string {
    $active = (strpos($current, $href) !== false) ? 'active' : '';
    return "<a href='{$href}' class='nav-item {$active}'><span>{$icon}</span> {$label}</a>";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= clean($pageTitle ?? 'Admin') ?> - <?= clean($appName) ?></title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Segoe UI', system-ui, sans-serif; background: #f1f5f9; color: #1e293b; }
a { text-decoration: none; }

.navbar {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    position: sticky; top: 0; z-index: 100;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
}
.navbar-inner {
    display: flex; align-items: center;
    max-width: 1400px; margin: 0 auto; padding: 0 16px;
    gap: 2px; flex-wrap: wrap;
}
.navbar-brand {
    color: white; font-weight: 700; font-size: 15px;
    padding: 14px 10px 14px 0; margin-right: 8px; white-space: nowrap;
}
.nav-item {
    color: rgba(255,255,255,0.8);
    padding: 14px 10px; font-size: 12.5px; font-weight: 500;
    transition: all 0.2s; white-space: nowrap;
    border-bottom: 3px solid transparent;
}
.nav-item:hover, .nav-item.active {
    color: white;
    border-bottom-color: rgba(255,255,255,0.9);
    background: rgba(255,255,255,0.1);
}
.nav-spacer { flex: 1; }
.nav-logout {
    color: rgba(255,255,255,0.8); padding: 7px 14px; font-size: 12px;
    border: 1px solid rgba(255,255,255,0.3); border-radius: 6px;
    transition: all 0.2s; margin: 8px 0;
}
.nav-logout:hover { background: rgba(255,255,255,0.2); color: white; }

/* Layout */
.container { max-width: 1400px; margin: 0 auto; padding: 24px 16px; }
.page-header { margin-bottom: 20px; }
.page-header h1 { font-size: 22px; font-weight: 700; }
.page-header p { color: #64748b; margin-top: 4px; font-size: 14px; }

/* Cards */
.card { background: white; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); overflow: hidden; }
.card-header { padding: 18px 22px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.card-header h2 { font-size: 15px; font-weight: 600; }
.card-body { padding: 22px; }

/* Stats grid */
.stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 14px; margin-bottom: 20px; }
.stat-card { background: white; border-radius: 12px; padding: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); text-align: center; }
.stat-card .stat-icon { font-size: 26px; margin-bottom: 6px; }
.stat-card .stat-value { font-size: 22px; font-weight: 700; color: #1e293b; }
.stat-card .stat-label { font-size: 12px; color: #64748b; margin-top: 4px; }

/* Badges */
.badge { display: inline-flex; align-items: center; gap: 3px; padding: 3px 9px; border-radius: 100px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.3px; }
.badge-unpaid   { background: #fef3c7; color: #92400e; }
.badge-paid     { background: #d1fae5; color: #065f46; }
.badge-pending  { background: #dbeafe; color: #1e40af; }
.badge-rejected { background: #fee2e2; color: #991b1b; }
.badge-approved { background: #d1fae5; color: #065f46; }
.badge-info     { background: #e0f2fe; color: #0369a1; }
.badge-warning  { background: #fef3c7; color: #92400e; }
.badge-urgent   { background: #fee2e2; color: #991b1b; }
.badge-promo    { background: #f3e8ff; color: #7c3aed; }
.badge-overdue  { background: #fee2e2; color: #991b1b; }
.badge-draft    { background: #f1f5f9; color: #475569; }
.badge-sent     { background: #d1fae5; color: #065f46; }
.badge-scheduled { background: #fef3c7; color: #92400e; }

/* Table */
.table-wrapper { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
th { background: #f8fafc; padding: 11px 14px; text-align: left; font-size: 11px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.4px; border-bottom: 1px solid #e2e8f0; white-space: nowrap; }
td { padding: 13px 14px; border-bottom: 1px solid #f1f5f9; font-size: 13.5px; }
tr:last-child td { border-bottom: none; }
tr:hover td { background: #f8fafc; }

/* Buttons */
.btn { display: inline-flex; align-items: center; gap: 5px; padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 500; cursor: pointer; border: none; transition: all 0.2s; }
.btn-sm  { padding: 5px 10px; font-size: 12px; }
.btn-primary   { background: #667eea; color: white; } .btn-primary:hover   { background: #5a6fd6; }
.btn-success   { background: #10b981; color: white; } .btn-success:hover   { background: #059669; }
.btn-danger    { background: #ef4444; color: white; } .btn-danger:hover    { background: #dc2626; }
.btn-warning   { background: #f59e0b; color: white; } .btn-warning:hover   { background: #d97706; }
.btn-secondary { background: #e2e8f0; color: #475569; } .btn-secondary:hover { background: #cbd5e1; }
.btn-info      { background: #3b82f6; color: white; } .btn-info:hover      { background: #2563eb; }

/* Forms */
.form-group { margin-bottom: 14px; }
.form-label { display: block; font-size: 13px; font-weight: 500; color: #374151; margin-bottom: 5px; }
.form-control { width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13.5px; transition: border 0.2s; background: white; color: #1e293b; }
.form-control:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
textarea.form-control { resize: vertical; min-height: 90px; }

/* Modal */
.modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; padding: 20px; backdrop-filter: blur(4px); }
.modal-overlay.active { display: flex; }
.modal { background: white; border-radius: 16px; max-width: 640px; width: 100%; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px rgba(0,0,0,0.15); animation: modalIn 0.2s ease; }
.modal-lg { max-width: 800px; }
@keyframes modalIn { from { opacity: 0; transform: scale(0.95) translateY(-10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
.modal-header { padding: 18px 22px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between; }
.modal-header h3 { font-size: 15px; font-weight: 600; }
.modal-close { width: 30px; height: 30px; border: none; background: #f1f5f9; border-radius: 7px; cursor: pointer; font-size: 16px; display: flex; align-items: center; justify-content: center; color: #64748b; }
.modal-close:hover { background: #e2e8f0; }
.modal-body { padding: 22px; }
.modal-footer { padding: 14px 22px; border-top: 1px solid #f1f5f9; display: flex; gap: 8px; justify-content: flex-end; }

/* Alert */
.alert { padding: 12px 16px; border-radius: 9px; margin-bottom: 14px; font-size: 13.5px; display: flex; align-items: flex-start; gap: 8px; }
.alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
.alert-danger   { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
.alert-warning  { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
.alert-info     { background: #dbeafe; color: #1e40af; border: 1px solid #93c5fd; }

/* Search bar */
.search-bar { display: flex; gap: 8px; margin-bottom: 14px; }
.search-bar .form-control { flex: 1; }

/* Pagination */
.pagination { display: flex; gap: 5px; align-items: center; justify-content: center; margin-top: 20px; }
.page-btn { padding: 7px 12px; border: 1px solid #e2e8f0; border-radius: 7px; background: white; color: #374151; cursor: pointer; font-size: 13px; text-decoration: none; transition: all 0.2s; }
.page-btn:hover, .page-btn.active { background: #667eea; color: white; border-color: #667eea; }

/* Utilities */
.img-preview { max-width: 100%; max-height: 400px; object-fit: contain; border-radius: 8px; border: 1px solid #e2e8f0; }
.spinner { display: inline-block; width: 15px; height: 15px; border: 2px solid rgba(255,255,255,0.3); border-top-color: white; border-radius: 50%; animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

@media (max-width: 768px) {
    .navbar-inner { padding: 0 10px; gap: 1px; }
    .nav-item { padding: 11px 7px; font-size: 11px; }
    .navbar-brand { font-size: 13px; margin-right: 4px; }
    .container { padding: 14px 10px; }
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
}
</style>
</head>
<body>

<nav class="navbar">
    <div class="navbar-inner">
        <div class="navbar-brand">💳 BNB</div>
        <?= navItem('/admin/index.php',          '📊', 'Dashboard',   $currentPath) ?>
        <?= navItem('/admin/users.php',          '👥', 'Users',       $currentPath) ?>
        <?= navItem('/admin/invoices.php',       '📄', 'Invoices',    $currentPath) ?>
        <?= navItem('/admin/cek-pembayaran.php', '🔍', 'Pembayaran',  $currentPath) ?>
        <?= navItem('/admin/pengumuman.php',     '📢', 'Pengumuman',  $currentPath) ?>
        <?= navItem('/admin/third-party.php',    '🤝', 'Third Party', $currentPath) ?>
        <?= navItem('/admin/backup.php',         '💾', 'Backup',      $currentPath) ?>
        <?= navItem('/admin/waha-setup.php',     '📱', 'WhatsApp',    $currentPath) ?>
        <?= navItem('/admin/admin-users.php',    '🔐', 'Admin',       $currentPath) ?>
        <?= navItem('/admin/settings.php',         '⚙️',  'Settings',    $currentPath) ?>
        <div class="nav-spacer"></div>
        <a href="/admin/logout.php" class="nav-logout">🚪 Logout</a>
    </div>
</nav>

<div class="container">
<?php if ($flash): ?>
<div class="alert alert-<?= $flash['type'] ?>">
    <?= match($flash['type']) { 'success' => '✅', 'danger' => '❌', 'warning' => '⚠️', default => 'ℹ️' } ?>
    <?= clean($flash['message']) ?>
</div>
<?php endif; ?>
