<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$orderId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$order = null;
$items = [];
if ($orderId) {
    $stmt = $pdo->prepare(
        'SELECT o.*, u.name AS account_name, u.email AS account_email
         FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = :id'
    );
    $stmt->execute(['id' => $orderId]);
    $order = $stmt->fetch() ?: null;

    if ($order) {
        $itemsStmt = $pdo->prepare(
            'SELECT oi.quantity, oi.unit_price, COALESCE(NULLIF(oi.product_name, ""), p.name) AS name, p.sku
             FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = :order_id ORDER BY oi.id'
        );
        $itemsStmt->execute(['order_id' => $orderId]);
        $items = $itemsStmt->fetchAll();
    }
}

$pageTitle = $order ? 'Invoice ' . ($order['order_number'] ?: ('#' . $order['id'])) . ' | Shopverse Admin' : 'Invoice not found';
require __DIR__ . '/../includes/header.php';
?>
<main class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
    <div class="no-print mb-6 flex items-center justify-between">
        <a href="admin/orders.php" class="text-sm font-bold text-emerald-700 hover:underline"><i class="fa-solid fa-arrow-left mr-1"></i> Back to orders</a>
        <?php if ($order): ?>
            <button type="button" onclick="window.print()" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700">
                <i class="fa-solid fa-print mr-1.5"></i>Print packing slip
            </button>
        <?php endif; ?>
    </div>

    <?php if (!$order): ?>
        <div class="rounded-2xl border border-slate-200 p-10 text-center">
            <h1 class="text-xl font-black">Order not found</h1>
        </div>
    <?php else: ?>
        <section class="rounded-2xl border border-slate-200 bg-white p-8">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-6">
                <div>
                    <p class="text-2xl font-black text-slate-900">SHOP<span class="text-emerald-600">VERSE</span></p>
                    <p class="mt-1 text-xs text-slate-500">Order Packing Slip &amp; Invoice</p>
                </div>
                <div class="text-right text-sm">
                    <p class="font-black text-slate-950"><?= e($order['order_number'] ?: ('#' . (int) $order['id'])) ?></p>
                    <p class="text-xs text-slate-500"><?= e(date('M j, Y · g:i A', strtotime($order['created_at']))) ?></p>
                    <p class="mt-1 text-xs font-bold uppercase text-emerald-700"><?= e($order['status']) ?></p>
                </div>
            </div>

            <div class="mt-6 grid gap-6 text-sm sm:grid-cols-2">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Ship to</p>
                    <p class="mt-1.5 font-bold text-slate-900"><?= e($order['recipient_name']) ?></p>
                    <p class="text-slate-600"><?= e($order['address']) ?></p>
                    <p class="text-slate-600"><?= e($order['city']) ?>, <?= e($order['postal_code']) ?></p>
                    <p class="text-slate-600"><?= e($order['country']) ?></p>
                    <p class="mt-1 text-slate-600"><?= e($order['phone']) ?></p>
                    <p class="text-slate-600"><?= e($order['customer_email']) ?></p>
                </div>
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Payment &amp; Account</p>
                    <p class="mt-1.5 text-slate-700">Account: <?= e($order['account_name']) ?> (<?= e($order['account_email']) ?>)</p>
                    <p class="text-slate-700">Method: <?= e(payment_method_label((string) $order['payment_method'])) ?></p>
                    <p class="text-slate-700">Payment: <?= e(payment_status_badge((string) $order['payment_status'])['label']) ?></p>
                    <?php if ($order['notes'] !== ''): ?>
                        <p class="mt-2 rounded-lg bg-slate-50 p-2.5 text-xs text-slate-600"><strong>Notes:</strong> <?= e($order['notes']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <table class="mt-8 w-full border-collapse text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wider text-slate-500">
                        <th class="py-2.5">Item</th>
                        <th class="py-2.5">SKU</th>
                        <th class="py-2.5 text-right">Qty</th>
                        <th class="py-2.5 text-right">Unit</th>
                        <th class="py-2.5 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td class="py-3 font-semibold text-slate-900"><?= e($item['name']) ?></td>
                            <td class="py-3 text-xs text-slate-500"><?= e($item['sku'] ?: '-') ?></td>
                            <td class="py-3 text-right"><?= (int) $item['quantity'] ?></td>
                            <td class="py-3 text-right"><?= money($item['unit_price']) ?></td>
                            <td class="py-3 text-right font-bold"><?= money((float) $item['unit_price'] * (int) $item['quantity']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="mt-6 ml-auto max-w-xs space-y-1.5 border-t border-slate-200 pt-4 text-sm">
                <div class="flex justify-between text-slate-600"><span>Subtotal</span><span><?= money($order['subtotal'] > 0 ? $order['subtotal'] : $order['total']) ?></span></div>
                <?php if ((float) $order['discount_amount'] > 0): ?>
                    <div class="flex justify-between text-emerald-700"><span>Discount <?= $order['coupon_code'] ? '(' . e($order['coupon_code']) . ')' : '' ?></span><span>-<?= money($order['discount_amount']) ?></span></div>
                <?php endif; ?>
                <div class="flex justify-between text-slate-600"><span>Shipping</span><span><?= (float) $order['shipping_fee'] === 0.0 ? 'Free' : money($order['shipping_fee']) ?></span></div>
                <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-black text-slate-950"><span>Total</span><span><?= money($order['total']) ?></span></div>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
