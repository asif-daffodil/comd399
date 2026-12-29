<?php
require __DIR__ . '/includes/bootstrap.php';

if (!is_customer_logged_in()) {
    if (is_admin_logged_in()) {
        set_flash('info', 'Administrators cannot place customer orders. Please sign in as a customer.');
        redirect('admin/index.php');
    }
    set_flash('info', 'Sign in or create a customer account to continue checkout.');
    redirect('login.php?return_to=checkout.php');
}

$cartData = sync_cart_with_db($pdo);
$checkoutItems = $cartData['items'];
if (!$checkoutItems) {
    set_flash('info', 'Your cart is empty.');
    redirect('cart.php');
}
if ($cartData['has_unavailable'] || $cartData['subtotal_cents'] <= 0) {
    set_flash('error', 'A product in your cart is no longer available in that quantity. Please review your cart.');
    redirect('cart.php');
}

$userStmt = $pdo->prepare('SELECT name, email, phone, address, city, postal_code, country FROM users WHERE id = :id');
$userStmt->execute(['id' => (int) $_SESSION['user']['id']]);
$userProfile = $userStmt->fetch() ?: $_SESSION['user'];

$oldDetails = $_SESSION['_old_checkout'] ?? [];
unset($_SESSION['_old_checkout']);

$couponCode = $_SESSION['coupon_code'] ?? null;
$totals = calculate_order_totals($pdo, $cartData['subtotal_cents'], $couponCode);
if ($couponCode && $totals['coupon'] === null) {
    unset($_SESSION['coupon_code']);
}

$selectedPayment = $oldDetails['payment_method'] ?? 'cod';

