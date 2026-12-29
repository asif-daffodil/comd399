<?php
require __DIR__ . '/includes/bootstrap.php';

$orderId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
require_login($orderId ? 'order-detail.php?id=' . $orderId : 'orders.php');

$order = null;
$items = [];
if ($orderId) {
    $orderStmt = $pdo->prepare(
        'SELECT id, order_number, subtotal, discount_amount, shipping_fee, total, coupon_code,
                payment_method, payment_status, status, recipient_name, customer_email,
                phone, address, city, postal_code, country, notes, created_at
         FROM orders WHERE id = :id AND user_id = :user_id'
    );
    $orderStmt->execute(['id' => $orderId, 'user_id' => (int) $_SESSION['user']['id']]);
    $order = $orderStmt->fetch() ?: null;

    if ($order) {
        $itemsStmt = $pdo->prepare(
            'SELECT oi.product_id, oi.quantity, oi.unit_price,
                    COALESCE(NULLIF(oi.product_name, ""), p.name) AS name,
                    COALESCE(NULLIF(oi.product_image, ""), p.image_url) AS image_url
             FROM order_items oi
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = :order_id ORDER BY oi.id'
        );
        $itemsStmt->execute(['order_id' => $orderId]);
        $items = $itemsStmt->fetchAll();
    }
}

if (!$order) {
    http_response_code(404);
}
$orderLabel = $order ? ($order['order_number'] ?: ('#' . (int) $order['id'])) : '';
$steps = ['pending' => 'Order placed', 'processing' => 'Preparing', 'shipped' => 'Shipped', 'completed' => 'Delivered'];
$stepOrder = array_keys($steps);
$currentStepIdx = $order ? array_search($order['status'], $stepOrder, true) : false;

