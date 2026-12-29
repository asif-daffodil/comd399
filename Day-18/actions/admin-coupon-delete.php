<?php

require __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();

$couponId = filter_var($_POST['coupon_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$couponId) {
    set_flash('error', 'Choose a valid coupon.');
    redirect('admin/coupons.php');
}

$pdo->prepare('DELETE FROM coupons WHERE id = :id')->execute(['id' => $couponId]);
set_flash('success', 'Coupon deleted.');
redirect('admin/coupons.php');
