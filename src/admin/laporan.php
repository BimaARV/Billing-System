<?php
require_once __DIR__ . '/../includes/bootstrap.php';
requireLogin();

$pageTitle = 'Laporan Keuangan';
$finance   = new FinanceReport();

$dateFrom = sanitize($_GET['date_from'] ?? date('Y-m-01'));
$dateTo   = sanitize($_GET['date_to']   ?? date('Y-m-d'));
$year     = (int)($_GET['year'] ?? date('Y'));

$summary         = $finance->getSummary($dateFrom, $dateTo);
$monthlyBreakdown = $finance->getMonthlyBreakdown($year);
$monthlyTrend    = $finance->getMonthlyTrend(12);
$topCustomers    = $finance->getTopCustomers(8, $dateFrom, $dateTo);
$yearlyStats     = $finance->getYearlyStats();
$availableYears  = $finance->getAvailableYears();

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>📈 Laporan Keuangan</h1>
    <p>Analisis pendapatan, piutang, dan kinerja penagihan</p>
</div>

<!-- Filter Periode -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 24px;">
        <form method="GET" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap;">
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Dari Tanggal</label>
                <input type="date" name="date_from" class="form-control" value="<?= clean($dateFrom) ?>">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" name="date_to" class="form-control" value="<?= clean($dateTo) ?>">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Tahun Breakdown</label>
                <select name="year" class="form-control">
                    <?php foreach (array_merge($availableYears ?: [date('Y')], [date('Y')]) as $y): ?>
                    <?php $y = (int)$y; ?>
                    <option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">🔍 Terapkan Filter</button>
            <a href="/admin/laporan.php" class="btn btn-secondary">Reset</a>
            <a href="/admin/backup.php" class="btn btn-success" style="margin-left:auto;">📥 Export & Backup</a>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:16px; margin-bottom:24px;">
    <div class="stat-card" style="border-top:4px solid #10b981;">
        <div class="stat-icon">💰</div>
        <div class="stat-value" style="color:#10b981; font-size:18px;"><?= formatRupiah($summary['pendapatan']) ?></div>
        <div class="stat-label">Pendapatan (Lunas)</div>
        <div style="font-size:11px; color:#94a3b8; margin-top:4px;"><?= $summary['paid_count'] ?> invoice</div>
    </div>
    <div class="stat-card" style="border-top:4px solid #f59e0b;">
        <div class="stat-icon">📋</div>
        <div class="stat-value" style="color:#f59e0b; font-size:18px;"><?= formatRupiah($summary['piutang']) ?></div>
        <div class="stat-label">Piutang (Belum Bayar)</div>
        <div style="font-size:11px; color:#94a3b8; margin-top:4px;"><?= $summary['unpaid_count'] ?> invoice</div>
    </div>
    <div class="stat-card" style="border-top:4px solid #ef4444;">
        <div class="stat-icon">🔴</div>
        <div class="stat-value" style="color:#ef4444; font-size:18px;"><?= formatRupiah($summary['overdue_amount']) ?></div>
        <div class="stat-label">Overdue / Terlambat</div>
        <div style="font-size:11px; color:#94a3b8; margin-top:4px;"><?= $summary['overdue_count'] ?> invoice</div>
    </div>
    <div class="stat-card" style="border-top:4px solid #667eea;">
        <div class="stat-icon">📊</div>
        <div class="stat-value" style="color:#667eea; font-size:18px;"><?= formatRupiah($summary['total_tagihan']) ?></div>
        <div class="stat-label">Total Tagihan Periode</div>
        <div style="font-size:11px; color:#94a3b8; margin-top:4px;"><?= $summary['total_invoices'] ?> invoice</div>
    </div>
    <div class="stat-card" style="border-top:4px solid <?= $summary['collection_rate'] >= 80 ? '#10b981' : ($summary['collection_rate'] >= 50 ? '#f59e0b' : '#ef4444') ?>;">
        <div class="stat-icon">🎯</div>
        <div class="stat-value" style="color:<?= $summary['collection_rate'] >= 80 ? '#10b981' : ($summary['collection_rate'] >= 50 ? '#f59e0b' : '#ef4444') ?>;">
            <?= $summary['collection_rate'] ?>%
        </div>
        <div class="stat-label">Collection Rate</div>
        <div style="font-size:11px; color:#94a3b8; margin-top:4px;">
            <?= $summary['collection_rate'] >= 80 ? '🟢 Bagus' : ($summary['collection_rate'] >= 50 ? '🟡 Perlu Perhatian' : '🔴 Rendah') ?>
        </div>
    </div>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">

    <!-- Breakdown per Bulan -->
    <div class="card">
        <div class="card-header">
            <h2>📅 Breakdown Bulanan <?= $year ?></h2>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Bulan</th>
                        <th>Total Invoice</th>
                        <th>Pendapatan</th>
                        <th>Piutang</th>
                        <th>Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($monthlyBreakdown)): ?>
                    <tr><td colspan="5" style="text-align:center; color:#94a3b8; padding:24px;">Tidak ada data untuk tahun <?= $year ?></td></tr>
                    <?php else: ?>
                    <?php
                    $grandPendapatan = 0;
                    $grandPiutang    = 0;
                    $grandTotal      = 0;
                    ?>
                    <?php foreach ($monthlyBreakdown as $m): ?>
                    <?php
                        $rate = $m['total_amount'] > 0 ? round(($m['paid_amount'] / $m['total_amount']) * 100) : 0;
                        $grandPendapatan += $m['paid_amount'];
                        $grandPiutang    += $m['unpaid_amount'];
                        $grandTotal      += $m['total_amount'];
                    ?>
                    <tr>
                        <td><strong><?= clean($m['month_label']) ?></strong></td>
                        <td style="text-align:center;"><?= $m['total_invoice'] ?></td>
                        <td style="color:#10b981; font-weight:500;"><?= formatRupiah($m['paid_amount']) ?></td>
                        <td style="color:#f59e0b;"><?= formatRupiah($m['unpaid_amount']) ?></td>
                        <td>
                            <div style="display:flex; align-items:center; gap:6px;">
                                <div style="flex:1; background:#e5e7eb; border-radius:4px; height:6px;">
                                    <div style="width:<?= $rate ?>%; background:<?= $rate >= 80 ? '#10b981' : ($rate >= 50 ? '#f59e0b' : '#ef4444') ?>; height:6px; border-radius:4px;"></div>
                                </div>
                                <span style="font-size:11px; min-width:32px;"><?= $rate ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <!-- Total -->
                    <tr style="background:#f8fafc; font-weight:700; border-top:2px solid #e2e8f0;">
                        <td>TOTAL</td>
                        <td></td>
                        <td style="color:#10b981;"><?= formatRupiah($grandPendapatan) ?></td>
                        <td style="color:#f59e0b;"><?= formatRupiah($grandPiutang) ?></td>
                        <td style="color:#667eea;">
                            <?= $grandTotal > 0 ? round(($grandPendapatan / $grandTotal) * 100) : 0 ?>%
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Top Customers -->
    <div class="card">
        <div class="card-header">
            <h2>🏆 Top Pelanggan</h2>
            <span style="font-size:12px; color:#94a3b8;"><?= clean($dateFrom) ?> s/d <?= clean($dateTo) ?></span>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Pelanggan</th>
                        <th>Total Tagihan</th>
                        <th>Lunas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($topCustomers)): ?>
                    <tr><td colspan="4" style="text-align:center; color:#94a3b8; padding:24px;">Tidak ada data</td></tr>
                    <?php else: ?>
                    <?php foreach ($topCustomers as $i => $c): ?>
                    <tr>
                        <td>
                            <?php if ($i === 0): ?>🥇
                            <?php elseif ($i === 1): ?>🥈
                            <?php elseif ($i === 2): ?>🥉
                            <?php else: echo $i+1; endif; ?>
                        </td>
                        <td>
                            <div style="font-weight:500;"><?= clean($c['name']) ?></div>
                            <div style="font-size:11px; color:#94a3b8;"><?= $c['total_invoice'] ?> invoice</div>
                        </td>
                        <td><?= formatRupiah($c['total_amount']) ?></td>
                        <td style="color:#10b981;"><?= formatRupiah($c['paid_amount']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Statistik Tahunan -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <h2>📆 Perbandingan Tahunan</h2>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Tahun</th>
                    <th>Total Invoice</th>
                    <th>Total Tagihan</th>
                    <th>Pendapatan (Lunas)</th>
                    <th>Piutang (Belum Bayar)</th>
                    <th>Collection Rate</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($yearlyStats as $y): ?>
                <?php $rate = $y['total_amount'] > 0 ? round(($y['paid_amount'] / $y['total_amount']) * 100, 1) : 0; ?>
                <tr>
                    <td><strong><?= clean($y['year']) ?></strong></td>
                    <td style="text-align:center;"><?= $y['total_invoice'] ?></td>
                    <td><?= formatRupiah($y['total_amount']) ?></td>
                    <td style="color:#10b981; font-weight:600;"><?= formatRupiah($y['paid_amount']) ?></td>
                    <td style="color:#f59e0b;"><?= formatRupiah($y['unpaid_amount']) ?></td>
                    <td>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <div style="flex:1; background:#e5e7eb; border-radius:4px; height:8px; min-width:80px;">
                                <div style="width:<?= $rate ?>%; background:<?= $rate >= 80 ? '#10b981' : ($rate >= 50 ? '#f59e0b' : '#ef4444') ?>; height:8px; border-radius:4px;"></div>
                            </div>
                            <strong><?= $rate ?>%</strong>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Tren Pendapatan Bulanan (12 bulan terakhir) -->
<div class="card">
    <div class="card-header">
        <h2>📉 Tren Pendapatan 12 Bulan Terakhir</h2>
    </div>
    <div class="card-body">
        <?php if (empty($monthlyTrend)): ?>
        <p style="text-align:center; color:#94a3b8;">Belum ada data pendapatan</p>
        <?php else: ?>
        <?php
            $maxAmount = max(array_column($monthlyTrend, 'total'));
        ?>
        <div style="display:flex; align-items:flex-end; gap:8px; height:160px; padding:0 8px;">
            <?php foreach ($monthlyTrend as $t): ?>
            <?php $height = $maxAmount > 0 ? round(($t['total'] / $maxAmount) * 140) : 0; ?>
            <div style="flex:1; display:flex; flex-direction:column; align-items:center; gap:4px;">
                <div style="font-size:10px; color:#64748b; font-weight:600; white-space:nowrap;">
                    <?= 'Rp' . number_format($t['total'] / 1000, 0) ?>k
                </div>
                <div style="width:100%; height:<?= $height ?>px; background:linear-gradient(180deg,#667eea,#764ba2); border-radius:4px 4px 0 0; min-height:4px; transition:height 0.3s;"></div>
                <div style="font-size:10px; color:#94a3b8; white-space:nowrap;"><?= substr($t['month_label'], 0, 6) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
