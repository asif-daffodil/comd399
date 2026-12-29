<?php
require __DIR__ . '/includes/bootstrap.php';
require_login('orders.php');

$userId = (int) $_SESSION['user']['id'];
$ordersStmt = $pdo->prepare(
    'SELECT o.id, o.order_number, o.total, o.status, o.payment_method, o.payment_status, o.created_at,
            (SELECT COALESCE(SUM(quantity), 0) FROM order_items WHERE order_id = o.id) AS item_count
     FROM orders o
     WHERE o.user_id = :user_id
     ORDER BY o.created_at DESC, o.id DESC'
);
$ordersStmt->execute(['user_id' => $userId]);
$orders = $ordersStmt->fetchAll();

$pageTitle = 'My orders | Shopverse';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/top-header.php';
require __DIR__ . '/includes/main-header.php';
require __DIR__ . '/includes/navigation.php';
?>
<main class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Customer portal</p>
            <h1 class="mt-1.5 text-3xl font-black text-slate-950">My orders</h1>
            <p class="mt-1 text-sm text-slate-500">Track delivery progress, view invoices, or cancel pending orders.</p>
        </div>
        <a href="index.php#products" class="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">Continue shopping</a>
    </div>

    <?php if (!$orders): ?>
        <div class="rounded-3xl border border-dashed border-slate-300 py-16 text-center">
            <i class="fa-solid fa-box-open text-4xl text-slate-300"></i>
            <h2 class="mt-4 text-xl font-bold text-slate-900">You haven't placed any orders yet</h2>
            <p class="mt-1 text-sm text-slate-500">Once you check out, all of your orders and receipts will appear here.</p>
            <a href="index.php#products" class="mt-6 inline-block rounded-full bg-emerald-700 px-6 py-3 text-sm font-bold text-white hover:bg-emerald-800">Start shopping</a>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($orders as $order): ?>
                <?php
                $orderLabel = $order['order_number'] ?: ('#' . (int) $order['id']);
                $payBadge = payment_status_badge((string) $order['payment_status']);
                ?>
                <article class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-200">
                    <div class="min-w-[200px]">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <a href="order-detail.php?id=<?= (int) $order['id'] ?>" class="text-lg font-black text-slate-950 hover:text-emerald-700"><?= e($orderLabel) ?></a>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-bold capitalize ring-1 ring-inset <?= e(order_status_badge_classes((string) $order['status'])) ?>"><?= e($order['status']) ?></span>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 ring-inset <?= e($payBadge['classes']) ?>"><?= e($payBadge['label']) ?></span>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-500">
                            Placed on <?= e(date('M j, Y \a\t g:i A', strtotime($order['created_at']))) ?> &middot;
                            <?= (int) $order['item_count'] ?> item<?= (int) $order['item_count'] === 1 ? '' : 's' ?> &middot;
                            <?= e(payment_method_label((string) $order['payment_method'])) ?>
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        <p class="text-lg font-black text-slate-950"><?= money($order['total']) ?></p>
                        <a href="order-detail.php?id=<?= (int) $order['id'] ?>" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-700 hover:border-emerald-600 hover:text-emerald-700">
                            View details
                        </a>
                        <?php if ($order['status'] === 'pending'): ?>
                            <form action="actions/order-cancel.php" method="post" class="confirm-action"
                                data-title="Cancel order <?= e($orderLabel) ?>?"
                                data-message="This will cancel your pending order and release the reserved items back to stock."
                                data-confirm="Yes, cancel order">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                <button class="rounded-xl border border-rose-200 px-3.5 py-2 text-xs font-bold text-rose-700 hover:bg-rose-50">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
