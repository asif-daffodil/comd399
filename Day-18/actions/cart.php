<?php

require __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();

$action = (string) ($_POST['action'] ?? '');
$redirectBack = safe_customer_return_path($_POST['redirect_back'] ?? 'cart.php');
$isAjax = expects_json();

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    unset($_SESSION['coupon_code']);
    if ($isAjax) {
        json_response(['ok' => true, 'cart_count' => 0, 'message' => 'Your cart has been cleared.']);
    }
    set_flash('success', 'Your cart has been cleared.');
    redirect('cart.php');
}

if ($action === 'remove_coupon') {
    unset($_SESSION['coupon_code']);
    set_flash('info', 'Promo code removed.');
    redirect($redirectBack === 'checkout.php' ? 'checkout.php' : 'cart.php');
}

if ($action === 'apply_coupon') {
    $cartData = sync_cart_with_db($pdo);
    $code = strtoupper(trim((string) ($_POST['coupon_code'] ?? '')));
    $eval = evaluate_coupon($pdo, $code, $cartData['subtotal_cents']);
    if (!$eval['valid']) {
        unset($_SESSION['coupon_code']);
        set_flash('error', (string) $eval['error']);
    } else {
        $_SESSION['coupon_code'] = $eval['coupon']['code'];
        set_flash('success', 'Promo code ' . $eval['coupon']['code'] . ' applied!');
    }
    redirect($redirectBack === 'checkout.php' ? 'checkout.php' : 'cart.php');
}

$productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($action === 'remove' && $productId) {
    unset($_SESSION['cart'][$productId]);
    if (empty($_SESSION['cart'])) {
        unset($_SESSION['coupon_code']);
    }
    if ($isAjax) {
        json_response(['ok' => true, 'cart_count' => cart_count(), 'message' => 'Product removed from your cart.']);
    }
    set_flash('success', 'Product removed from your cart.');
    redirect($redirectBack === 'index.php' ? 'cart.php' : $redirectBack);
}

if (!$productId || !in_array($action, ['add', 'set_quantity'], true)) {
    if ($isAjax) {
        json_response(['ok' => false, 'cart_count' => cart_count(), 'message' => 'That cart action is not valid.'], 422);
    }
    set_flash('error', 'That cart action is not valid.');
    redirect('cart.php');
}

$statement = $pdo->prepare('SELECT id, name, stock FROM products WHERE id = :id AND is_active = 1');
$statement->execute(['id' => $productId]);
$product = $statement->fetch();
if (!$product) {
    unset($_SESSION['cart'][$productId]);
    if ($isAjax) {
        json_response(['ok' => false, 'cart_count' => cart_count(), 'message' => 'This product is no longer available.'], 404);
    }
    set_flash('error', 'This product is no longer available.');
    redirect('cart.php');
}

$_SESSION['cart'] ??= [];
if ($action === 'add') {
    $addQtyRaw = $_POST['quantity'] ?? '1';
    $addQty = filter_var($addQtyRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 999]]);
    if (!$addQty) {
        if ($isAjax) {
            json_response(['ok' => false, 'cart_count' => cart_count(), 'message' => 'Enter a valid quantity.'], 422);
        }
        set_flash('error', 'Enter a valid quantity.');
        redirect($redirectBack);
    }

    $currentQuantity = (int) ($_SESSION['cart'][$productId] ?? 0);
    $newQuantity = $currentQuantity + $addQty;
    if ($newQuantity > (int) $product['stock']) {
        $msg = (int) $product['stock'] === 0
            ? $product['name'] . ' is out of stock.'
            : 'Only ' . (int) $product['stock'] . ' unit(s) of ' . $product['name'] . ' are available.';
        if ($isAjax) {
            json_response(['ok' => false, 'cart_count' => cart_count(), 'message' => $msg], 409);
        }
        set_flash('error', $msg);
        redirect($redirectBack);
    }

    $_SESSION['cart'][$productId] = $newQuantity;
    $msg = $product['name'] . ' added to your cart.';
    if ($isAjax) {
        json_response(['ok' => true, 'cart_count' => cart_count(), 'message' => $msg]);
    }
    set_flash('success', $msg);
    redirect($redirectBack === 'index.php' ? 'cart.php' : $redirectBack);
}

$quantityValue = (string) ($_POST['quantity'] ?? '');
if (!ctype_digit($quantityValue)) {
    set_flash('error', 'Enter a valid quantity.');
    redirect('cart.php');
}
$quantity = (int) $quantityValue;
if ($quantity === 0) {
    unset($_SESSION['cart'][$productId]);
    if (empty($_SESSION['cart'])) {
        unset($_SESSION['coupon_code']);
    }
} elseif ($quantity > (int) $product['stock']) {
    set_flash('error', 'Only ' . (int) $product['stock'] . ' unit(s) are currently available.');
    redirect('cart.php');
} else {
    $_SESSION['cart'][$productId] = $quantity;
}
set_flash('success', $quantity === 0 ? 'Product removed from your cart.' : 'Cart quantity updated.');
redirect('cart.php');
