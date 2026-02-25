<?php
/**
 * Announcement Class
 * Manajemen pengumuman broadcast
 */
class Announcement {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Ambil semua pengumuman
     */
    public function getAll(int $page = 1, int $limit = 20): array {
        $offset = ($page - 1) * $limit;
        $stmt = $this->db->prepare("
            SELECT a.*, 
                   COUNT(bl.id) as total_sent,
                   SUM(CASE WHEN bl.status = 'sent' THEN 1 ELSE 0 END) as success_count,
                   SUM(CASE WHEN bl.status = 'failed' THEN 1 ELSE 0 END) as failed_count
            FROM announcements a
            LEFT JOIN broadcast_logs bl ON a.id = bl.announcement_id
            GROUP BY a.id
            ORDER BY a.created_at DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Ambil pengumuman by ID
     */
    public function getById(int $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM announcements WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Buat pengumuman baru
     */
    public function create(array $data): int {
        $stmt = $this->db->prepare("
            INSERT INTO announcements (title, message, type, target, target_user_ids, send_via, status, scheduled_at, created_by)
            VALUES (:title, :message, :type, :target, :target_user_ids, :send_via, :status, :scheduled_at, :created_by)
        ");
        $stmt->execute([
            'title'           => $data['title'],
            'message'         => $data['message'],
            'type'            => $data['type'] ?? 'info',
            'target'          => $data['target'] ?? 'all',
            'target_user_ids' => $data['target_user_ids'] ?? null,
            'send_via'        => $data['send_via'] ?? 'both',
            'status'          => $data['status'] ?? 'draft',
            'scheduled_at'    => $data['scheduled_at'] ?? null,
            'created_by'      => $data['created_by'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Update status setelah dikirim
     */
    public function markAsSent(int $id): bool {
        $stmt = $this->db->prepare("
            UPDATE announcements SET status = 'sent', sent_at = NOW() WHERE id = :id
        ");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Ambil pengumuman terjadwal yang siap dikirim
     */
    public function getScheduledReady(): array {
        $stmt = $this->db->prepare("
            SELECT * FROM announcements 
            WHERE status = 'scheduled' AND scheduled_at <= NOW()
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Log broadcast
     */
    public function logBroadcast(int $announcementId, int $userId, string $type, string $status, ?string $error = null): void {
        $stmt = $this->db->prepare("
            INSERT INTO broadcast_logs (announcement_id, user_id, type, status, error_message)
            VALUES (:announcement_id, :user_id, :type, :status, :error_message)
        ");
        $stmt->execute([
            'announcement_id' => $announcementId,
            'user_id'         => $userId,
            'type'            => $type,
            'status'          => $status,
            'error_message'   => $error,
        ]);
    }

    /**
     * Stats pengumuman
     */
    public function getStats(int $id): array {
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
                type
            FROM broadcast_logs
            WHERE announcement_id = :id
            GROUP BY type
        ");
        $stmt->execute(['id' => $id]);
        return $stmt->fetchAll();
    }
}
