<?php

require __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();
require_login('checkout.php');

$recipientName = trim((string) ($_POST['recipient_name'] ?? ''));
$customerEmail = filter_var(trim((string) ($_POST['customer_email'] ?? '')), FILTER_VALIDATE_EMAIL);
$phone = trim((string) ($_POST['phone'] ?? ''));
$address = trim((string) ($_POST['address'] ?? ''));
$city = trim((string) ($_POST['city'] ?? ''));
$postalCode = trim((string) ($_POST['postal_code'] ?? ''));
$country = trim((string) ($_POST['country'] ?? ''));
$notes = trim((string) ($_POST['notes'] ?? ''));
$paymentMethod = (string) ($_POST['payment_method'] ?? 'cod');
$saveAddress = isset($_POST['save_address']);

$checkoutDetails = [
    'recipient_name' => $recipientName,
    'customer_email' => trim((string) ($_POST['customer_email'] ?? '')),
    'phone' => $phone,
    'address' => $address,
    'city' => $city,
    'postal_code' => $postalCode,
    'country' => $country,
    'notes' => $notes,
    'payment_method' => $paymentMethod,
];

$checkoutError = null;
if ($recipientName === '' || mb_strlen($recipientName) > 120) {
    $checkoutError = 'Enter a recipient name of up to 120 characters.';
} elseif (!$customerEmail || strlen($customerEmail) > 190) {
    $checkoutError = 'Enter a valid contact email address.';
} elseif ($phone === '' || mb_strlen($phone) > 40) {
    $checkoutError = 'Enter a phone number of up to 40 characters.';
} elseif ($address === '' || mb_strlen($address) > 255) {
    $checkoutError = 'Enter a street address of up to 255 characters.';
} elseif ($city === '' || mb_strlen($city) > 100) {
    $checkoutError = 'Enter a city or district of up to 100 characters.';
} elseif ($postalCode === '' || mb_strlen($postalCode) > 40) {
    $checkoutError = 'Enter a postal code of up to 40 characters.';
} elseif ($country === '' || mb_strlen($country) > 100) {
    $checkoutError = 'Enter a country of up to 100 characters.';
} elseif (mb_strlen($notes) > 500) {
    $checkoutError = 'Delivery notes must be 500 characters or fewer.';
} elseif (!in_array($paymentMethod, ['cod', 'card_demo', 'mobile_demo'], true)) {
    $checkoutError = 'Choose a valid payment method.';
}

if ($checkoutError !== null) {
    $_SESSION['_old_checkout'] = $checkoutDetails;
    set_flash('error', $checkoutError);
    redirect('checkout.php');
}

$cart = $_SESSION['cart'] ?? [];
if (!$cart) {
    set_flash('error', 'Your cart is empty.');
    redirect('cart.php');
}

