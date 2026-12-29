<?php
require __DIR__ . '/includes/bootstrap.php';

if (is_admin_logged_in()) {
    set_flash('info', 'Administrators manage orders from the Admin Portal.');
    redirect('admin/index.php');
}

$cartData = sync_cart_with_db($pdo);
$items = $cartData['items'];
$subtotalCents = $cartData['subtotal_cents'];
$hasUnavailable = $cartData['has_unavailable'];

$couponCode = $_SESSION['coupon_code'] ?? null;
$totals = calculate_order_totals($pdo, $subtotalCents, $couponCode);
if ($couponCode && $totals['coupon'] === null && $subtotalCents > 0) {
    unset($_SESSION['coupon_code']);
    if ($totals['coupon_error']) {
        set_flash('info', $totals['coupon_error']);
    }
}

$freeShippingProgress = $subtotalCents >= FREE_SHIPPING_THRESHOLD_CENTS
    ? 100
    : (int) min(100, round(($subtotalCents / FREE_SHIPPING_THRESHOLD_CENTS) * 100));

$pageTitle = 'Your cart | Shopverse';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/top-header.php';
require __DIR__ . '/includes/main-header.php';
require __DIR__ . '/includes/navigation.php';
?>
<main class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Almost yours</p>
            <h1 class="mt-1.5 text-3xl font-black text-slate-950">Your shopping cart</h1>
        </div>
        <?php if ($items): ?>
            <form action="actions/cart.php" method="post" class="confirm-action"
                data-title="Clear your entire cart?"
                data-message="All items and any applied promo code will be removed."
                data-confirm="Clear cart">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="clear">
                <button class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-bold text-slate-600 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700">
                    <i class="fa-regular fa-trash-can"></i> Clear cart
                </button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (!$items): ?>
        <div class="rounded-3xl border border-dashed border-slate-300 py-16 text-center">
            <i class="fa-solid fa-basket-shopping text-4xl text-slate-300"></i>
            <h2 class="mt-4 text-xl font-bold text-slate-900">Your cart is waiting for something good</h2>
            <p class="mt-1 text-sm text-slate-500">Explore our collection and add your favorites to get started.</p>
            <a href="index.php#products" class="mt-6 inline-block rounded-full bg-emerald-700 px-7 py-3 text-sm font-bold text-white hover:bg-emerald-800">Browse products</a>
        </div>
    <?php else: ?>
        <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-bold text-emerald-900">
                <span>
                    <i class="fa-solid fa-truck-fast mr-1.5 text-emerald-700"></i>
                    <?php if ($totals['free_shipping_remaining_cents'] === 0): ?>
                        You have unlocked FREE standard shipping!
                    <?php else: ?>
                        Add <?= money($totals['free_shipping_remaining_cents'] / 100) ?> more for FREE shipping (orders $50+)
                    <?php endif; ?>
                </span>
                <span><?= $freeShippingProgress ?>%</span>
            </div>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-emerald-100">
                <div class="h-full rounded-full bg-emerald-600 transition-all" style="width: <?= $freeShippingProgress ?>%"></div>
            </div>
        </div>

        <div class="grid items-start gap-8 lg:grid-cols-[1fr_380px]">
            <div class="space-y-4">
                <?php foreach ($items as $item): ?>
                    <article class="flex flex-wrap items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-nowrap">
                        <a href="product.php?id=<?= (int) $item['id'] ?>" class="shrink-0">
                            <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['name']) ?>" class="h-24 w-24 rounded-xl bg-slate-100 object-cover">
                        </a>
                        <div class="min-w-0 flex-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700"><?= e($item['category']) ?></p>
                            <a href="product.php?id=<?= (int) $item['id'] ?>" class="mt-0.5 block truncate text-base font-bold text-slate-900 hover:text-emerald-700"><?= e($item['name']) ?></a>
                            <p class="mt-1 text-sm text-slate-500"><?= money($item['price']) ?> each</p>
                            <?php if (!$item['available']): ?>
                                <p class="mt-1 text-xs font-semibold text-rose-700">
                                    <?= (int) $item['is_active'] !== 1 ? 'This product is no longer available.' : 'Only ' . (int) $item['stock'] . ' left in stock. Adjust quantity or remove.' ?>
                                </p>
                            <?php elseif ((int) $item['stock'] <= 5): ?>
                                <p class="mt-1 text-xs font-semibold text-amber-700">Only <?= (int) $item['stock'] ?> left in stock</p>
                            <?php endif; ?>
                        </div>

                        <div class="flex w-full items-center justify-between gap-3 sm:w-auto sm:justify-end">
                            <form action="actions/cart.php" method="post" class="flex items-center gap-2">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="set_quantity">
                                <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                <div class="flex items-center overflow-hidden rounded-xl border border-slate-300">
                                    <button type="submit" name="quantity" value="<?= max(0, (int) $item['quantity'] - 1) ?>" class="px-2.5 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100" aria-label="Decrease quantity">&minus;</button>
                                    <label class="sr-only" for="qty-<?= (int) $item['id'] ?>">Quantity</label>
                                    <input id="qty-<?= (int) $item['id'] ?>" type="number" name="quantity" min="0" max="<?= max((int) $item['stock'], (int) $item['quantity']) ?>" value="<?= (int) $item['quantity'] ?>" class="w-12 border-x border-slate-200 py-1.5 text-center text-sm font-semibold outline-none">
                                    <button type="submit" name="quantity" value="<?= min((int) $item['stock'], (int) $item['quantity'] + 1) ?>" <?= (int) $item['quantity'] >= (int) $item['stock'] ? 'disabled' : '' ?> class="px-2.5 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 disabled:opacity-40" aria-label="Increase quantity">+</button>
                                </div>
                                <button class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700 hover:border-emerald-700 hover:text-emerald-700">Update</button>
                            </form>

                            <p class="w-20 text-right font-black text-slate-900"><?= money($item['line_total']) ?></p>

                            <form action="actions/cart.php" method="post">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                <button class="rounded-xl p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-700" aria-label="Remove <?= e($item['name']) ?>" title="Remove item">
                                    <i class="fa-regular fa-trash-can"></i>
                                </button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>

                <a href="index.php#products" class="inline-flex items-center gap-2 pt-2 text-sm font-bold text-emerald-700 hover:text-emerald-900">
                    <i class="fa-solid fa-arrow-left"></i> Keep shopping
                </a>
            </div>

            <aside class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-black text-slate-950">Order summary</h2>

                <?php if ($totals['coupon']): ?>
                    <div class="mt-4 flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs">
                        <div>
                            <p class="font-bold text-emerald-900"><i class="fa-solid fa-ticket mr-1.5"></i><?= e($totals['coupon']['code']) ?> applied</p>
                            <p class="text-emerald-700"><?= e($totals['coupon']['description']) ?></p>
                        </div>
                        <form action="actions/cart.php" method="post">
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="remove_coupon">
                            <button class="font-bold text-rose-700 hover:underline">Remove</button>
                        </form>
                    </div>
                <?php else: ?>
                    <form action="actions/cart.php" method="post" class="mt-4 flex gap-2">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="apply_coupon">
                        <label class="sr-only" for="cart-coupon">Promo code</label>
                        <input id="cart-coupon" type="text" name="coupon_code" placeholder="Promo code (e.g. WELCOME10)" maxlength="40"
                            class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-semibold uppercase outline-none focus:border-emerald-600">
                        <button class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700">Apply</button>
                    </form>
                <?php endif; ?>

                <div class="mt-5 space-y-3 border-t border-slate-100 pt-4 text-sm">
                    <div class="flex justify-between"><span class="text-slate-500">Subtotal</span><strong><?= money($totals['subtotal_cents'] / 100) ?></strong></div>
                    <?php if ($totals['discount_cents'] > 0): ?>
                        <div class="flex justify-between text-emerald-700"><span>Promo discount</span><strong>-<?= money($totals['discount_cents'] / 100) ?></strong></div>
                    <?php endif; ?>
                    <div class="flex justify-between"><span class="text-slate-500">Shipping</span><strong><?= $totals['shipping_cents'] === 0 ? 'Free' : money($totals['shipping_cents'] / 100) ?></strong></div>
                    <div class="flex justify-between border-t border-slate-100 pt-3 text-base">
                        <span class="font-bold text-slate-900">Estimated total</span>
                        <strong class="text-xl font-black text-slate-950"><?= money($totals['total_cents'] / 100) ?></strong>
                    </div>
                </div>

                <?php if ($hasUnavailable): ?>
                    <p class="mt-4 rounded-xl bg-rose-50 p-3 text-xs font-semibold text-rose-700">Please update or remove unavailable items before proceeding to checkout.</p>
                <?php endif; ?>

                <a href="checkout.php" class="mt-5 block w-full rounded-xl bg-emerald-700 px-5 py-3.5 text-center text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800 <?= ($subtotalCents <= 0 || $hasUnavailable) ? 'pointer-events-none opacity-50' : '' ?>">
                    Continue to checkout &middot; <?= money($totals['total_cents'] / 100) ?>
                </a>
                <p class="mt-3 text-center text-xs text-slate-400">Demo store checkout &mdash; no real card charge occurs.</p>
            </aside>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
