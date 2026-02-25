<?php
/**
 * Backup Class
 * Backup dan restore database, export laporan
 */
class Backup {
    private PDO    $db;
    private string $backupDir;

    public function __construct() {
        $this->db        = Database::getInstance()->getConnection();
        $this->backupDir = '/var/www/html/public/uploads/backups/';
    }

    /**
     * Buat backup database (SQL dump via PHP - tanpa mysqldump)
     */
    public function createDatabaseBackup(): array {
        $this->ensureDir();

        $timestamp = date('Y-m-d_H-i-s');
        $filename  = "backup_db_{$timestamp}.sql";
        $filepath  = $this->backupDir . $filename;

        try {
            $sql = $this->generateSqlDump();

            if (@file_put_contents($filepath, $sql) === false) {
                return ['success' => false, 'message' => 'Gagal menulis file backup.'];
            }

            $size = filesize($filepath);
            Logger::info("Database backup dibuat: {$filename} (" . round($size / 1024, 1) . " KB)");

            return [
                'success'  => true,
                'filename' => $filename,
                'filepath' => $filepath,
                'size'     => $size,
                'size_fmt' => $this->formatSize($size),
            ];

        } catch (\Exception $e) {
            Logger::error("Backup gagal: " . $e->getMessage());
            return ['success' => false, 'message' => 'Backup gagal: ' . $e->getMessage()];
        }
    }

    /**
     * Export invoice ke CSV
     */
    public function exportInvoiceCsv(array $filters = []): array {
        $this->ensureDir();

        $timestamp = date('Y-m-d_H-i-s');
        $filename  = "invoices_{$timestamp}.csv";
        $filepath  = $this->backupDir . $filename;

        $where  = [];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = "status = :status";
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = "created_at >= :date_from";
            $params['date_from'] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $where[] = "created_at <= :date_to";
            $params['date_to'] = $filters['date_to'] . ' 23:59:59';
        }

        $whereStr = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $this->db->prepare("SELECT * FROM invoices {$whereStr} ORDER BY created_at DESC");
        $stmt->execute($params);
        $invoices = $stmt->fetchAll();

        $fp = fopen($filepath, 'w');
        // BOM untuk Excel agar UTF-8 terbaca benar
        fputs($fp, "\xEF\xBB\xBF");

        // Header
        fputcsv($fp, [
            'No. Invoice', 'Nama', 'Email', 'Telepon',
            'Jumlah', 'Keterangan', 'Jatuh Tempo',
            'Status', 'Status Pembayaran', 'Tanggal Lunas', 'Dibuat'
        ]);

        foreach ($invoices as $inv) {
            fputcsv($fp, [
                $inv['invoice_number'],
                $inv['name'],
                $inv['email'],
                $inv['phone'],
                $inv['amount'],
                $inv['description'] ?? '',
                $inv['due_date'],
                $inv['status'],
                $inv['payment_status'] ?? '',
                $inv['paid_at'] ?? '',
                $inv['created_at'],
            ]);
        }
        fclose($fp);

        return [
            'success'  => true,
            'filename' => $filename,
            'filepath' => $filepath,
            'count'    => count($invoices),
            'size_fmt' => $this->formatSize(filesize($filepath)),
        ];
    }

    /**
     * Daftar file backup yang ada
     */
    public function listBackups(): array {
        $this->ensureDir();

        $files = glob($this->backupDir . '*.{sql,csv}', GLOB_BRACE) ?: [];
        $backups = [];

        foreach ($files as $file) {
            $backups[] = [
                'filename' => basename($file),
                'size'     => filesize($file),
                'size_fmt' => $this->formatSize(filesize($file)),
                'created'  => date('Y-m-d H:i:s', filemtime($file)),
                'type'     => pathinfo($file, PATHINFO_EXTENSION) === 'sql' ? 'Database' : 'CSV',
                'url'      => '/uploads/backups/' . basename($file),
            ];
        }

        // Sort terbaru dulu
        usort($backups, fn($a, $b) => $b['created'] <=> $a['created']);
        return $backups;
    }

    /**
     * Hapus file backup
     */
    public function deleteBackup(string $filename): bool {
        // Sanitasi: hanya nama file, tidak boleh ada path traversal
        $filename = basename($filename);
        $path = $this->backupDir . $filename;
        if (file_exists($path) && (str_ends_with($filename, '.sql') || str_ends_with($filename, '.csv'))) {
            return @unlink($path);
        }
        return false;
    }

    /**
     * Generate SQL dump via PHP (tanpa mysqldump binary)
     */
    private function generateSqlDump(): string {
        $dbName  = getenv('DB_NAME') ?: 'billing_db';
        $sql     = "-- BNB Billing Notify Bima - Database Backup\n";
        $sql    .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
        $sql    .= "-- Database: {$dbName}\n\n";
        $sql    .= "SET FOREIGN_KEY_CHECKS=0;\n";
        $sql    .= "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n";
        $sql    .= "SET NAMES utf8mb4;\n\n";

        // Ambil semua tabel
        $tables = $this->db->query("SHOW TABLES")->fetchAll(\PDO::FETCH_COLUMN);

        foreach ($tables as $table) {
            $sql .= $this->dumpTable($table);
        }

        $sql .= "\nSET FOREIGN_KEY_CHECKS=1;\n";
        $sql .= "-- End of backup\n";
        return $sql;
    }

    private function dumpTable(string $table): string {
        $sql = "\n-- Table: {$table}\n";
        $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";

        // CREATE TABLE statement
        $createStmt = $this->db->query("SHOW CREATE TABLE `{$table}`")->fetch();
        $sql .= $createStmt['Create Table'] . ";\n\n";

        // Data
        $rows = $this->db->query("SELECT * FROM `{$table}`")->fetchAll();
        if (empty($rows)) {
            return $sql;
        }

        $cols = '`' . implode('`, `', array_keys($rows[0])) . '`';
        $sql .= "INSERT INTO `{$table}` ({$cols}) VALUES\n";

        $values = [];
        foreach ($rows as $row) {
            $escaped = array_map(function ($v) {
                if ($v === null) return 'NULL';
                return "'" . addslashes((string)$v) . "'";
            }, array_values($row));
            $values[] = '(' . implode(', ', $escaped) . ')';
        }

        $sql .= implode(",\n", $values) . ";\n\n";
        return $sql;
    }

    private function ensureDir(): void {
        if (!is_dir($this->backupDir)) {
            @mkdir($this->backupDir, 0777, true);
        }
        if (!is_writable($this->backupDir)) {
            @chmod($this->backupDir, 0777);
        }
    }

    private function formatSize(int $bytes): string {
        if ($bytes < 1024) return $bytes . ' B';
        if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
        return round($bytes / 1048576, 2) . ' MB';
    }
}
