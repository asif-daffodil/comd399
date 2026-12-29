<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$netRevenue = (string) ($pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status != 'cancelled'")->fetchColumn() ?: '0.00');
$orderCount = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending', 'processing')")->fetchColumn();
$cancelledCount = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'cancelled'")->fetchColumn();
$activeProductCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn();
$outOfStockCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock = 0')->fetchColumn();
$customerCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$reviewCount = (int) $pdo->query('SELECT COUNT(*) FROM reviews')->fetchColumn();

$lowStockProducts = $pdo->query(
    'SELECT id, sku, name, category, stock, price, image_url
     FROM products
     WHERE is_active = 1 AND stock <= 5
     ORDER BY stock ASC, id ASC
     LIMIT 8'
)->fetchAll();

$recentOrders = $pdo->query(
    'SELECT id, order_number, recipient_name, total, status, payment_method, created_at
     FROM orders
     ORDER BY created_at DESC, id DESC
     LIMIT 6'
)->fetchAll();

$topProducts = $pdo->query(
    "SELECT p.id, p.name, p.category, p.image_url,
            SUM(oi.quantity) AS units_sold,
            SUM(oi.quantity * oi.unit_price) AS revenue
     FROM order_items oi
     JOIN orders o ON o.id = oi.order_id
     JOIN products p ON p.id = oi.product_id
     WHERE o.status != 'cancelled'
     GROUP BY p.id
     ORDER BY units_sold DESC, revenue DESC
     LIMIT 5"
)->fetchAll();

$dailyRows = $pdo->query(
    "SELECT DATE(created_at) AS day,
            COUNT(*) AS order_count,
            COALESCE(SUM(CASE WHEN status != 'cancelled' THEN total ELSE 0 END), 0) AS revenue
     FROM orders
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
     GROUP BY DATE(created_at)
     ORDER BY day ASC"
)->fetchAll();

$dailyMap = [];
foreach ($dailyRows as $row) {
    $dailyMap[$row['day']] = $row;
}
$chartLabels = [];
$chartRevenue = [];
$chartOrders = [];
for ($i = 13; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $chartLabels[] = date('M j', strtotime($date));
    $chartRevenue[] = isset($dailyMap[$date]) ? round((float) $dailyMap[$date]['revenue'], 2) : 0;
    $chartOrders[] = isset($dailyMap[$date]) ? (int) $dailyMap[$date]['order_count'] : 0;
}

$statusRows = $pdo->query('SELECT status, COUNT(*) AS cnt FROM orders GROUP BY status')->fetchAll();
$statusCounts = ['pending' => 0, 'processing' => 0, 'shipped' => 0, 'completed' => 0, 'cancelled' => 0];
foreach ($statusRows as $sr) {
    $statusCounts[$sr['status']] = (int) $sr['cnt'];
}

$adminSection = 'overview';
$pageTitle = 'Admin overview | Shopverse';
require __DIR__ . '/_layout_top.php';
?>

<div class="mb-7 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-700">Your business at a glance</p>
        <h1 class="mt-1.5 text-3xl font-black tracking-tight text-slate-950 sm:text-4xl">Dashboard overview</h1>
        <p class="mt-1 text-sm text-slate-500">Live store metrics, order activity, and inventory health.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="admin/products.php#product-form" class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-800">
            <i class="fa-solid fa-plus"></i> Add product
        </a>
        <span class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600">
            <i class="fa-regular fa-calendar mr-2 text-emerald-700"></i><?= e(date('D, M j, Y')) ?>
        </span>
    </div>
</div>

<div class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
    <?php foreach ([
        ['Net revenue', money($netRevenue), 'fa-sack-dollar', 'bg-emerald-50 text-emerald-700', $cancelledCount . ' cancelled excluded'],
        ['Orders', number_format($orderCount), 'fa-bag-shopping', 'bg-sky-50 text-sky-700', $pendingCount . ' awaiting fulfillment'],
        ['Active products', number_format($activeProductCount), 'fa-cubes-stacked', 'bg-violet-50 text-violet-700', $outOfStockCount . ' out of stock'],
        ['Customers', number_format($customerCount), 'fa-user-group', 'bg-amber-50 text-amber-700', $reviewCount . ' product review' . ($reviewCount === 1 ? '' : 's')],
    ] as [$label, $value, $icon, $iconClasses, $caption]): ?>
        <article class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-semibold text-slate-500"><?= e($label) ?></p>
                    <p class="mt-2.5 text-3xl font-black tracking-tight text-slate-950"><?= e($value) ?></p>
                </div>
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl <?= e($iconClasses) ?>">
                    <i class="fa-solid <?= e($icon) ?>"></i>
                </span>
            </div>
            <p class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-500"><?= e($caption) ?></p>
        </article>
    <?php endforeach; ?>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-[1.5fr_.9fr]">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-black text-slate-950">Revenue &amp; orders (last 14 days)</h2>
                <p class="text-xs text-slate-500">Excludes cancelled orders from revenue totals</p>
            </div>
        </div>
        <div class="h-64">
            <canvas id="revenue-chart"></canvas>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="text-lg font-black text-slate-950">Orders by status</h2>
        <p class="text-xs text-slate-500">Distribution across all <?= number_format($orderCount) ?> orders</p>
        <div class="mt-4 h-52">
            <canvas id="status-chart"></canvas>
        </div>
    </section>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-3">
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-1">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-black text-slate-950">Low stock watch</h2>
                <p class="text-xs text-slate-500">Active products with 5 or fewer units</p>
            </div>
            <a href="admin/products.php?filter=low_stock" class="text-xs font-bold text-emerald-700 hover:underline">View all</a>
        </div>
        <?php if (!$lowStockProducts): ?>
            <div class="rounded-xl bg-emerald-50 p-4 text-xs font-semibold text-emerald-800">
                <i class="fa-solid fa-circle-check mr-1.5"></i>All active products are well stocked!
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($lowStockProducts as $lp): ?>
                    <div class="flex items-center gap-3 rounded-xl border border-slate-100 p-2.5">
                        <img src="<?= e($lp['image_url']) ?>" alt="" class="h-10 w-10 rounded-lg bg-slate-100 object-cover">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-slate-900"><?= e($lp['name']) ?></p>
                            <p class="text-xs text-slate-500"><?= e($lp['category']) ?> &middot; <?= money($lp['price']) ?></p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold <?= (int) $lp['stock'] === 0 ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-800' ?>">
                            <?= (int) $lp['stock'] ?> left
                        </span>
                        <a href="admin/products.php?edit_product=<?= (int) $lp['id'] ?>#product-form" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-bold text-slate-700 hover:border-emerald-600 hover:text-emerald-700">Restock</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-1">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-black text-slate-950">Top selling products</h2>
                <p class="text-xs text-slate-500">By units sold across active orders</p>
            </div>
        </div>
        <?php if (!$topProducts): ?>
            <p class="text-sm text-slate-500">No sales data yet.</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($topProducts as $tp): ?>
                    <div class="flex items-center gap-3 rounded-xl border border-slate-100 p-2.5">
                        <img src="<?= e($tp['image_url']) ?>" alt="" class="h-10 w-10 rounded-lg bg-slate-100 object-cover">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-slate-900"><?= e($tp['name']) ?></p>
                            <p class="text-xs text-slate-500"><?= (int) $tp['units_sold'] ?> sold</p>
                        </div>
                        <p class="text-sm font-black text-emerald-700"><?= money($tp['revenue']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-1">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h2 class="text-lg font-black text-slate-950">Recent orders</h2>
                <p class="text-xs text-slate-500">Latest customer activity</p>
            </div>
            <a href="admin/orders.php" class="text-xs font-bold text-emerald-700 hover:underline">Manage all</a>
        </div>
        <?php if (!$recentOrders): ?>
            <p class="text-sm text-slate-500">No orders placed yet.</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($recentOrders as $ro): ?>
                    <a href="admin/orders.php" class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 p-3 transition hover:border-emerald-200">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-900"><?= e($ro['order_number'] ?: ('#' . (int) $ro['id'])) ?></p>
                            <p class="truncate text-xs text-slate-500"><?= e($ro['recipient_name']) ?> &middot; <?= e(date('M j', strtotime($ro['created_at']))) ?></p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-black text-slate-950"><?= money($ro['total']) ?></p>
                            <span class="inline-block rounded-full px-2 py-0.5 text-[10px] font-bold capitalize ring-1 ring-inset <?= e(order_status_badge_classes((string) $ro['status'])) ?>"><?= e($ro['status']) ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof Chart === 'undefined') return;
        const revCtx = document.getElementById('revenue-chart');
        if (revCtx) {
            new Chart(revCtx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($chartLabels) ?>,
                    datasets: [{
                        label: 'Revenue ($)',
                        data: <?= json_encode($chartRevenue) ?>,
                        backgroundColor: 'rgba(4, 120, 87, 0.85)',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }
        const statusCtx = document.getElementById('status-chart');
        if (statusCtx) {
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Pending', 'Processing', 'Shipped', 'Completed', 'Cancelled'],
                    datasets: [{
                        data: <?= json_encode(array_values($statusCounts)) ?>,
                        backgroundColor: ['#f59e0b', '#0ea5e9', '#8b5cf6', '#10b981', '#f43f5e']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } }
                }
            });
        }
    });
</script>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
