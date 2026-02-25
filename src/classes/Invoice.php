<?php
/**
 * Invoice Class
 * Manajemen invoice dan pembayaran
 */
class Invoice {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Ambil semua invoice
     */
    public function getAll(array $filters = [], int $page = 1, int $limit = 20): array {
        $offset = ($page - 1) * $limit;
        $where = [];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = "(invoice_number LIKE :search OR name LIKE :search OR email LIKE :search)";
            $params['search'] = "%{$filters['search']}%";
        }
        if (!empty($filters['status'])) {
            $where[] = "status = :status";
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['payment_status'])) {
            $where[] = "payment_status = :payment_status";
            $params['payment_status'] = $filters['payment_status'];
        }

        $whereStr = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->db->prepare("
            SELECT i.*, u.name as user_name 
            FROM invoices i
            LEFT JOIN users u ON i.user_id = u.id
            {$whereStr}
            ORDER BY i.created_at DESC
            LIMIT :limit OFFSET :offset
        ");

        foreach ($params as $key => $val) {
            $stmt->bindValue(":{$key}", $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Hitung total invoice
     */
    public function count(array $filters = []): int {
        $where = [];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = "(invoice_number LIKE :search OR name LIKE :search)";
            $params['search'] = "%{$filters['search']}%";
        }
        if (!empty($filters['status'])) {
            $where[] = "status = :status";
            $params['status'] = $filters['status'];
        }

        $whereStr = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM invoices {$whereStr}");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Ambil invoice by ID
     */
    public function getById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM invoices WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Ambil invoice by nomor invoice
     */
    public function getByNumber(string $number): ?array {
        $stmt = $this->db->prepare("SELECT * FROM invoices WHERE invoice_number = :number");
        $stmt->execute(['number' => $number]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Generate nomor invoice
     */
    public function generateInvoiceNumber(): string {
        $prefix = 'INV-' . date('Ym') . '-';
        $stmt = $this->db->prepare("
            SELECT MAX(CAST(SUBSTRING(invoice_number, -4) AS UNSIGNED)) as max_num
            FROM invoices 
            WHERE invoice_number LIKE :prefix
        ");
        $stmt->execute(['prefix' => $prefix . '%']);
        $result = $stmt->fetch();
        $nextNum = (int)($result['max_num'] ?? 0) + 1;
        return $prefix . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Buat invoice baru
     */
    public function create(array $data): int {
        $invoiceNumber = $this->generateInvoiceNumber();

        $stmt = $this->db->prepare("
            INSERT INTO invoices (invoice_number, user_id, name, email, phone, amount, description, due_date, status)
            VALUES (:invoice_number, :user_id, :name, :email, :phone, :amount, :description, :due_date, 'unpaid')
        ");
        $stmt->execute([
            'invoice_number' => $invoiceNumber,
            'user_id'        => $data['user_id'],
            'name'           => $data['name'],
            'email'          => $data['email'],
            'phone'          => $data['phone'],
            'amount'         => $data['amount'],
            'description'    => $data['description'] ?? null,
            'due_date'       => $data['due_date'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update invoice
     */
    public function update(int $id, array $data): bool {
        $stmt = $this->db->prepare("
            UPDATE invoices SET
                name = :name, email = :email, phone = :phone,
                amount = :amount, description = :description, due_date = :due_date
            WHERE id = :id
        ");
        return $stmt->execute([
            'id'          => $id,
            'name'        => $data['name'],
            'email'       => $data['email'],
            'phone'       => $data['phone'],
            'amount'      => $data['amount'],
            'description' => $data['description'] ?? null,
            'due_date'    => $data['due_date'],
        ]);
    }

    /**
     * Hapus invoice
     */
    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM invoices WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Update bukti pembayaran
     */
    public function updatePaymentProof(int $id, string $filename): bool {
        $stmt = $this->db->prepare("
            UPDATE invoices SET payment_proof = :proof, payment_status = 'pending'
            WHERE id = :id
        ");
        return $stmt->execute(['id' => $id, 'proof' => $filename]);
    }

    /**
     * Setujui pembayaran
     */
    public function approvePayment(int $id): bool {
        $stmt = $this->db->prepare("
            UPDATE invoices SET 
                status = 'paid', payment_status = 'approved', paid_at = NOW()
            WHERE id = :id
        ");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Tolak pembayaran
     */
    public function rejectPayment(int $id): bool {
        $stmt = $this->db->prepare("
            UPDATE invoices SET payment_status = 'rejected'
            WHERE id = :id
        ");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Ambil invoice yang menunggu verifikasi
     */
    public function getPendingPayments(): array {
        $stmt = $this->db->prepare("
            SELECT i.*, u.name, u.email, u.phone
            FROM invoices i
            LEFT JOIN users u ON i.user_id = u.id
            WHERE i.payment_proof IS NOT NULL AND i.payment_status = 'pending'
            ORDER BY i.updated_at DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Statistik invoice
     */
    public function getStats(): array {
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid,
                SUM(CASE WHEN status = 'unpaid' THEN 1 ELSE 0 END) as unpaid,
                SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'unpaid' AND due_date < CURDATE() THEN 1 ELSE 0 END) as overdue,
                SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_paid,
                SUM(CASE WHEN status = 'unpaid' THEN amount ELSE 0 END) as total_unpaid
            FROM invoices
        ");
        $stmt->execute();
        return $stmt->fetch();
    }

    /**
     * Invoice terbaru
     */
    public function getRecent(int $limit = 10): array {
        $stmt = $this->db->prepare("
            SELECT i.*, u.name, u.email, u.phone
            FROM invoices i
            LEFT JOIN users u ON i.user_id = u.id
            ORDER BY i.created_at DESC LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Invoice berdasarkan user
     */
    public function getByUserId(int $userId): array {
        $stmt = $this->db->prepare("
            SELECT * FROM invoices WHERE user_id = :user_id ORDER BY created_at DESC
        ");
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }
}
