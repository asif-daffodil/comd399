<?php

declare(strict_types=1);

const FREE_SHIPPING_THRESHOLD_CENTS = 5000;
const STANDARD_SHIPPING_FEE_CENTS = 599;

/**
 * Fetch cart items from DB, prune non-existent products from session, and compute subtotal.
 */
function sync_cart_with_db(PDO $pdo): array
{
    $cart = $_SESSION['cart'] ?? [];
    if (!is_array($cart) || $cart === []) {
        $_SESSION['cart'] = [];
        return ['items' => [], 'subtotal_cents' => 0, 'has_unavailable' => false];
    }

    $ids = [];
    foreach ($cart as $rawId => $rawQty) {
        $id = (int) $rawId;
        $qty = (int) $rawQty;
        if ($id > 0 && $qty > 0) {
            $ids[$id] = $qty;
        }
    }
    if ($ids === []) {
        $_SESSION['cart'] = [];
        return ['items' => [], 'subtotal_cents' => 0, 'has_unavailable' => false];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $statement = $pdo->prepare(
        "SELECT id, name, category, price, compare_at_price, image_url, stock, is_active
         FROM products WHERE id IN ($placeholders)"
    );
    $statement->execute(array_keys($ids));

    $productsById = [];
    foreach ($statement->fetchAll() as $product) {
        $productsById[(int) $product['id']] = $product;
    }

    $cleanedCart = [];
    $items = [];
    $subtotalCents = 0;
    $hasUnavailable = false;

    foreach ($ids as $id => $quantity) {
        $product = $productsById[$id] ?? null;
        if (!$product) {
            continue;
        }
        $cleanedCart[$id] = $quantity;
        $available = (int) $product['is_active'] === 1 && (int) $product['stock'] >= $quantity;
        if (!$available) {
            $hasUnavailable = true;
        } else {
            $subtotalCents += (int) round((float) $product['price'] * 100) * $quantity;
        }
        $product['quantity'] = $quantity;
        $product['available'] = $available;
        $product['line_total_cents'] = (int) round((float) $product['price'] * 100) * $quantity;
        $product['line_total'] = $product['line_total_cents'] / 100;
        $items[] = $product;
    }

    $_SESSION['cart'] = $cleanedCart;

    return [
        'items' => $items,
        'subtotal_cents' => $subtotalCents,
        'has_unavailable' => $hasUnavailable,
    ];
}

/**
 * Validate a coupon code against the database and subtotal.
 */
function evaluate_coupon(PDO $pdo, string $rawCode, int $subtotalCents, bool $forUpdate = false): array
{
    $code = strtoupper(trim($rawCode));
    if ($code === '') {
        return ['valid' => false, 'error' => 'Enter a coupon code.', 'coupon' => null, 'discount_cents' => 0];
    }

    $sql = 'SELECT id, code, description, discount_type, discount_value, min_order_amount, max_uses, used_count, expires_at, is_active
            FROM coupons WHERE code = :code LIMIT 1' . ($forUpdate ? ' FOR UPDATE' : '');
    $statement = $pdo->prepare($sql);
    $statement->execute(['code' => $code]);
    $coupon = $statement->fetch();

    if (!$coupon || (int) $coupon['is_active'] !== 1) {
        return ['valid' => false, 'error' => 'This promo code is invalid or inactive.', 'coupon' => null, 'discount_cents' => 0];
    }

    if ($coupon['expires_at'] !== null && strtotime((string) $coupon['expires_at']) < time()) {
        return ['valid' => false, 'error' => 'This promo code has expired.', 'coupon' => null, 'discount_cents' => 0];
    }

    if ($coupon['max_uses'] !== null && (int) $coupon['used_count'] >= (int) $coupon['max_uses']) {
        return ['valid' => false, 'error' => 'This promo code has reached its usage limit.', 'coupon' => null, 'discount_cents' => 0];
    }

    $minOrderCents = (int) round((float) $coupon['min_order_amount'] * 100);
    if ($subtotalCents < $minOrderCents) {
        return [
            'valid' => false,
            'error' => sprintf('Code %s requires a minimum subtotal of %s.', $coupon['code'], money($minOrderCents / 100)),
            'coupon' => null,
            'discount_cents' => 0,
        ];
    }

    $value = (float) $coupon['discount_value'];
    if ($coupon['discount_type'] === 'percent') {
        $discountCents = (int) round($subtotalCents * min(100.0, max(0.0, $value)) / 100);
    } else {
        $discountCents = (int) round(max(0.0, $value) * 100);
    }
    $discountCents = min($subtotalCents, max(0, $discountCents));

    return [
        'valid' => true,
        'error' => null,
        'coupon' => $coupon,
        'discount_cents' => $discountCents,
    ];
}

/**
 * Compute full cart/checkout pricing breakdown in cents.
 */
function calculate_order_totals(PDO $pdo, int $subtotalCents, ?string $couponCode = null, bool $forUpdate = false): array
{
    $discountCents = 0;
    $coupon = null;
    $couponError = null;

    if ($couponCode !== null && trim($couponCode) !== '' && $subtotalCents > 0) {
        $eval = evaluate_coupon($pdo, $couponCode, $subtotalCents, $forUpdate);
        if ($eval['valid']) {
            $coupon = $eval['coupon'];
            $discountCents = $eval['discount_cents'];
        } else {
            $couponError = $eval['error'];
        }
    }

    if ($subtotalCents <= 0) {
        $shippingCents = 0;
        $remainingForFree = FREE_SHIPPING_THRESHOLD_CENTS;
    } elseif ($subtotalCents >= FREE_SHIPPING_THRESHOLD_CENTS) {
        $shippingCents = 0;
        $remainingForFree = 0;
    } else {
        $shippingCents = STANDARD_SHIPPING_FEE_CENTS;
        $remainingForFree = FREE_SHIPPING_THRESHOLD_CENTS - $subtotalCents;
    }

    $totalCents = max(0, $subtotalCents - $discountCents + $shippingCents);

    return [
        'subtotal_cents' => $subtotalCents,
        'discount_cents' => $discountCents,
        'shipping_cents' => $shippingCents,
        'total_cents' => $totalCents,
        'coupon' => $coupon,
        'coupon_error' => $couponError,
        'free_shipping_remaining_cents' => $remainingForFree,
    ];
}

function wishlist_product_ids(PDO $pdo, ?int $userId): array
{
    if (!$userId || !is_customer_logged_in()) {
        return [];
    }
    $statement = $pdo->prepare('SELECT product_id FROM wishlists WHERE user_id = :user_id');
    $statement->execute(['user_id' => $userId]);
    $map = [];
    foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $productId) {
        $map[(int) $productId] = true;
    }
    return $map;
}

