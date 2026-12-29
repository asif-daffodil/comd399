<?php
require __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();
$wasAdmin = ($_SESSION['user']['role'] ?? '') === 'admin';
$_SESSION = [];
session_regenerate_id(true);
set_flash('success', 'You have signed out.');
redirect($wasAdmin ? 'admin/login.php' : 'index.php');
