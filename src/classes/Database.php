<?php
/**
 * Database Connection Class
 * Singleton pattern untuk koneksi database
 */
class Database {
    private static ?Database $instance = null;
    private ?PDO $conn = null;

    private function __construct() {}

    /**
     * Get singleton instance
     */
    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get PDO connection
     */
    public function getConnection(): PDO {
        if ($this->conn === null) {
            $this->connect();
        }
        return $this->conn;
    }

    /**
     * Buat koneksi ke database
     */
    private function connect(): void {
        $host = getenv('DB_HOST') ?: 'db';
        $name = getenv('DB_NAME') ?: 'billing_db';
        $user = getenv('DB_USER') ?: 'billing_user';
        $pass = getenv('DB_PASS') ?: '';
        $port = getenv('DB_PORT') ?: '3306';

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

        try {
            $this->conn = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            Logger::error("Database connection failed: " . $e->getMessage());
            throw new RuntimeException("Database connection failed");
        }
    }

    // Cegah cloning
    private function __clone() {}
}
