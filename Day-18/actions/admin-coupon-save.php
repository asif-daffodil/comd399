<?php

require __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();

$couponIdRaw = (string) ($_POST['coupon_id'] ?? '');
$couponId = $couponIdRaw === '' ? null : filter_var($couponIdRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$code = strtoupper(trim((string) ($_POST['code'] ?? '')));
$description = trim((string) ($_POST['description'] ?? ''));
$discountType = (string) ($_POST['discount_type'] ?? 'percent');
$discountValue = trim((string) ($_POST['discount_value'] ?? ''));
$minOrderRaw = trim((string) ($_POST['min_order_amount'] ?? '0'));
$maxUsesRaw = trim((string) ($_POST['max_uses'] ?? ''));
$expiresRaw = trim((string) ($_POST['expires_at'] ?? ''));
$isActive = isset($_POST['is_active']) ? 1 : 0;

if ($code === '' || strlen($code) > 40 || !preg_match('/^[A-Z0-9_-]+$/', $code)) {
    set_flash('error', 'Promo code may only contain letters, numbers, underscores, and hyphens (up to 40 chars).');
    redirect('admin/coupons.php');
}
if (!in_array($discountType, ['percent', 'fixed'], true)) {
    set_flash('error', 'Choose a valid discount type.');
    redirect('admin/coupons.php');
}
if (!is_numeric($discountValue) || (float) $discountValue <= 0 || ($discountType === 'percent' && (float) $discountValue > 100)) {
    set_flash('error', $discountType === 'percent' ? 'Percentage discount must be between 0.01 and 100.' : 'Discount amount must be greater than zero.');
    redirect('admin/coupons.php');
}

$minOrder = ($minOrderRaw === '') ? 0.0 : (float) $minOrderRaw;
if ($minOrder < 0) {
    set_flash('error', 'Minimum order amount cannot be negative.');
    redirect('admin/coupons.php');
}
$maxUses = $maxUsesRaw === '' ? null : filter_var($maxUsesRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($maxUsesRaw !== '' && !$maxUses) {
    set_flash('error', 'Max uses must be a whole number of at least 1.');
    redirect('admin/coupons.php');
}

$expiresAt = null;
if ($expiresRaw !== '') {
    $ts = strtotime($expiresRaw);
    if ($ts === false) {
        set_flash('error', 'Enter a valid expiration date.');
        redirect('admin/coupons.php');
    }
    $expiresAt = date('Y-m-d H:i:s', $ts);
}

try {
    if ($couponId) {
        $stmt = $pdo->prepare(
            'UPDATE coupons
             SET code = :code, description = :description, discount_type = :discount_type,
                 discount_value = :discount_value, min_order_amount = :min_order_amount,
                 max_uses = :max_uses, expires_at = :expires_at, is_active = :is_active
             WHERE id = :id'
        );
        $stmt->execute([
            'code' => $code,
            'description' => $description,
            'discount_type' => $discountType,
            'discount_value' => number_format((float) $discountValue, 2, '.', ''),
            'min_order_amount' => number_format($minOrder, 2, '.', ''),
            'max_uses' => $maxUses,
            'expires_at' => $expiresAt,
            'is_active' => $isActive,
            'id' => $couponId,
        ]);
        set_flash('success', 'Coupon ' . $code . ' updated.');
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO coupons (code, description, discount_type, discount_value, min_order_amount, max_uses, expires_at, is_active)
             VALUES (:code, :description, :discount_type, :discount_value, :min_order_amount, :max_uses, :expires_at, :is_active)'
        );
        $stmt->execute([
            'code' => $code,
            'description' => $description,
            'discount_type' => $discountType,
            'discount_value' => number_format((float) $discountValue, 2, '.', ''),
            'min_order_amount' => number_format($minOrder, 2, '.', ''),
            'max_uses' => $maxUses,
            'expires_at' => $expiresAt,
            'is_active' => $isActive,
        ]);
        set_flash('success', 'Coupon ' . $code . ' created.');
    }
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        set_flash('error', 'A coupon with that code already exists.');
    } else {
        error_log('Coupon save failed: ' . $exception->getMessage());
        set_flash('error', 'Could not save coupon.');
    }
}

redirect('admin/coupons.php');
