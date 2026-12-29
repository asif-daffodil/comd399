<?php

require __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();

$productIdValue = (string) ($_POST['product_id'] ?? '');
$productId = $productIdValue === '' ? null : filter_var(
    $productIdValue,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$name = trim((string) ($_POST['name'] ?? ''));
$skuRaw = strtoupper(trim((string) ($_POST['sku'] ?? '')));
$sku = $skuRaw === '' ? null : $skuRaw;
$description = trim((string) ($_POST['description'] ?? ''));
$price = trim((string) ($_POST['price'] ?? ''));
$compareAtRaw = trim((string) ($_POST['compare_at_price'] ?? ''));
$compareAtPrice = $compareAtRaw === '' ? null : $compareAtRaw;
$imageUrl = trim((string) ($_POST['image_url'] ?? ''));
$category = trim((string) ($_POST['category'] ?? ''));
$stockValue = (string) ($_POST['stock'] ?? '');
$stock = filter_var($stockValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
$isFeatured = isset($_POST['is_featured']) ? 1 : 0;
$isActive = isset($_POST['is_active']) ? 1 : 0;

$oldValues = [
    'sku' => $skuRaw,
    'name' => $name,
    'description' => $description,
    'price' => $price,
    'compare_at_price' => $compareAtRaw,
    'image_url' => $imageUrl,
    'category' => $category,
    'stock' => $stockValue,
    'is_featured' => $isFeatured,
    'is_active' => $isActive,
];

$uploadResult = handle_product_image_upload($_FILES['image_file'] ?? []);
if (!$uploadResult['ok']) {
    $_SESSION['_old_product'] = $oldValues;
    $_SESSION['_old_product_id'] = $productId;
    set_flash('error', (string) $uploadResult['error']);
    redirect('admin/products.php' . ($productId ? '?edit_product=' . $productId : '') . '#product-form');
}

if ($uploadResult['path'] !== null) {
    $imageUrl = $uploadResult['path'];
    $oldValues['image_url'] = $imageUrl;
}

$error = null;
if ($productIdValue !== '' && !$productId) {
    $error = 'The product identifier is invalid.';
} elseif ($name === '' || mb_strlen($name) > 180) {
    $error = 'Product name is required and must be 180 characters or fewer.';
} elseif ($sku !== null && (mb_strlen($sku) > 64 || !preg_match('/^[A-Z0-9._-]+$/', $sku))) {
    $error = 'SKU may contain only letters, numbers, dots, underscores, or hyphens (up to 64 chars).';
} elseif ($description === '' || strlen($description) > 65535) {
    $error = 'Product description is required and must be 65,535 bytes or fewer.';
} elseif (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $price) || (float) $price <= 0) {
    $error = 'Enter a sale price greater than zero with up to two decimal places.';
} elseif ($compareAtPrice !== null && (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $compareAtPrice) || (float) $compareAtPrice <= (float) $price)) {
    $error = 'Original / compare-at price must be greater than the sale price.';
} elseif (!is_valid_image_location($imageUrl)) {
    $error = 'Provide a valid http/https image URL or upload a JPG, PNG, or WEBP image.';
} elseif ($category === '' || mb_strlen($category) > 80) {
    $error = 'Product category is required and must be 80 characters or fewer.';
} elseif ($stock === false || $stock > 4294967295) {
    $error = 'Stock must be a whole number between 0 and 4,294,967,295.';
}

if ($error !== null) {
    $_SESSION['_old_product'] = $oldValues;
    $_SESSION['_old_product_id'] = $productId;
    set_flash('error', $error);
    redirect('admin/products.php' . ($productId ? '?edit_product=' . $productId : '') . '#product-form');
}

try {
    if ($productId) {
        $statement = $pdo->prepare(
            'UPDATE products
             SET sku = :sku, name = :name, description = :description, price = :price, compare_at_price = :compare_at_price,
                 image_url = :image_url, category = :category, stock = :stock,
                 is_featured = :is_featured, is_active = :is_active
             WHERE id = :id'
        );
        $statement->execute([
            'sku' => $sku,
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'compare_at_price' => $compareAtPrice,
            'image_url' => $imageUrl,
            'category' => $category,
            'stock' => $stock,
            'is_featured' => $isFeatured,
            'is_active' => $isActive,
            'id' => $productId,
        ]);
        if ($statement->rowCount() === 0) {
            $exists = $pdo->prepare('SELECT 1 FROM products WHERE id = :id');
            $exists->execute(['id' => $productId]);
            if (!$exists->fetchColumn()) {
                set_flash('error', 'That product no longer exists.');
                redirect('admin/products.php');
            }
        }
        set_flash('success', 'Product updated successfully.');
    } else {
        $statement = $pdo->prepare(
            'INSERT INTO products (sku, name, description, price, compare_at_price, image_url, category, stock, is_featured, is_active)
             VALUES (:sku, :name, :description, :price, :compare_at_price, :image_url, :category, :stock, :is_featured, :is_active)'
        );
        $statement->execute([
            'sku' => $sku,
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'compare_at_price' => $compareAtPrice,
            'image_url' => $imageUrl,
            'category' => $category,
            'stock' => $stock,
            'is_featured' => $isFeatured,
            'is_active' => $isActive,
        ]);
        set_flash('success', 'Product added successfully.');
    }
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        $_SESSION['_old_product'] = $oldValues;
        $_SESSION['_old_product_id'] = $productId;
        set_flash('error', 'Another product already uses that SKU.');
        redirect('admin/products.php' . ($productId ? '?edit_product=' . $productId : '') . '#product-form');
    }
    error_log('Shopverse product save failed: ' . $exception->getMessage());
    $_SESSION['_old_product'] = $oldValues;
    $_SESSION['_old_product_id'] = $productId;
    set_flash('error', 'We could not save this product. Please try again.');
}

redirect('admin/products.php');
