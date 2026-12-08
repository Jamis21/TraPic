<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/supabase_client.php';

ob_start();
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'samesite' => 'Lax',
    ]);
    session_start();
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $pdo->exec("SET time_zone = '+08:00'");
    $pdo->exec("CREATE TABLE IF NOT EXISTS messages (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,
        recipient_id INT NOT NULL,
        body TEXT NOT NULL,
        read_at DATETIME DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_messages_sender_recipient (sender_id, recipient_id, id),
        INDEX idx_messages_recipient_sender (recipient_id, sender_id, id),
        CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_messages_recipient FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Throwable $e) {
    error_log('TraPic database connection failed: ' . $e->getMessage());
    http_response_code(503);
    die('TraPic database is unavailable. Please check that Docker services are running and the database is ready.');
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): void {
    if (!user()) { header('Location: login.php'); exit; }
}
function require_admin(): void {
    require_login();
    if ((user()['role'] ?? 'user') !== 'admin') { header('Location: dashboard.php'); exit; }
}
function time_ago($dt): string {
    $timestamp = strtotime((string)$dt);
    if (!$timestamp) return '';
    $d = max(0, time() - $timestamp);
    if ($d < 60) return 'just now';
    if ($d < 3600) return floor($d / 60) . ' min ago';
    if ($d < 86400) { $h = floor($d / 3600); return $h . ' hour' . ($h > 1 ? 's' : '') . ' ago'; }
    $n = floor($d / 86400);
    return $n . ' day' . ($n > 1 ? 's' : '') . ' ago';
}
function photo($path, $alt = '', $cls = 'photo'): string {
    $safePath = (string)$path;
    if ($safePath !== '' && file_exists(__DIR__ . '/../' . $safePath)) {
        return '<img class="' . e($cls) . '" src="' . e($safePath) . '" alt="' . e($alt) . '">';
    }
    return '<div class="' . e($cls) . ' ph" role="img" aria-label="' . e($alt ?: 'Image unavailable') . '"></div>';
}
function avatar($name): string {
    $initial = function_exists('mb_substr') ? mb_substr((string)$name, 0, 1) : substr((string)$name, 0, 1);
    return '<span class="avatar">' . e(strtoupper($initial)) . '</span>';
}
