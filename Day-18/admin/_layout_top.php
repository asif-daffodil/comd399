<?php
$adminSection = $adminSection ?? 'overview';
$adminNavCounts = [
    'products' => (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'orders' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending', 'processing')")->fetchColumn(),
    'coupons' => (int) $pdo->query('SELECT COUNT(*) FROM coupons WHERE is_active = 1')->fetchColumn(),
    'customers' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn(),
    'reviews' => (int) $pdo->query('SELECT COUNT(*) FROM reviews')->fetchColumn(),
];
$adminNavItems = [
    ['key' => 'overview', 'href' => 'admin/index.php', 'label' => 'Overview', 'icon' => 'fa-chart-pie', 'badge' => null],
    ['key' => 'products', 'href' => 'admin/products.php', 'label' => 'Products', 'icon' => 'fa-box-open', 'badge' => $adminNavCounts['products']],
    ['key' => 'orders', 'href' => 'admin/orders.php', 'label' => 'Orders', 'icon' => 'fa-receipt', 'badge' => $adminNavCounts['orders'] > 0 ? $adminNavCounts['orders'] : null],
    ['key' => 'coupons', 'href' => 'admin/coupons.php', 'label' => 'Coupons', 'icon' => 'fa-ticket', 'badge' => $adminNavCounts['coupons']],
    ['key' => 'customers', 'href' => 'admin/customers.php', 'label' => 'Customers', 'icon' => 'fa-users', 'badge' => $adminNavCounts['customers']],
    ['key' => 'reviews', 'href' => 'admin/reviews.php', 'label' => 'Reviews', 'icon' => 'fa-star', 'badge' => $adminNavCounts['reviews']],
];
require __DIR__ . '/../includes/header.php';
?>
<div class="min-h-screen bg-[#f5f7f6]">
    <aside class="no-print fixed inset-y-0 left-0 z-30 hidden w-64 flex-col bg-[#10251f] text-white lg:flex">
        <div class="flex h-20 items-center gap-3 border-b border-white/10 px-6">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-400 text-lg text-[#10251f]"><i class="fa-solid fa-bag-shopping"></i></span>
            <div>
                <a href="index.php" class="text-lg font-black tracking-tight">SHOP<span class="text-emerald-300">VERSE</span></a>
                <p class="text-[10px] font-bold uppercase tracking-[.22em] text-emerald-100/60">Store control</p>
            </div>
        </div>

        <div class="px-5 pt-7">
            <p class="px-3 text-[10px] font-bold uppercase tracking-[.2em] text-emerald-100/45">Workspace</p>
            <nav class="mt-3 space-y-1" aria-label="Admin navigation">
                <?php foreach ($adminNavItems as $item): ?>
                    <?php $active = $adminSection === $item['key']; ?>
                    <a href="<?= e($item['href']) ?>"
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition <?= $active ? 'bg-emerald-400 font-bold text-[#10251f] shadow-lg shadow-emerald-950/20' : 'font-medium text-emerald-50/75 hover:bg-white/10 hover:text-white' ?>">
                        <i class="fa-solid <?= e($item['icon']) ?> w-5 text-center"></i>
                        <?= e($item['label']) ?>
                        <?php if ($item['badge'] !== null): ?>
                            <span class="ml-auto rounded-lg px-2 py-0.5 text-xs <?= $active ? 'bg-[#10251f]/15 text-[#10251f]' : 'bg-white/10 text-emerald-50' ?>"><?= (int) $item['badge'] ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>

        <div class="mt-auto p-4">
            <div class="rounded-2xl border border-white/10 bg-white/[.06] p-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-300 font-black text-[#10251f]">
                        <?= e(strtoupper(substr($_SESSION['user']['name'], 0, 1))) ?>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold"><?= e($_SESSION['user']['name']) ?></p>
                        <p class="truncate text-xs text-emerald-50/55">Administrator</p>
                    </div>
                </div>
                <form action="actions/logout.php" method="post" class="mt-4">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <button class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold text-emerald-50/75 transition hover:bg-rose-400/15 hover:text-rose-200">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i> Sign out
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="lg:pl-64">
        <header class="no-print sticky top-0 z-20 border-b border-slate-200/80 bg-white/90 backdrop-blur-xl">
            <div class="flex h-16 items-center justify-between gap-4 px-4 sm:px-7 lg:px-9">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-800 lg:hidden"><i class="fa-solid fa-bag-shopping"></i></span>
                    <div>
                        <p class="text-sm font-bold text-slate-900">Store dashboard</p>
                        <p class="hidden text-xs text-slate-500 sm:block">Good to see you, <?= e(explode(' ', $_SESSION['user']['name'])[0]) ?>.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 sm:gap-3">
                    <span class="hidden items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 sm:inline-flex">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span> Store is live
                    </span>
                    <a href="index.php" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700 transition hover:border-emerald-300 hover:text-emerald-800 sm:px-4 sm:text-sm">
                        <i class="fa-solid fa-arrow-up-right-from-square"></i><span class="hidden sm:inline">View store</span>
                    </a>
                </div>
            </div>
            <nav class="flex gap-2 overflow-x-auto border-t border-slate-100 px-4 py-2.5 lg:hidden" aria-label="Mobile admin navigation">
                <?php foreach ($adminNavItems as $item): ?>
                    <?php $active = $adminSection === $item['key']; ?>
                    <a href="<?= e($item['href']) ?>"
                       class="shrink-0 rounded-full px-4 py-1.5 text-xs font-bold <?= $active ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-100 text-slate-700' ?>">
                        <?= e($item['label']) ?>
                    </a>
                <?php endforeach; ?>
                <form action="actions/logout.php" method="post" class="ml-auto shrink-0">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <button class="rounded-full bg-rose-50 px-4 py-1.5 text-xs font-bold text-rose-700">Sign out</button>
                </form>
            </nav>
        </header>
        <main class="mx-auto max-w-[1500px] px-4 py-7 sm:px-7 sm:py-9 lg:px-9">
