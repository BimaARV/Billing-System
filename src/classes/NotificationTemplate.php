<?php
/**
 * NotificationTemplate Class
 * Manajemen template notifikasi
 */
class NotificationTemplate {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll(string $type = ''): array {
        $where = $type ? "WHERE type = :type" : '';
        $stmt = $this->db->prepare("SELECT * FROM notification_templates {$where} ORDER BY is_default DESC, name ASC");
        if ($type) $stmt->bindValue(':type', $type);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM notification_templates WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function getDefault(string $type = 'payment'): ?array {
        $stmt = $this->db->prepare("SELECT * FROM notification_templates WHERE type = :type AND is_default = 1 LIMIT 1");
        $stmt->execute(['type' => $type]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare("
            INSERT INTO notification_templates (name, description, subject, message, type, is_default)
            VALUES (:name, :description, :subject, :message, :type, :is_default)
        ");
        $stmt->execute([
            'name'        => $data['name'],
            'description' => $data['description'] ?? null,
            'subject'     => $data['subject'] ?? null,
            'message'     => $data['message'],
            'type'        => $data['type'] ?? 'payment',
            'is_default'  => $data['is_default'] ?? 0,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $stmt = $this->db->prepare("
            UPDATE notification_templates
            SET name = :name, description = :description, subject = :subject,
                message = :message, type = :type
            WHERE id = :id
        ");
        return $stmt->execute([
            'id'          => $id,
            'name'        => $data['name'],
            'description' => $data['description'] ?? null,
            'subject'     => $data['subject'] ?? null,
            'message'     => $data['message'],
            'type'        => $data['type'] ?? 'payment',
        ]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM notification_templates WHERE id = :id AND is_default = 0");
        return $stmt->execute(['id' => $id]);
    }
}