$pageTitle = 'Checkout | Shopverse';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/top-header.php';
require __DIR__ . '/includes/main-header.php';
require __DIR__ . '/includes/navigation.php';
?>
<main class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">One last step</p>
            <h1 class="mt-1.5 text-3xl font-black text-slate-950">Checkout</h1>
            <p class="mt-1.5 text-sm text-slate-500">Confirm your delivery address, choose a payment method, and place your order.</p>
        </div>
        <a href="cart.php" class="text-sm font-bold text-emerald-700 hover:underline"><i class="fa-solid fa-arrow-left mr-1"></i> Edit cart</a>
    </div>

    <div class="grid items-start gap-8 lg:grid-cols-[1fr_400px]">
        <div class="space-y-6">
            <form id="checkout-form" action="actions/checkout.php" method="post" class="space-y-6">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">

                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
                    <div class="mb-6 flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-800"><i class="fa-solid fa-location-dot"></i></span>
                        <div>
                            <h2 class="text-xl font-black text-slate-950">Delivery information</h2>
                            <p class="text-sm text-slate-500">Where should we send your order?</p>
                        </div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-sm font-semibold text-slate-700">Recipient name
                            <input type="text" name="recipient_name" required maxlength="120" autocomplete="name"
                                value="<?= e($oldDetails['recipient_name'] ?? ($userProfile['name'] ?? '')) ?>"
                                class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
                        </label>
                        <label class="block text-sm font-semibold text-slate-700">Contact email
                            <input type="email" name="customer_email" required maxlength="190" autocomplete="email"
                                value="<?= e($oldDetails['customer_email'] ?? ($userProfile['email'] ?? '')) ?>"
                                class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
                        </label>
                        <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">Phone number
                            <input type="tel" name="phone" required maxlength="40" autocomplete="tel" placeholder="+880 1XXX-XXXXXX"
                                value="<?= e($oldDetails['phone'] ?? ($userProfile['phone'] ?? '')) ?>"
                                class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
                        </label>
                        <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">Street address
                            <input type="text" name="address" required maxlength="255" autocomplete="street-address"
                                value="<?= e($oldDetails['address'] ?? ($userProfile['address'] ?? '')) ?>"
                                class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
                        </label>
                        <label class="block text-sm font-semibold text-slate-700">City / District
                            <input type="text" name="city" required maxlength="100" autocomplete="address-level2"
                                value="<?= e($oldDetails['city'] ?? ($userProfile['city'] ?? '')) ?>"
                                class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
                        </label>
                        <label class="block text-sm font-semibold text-slate-700">Postal code
                            <input type="text" name="postal_code" required maxlength="40" autocomplete="postal-code"
                                value="<?= e($oldDetails['postal_code'] ?? ($userProfile['postal_code'] ?? '')) ?>"
                                class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
                        </label>
                        <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">Country
                            <input type="text" name="country" required maxlength="100" autocomplete="country-name"
                                value="<?= e($oldDetails['country'] ?? (($userProfile['country'] ?? '') !== '' ? $userProfile['country'] : 'Bangladesh')) ?>"
                                class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
                        </label>
                        <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">Delivery notes <span class="font-normal text-slate-400">(optional)</span>
                            <textarea name="notes" rows="2" maxlength="500" placeholder="Apartment gate code, preferred delivery time..."
                                class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 font-normal outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"><?= e($oldDetails['notes'] ?? '') ?></textarea>
                        </label>
                    </div>

                    <label class="mt-5 inline-flex items-center gap-2.5 text-sm font-semibold text-slate-700">
                        <input type="checkbox" name="save_address" value="1" checked class="h-4 w-4 rounded accent-emerald-700">
                        Save these delivery details to my profile for future orders
                    </label>
                </section>

                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
                    <div class="mb-5 flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-800"><i class="fa-regular fa-credit-card"></i></span>
                        <div>
                            <h2 class="text-xl font-black text-slate-950">Payment method</h2>
                            <p class="text-sm text-slate-500">Demo environment &mdash; no live payment is charged.</p>
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <?php foreach ([
                            ['cod', 'Cash on Delivery', 'Pay in cash when your package arrives', 'fa-money-bill-wave'],
                            ['card_demo', 'Card (Demo)', 'Simulated instant card confirmation', 'fa-credit-card'],
                            ['mobile_demo', 'Mobile Wallet (Demo)', 'Simulated bKash / Nagad payment', 'fa-mobile-screen-button'],
                        ] as [$value, $label, $desc, $icon]): ?>
                            <label class="flex cursor-pointer flex-col rounded-2xl border p-4 transition has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/60 has-[:checked]:ring-2 has-[:checked]:ring-emerald-100 border-slate-200 hover:border-slate-300">
                                <div class="flex items-center justify-between">
                                    <i class="fa-solid <?= e($icon) ?> text-lg text-emerald-700"></i>
                                    <input type="radio" name="payment_method" value="<?= e($value) ?>" <?= $selectedPayment === $value ? 'checked' : '' ?> class="h-4 w-4 accent-emerald-700">
                                </div>
                                <span class="mt-3 text-sm font-bold text-slate-900"><?= e($label) ?></span>
                                <span class="mt-1 text-xs leading-4 text-slate-500"><?= e($desc) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>
            </form>
        </div>

        <aside class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:sticky lg:top-24">
            <h2 class="text-xl font-black text-slate-950">Order summary</h2>
            <div class="mt-5 max-h-72 space-y-4 overflow-y-auto pr-1">
                <?php foreach ($checkoutItems as $item): ?>
                    <div class="flex items-center gap-3">
                        <div class="relative shrink-0">
                            <img src="<?= e($item['image_url']) ?>" alt="" class="h-14 w-14 rounded-xl bg-slate-100 object-cover">
                            <span class="absolute -right-2 -top-2 flex h-5 min-w-5 items-center justify-center rounded-full bg-slate-800 px-1 text-[10px] font-bold text-white"><?= (int) $item['quantity'] ?></span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-slate-900"><?= e($item['name']) ?></p>
                            <p class="text-xs text-slate-500"><?= money($item['price']) ?> each</p>
                        </div>
                        <p class="text-sm font-bold text-slate-900"><?= money($item['line_total']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mt-5 border-t border-slate-100 pt-4">
                <?php if ($totals['coupon']): ?>
                    <div class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs">
                        <span class="font-bold text-emerald-900"><i class="fa-solid fa-ticket mr-1"></i><?= e($totals['coupon']['code']) ?></span>
                        <form action="actions/cart.php" method="post">
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="remove_coupon">
                            <input type="hidden" name="redirect_back" value="checkout.php">
                            <button class="font-bold text-rose-700 hover:underline">Remove</button>
                        </form>
                    </div>
                <?php else: ?>
                    <form action="actions/cart.php" method="post" class="flex gap-2">
                        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="apply_coupon">
                        <input type="hidden" name="redirect_back" value="checkout.php">
                        <label class="sr-only" for="checkout-coupon">Promo code</label>
                        <input id="checkout-coupon" type="text" name="coupon_code" placeholder="Promo code" maxlength="40"
                            class="min-w-0 flex-1 rounded-xl border border-slate-300 px-3 py-2 text-xs font-semibold uppercase outline-none focus:border-emerald-600">
                        <button class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-bold text-white hover:bg-emerald-700">Apply</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="mt-4 space-y-2.5 border-t border-slate-100 pt-4 text-sm">
                <div class="flex justify-between"><span class="text-slate-500">Subtotal</span><strong><?= money($totals['subtotal_cents'] / 100) ?></strong></div>
                <?php if ($totals['discount_cents'] > 0): ?>
                    <div class="flex justify-between text-emerald-700"><span>Discount (<?= e($totals['coupon']['code']) ?>)</span><strong>-<?= money($totals['discount_cents'] / 100) ?></strong></div>
                <?php endif; ?>
                <div class="flex justify-between"><span class="text-slate-500">Shipping</span><strong><?= $totals['shipping_cents'] === 0 ? 'Free' : money($totals['shipping_cents'] / 100) ?></strong></div>
                <div class="flex justify-between border-t border-slate-100 pt-3 text-base">
                    <span class="font-bold text-slate-900">Total</span>
                    <strong class="text-xl font-black text-slate-950"><?= money($totals['total_cents'] / 100) ?></strong>
                </div>
            </div>

            <button type="submit" form="checkout-form" class="mt-5 w-full rounded-xl bg-emerald-700 px-5 py-3.5 font-bold text-white shadow-sm transition hover:bg-emerald-800">
                <i class="fa-solid fa-circle-check mr-2"></i>Place order
            </button>
            <a href="cart.php" class="mt-3 block text-center text-sm font-semibold text-slate-500 hover:text-emerald-700">Back to cart</a>
        </aside>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
