<?php
require __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();

$portal = (string) ($_POST['portal'] ?? '');
$returnTo = safe_customer_return_path($_POST['return_to'] ?? null);
$rawEmail = trim((string) ($_POST['email'] ?? ''));
$email = filter_var($rawEmail, FILTER_VALIDATE_EMAIL);
$password = (string) ($_POST['password'] ?? '');

$loginBase = $portal === 'admin' ? 'admin/login.php' : 'login.php';
$loginPath = ($portal === 'customer' && $returnTo !== 'index.php')
    ? $loginBase . '?return_to=' . rawurlencode($returnTo)
    : $loginBase;

if (!in_array($portal, ['customer', 'admin'], true) || !$email || $password === '') {
    $_SESSION['_old_login_email'] = $rawEmail;
    set_flash('error', 'Enter a valid email address and password.');
    redirect($loginPath);
}

$statement = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = :email LIMIT 1');
$statement->execute(['email' => $email]);
$user = $statement->fetch();

if (!$user || $user['role'] !== $portal || !password_verify($password, $user['password'])) {
    $_SESSION['_old_login_email'] = $rawEmail;
    set_flash('error', 'The email or password is incorrect.');
    redirect($loginPath);
}

session_regenerate_id(true);
$_SESSION['user'] = [
    'id' => (int) $user['id'],
    'name' => $user['name'],
    'email' => $user['email'],
    'role' => $user['role'],
];
set_flash('success', $portal === 'admin' ? 'Admin sign-in successful.' : 'Welcome back, ' . explode(' ', $user['name'])[0] . '!');
redirect($portal === 'admin' ? 'admin/index.php' : $returnTo);