function wishlist_count(PDO $pdo): int
{
    if (!is_customer_logged_in()) {
        return 0;
    }
    $statement = $pdo->prepare('SELECT COUNT(*) FROM wishlists WHERE user_id = :user_id');
    $statement->execute(['user_id' => (int) $_SESSION['user']['id']]);
    return (int) $statement->fetchColumn();
}

function discount_percentage(int|float|string $price, mixed $compareAtPrice): ?int
{
    if ($compareAtPrice === null || $compareAtPrice === '') {
        return null;
    }
    $current = (float) $price;
    $original = (float) $compareAtPrice;
    if ($original <= 0 || $original <= $current) {
        return null;
    }
    $pct = (int) round((($original - $current) / $original) * 100);
    return $pct > 0 ? $pct : null;
}

function render_stars(float $rating, string $sizeClass = 'text-xs'): string
{
    $html = '<span class="inline-flex items-center gap-0.5 text-amber-400 ' . e($sizeClass) . '" aria-label="' . e(number_format($rating, 1)) . ' out of 5 stars">';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i - 0.25) {
            $html .= '<i class="fa-solid fa-star"></i>';
        } elseif ($rating >= $i - 0.75) {
            $html .= '<i class="fa-solid fa-star-half-stroke"></i>';
        } else {
            $html .= '<i class="fa-regular fa-star text-slate-300"></i>';
        }
    }
    $html .= '</span>';
    return $html;
}

function order_status_badge_classes(string $status): string
{
    return match ($status) {
        'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        'processing' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
        'shipped' => 'bg-violet-50 text-violet-700 ring-violet-600/20',
        'completed' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'cancelled' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
        default => 'bg-slate-100 text-slate-600 ring-slate-500/20',
    };
}

function payment_method_label(string $method): string
{
    return match ($method) {
        'cod' => 'Cash on Delivery',
        'card_demo' => 'Credit / Debit Card (Demo)',
        'mobile_demo' => 'Mobile Banking (Demo)',
        default => ucfirst(str_replace('_', ' ', $method)),
    };
}

function payment_status_badge(string $status): array
{
    return match ($status) {
        'paid_demo' => ['label' => 'Paid (Demo)', 'classes' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
        'refunded' => ['label' => 'Refunded', 'classes' => 'bg-slate-100 text-slate-600 ring-slate-500/20'],
        default => ['label' => 'Unpaid', 'classes' => 'bg-amber-50 text-amber-700 ring-amber-600/20'],
    };
}

function generate_order_number(int $orderId, ?string $createdAt = null): string
{
    $datePart = $createdAt ? date('Ymd', strtotime($createdAt)) : date('Ymd');
    return sprintf('SV-%s-%04d', $datePart, $orderId);
}

function is_valid_image_location(string $value): bool
{
    $value = trim($value);
    if ($value === '' || strlen($value) > 1000) {
        return false;
    }
    if (preg_match('#^uploads/products/[a-zA-Z0-9._-]+$#', $value) && !str_contains($value, '..')) {
        return true;
    }
    return filter_var($value, FILTER_VALIDATE_URL) !== false
        && in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true);
}

function handle_product_image_upload(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'error' => null];
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => null, 'error' => 'Image upload failed. Please try a smaller file.'];
    }
    if (($file['size'] ?? 0) > 3 * 1024 * 1024) {
        return ['ok' => false, 'path' => null, 'error' => 'Uploaded image must be 3 MB or smaller.'];
    }
    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['ok' => false, 'path' => null, 'error' => 'Invalid uploaded image file.'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName);
    $extMap = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($extMap[$mime])) {
        return ['ok' => false, 'path' => null, 'error' => 'Only JPG, PNG, and WEBP images are allowed.'];
    }
    $targetDir = APP_ROOT . '/uploads/products';
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return ['ok' => false, 'path' => null, 'error' => 'Could not create the product uploads directory.'];
    }
    $filename = 'prod-' . bin2hex(random_bytes(10)) . '.' . $extMap[$mime];
    $destination = $targetDir . '/' . $filename;
    if (!move_uploaded_file($tmpName, $destination)) {
        return ['ok' => false, 'path' => null, 'error' => 'Failed to save uploaded image.'];
    }
    return ['ok' => true, 'path' => 'uploads/products/' . $filename, 'error' => null];
}

function active_categories(PDO $pdo): array
{
    return $pdo->query(
        'SELECT category, COUNT(*) AS product_count
         FROM products
         WHERE is_active = 1
         GROUP BY category
         ORDER BY category'
    )->fetchAll();
}
