<?php
$navCategories = isset($pdo) ? active_categories($pdo) : [];
$currentPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
$activeCategory = trim((string) ($_GET['category'] ?? ''));
$isOnSale = ($_GET['on_sale'] ?? '') === '1';
$isNewest = ($_GET['sort'] ?? '') === 'newest';
?>
<nav class="no-print border-b border-slate-200 bg-white" aria-label="Main navigation">
    <div class="mx-auto flex max-w-7xl items-center gap-6 overflow-x-auto px-4 py-3 text-sm font-semibold whitespace-nowrap sm:px-6 lg:px-8">
        <a href="index.php#products"
           class="flex shrink-0 items-center gap-2 <?= $currentPage === 'index.php' && $activeCategory === '' && !$isOnSale && !$isNewest ? 'text-emerald-700' : 'text-slate-700 hover:text-emerald-700' ?>">
            <i class="fa-solid fa-bars"></i> Shop all
        </a>
        <a href="index.php?sort=newest#products"
           class="<?= $isNewest ? 'text-emerald-700' : 'text-slate-700 hover:text-emerald-700' ?>">New arrivals</a>
        <a href="index.php?on_sale=1#products"
           class="inline-flex items-center gap-1.5 <?= $isOnSale ? 'text-rose-700' : 'text-slate-700 hover:text-rose-700' ?>">
            <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-black uppercase text-rose-700">Sale</span> Deals
        </a>
        <?php foreach ($navCategories as $cat): ?>
            <a href="index.php?category=<?= rawurlencode($cat['category']) ?>#products"
               class="<?= $activeCategory === $cat['category'] ? 'text-emerald-700 underline decoration-2 underline-offset-4' : 'text-slate-700 hover:text-emerald-700' ?>">
                <?= e($cat['category']) ?>
            </a>
        <?php endforeach; ?>
        <?php if (is_customer_logged_in()): ?>
            <a href="orders.php" class="ml-auto <?= $currentPage === 'orders.php' || $currentPage === 'order-detail.php' ? 'text-emerald-700' : 'text-slate-700 hover:text-emerald-700' ?>">
                My orders
            </a>
        <?php endif; ?>
        <a href="cart.php" class="<?= is_customer_logged_in() ? '' : 'ml-auto' ?> text-emerald-700 hover:text-emerald-900">
            Your cart <i class="fa-solid fa-arrow-right ml-1"></i>
        </a>
    </div>
</nav>