$pageTitle = $order ? 'Order ' . $orderLabel . ' | Shopverse' : 'Order not found | Shopverse';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/top-header.php';
require __DIR__ . '/includes/main-header.php';
require __DIR__ . '/includes/navigation.php';
?>
<main class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="no-print mb-6 flex items-center justify-between gap-4">
        <a href="orders.php" class="inline-flex items-center gap-2 text-sm font-bold text-emerald-700 hover:underline">
            <i class="fa-solid fa-arrow-left"></i> Back to my orders
        </a>
        <?php if ($order): ?>
            <div class="flex items-center gap-2">
                <button type="button" onclick="window.print()" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                    <i class="fa-solid fa-print mr-1"></i> Print invoice
                </button>
                <?php if ($order['status'] === 'pending'): ?>
                    <form action="actions/order-cancel.php" method="post" class="confirm-action"
                        data-title="Cancel order <?= e($orderLabel) ?>?"
                        data-message="Your pending order will be cancelled and stock restored."
                        data-confirm="Cancel order">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                        <button class="rounded-xl border border-rose-200 px-4 py-2 text-xs font-bold text-rose-700 hover:bg-rose-50">Cancel order</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!$order): ?>
        <div class="rounded-3xl border border-slate-200 bg-white p-10 text-center">
            <h1 class="text-2xl font-black">Order not found</h1>
            <p class="mt-2 text-sm text-slate-500">This order does not exist or belongs to another account.</p>
            <a href="orders.php" class="mt-5 inline-block rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white">View my orders</a>
        </div>
    <?php else: ?>
        <?php $payBadge = payment_status_badge((string) $order['payment_status']); ?>
        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-6 sm:px-8">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Order invoice &amp; tracking</p>
                        <h1 class="mt-1 text-2xl font-black text-slate-950 sm:text-3xl"><?= e($orderLabel) ?></h1>
                        <p class="mt-1 text-xs text-slate-500">Placed <?= e(date('M j, Y \a\t g:i A', strtotime($order['created_at']))) ?></p>
                    </div>
                    <div class="flex flex-wrap gap-2 text-xs">
                        <span class="rounded-full px-3 py-1 font-bold capitalize ring-1 ring-inset <?= e(order_status_badge_classes((string) $order['status'])) ?>"><?= e($order['status']) ?></span>
                        <span class="rounded-full px-3 py-1 font-bold ring-1 ring-inset <?= e($payBadge['classes']) ?>"><?= e($payBadge['label']) ?></span>
                    </div>
                </div>

                <?php if ($order['status'] === 'cancelled'): ?>
                    <div class="mt-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-800">
                        <i class="fa-solid fa-ban mr-1.5"></i> This order was cancelled.
                    </div>
                <?php else: ?>
                    <div class="mt-6 grid grid-cols-4 gap-2">
                        <?php foreach ($stepOrder as $idx => $key): ?>
                            <?php $reached = $currentStepIdx !== false && $idx <= $currentStepIdx; ?>
                            <div>
                                <div class="h-2 rounded-full <?= $reached ? 'bg-emerald-600' : 'bg-slate-200' ?>"></div>
                                <p class="mt-2 text-[11px] font-bold <?= $reached ? 'text-emerald-800' : 'text-slate-400' ?>"><?= e($steps[$key]) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="grid gap-8 p-6 sm:grid-cols-2 sm:p-8">
                <div>
                    <h2 class="font-black text-slate-950">Items</h2>
                    <div class="mt-4 space-y-4">
                        <?php foreach ($items as $item): ?>
                            <div class="flex items-center gap-3">
                                <img src="<?= e($item['image_url']) ?>" alt="" class="h-14 w-14 rounded-xl bg-slate-100 object-cover">
                                <div class="min-w-0 flex-1">
                                    <a href="product.php?id=<?= (int) $item['product_id'] ?>" class="block truncate text-sm font-bold text-slate-900 hover:text-emerald-700"><?= e($item['name']) ?></a>
                                    <p class="text-xs text-slate-500">Qty <?= (int) $item['quantity'] ?> &times; <?= money($item['unit_price']) ?></p>
                                </div>
                                <p class="text-sm font-bold text-slate-900"><?= money((float) $item['unit_price'] * (int) $item['quantity']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mt-6 space-y-2 border-t border-slate-100 pt-4 text-sm">
                        <div class="flex justify-between text-slate-500"><span>Subtotal</span><span><?= money($order['subtotal'] > 0 ? $order['subtotal'] : $order['total']) ?></span></div>
                        <?php if ((float) $order['discount_amount'] > 0): ?>
                            <div class="flex justify-between text-emerald-700"><span>Discount <?= $order['coupon_code'] ? '(' . e($order['coupon_code']) . ')' : '' ?></span><span>-<?= money($order['discount_amount']) ?></span></div>
                        <?php endif; ?>
                        <div class="flex justify-between text-slate-500"><span>Shipping</span><span><?= (float) $order['shipping_fee'] === 0.0 ? 'Free' : money($order['shipping_fee']) ?></span></div>
                        <div class="flex justify-between border-t border-slate-100 pt-2 text-base"><span class="font-bold">Total</span><strong class="text-lg font-black"><?= money($order['total']) ?></strong></div>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="rounded-2xl bg-slate-50 p-5">
                        <h2 class="font-black text-slate-950">Delivery address</h2>
                        <div class="mt-3 space-y-1 text-sm text-slate-600">
                            <p class="font-bold text-slate-900"><?= e($order['recipient_name']) ?></p>
                            <p><?= e($order['address']) ?></p>
                            <p><?= e($order['city']) ?>, <?= e($order['postal_code']) ?></p>
                            <p><?= e($order['country']) ?></p>
                            <p class="pt-2"><?= e($order['phone']) ?></p>
                            <p><?= e($order['customer_email']) ?></p>
                            <?php if ($order['notes'] !== ''): ?>
                                <p class="mt-2 rounded-lg bg-white p-2.5 text-xs text-slate-500"><strong>Notes:</strong> <?= e($order['notes']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-5 text-sm">
                        <h2 class="font-black text-slate-950">Payment</h2>
                        <p class="mt-2 text-slate-600"><?= e(payment_method_label((string) $order['payment_method'])) ?></p>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
