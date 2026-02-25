<?php
/**
 * User Class
 * Manajemen data pelanggan
 */
class User {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Ambil semua user
     */
    public function getAll(string $search = '', int $page = 1, int $limit = 20): array {
        $offset = ($page - 1) * $limit;
        $where = '';
        $params = [];

        if ($search) {
            $where = "WHERE name LIKE :search OR email LIKE :search OR phone LIKE :search";
            $params['search'] = "%{$search}%";
        }

        $stmt = $this->db->prepare("SELECT * FROM users {$where} ORDER BY created_at DESC LIMIT :limit OFFSET :offset");

        foreach ($params as $key => $val) {
            $stmt->bindValue(":{$key}", $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Hitung total user
     */
    public function count(string $search = ''): int {
        $where = '';
        $params = [];

        if ($search) {
            $where = "WHERE name LIKE :search OR email LIKE :search OR phone LIKE :search";
            $params['search'] = "%{$search}%";
        }

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users {$where}");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Ambil user by ID
     */
    public function getById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Ambil user by email
     */
    public function getByEmail(string $email): ?array {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Buat user baru
     */
    public function create(array $data): int {
        $stmt = $this->db->prepare("
            INSERT INTO users (name, email, phone, address) 
            VALUES (:name, :email, :phone, :address)
        ");
        $stmt->execute([
            'name'    => $data['name'],
            'email'   => $data['email'],
            'phone'   => $data['phone'],
            'address' => $data['address'] ?? null,
        ]);

        $userId = (int) $this->db->lastInsertId();

        // Buat default notification preferences
        $this->createDefaultPreferences($userId);

        return $userId;
    }

    /**
     * Update user
     */
    public function update(int $id, array $data): bool {
        $stmt = $this->db->prepare("
            UPDATE users SET name = :name, email = :email, phone = :phone, address = :address
            WHERE id = :id
        ");
        return $stmt->execute([
            'id'      => $id,
            'name'    => $data['name'],
            'email'   => $data['email'],
            'phone'   => $data['phone'],
            'address' => $data['address'] ?? null,
        ]);
    }

    /**
     * Hapus user
     */
    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Ambil semua user dengan invoice yang belum bayar
     */
    public function getUsersWithUnpaidInvoices(): array {
        $stmt = $this->db->prepare("
            SELECT DISTINCT u.* FROM users u
            INNER JOIN invoices i ON u.id = i.user_id
            WHERE i.status = 'unpaid'
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Ambil user dengan invoice yang overdue
     */
    public function getUsersWithOverdueInvoices(): array {
        $stmt = $this->db->prepare("
            SELECT DISTINCT u.* FROM users u
            INNER JOIN invoices i ON u.id = i.user_id
            WHERE i.status = 'unpaid' AND i.due_date < CURDATE()
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Buat default notification preferences
     */
    private function createDefaultPreferences(int $userId): void {
        $stmt = $this->db->prepare("
            INSERT IGNORE INTO notification_preferences (user_id) VALUES (:user_id)
        ");
        $stmt->execute(['user_id' => $userId]);
    }
}
