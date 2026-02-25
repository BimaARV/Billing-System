<?php
/**
 * FinanceReport Class
 * Laporan keuangan: pendapatan, pengeluaran, laba/rugi
 */
class FinanceReport {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Ringkasan laporan keuangan berdasarkan periode
     */
    public function getSummary(string $dateFrom, string $dateTo): array {
        // Total invoice terbuat di periode ini
        $stmtTotal = $this->db->prepare("
            SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total
            FROM invoices
            WHERE created_at BETWEEN :from AND :to
        ");
        $stmtTotal->execute(['from' => $dateFrom . ' 00:00:00', 'to' => $dateTo . ' 23:59:59']);
        $totalInvoices = $stmtTotal->fetch();

        // Invoice yang sudah LUNAS di periode ini
        $stmtPaid = $this->db->prepare("
            SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total
            FROM invoices
            WHERE status = 'paid'
            AND paid_at BETWEEN :from AND :to
        ");
        $stmtPaid->execute(['from' => $dateFrom . ' 00:00:00', 'to' => $dateTo . ' 23:59:59']);
        $paidInvoices = $stmtPaid->fetch();

        // Invoice belum bayar (dibuat di periode ini)
        $stmtUnpaid = $this->db->prepare("
            SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total
            FROM invoices
            WHERE status = 'unpaid'
            AND created_at BETWEEN :from AND :to
        ");
        $stmtUnpaid->execute(['from' => $dateFrom . ' 00:00:00', 'to' => $dateTo . ' 23:59:59']);
        $unpaidInvoices = $stmtUnpaid->fetch();

        // Invoice overdue di periode ini
        $stmtOverdue = $this->db->prepare("
            SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total
            FROM invoices
            WHERE status = 'unpaid'
            AND due_date < CURDATE()
            AND created_at BETWEEN :from AND :to
        ");
        $stmtOverdue->execute(['from' => $dateFrom . ' 00:00:00', 'to' => $dateTo . ' 23:59:59']);
        $overdueInvoices = $stmtOverdue->fetch();

        $pendapatan   = (float)$paidInvoices['total'];
        $piutang      = (float)$unpaidInvoices['total'];
        $totalTagihan = (float)$totalInvoices['total'];

        // Collection rate (% tagihan yang berhasil ditagih)
        $collectionRate = $totalTagihan > 0
            ? round(($pendapatan / $totalTagihan) * 100, 1)
            : 0;

        return [
            'period_from'      => $dateFrom,
            'period_to'        => $dateTo,
            'total_invoices'   => (int)$totalInvoices['count'],
            'total_tagihan'    => $totalTagihan,
            'pendapatan'       => $pendapatan,          // sudah lunas
            'piutang'          => $piutang,             // belum bayar
            'overdue_count'    => (int)$overdueInvoices['count'],
            'overdue_amount'   => (float)$overdueInvoices['total'],
            'paid_count'       => (int)$paidInvoices['count'],
            'unpaid_count'     => (int)$unpaidInvoices['count'],
            'collection_rate'  => $collectionRate,
        ];
    }

    /**
     * Tren pendapatan per bulan (12 bulan terakhir)
     */
    public function getMonthlyTrend(int $months = 12): array {
        $stmt = $this->db->prepare("
            SELECT
                DATE_FORMAT(paid_at, '%Y-%m') as month,
                DATE_FORMAT(paid_at, '%b %Y') as month_label,
                COUNT(*) as count,
                COALESCE(SUM(amount), 0) as total
            FROM invoices
            WHERE status = 'paid'
            AND paid_at >= DATE_SUB(NOW(), INTERVAL :months MONTH)
            GROUP BY DATE_FORMAT(paid_at, '%Y-%m')
            ORDER BY month ASC
        ");
        $stmt->execute(['months' => $months]);
        return $stmt->fetchAll();
    }

    /**
     * Breakdown per bulan (dibuat invoice, berapa lunas, berapa belum)
     */
    public function getMonthlyBreakdown(int $year): array {
        $stmt = $this->db->prepare("
            SELECT
                MONTH(created_at) as month_num,
                DATE_FORMAT(created_at, '%b') as month_label,
                COUNT(*) as total_invoice,
                SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_count,
                SUM(CASE WHEN status = 'unpaid' THEN 1 ELSE 0 END) as unpaid_count,
                COALESCE(SUM(amount), 0) as total_amount,
                COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) as paid_amount,
                COALESCE(SUM(CASE WHEN status = 'unpaid' THEN amount ELSE 0 END), 0) as unpaid_amount
            FROM invoices
            WHERE YEAR(created_at) = :year
            GROUP BY MONTH(created_at), DATE_FORMAT(created_at, '%b')
            ORDER BY month_num ASC
        ");
        $stmt->execute(['year' => $year]);
        return $stmt->fetchAll();
    }

    /**
     * Top pelanggan berdasarkan nilai invoice
     */
    public function getTopCustomers(int $limit = 10, string $dateFrom = '', string $dateTo = ''): array {
        $where  = '';
        $params = ['limit' => $limit];

        if ($dateFrom && $dateTo) {
            $where = "AND i.created_at BETWEEN :from AND :to";
            $params['from'] = $dateFrom . ' 00:00:00';
            $params['to']   = $dateTo . ' 23:59:59';
        }

        $stmt = $this->db->prepare("
            SELECT
                u.id, u.name, u.email, u.phone,
                COUNT(i.id) as total_invoice,
                COALESCE(SUM(i.amount), 0) as total_amount,
                COALESCE(SUM(CASE WHEN i.status = 'paid' THEN i.amount ELSE 0 END), 0) as paid_amount,
                COALESCE(SUM(CASE WHEN i.status = 'unpaid' THEN i.amount ELSE 0 END), 0) as unpaid_amount
            FROM users u
            LEFT JOIN invoices i ON u.id = i.user_id {$where}
            GROUP BY u.id
            ORDER BY total_amount DESC
            LIMIT :limit
        ");

        foreach ($params as $k => $v) {
            $stmt->bindValue(":$k", $v, $k === 'limit' ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Statistik tahunan: ringkasan per tahun
     */
    public function getYearlyStats(): array {
        $stmt = $this->db->query("
            SELECT
                YEAR(created_at) as year,
                COUNT(*) as total_invoice,
                COALESCE(SUM(amount), 0) as total_amount,
                COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) as paid_amount,
                COALESCE(SUM(CASE WHEN status = 'unpaid' THEN amount ELSE 0 END), 0) as unpaid_amount,
                COUNT(CASE WHEN status = 'paid' THEN 1 END) as paid_count,
                COUNT(CASE WHEN status = 'unpaid' THEN 1 END) as unpaid_count
            FROM invoices
            GROUP BY YEAR(created_at)
            ORDER BY year DESC
            LIMIT 5
        ");
        return $stmt->fetchAll();
    }

    /**
     * Daftar invoice untuk laporan dengan filter
     */
    public function getInvoiceReport(string $dateFrom, string $dateTo, string $status = ''): array {
        $where  = ["created_at BETWEEN :from AND :to"];
        $params = ['from' => $dateFrom . ' 00:00:00', 'to' => $dateTo . ' 23:59:59'];

        if ($status) {
            $where[] = "status = :status";
            $params['status'] = $status;
        }

        $stmt = $this->db->prepare("
            SELECT * FROM invoices
            WHERE " . implode(' AND ', $where) . "
            ORDER BY created_at DESC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Daftar tahun yang ada datanya (untuk dropdown)
     */
    public function getAvailableYears(): array {
        $stmt = $this->db->query("SELECT DISTINCT YEAR(created_at) as year FROM invoices ORDER BY year DESC");
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }
}
