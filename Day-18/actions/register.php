<?php
require __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();

$name = trim((string) ($_POST['name'] ?? ''));
$rawEmail = trim((string) ($_POST['email'] ?? ''));
$email = filter_var($rawEmail, FILTER_VALIDATE_EMAIL);
$password = (string) ($_POST['password'] ?? '');
$returnTo = safe_customer_return_path($_POST['return_to'] ?? null);
$registerPath = $returnTo !== 'index.php' ? 'register.php?return_to=' . rawurlencode($returnTo) : 'register.php';

if (mb_strlen($name) < 2 || mb_strlen($name) > 120 || !$email || strlen($password) < 8) {
    $_SESSION['_old_register'] = ['name' => $name, 'email' => $rawEmail];
    set_flash('error', 'Check your name, email, and password. Passwords need at least 8 characters.');
    redirect($registerPath);
}

$statement = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, "customer")');
try {
    $statement->execute(['name' => $name, 'email' => $email, 'password' => password_hash($password, PASSWORD_DEFAULT)]);
} catch (PDOException $exception) {
    if ($exception->getCode() !== '23000') {
        throw $exception;
    }
    $_SESSION['_old_register'] = ['name' => $name, 'email' => $rawEmail];
    set_flash('error', 'An account already uses that email address.');
    redirect($registerPath);
}

session_regenerate_id(true);
$_SESSION['user'] = [
    'id' => (int) $pdo->lastInsertId(),
    'name' => $name,
    'email' => $email,
    'role' => 'customer',
];
set_flash('success', 'Your account is ready. Happy shopping!');
redirect($returnTo);
