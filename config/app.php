<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
define('APP_NAME', 'Mango Monitoring');
define('BASE_URL', '/mango-monitoring'); // Sesuaikan jika nama folder/URL berbeda.
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/mango');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024);

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function redirect(string $path): void {
    header('Location: ' . $path);
    exit;
}
function is_logged_in(): bool {
    return isset($_SESSION['user']);
}
function require_login(): void {
    if (!is_logged_in()) {
        redirect('login.php');
    }
}
function json_response(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
