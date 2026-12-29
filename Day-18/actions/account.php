<?php

require __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();
require_login('account.php');

$userId = (int) $_SESSION['user']['id'];
$formType = (string) ($_POST['form_type'] ?? '');

if ($formType === 'profile') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    $city = trim((string) ($_POST['city'] ?? ''));
    $postalCode = trim((string) ($_POST['postal_code'] ?? ''));
    $country = trim((string) ($_POST['country'] ?? ''));

    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        set_flash('error', 'Name must be between 2 and 120 characters.');
        redirect('account.php');
    }
    if (mb_strlen($phone) > 40 || mb_strlen($address) > 255 || mb_strlen($city) > 100 || mb_strlen($postalCode) > 40 || mb_strlen($country) > 100) {
        set_flash('error', 'One or more address fields exceed their maximum length.');
        redirect('account.php');
    }

    $stmt = $pdo->prepare(
        'UPDATE users SET name = :name, phone = :phone, address = :address, city = :city, postal_code = :postal_code, country = :country
         WHERE id = :id'
    );
    $stmt->execute([
        'name' => $name,
        'phone' => $phone,
        'address' => $address,
        'city' => $city,
        'postal_code' => $postalCode,
        'country' => $country,
        'id' => $userId,
    ]);

    $_SESSION['user']['name'] = $name;
    set_flash('success', 'Your profile and address details were saved.');
    redirect('account.php');
}

if ($formType === 'password') {
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($newPassword === '' || strlen($newPassword) < 8) {
        set_flash('error', 'New password must be at least 8 characters long.');
        redirect('account.php');
    }
    if ($newPassword !== $confirmPassword) {
        set_flash('error', 'New password and confirmation do not match.');
        redirect('account.php');
    }

    $stmt = $pdo->prepare('SELECT password FROM users WHERE id = :id');
    $stmt->execute(['id' => $userId]);
    $hash = (string) $stmt->fetchColumn();

    if ($hash === '' || !password_verify($currentPassword, $hash)) {
        set_flash('error', 'Current password is incorrect.');
        redirect('account.php');
    }

    $pdo->prepare('UPDATE users SET password = :password WHERE id = :id')
        ->execute(['password' => password_hash($newPassword, PASSWORD_DEFAULT), 'id' => $userId]);

    set_flash('success', 'Your password has been updated.');
    redirect('account.php');
}

set_flash('error', 'Invalid form submission.');
redirect('account.php');
