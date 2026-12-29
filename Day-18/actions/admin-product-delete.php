<?php

require __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();

$productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$productId) {
    set_flash('error', 'Choose a valid product to delete.');
    redirect('admin/products.php');
}

try {
    $pdo->beginTransaction();
    $productQuery = $pdo->prepare('SELECT id, image_url FROM products WHERE id = :id FOR UPDATE');
    $productQuery->execute(['id' => $productId]);
    $product = $productQuery->fetch();
    if (!$product) {
        $pdo->rollBack();
        set_flash('error', 'That product no longer exists.');
        redirect('admin/products.php');
    }

    $orderItemQuery = $pdo->prepare('SELECT EXISTS(SELECT 1 FROM order_items WHERE product_id = :id)');
    $orderItemQuery->execute(['id' => $productId]);
    if ((int) $orderItemQuery->fetchColumn() > 0) {
        $archive = $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = :id');
        $archive->execute(['id' => $productId]);
        $pdo->commit();
        set_flash('success', 'This product has past orders, so it was hidden from the store and kept in order history.');
    } else {
        $delete = $pdo->prepare('DELETE FROM products WHERE id = :id');
        $delete->execute(['id' => $productId]);
        $pdo->commit();

        $imagePath = (string) ($product['image_url'] ?? '');
        if (str_starts_with($imagePath, 'uploads/products/prod-')) {
            $fullPath = APP_ROOT . '/' . $imagePath;
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
        set_flash('success', 'Product deleted successfully.');
    }
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Shopverse product deletion failed: ' . $exception->getMessage());
    set_flash('error', 'We could not delete this product. Please try again.');
}

redirect('admin/products.php');
