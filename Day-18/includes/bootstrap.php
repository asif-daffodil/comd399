<?php

declare(strict_types=1);

$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'httponly' => true,
    'secure' => $isHttps,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$scriptDirectory = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')));
if ($scriptDirectory === '.' || $scriptDirectory === '/') {
    $scriptDirectory = '';
}
if (preg_match('~/(admin|actions)$~', $scriptDirectory)) {
    $scriptDirectory = preg_replace('~/(admin|actions)$~', '', $scriptDirectory);
}
define('APP_BASE', rtrim((string) $scriptDirectory, '/'));
define('APP_ROOT', dirname(__DIR__));

$databaseConfig = require __DIR__ . '/../config/database.php';
$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $databaseConfig['host'],
    $databaseConfig['port'],
    $databaseConfig['database']
);

try {
    $pdo = new PDO($dsn, $databaseConfig['username'], $databaseConfig['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    error_log('Shopverse database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Database connection failed. Start MySQL and import database/setup.sql. Check config/database.php or your DB_* environment variables.');
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function expects_json(): bool
{
    $requestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
    return $requestedWith === 'xmlhttprequest' || str_contains($accept, 'application/json');
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

function verify_csrf(): void
{
    $token = (string) ($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($token === '' || !hash_equals((string) ($_SESSION['_csrf'] ?? ''), $token)) {
        if (expects_json()) {
            json_response(['ok' => false, 'message' => 'Your session expired. Reload the page and try again.'], 419);
        }
        http_response_code(419);
        exit('Your session expired. Reload the page and try again.');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

function redirect(string $path): never
{
    header('Location: ' . app_url($path));
    exit;
}

function app_url(string $path = ''): string
{
    return APP_BASE . '/' . ltrim($path, '/');
}

function is_customer_logged_in(): bool
{
    return !empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'customer';
}

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin';
}

function safe_customer_return_path(mixed $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return 'index.php';
    }
    $allowedExact = [
        'index.php',
        'cart.php',
        'checkout.php',
        'orders.php',
        'wishlist.php',
        'account.php',
    ];
    if (in_array($path, $allowedExact, true)) {
        return $path;
    }
    if (preg_match('/^product\.php\?id=[1-9]\d*$/', $path)) {
        return $path;
    }
    if (preg_match('/^order-detail\.php\?id=[1-9]\d*$/', $path)) {
        return $path;
    }

    return 'index.php';
}

function require_login(string $returnTo = ''): void
{
    if (!is_customer_logged_in()) {
        if (is_admin_logged_in()) {
            set_flash('info', 'Please sign in with a customer account to use customer features.');
            redirect('admin/index.php');
        }
        set_flash('info', 'Please sign in to continue.');
        $safeReturn = safe_customer_return_path($returnTo);
        $suffix = $safeReturn !== 'index.php' ? '?return_to=' . rawurlencode($safeReturn) : '';
        redirect('login.php' . $suffix);
    }
}

function require_admin(): void
{
    if (!is_admin_logged_in()) {
        set_flash('error', 'Admin access is required.');
        redirect('admin/login.php');
    }
}

function cart_count(): int
{
    $total = 0;
    foreach ($_SESSION['cart'] ?? [] as $qty) {
        $q = (int) $qty;
        if ($q > 0) {
            $total += $q;
        }
    }
    return $total;
}

function money(int|float|string $amount): string
{
    return '$' . number_format((float) $amount, 2);
}

require __DIR__ . '/store.php';
