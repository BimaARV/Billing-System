<?php
/**
 * ThirdParty Class
 * Manajemen kontak pihak ketiga
 */
class ThirdParty {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll(string $search = ''): array {
        $where = '';
        $params = [];
        if ($search) {
            $where = "WHERE name LIKE :search OR company LIKE :search OR email LIKE :search";
            $params['search'] = "%{$search}%";
        }
        $stmt = $this->db->prepare("SELECT * FROM third_party_contacts {$where} ORDER BY name ASC");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM third_party_contacts WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare("
            INSERT INTO third_party_contacts (name, email, phone, company, type, notes)
            VALUES (:name, :email, :phone, :company, :type, :notes)
        ");
        $stmt->execute([
            'name'    => $data['name'],
            'email'   => $data['email'] ?? null,
            'phone'   => $data['phone'] ?? null,
            'company' => $data['company'] ?? null,
            'type'    => $data['type'] ?? 'other',
            'notes'   => $data['notes'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $stmt = $this->db->prepare("
            UPDATE third_party_contacts 
            SET name = :name, email = :email, phone = :phone, company = :company, type = :type, notes = :notes
            WHERE id = :id
        ");
        return $stmt->execute([
            'id'      => $id,
            'name'    => $data['name'],
            'email'   => $data['email'] ?? null,
            'phone'   => $data['phone'] ?? null,
            'company' => $data['company'] ?? null,
            'type'    => $data['type'] ?? 'other',
            'notes'   => $data['notes'] ?? null,
        ]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM third_party_contacts WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
