<?php
require __DIR__ . '/includes/bootstrap.php';
require_login();

$orderId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$order = null;
$items = [];
if ($orderId) {
    $orderQuery = $pdo->prepare(
        'SELECT id, order_number, subtotal, discount_amount, shipping_fee, total, coupon_code,
                payment_method, payment_status, status, customer_email, recipient_name,
                phone, address, city, postal_code, country, notes, created_at
         FROM orders WHERE id = :id AND user_id = :user_id'
    );
    $orderQuery->execute(['id' => $orderId, 'user_id' => (int) $_SESSION['user']['id']]);
    $order = $orderQuery->fetch() ?: null;
    if ($order) {
        $itemsQuery = $pdo->prepare(
            'SELECT oi.quantity, oi.unit_price,
                    COALESCE(NULLIF(oi.product_name, ""), p.name) AS name,
                    COALESCE(NULLIF(oi.product_image, ""), p.image_url) AS image_url
             FROM order_items oi
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = :order_id ORDER BY oi.id'
        );
        $itemsQuery->execute(['order_id' => $orderId]);
        $items = $itemsQuery->fetchAll();
    }
}

if (!$order) {
    http_response_code(404);
}
$orderLabel = $order ? ($order['order_number'] ?: ('#' . (int) $order['id'])) : '';
$pageTitle = $order ? 'Order ' . $orderLabel . ' confirmed | Shopverse' : 'Order not found | Shopverse';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/top-header.php';
require __DIR__ . '/includes/main-header.php';
require __DIR__ . '/includes/navigation.php';
?>
<main class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
    <?php if (!$order): ?>
        <section class="rounded-3xl border border-slate-200 bg-white p-10 text-center shadow-sm">
            <h1 class="text-2xl font-black">Order not found</h1>
            <p class="mt-2 text-slate-500">This order does not exist or is not linked to your account.</p>
            <a href="index.php" class="mt-5 inline-block rounded-xl bg-emerald-700 px-5 py-3 font-bold text-white">Back to store</a>
        </section>
    <?php else: ?>
        <?php $payBadge = payment_status_badge((string) $order['payment_status']); ?>
        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            <div class="bg-emerald-50 px-6 py-10 text-center sm:px-10">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-700 text-2xl text-white"><i class="fa-solid fa-check"></i></span>
                <p class="mt-5 text-xs font-bold uppercase tracking-widest text-emerald-800">Order confirmed</p>
                <h1 class="mt-2 text-3xl font-black text-slate-950">Thank you for your order!</h1>
                <p class="mt-2 text-slate-600">Reference <strong><?= e($orderLabel) ?></strong> has been saved on <?= e(date('M j, Y \a\t g:i A', strtotime($order['created_at']))) ?>.</p>
                <div class="mt-3 flex flex-wrap items-center justify-center gap-2 text-xs">
                    <span class="rounded-full px-3 py-1 font-bold capitalize ring-1 ring-inset <?= e(order_status_badge_classes((string) $order['status'])) ?>"><?= e($order['status']) ?></span>
                    <span class="rounded-full bg-white px-3 py-1 font-semibold text-slate-700 ring-1 ring-slate-200"><?= e(payment_method_label((string) $order['payment_method'])) ?></span>
                    <span class="rounded-full px-3 py-1 font-bold ring-1 ring-inset <?= e($payBadge['classes']) ?>"><?= e($payBadge['label']) ?></span>
                </div>
            </div>

            <div class="grid gap-8 p-6 sm:grid-cols-2 sm:p-8">
                <section>
                    <h2 class="font-black text-slate-950">Items ordered</h2>
                    <div class="mt-4 space-y-4">
                        <?php foreach ($items as $item): ?>
                            <div class="flex items-center gap-3">
                                <img src="<?= e($item['image_url']) ?>" alt="" class="h-12 w-12 rounded-lg bg-slate-100 object-cover">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-bold text-slate-900"><?= e($item['name']) ?></p>
                                    <p class="text-xs text-slate-500">Qty <?= (int) $item['quantity'] ?> &middot; <?= money($item['unit_price']) ?> each</p>
                                </div>
                                <p class="text-sm font-bold text-slate-900"><?= money((float) $item['unit_price'] * (int) $item['quantity']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-sm">
                        <div class="flex justify-between text-slate-500"><span>Subtotal</span><span><?= money($order['subtotal'] > 0 ? $order['subtotal'] : $order['total']) ?></span></div>
                        <?php if ((float) $order['discount_amount'] > 0): ?>
                            <div class="flex justify-between text-emerald-700"><span>Discount <?= $order['coupon_code'] ? '(' . e($order['coupon_code']) . ')' : '' ?></span><span>-<?= money($order['discount_amount']) ?></span></div>
                        <?php endif; ?>
                        <div class="flex justify-between text-slate-500"><span>Shipping</span><span><?= (float) $order['shipping_fee'] === 0.0 ? 'Free' : money($order['shipping_fee']) ?></span></div>
                        <div class="flex justify-between border-t border-slate-100 pt-2 text-base"><span class="font-bold text-slate-900">Total</span><strong class="text-lg font-black text-slate-950"><?= money($order['total']) ?></strong></div>
                    </div>
                </section>

                <section class="rounded-2xl bg-slate-50 p-5">
                    <h2 class="font-black text-slate-950">Delivery details</h2>
                    <div class="mt-4 space-y-1.5 text-sm text-slate-600">
                        <p class="font-bold text-slate-900"><?= e($order['recipient_name']) ?></p>
                        <p><?= e($order['address']) ?></p>
                        <p><?= e($order['city']) ?>, <?= e($order['postal_code']) ?></p>
                        <p><?= e($order['country']) ?></p>
                        <p class="pt-2"><?= e($order['phone']) ?></p>
                        <p><?= e($order['customer_email']) ?></p>
                        <?php if ($order['notes'] !== ''): ?>
                            <p class="mt-2 rounded-lg bg-white p-2.5 text-xs text-slate-500"><strong>Note:</strong> <?= e($order['notes']) ?></p>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            <div class="no-print flex flex-wrap items-center justify-center gap-3 border-t border-slate-100 px-6 py-5 sm:px-8">
                <a href="order-detail.php?id=<?= (int) $order['id'] ?>" class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-800">
                    <i class="fa-solid fa-box"></i> Track order
                </a>
                <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50">
                    <i class="fa-solid fa-print"></i> Print receipt
                </button>
                <a href="index.php#products" class="inline-flex items-center gap-2 rounded-xl bg-slate-950 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-800">
                    <i class="fa-solid fa-arrow-left"></i> Continue shopping
                </a>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
