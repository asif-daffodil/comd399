<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$statusFilter = (string) ($_GET['status'] ?? 'all');
$allowedStatuses = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];

$whereSql = in_array($statusFilter, $allowedStatuses, true)
    ? 'WHERE o.status = :status'
    : '';

$ordersStmt = $pdo->prepare(
    "SELECT o.id, o.order_number, o.subtotal, o.discount_amount, o.shipping_fee, o.total, o.coupon_code,
            o.payment_method, o.payment_status, o.status, o.created_at,
            o.recipient_name, o.customer_email, o.phone, o.address, o.city, o.postal_code, o.country, o.notes,
            u.name AS customer_name, u.email
     FROM orders o
     JOIN users u ON u.id = o.user_id
     $whereSql
     ORDER BY o.created_at DESC, o.id DESC"
);
if ($whereSql !== '') {
    $ordersStmt->execute(['status' => $statusFilter]);
} else {
    $ordersStmt->execute();
}
$orders = $ordersStmt->fetchAll();

$orderItemsByOrder = [];
if ($orders) {
    $orderIds = array_map(static fn(array $o): int => (int) $o['id'], $orders);
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $itemsStmt = $pdo->prepare(
        "SELECT oi.order_id, oi.quantity, oi.unit_price,
                COALESCE(NULLIF(oi.product_name, ''), p.name) AS product_name
         FROM order_items oi
         LEFT JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id IN ($placeholders)
         ORDER BY oi.id"
    );
    $itemsStmt->execute($orderIds);
    foreach ($itemsStmt->fetchAll() as $item) {
        $orderItemsByOrder[(int) $item['order_id']][] = $item;
    }
}

$countsRaw = $pdo->query('SELECT status, COUNT(*) AS cnt FROM orders GROUP BY status')->fetchAll();
$countsByStatus = array_fill_keys($allowedStatuses, 0);
$totalAll = 0;
foreach ($countsRaw as $cr) {
    $countsByStatus[$cr['status']] = (int) $cr['cnt'];
    $totalAll += (int) $cr['cnt'];
}

$adminSection = 'orders';
$pageTitle = 'Orders | Shopverse Admin';
require __DIR__ . '/_layout_top.php';
?>

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-xs font-bold uppercase tracking-[.18em] text-emerald-700">Fulfillment</p>
        <h1 class="mt-1 text-3xl font-black tracking-tight text-slate-950">Orders</h1>
        <p class="mt-1 text-sm text-slate-500">Inspect line items, print packing invoices, and update order or payment statuses. Cancelling an order automatically restores stock.</p>
    </div>
</div>

