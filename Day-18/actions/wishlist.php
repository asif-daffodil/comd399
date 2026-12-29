<?php

require __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();

if (!is_customer_logged_in()) {
    $returnTo = safe_customer_return_path($_POST['return_to'] ?? 'index.php');
    if (expects_json()) {
        set_flash('info', 'Sign in to save items to your wishlist.');
        json_response([
            'ok' => false,
            'message' => 'Sign in to save items to your wishlist.',
            'redirect' => app_url('login.php?return_to=' . rawurlencode($returnTo)),
        ], 401);
    }
    set_flash('info', 'Sign in to save items to your wishlist.');
    redirect('login.php?return_to=' . rawurlencode($returnTo));
}

$productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$returnTo = safe_customer_return_path($_POST['return_to'] ?? 'wishlist.php');
if (!$productId) {
    if (expects_json()) {
        json_response(['ok' => false, 'message' => 'Invalid product selected.'], 422);
    }
    set_flash('error', 'Invalid product selected.');
    redirect($returnTo);
}

$userId = (int) $_SESSION['user']['id'];
$existsStmt = $pdo->prepare('SELECT id FROM products WHERE id = :id AND is_active = 1');
$existsStmt->execute(['id' => $productId]);
if (!$existsStmt->fetchColumn()) {
    if (expects_json()) {
        json_response(['ok' => false, 'message' => 'Product is unavailable.'], 404);
    }
    set_flash('error', 'Product is unavailable.');
    redirect($returnTo);
}

$checkStmt = $pdo->prepare('SELECT id FROM wishlists WHERE user_id = :user_id AND product_id = :product_id');
$checkStmt->execute(['user_id' => $userId, 'product_id' => $productId]);
$existingId = $checkStmt->fetchColumn();

if ($existingId) {
    $delStmt = $pdo->prepare('DELETE FROM wishlists WHERE id = :id');
    $delStmt->execute(['id' => (int) $existingId]);
    $inWishlist = false;
    $message = 'Removed from your wishlist.';
} else {
    $insStmt = $pdo->prepare('INSERT INTO wishlists (user_id, product_id) VALUES (:user_id, :product_id)');
    $insStmt->execute(['user_id' => $userId, 'product_id' => $productId]);
    $inWishlist = true;
    $message = 'Saved to your wishlist.';
}

$count = wishlist_count($pdo);
if (expects_json()) {
    json_response([
        'ok' => true,
        'in_wishlist' => $inWishlist,
        'wishlist_count' => $count,
        'message' => $message,
    ]);
}

set_flash('success', $message);
redirect($returnTo);
