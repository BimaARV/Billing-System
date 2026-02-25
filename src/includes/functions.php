<?php
/**
 * Helper Functions
 * Fungsi-fungsi utilitas umum
 */

/**
 * Escape output untuk mencegah XSS
 */
function clean(mixed $data): string {
    if (is_array($data)) {
        return array_map('clean', $data);
    }
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

/**
 * Format rupiah
 */
function formatRupiah(float $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

/**
 * Format tanggal Indonesia
 */
function formatDate(string $date): string {
    if (empty($date)) return '-';
    $bulan = [
        1=>'Jan', 2=>'Feb', 3=>'Mar', 4=>'Apr', 5=>'Mei', 6=>'Jun',
        7=>'Jul', 8=>'Agu', 9=>'Sep', 10=>'Okt', 11=>'Nov', 12=>'Des'
    ];
    $ts = strtotime($date);
    if (!$ts) return $date;
    return date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

/**
 * Cek apakah invoice overdue
 */
function isOverdue(string $dueDate, string $status): bool {
    return $status === 'unpaid' && strtotime($dueDate) < time();
}

/**
 * Generate CSRF token
 */
function getCsrfToken(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validasi CSRF token
 */
function validateCsrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Redirect
 */
function redirect(string $url): never {
    header("Location: {$url}");
    exit;
}

/**
 * Flash message
 */
function setFlash(string $type, string $message): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Response JSON
 */
function jsonResponse(array $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Sanitize input
 */
function sanitize(string $input): string {
    return trim(strip_tags($input));
}

/**
 * Pagination helper
 */
function paginate(int $total, int $page, int $limit): array {
    $totalPages = (int) ceil($total / $limit);
    return [
        'total'       => $total,
        'page'        => $page,
        'limit'       => $limit,
        'total_pages' => $totalPages,
        'has_prev'    => $page > 1,
        'has_next'    => $page < $totalPages,
    ];
}

/**
 * App URL helper
 */
function appUrl(string $path = ''): string {
    $base = rtrim(getenv('APP_URL') ?: 'http://localhost:8080', '/');
    return $base . '/' . ltrim($path, '/');
}