<div class="mb-5 flex flex-wrap gap-2">
    <a href="admin/orders.php" class="rounded-full px-4 py-1.5 text-xs font-bold <?= $statusFilter === 'all' ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:border-emerald-600' ?>">
        All (<?= $totalAll ?>)
    </a>
    <?php foreach ($allowedStatuses as $st): ?>
        <a href="admin/orders.php?status=<?= e($st) ?>"
           class="rounded-full px-4 py-1.5 text-xs font-bold capitalize <?= $statusFilter === $st ? 'bg-emerald-700 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:border-emerald-600' ?>">
            <?= e($st) ?> (<?= $countsByStatus[$st] ?>)
        </a>
    <?php endforeach; ?>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <?php if (!$orders): ?>
        <div class="px-6 py-14 text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-xl text-slate-400"><i class="fa-solid fa-receipt"></i></span>
            <h2 class="mt-4 font-bold text-slate-900">No orders in this filter</h2>
            <p class="mt-1 text-sm text-slate-500">Orders matching this status will appear here.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto p-4 sm:p-5">
            <table class="js-datatable display stripe hover w-full">
                <thead>
                    <tr><th>Order</th><th>Customer &amp; Delivery</th><th>Date</th><th>Payment</th><th>Status</th><th>Total</th><th>Fulfillment</th></tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $order): ?>
                    <?php
                    $status = (string) $order['status'];
                    $orderLabel = $order['order_number'] ?: ('#' . (int) $order['id']);
                    $payBadge = payment_status_badge((string) $order['payment_status']);
                    ?>
                    <tr>
                        <td>
                            <details class="min-w-[140px]">
                                <summary class="cursor-pointer list-none font-bold text-emerald-800 hover:text-emerald-950">
                                    <?= e($orderLabel) ?> <i class="fa-solid fa-chevron-down ml-1 text-[10px]"></i>
                                </summary>
                                <div class="mt-2 min-w-[230px] rounded-xl bg-slate-50 p-3 text-xs">
                                    <p class="mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-500">Line items</p>
                                    <?php foreach ($orderItemsByOrder[(int) $order['id']] ?? [] as $item): ?>
                                        <div class="flex justify-between gap-2 py-1">
                                            <span class="max-w-[155px] truncate text-slate-700"><?= e($item['product_name']) ?> &times; <?= (int) $item['quantity'] ?></span>
                                            <span class="shrink-0 font-semibold text-slate-800"><?= money((float) $item['unit_price'] * (int) $item['quantity']) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if ($order['coupon_code']): ?>
                                        <p class="mt-2 border-t border-slate-200 pt-1.5 text-emerald-700">Coupon: <strong><?= e($order['coupon_code']) ?></strong> (-<?= money($order['discount_amount']) ?>)</p>
                                    <?php endif; ?>
                                    <a href="admin/order-invoice.php?id=<?= (int) $order['id'] ?>" class="mt-2 inline-block font-bold text-emerald-700 hover:underline">
                                        <i class="fa-solid fa-print mr-1"></i>View printable invoice
                                    </a>
                                </div>
                            </details>
                        </td>
                        <td>
                            <details class="min-w-[180px]">
                                <summary class="cursor-pointer list-none">
                                    <p class="font-semibold text-slate-800"><?= e($order['recipient_name'] ?: $order['customer_name']) ?></p>
                                    <p class="text-xs text-emerald-700">Delivery details <i class="fa-solid fa-chevron-down ml-1 text-[9px]"></i></p>
                                </summary>
                                <div class="mt-2 min-w-[220px] rounded-xl bg-slate-50 p-3 text-xs leading-5 text-slate-600">
                                    <p><?= e($order['customer_email'] ?: $order['email']) ?></p>
                                    <?php if ($order['phone'] !== ''): ?><p><?= e($order['phone']) ?></p><?php endif; ?>
                                    <?php if ($order['address'] !== ''): ?>
                                        <p class="mt-1"><?= e($order['address']) ?></p>
                                        <p><?= e($order['city']) ?>, <?= e($order['postal_code']) ?></p>
                                        <p><?= e($order['country']) ?></p>
                                    <?php endif; ?>
                                    <?php if ($order['notes'] !== ''): ?>
                                        <p class="mt-1 rounded bg-white p-1.5 text-slate-500">Note: <?= e($order['notes']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </details>
                        </td>
                        <td data-order="<?= e($order['created_at']) ?>" class="text-xs text-slate-600"><?= e(date('M j, Y · g:i A', strtotime($order['created_at']))) ?></td>
                        <td>
                            <span class="block text-xs font-semibold text-slate-700"><?= e(payment_method_label((string) $order['payment_method'])) ?></span>
                            <span class="mt-1 inline-block rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 ring-inset <?= e($payBadge['classes']) ?>"><?= e($payBadge['label']) ?></span>
                        </td>
                        <td>
                            <span class="rounded-full px-2.5 py-1 text-xs font-bold capitalize ring-1 ring-inset <?= e(order_status_badge_classes($status)) ?>"><?= e($status) ?></span>
                        </td>
                        <td data-order="<?= e($order['total']) ?>" class="font-bold text-slate-900"><?= money($order['total']) ?></td>
                        <td>
                            <form action="actions/admin-order-status.php" method="post" class="flex min-w-[230px] flex-wrap items-center gap-1.5">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                <select name="status" class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700" aria-label="Order status">
                                    <?php foreach ($allowedStatuses as $availableStatus): ?>
                                        <option value="<?= e($availableStatus) ?>" <?= $status === $availableStatus ? 'selected' : '' ?>><?= e(ucfirst($availableStatus)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="payment_status" class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700" aria-label="Payment status">
                                    <?php foreach (['unpaid' => 'Unpaid', 'paid_demo' => 'Paid', 'refunded' => 'Refunded'] as $pk => $pl): ?>
                                        <option value="<?= e($pk) ?>" <?= $order['payment_status'] === $pk ? 'selected' : '' ?>><?= e($pl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-800">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