$pdo->beginTransaction();
try {
    $lines = [];
    $subtotalCents = 0;
    $selectProduct = $pdo->prepare('SELECT id, name, image_url, price, stock FROM products WHERE id = :id AND is_active = 1 FOR UPDATE');

    foreach ($cart as $id => $quantity) {
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$quantity) {
            throw new RuntimeException('Your cart has an invalid quantity. Please review it and try again.');
        }
        $selectProduct->execute(['id' => (int) $id]);
        $product = $selectProduct->fetch();
        if (!$product || (int) $product['stock'] < $quantity) {
            throw new RuntimeException('A product in your cart is no longer available in that quantity. Please review your cart.');
        }
        $subtotalCents += (int) round((float) $product['price'] * 100) * $quantity;
        $lines[] = ['product' => $product, 'quantity' => $quantity];
    }

    if ($subtotalCents < 1) {
        throw new RuntimeException('Your cart total must be greater than zero.');
    }

    $sessionCoupon = $_SESSION['coupon_code'] ?? null;
    $totals = calculate_order_totals($pdo, $subtotalCents, $sessionCoupon, true);
    if ($sessionCoupon && $totals['coupon'] === null) {
        unset($_SESSION['coupon_code']);
        throw new RuntimeException($totals['coupon_error'] ?: 'Your promo code is no longer valid.');
    }

    $appliedCouponCode = $totals['coupon']['code'] ?? null;
    $paymentStatus = $paymentMethod === 'cod' ? 'unpaid' : 'paid_demo';

    $orderStatement = $pdo->prepare(
        'INSERT INTO orders
            (order_number, user_id, subtotal, discount_amount, shipping_fee, total, coupon_code, payment_method, payment_status,
             recipient_name, customer_email, phone, address, city, postal_code, country, notes)
         VALUES
            ("", :user_id, :subtotal, :discount_amount, :shipping_fee, :total, :coupon_code, :payment_method, :payment_status,
             :recipient_name, :customer_email, :phone, :address, :city, :postal_code, :country, :notes)'
    );
    $orderStatement->execute([
        'user_id' => (int) $_SESSION['user']['id'],
        'subtotal' => number_format($totals['subtotal_cents'] / 100, 2, '.', ''),
        'discount_amount' => number_format($totals['discount_cents'] / 100, 2, '.', ''),
        'shipping_fee' => number_format($totals['shipping_cents'] / 100, 2, '.', ''),
        'total' => number_format($totals['total_cents'] / 100, 2, '.', ''),
        'coupon_code' => $appliedCouponCode,
        'payment_method' => $paymentMethod,
        'payment_status' => $paymentStatus,
        'recipient_name' => $recipientName,
        'customer_email' => $customerEmail,
        'phone' => $phone,
        'address' => $address,
        'city' => $city,
        'postal_code' => $postalCode,
        'country' => $country,
        'notes' => $notes,
    ]);

    $orderId = (int) $pdo->lastInsertId();
    $orderNumber = generate_order_number($orderId);
    $pdo->prepare('UPDATE orders SET order_number = :order_number WHERE id = :id')
        ->execute(['order_number' => $orderNumber, 'id' => $orderId]);

    if ($totals['coupon']) {
        $couponBump = $pdo->prepare(
            'UPDATE coupons SET used_count = used_count + 1
             WHERE id = :id AND (max_uses IS NULL OR used_count < max_uses)'
        );
        $couponBump->execute(['id' => (int) $totals['coupon']['id']]);
        if ($couponBump->rowCount() !== 1) {
            throw new RuntimeException('That promo code just reached its usage limit.');
        }
    }

    $itemStatement = $pdo->prepare(
        'INSERT INTO order_items (order_id, product_id, product_name, product_image, quantity, unit_price)
         VALUES (:order_id, :product_id, :product_name, :product_image, :quantity, :unit_price)'
    );
    $stockStatement = $pdo->prepare(
        'UPDATE products SET stock = stock - :quantity_to_subtract WHERE id = :id AND stock >= :quantity_available'
    );

    foreach ($lines as $line) {
        $product = $line['product'];
        $quantity = $line['quantity'];
        $itemStatement->execute([
            'order_id' => $orderId,
            'product_id' => (int) $product['id'],
            'product_name' => $product['name'],
            'product_image' => $product['image_url'],
            'quantity' => $quantity,
            'unit_price' => $product['price'],
        ]);
        $stockStatement->execute([
            'quantity_to_subtract' => $quantity,
            'id' => (int) $product['id'],
            'quantity_available' => $quantity,
        ]);
        if ($stockStatement->rowCount() !== 1) {
            throw new RuntimeException('Stock changed while placing your order. Please try again.');
        }
    }

    if ($saveAddress) {
        $pdo->prepare(
            'UPDATE users SET phone = :phone, address = :address, city = :city, postal_code = :postal_code, country = :country
             WHERE id = :id'
        )->execute([
            'phone' => $phone,
            'address' => $address,
            'city' => $city,
            'postal_code' => $postalCode,
            'country' => $country,
            'id' => (int) $_SESSION['user']['id'],
        ]);
    }

    $pdo->commit();
    $_SESSION['cart'] = [];
    unset($_SESSION['coupon_code']);
    redirect('order-success.php?id=' . $orderId);
} catch (RuntimeException $exception) {
    $pdo->rollBack();
    $_SESSION['_old_checkout'] = $checkoutDetails;
    set_flash('error', $exception->getMessage());
    redirect('checkout.php');
} catch (PDOException $exception) {
    $pdo->rollBack();
    error_log('Shopverse checkout failed: ' . $exception->getMessage());
    $_SESSION['_old_checkout'] = $checkoutDetails;
    set_flash('error', 'We could not save your order. Your cart is still available; please try again.');
    redirect('checkout.php');
}
