<?php

require __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();
require_login('orders.php');

$orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$orderId) {
    set_flash('error', 'Choose a valid order to cancel.');
    redirect('orders.php');
}

$userId = (int) $_SESSION['user']['id'];

try {
    $pdo->beginTransaction();
    $orderStmt = $pdo->prepare('SELECT id, order_number, status, payment_status FROM orders WHERE id = :id AND user_id = :user_id FOR UPDATE');
    $orderStmt->execute(['id' => $orderId, 'user_id' => $userId]);
    $order = $orderStmt->fetch();

    if (!$order) {
        $pdo->rollBack();
        set_flash('error', 'That order was not found.');
        redirect('orders.php');
    }

    if ($order['status'] !== 'pending') {
        $pdo->rollBack();
        set_flash('error', 'Only pending orders can be cancelled.');
        redirect('order-detail.php?id=' . $orderId);
    }

    $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :order_id');
    $itemsStmt->execute(['order_id' => $orderId]);
    $restoreStmt = $pdo->prepare('UPDATE products SET stock = stock + :qty WHERE id = :product_id');
    foreach ($itemsStmt->fetchAll() as $item) {
        $restoreStmt->execute(['qty' => (int) $item['quantity'], 'product_id' => (int) $item['product_id']]);
    }

    $newPaymentStatus = $order['payment_status'] === 'paid_demo' ? 'refunded' : $order['payment_status'];
    $pdo->prepare('UPDATE orders SET status = "cancelled", payment_status = :payment_status WHERE id = :id')
        ->execute(['payment_status' => $newPaymentStatus, 'id' => $orderId]);

    $pdo->commit();
    set_flash('success', 'Order ' . ($order['order_number'] ?: '#' . $orderId) . ' has been cancelled and stock restored.');
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Customer order cancellation failed: ' . $exception->getMessage());
    set_flash('error', 'We could not cancel this order. Please try again.');
}

redirect('order-detail.php?id=' . $orderId);
