<?php

require __DIR__ . '/../includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();

$orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$status = (string) ($_POST['status'] ?? '');
$paymentStatus = (string) ($_POST['payment_status'] ?? '');
$allowedStatuses = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];
$allowedPaymentStatuses = ['unpaid', 'paid_demo', 'refunded'];

if (
    !$orderId
    || !in_array($status, $allowedStatuses, true)
    || !in_array($paymentStatus, $allowedPaymentStatuses, true)
) {
    set_flash('error', 'Choose a valid order, fulfillment status, and payment status.');
    redirect('admin/orders.php');
}

try {
    $pdo->beginTransaction();
    $orderStmt = $pdo->prepare('SELECT id, order_number, status FROM orders WHERE id = :id FOR UPDATE');
    $orderStmt->execute(['id' => $orderId]);
    $order = $orderStmt->fetch();

    if (!$order) {
        $pdo->rollBack();
        set_flash('error', 'That order no longer exists.');
        redirect('admin/orders.php');
    }

    $previousStatus = (string) $order['status'];

    if ($previousStatus !== 'cancelled' && $status === 'cancelled') {
        $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :order_id');
        $itemsStmt->execute(['order_id' => $orderId]);
        $restoreStmt = $pdo->prepare('UPDATE products SET stock = stock + :qty WHERE id = :product_id');
        foreach ($itemsStmt->fetchAll() as $item) {
            $restoreStmt->execute(['qty' => (int) $item['quantity'], 'product_id' => (int) $item['product_id']]);
        }
    } elseif ($previousStatus === 'cancelled' && $status !== 'cancelled') {
        $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :order_id');
        $itemsStmt->execute(['order_id' => $orderId]);
        $checkProd = $pdo->prepare('SELECT id, name, stock FROM products WHERE id = :id FOR UPDATE');
        $deductStmt = $pdo->prepare('UPDATE products SET stock = stock - :qty WHERE id = :id AND stock >= :qty_check');
        foreach ($itemsStmt->fetchAll() as $item) {
            $qty = (int) $item['quantity'];
            $checkProd->execute(['id' => (int) $item['product_id']]);
            $prod = $checkProd->fetch();
            if (!$prod || (int) $prod['stock'] < $qty) {
                throw new RuntimeException('Insufficient stock to reopen order for ' . ($prod['name'] ?? 'product') . '.');
            }
            $deductStmt->execute(['qty' => $qty, 'id' => (int) $item['product_id'], 'qty_check' => $qty]);
        }
    }

    $updateStmt = $pdo->prepare('UPDATE orders SET status = :status, payment_status = :payment_status WHERE id = :id');
    $updateStmt->execute([
        'status' => $status,
        'payment_status' => $paymentStatus,
        'id' => $orderId,
    ]);
    $pdo->commit();

    $orderLabel = $order['order_number'] ?: ('#' . $orderId);
    $extra = ($previousStatus !== 'cancelled' && $status === 'cancelled') ? ' Stock restored.' : '';
    set_flash('success', 'Order ' . $orderLabel . ' updated to ' . $status . '.' . $extra);
} catch (RuntimeException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', $exception->getMessage());
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Admin order status update failed: ' . $exception->getMessage());
    set_flash('error', 'Could not update order status.');
}

redirect('admin/orders.php');
