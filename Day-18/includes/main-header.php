<?php
$wishlistTotal = isset($pdo) ? wishlist_count($pdo) : 0;
$cartTotal = cart_count();
$searchValue = (string) ($_GET['q'] ?? '');
?>
<header class="no-print sticky top-0 z-30 border-b border-slate-100 bg-white/95 backdrop-blur">
    <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-3.5 sm:gap-4 sm:px-6 lg:px-8">
        <a href="index.php" class="shrink-0 text-2xl font-black tracking-tight text-slate-900">SHOP<span class="text-emerald-600">VERSE</span></a>

        <form action="index.php#products" method="get" role="search" class="mx-auto hidden w-full max-w-xl md:block">
            <div class="flex overflow-hidden rounded-full border border-slate-200 bg-slate-50 transition focus-within:border-emerald-600 focus-within:bg-white focus-within:ring-2 focus-within:ring-emerald-100">
                <label class="sr-only" for="site-search">Search products</label>
                <input id="site-search" name="q" value="<?= e($searchValue) ?>" type="search" placeholder="Search products, categories, SKU..."
                    class="min-w-0 flex-1 bg-transparent px-5 py-2.5 text-sm outline-none">
                <button type="submit" class="bg-emerald-700 px-5 text-white transition hover:bg-emerald-800" aria-label="Search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </div>
        </form>

        <div class="ml-auto flex items-center gap-1.5 sm:gap-3">
            <?php if (!empty($_SESSION['user'])): ?>
                <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                    <a href="admin/index.php" class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-800 transition hover:bg-emerald-100 sm:text-sm">
                        <i class="fa-solid fa-gauge-high"></i><span class="hidden sm:inline">Admin Portal</span>
                    </a>
                <?php else: ?>
                    <details class="relative">
                        <summary class="flex cursor-pointer list-none items-center gap-2 rounded-full px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-emerald-100 text-xs font-black text-emerald-800">
                                <?= e(strtoupper(substr($_SESSION['user']['name'], 0, 1))) ?>
                            </span>
                            <span class="hidden sm:inline">Hi, <?= e(explode(' ', $_SESSION['user']['name'])[0]) ?></span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                        </summary>
                        <div class="absolute right-0 mt-2 w-52 overflow-hidden rounded-2xl border border-slate-200 bg-white py-1.5 shadow-xl">
                            <div class="border-b border-slate-100 px-4 py-2">
                                <p class="truncate text-xs font-bold text-slate-900"><?= e($_SESSION['user']['name']) ?></p>
                                <p class="truncate text-[11px] text-slate-500"><?= e($_SESSION['user']['email']) ?></p>
                            </div>
                            <a href="orders.php" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-emerald-700">
                                <i class="fa-solid fa-box w-4 text-center text-slate-400"></i> My orders
                            </a>
                            <a href="wishlist.php" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-emerald-700">
                                <i class="fa-regular fa-heart w-4 text-center text-slate-400"></i> Wishlist
                            </a>
                            <a href="account.php" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50 hover:text-emerald-700">
                                <i class="fa-regular fa-user w-4 text-center text-slate-400"></i> Account settings
                            </a>
                            <form action="actions/logout.php" method="post" class="mt-1 border-t border-slate-100 pt-1">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <button class="flex w-full items-center gap-2.5 px-4 py-2 text-left text-sm font-semibold text-rose-700 hover:bg-rose-50">
                                    <i class="fa-solid fa-arrow-right-from-bracket w-4 text-center"></i> Sign out
                                </button>
                            </form>
                        </div>
                    </details>
                <?php endif; ?>
            <?php else: ?>
                <a href="login.php" class="flex items-center gap-2 rounded-full px-3 py-2 text-slate-700 transition hover:bg-slate-100" aria-label="Sign in">
                    <i class="fa-regular fa-user text-lg"></i>
                    <span class="hidden text-sm font-semibold lg:block">Sign in</span>
                </a>
            <?php endif; ?>

            <?php if (!is_admin_logged_in()): ?>
                <a href="<?= is_customer_logged_in() ? 'wishlist.php' : 'login.php?return_to=wishlist.php' ?>"
                   class="relative flex items-center gap-1.5 rounded-full p-2 text-slate-700 transition hover:bg-slate-100"
                   aria-label="Wishlist" title="Wishlist">
                    <i class="fa-regular fa-heart text-lg"></i>
                    <span data-wishlist-count class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-slate-800 px-1 text-[10px] font-bold text-white <?= $wishlistTotal > 0 ? '' : 'hidden' ?>"><?= $wishlistTotal ?></span>
                </a>
                <a href="cart.php" class="relative flex items-center gap-2 rounded-full p-2 text-slate-700 transition hover:bg-slate-100" aria-label="Shopping cart">
                    <i class="fa-solid fa-cart-shopping text-lg"></i>
                    <span class="hidden text-sm font-semibold lg:block">Cart</span>
                    <span data-cart-count class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-emerald-700 px-1 text-[10px] font-bold text-white"><?= $cartTotal ?></span>
                </a>
            <?php else: ?>
                <form action="actions/logout.php" method="post">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <button class="rounded-full p-2 text-slate-700 hover:bg-slate-100" aria-label="Sign out" title="Sign out">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="border-t border-slate-100 px-4 py-2.5 md:hidden">
        <form action="index.php#products" method="get" role="search">
            <div class="flex overflow-hidden rounded-full border border-slate-200 bg-slate-50 focus-within:border-emerald-600 focus-within:bg-white">
                <label class="sr-only" for="mobile-site-search">Search products</label>
                <input id="mobile-site-search" name="q" value="<?= e($searchValue) ?>" type="search" placeholder="Search products..."
                    class="min-w-0 flex-1 bg-transparent px-4 py-2 text-sm outline-none">
                <button type="submit" class="bg-emerald-700 px-4 text-white" aria-label="Search">
                    <i class="fa-solid fa-magnifying-glass text-sm"></i>
                </button>
            </div>
        </form>
    </div>
</header>
