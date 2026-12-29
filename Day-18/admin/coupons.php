<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$editingCouponId = filter_var($_GET['edit_coupon'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$editingCoupon = null;
if ($editingCouponId) {
    $stmt = $pdo->prepare('SELECT * FROM coupons WHERE id = :id');
    $stmt->execute(['id' => $editingCouponId]);
    $editingCoupon = $stmt->fetch() ?: null;
}

$couponForm = $editingCoupon ?? [
    'code' => '',
    'description' => '',
    'discount_type' => 'percent',
    'discount_value' => '',
    'min_order_amount' => '0.00',
    'max_uses' => '',
    'expires_at' => '',
    'is_active' => 1,
];

$coupons = $pdo->query('SELECT * FROM coupons ORDER BY created_at DESC, id DESC')->fetchAll();

$adminSection = 'coupons';
$pageTitle = 'Coupons | Shopverse Admin';
require __DIR__ . '/_layout_top.php';
?>

<div class="mb-6">
    <p class="text-xs font-bold uppercase tracking-[.18em] text-emerald-700">Promotions</p>
    <h1 class="mt-1 text-3xl font-black tracking-tight text-slate-950">Promo codes &amp; coupons</h1>
    <p class="mt-1 text-sm text-slate-500">Create percentage or fixed-amount discounts with minimum spend and usage caps.</p>
</div>

<div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
    <div class="mb-4 flex items-center justify-between">
        <h2 class="text-lg font-black text-slate-950"><?= $editingCoupon ? 'Edit coupon ' . e($editingCoupon['code']) : 'Create a promo code' ?></h2>
        <?php if ($editingCoupon): ?>
            <a href="admin/coupons.php" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600">Cancel edit</a>
        <?php endif; ?>
    </div>
    <form action="actions/admin-coupon-save.php" method="post" class="grid gap-4 md:grid-cols-3">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="coupon_id" value="<?= e($editingCoupon['id'] ?? '') ?>">

        <label class="block text-sm font-semibold text-slate-700">Promo code
            <input type="text" name="code" required maxlength="40" value="<?= e($couponForm['code']) ?>" placeholder="SPRING20"
                class="mt-1.5 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-bold uppercase outline-none focus:border-emerald-600">
        </label>
        <label class="block text-sm font-semibold text-slate-700">Discount type
            <select name="discount_type" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-normal outline-none focus:border-emerald-600">
                <option value="percent" <?= $couponForm['discount_type'] === 'percent' ? 'selected' : '' ?>>Percentage (%)</option>
                <option value="fixed" <?= $couponForm['discount_type'] === 'fixed' ? 'selected' : '' ?>>Fixed amount ($)</option>
            </select>
        </label>
        <label class="block text-sm font-semibold text-slate-700">Discount value
            <input type="number" name="discount_value" required min="0.01" step="0.01" value="<?= e($couponForm['discount_value']) ?>" placeholder="10"
                class="mt-1.5 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal outline-none focus:border-emerald-600">
        </label>

        <label class="block text-sm font-semibold text-slate-700">Minimum order ($)
            <input type="number" name="min_order_amount" min="0" step="0.01" value="<?= e($couponForm['min_order_amount']) ?>"
                class="mt-1.5 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal outline-none focus:border-emerald-600">
        </label>
        <label class="block text-sm font-semibold text-slate-700">Max uses <span class="font-normal text-slate-400">(blank = unlimited)</span>
            <input type="number" name="max_uses" min="1" step="1" value="<?= e($couponForm['max_uses'] ?? '') ?>"
                class="mt-1.5 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal outline-none focus:border-emerald-600">
        </label>
        <label class="block text-sm font-semibold text-slate-700">Expires at <span class="font-normal text-slate-400">(optional)</span>
            <input type="datetime-local" name="expires_at" value="<?= $couponForm['expires_at'] ? e(date('Y-m-d\TH:i', strtotime((string) $couponForm['expires_at']))) : '' ?>"
                class="mt-1.5 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal outline-none focus:border-emerald-600">
        </label>

        <label class="block text-sm font-semibold text-slate-700 md:col-span-2">Description
            <input type="text" name="description" maxlength="255" value="<?= e($couponForm['description']) ?>" placeholder="10% off orders over $30"
                class="mt-1.5 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal outline-none focus:border-emerald-600">
        </label>
        <div class="flex items-end justify-between gap-4">
            <label class="inline-flex items-center gap-2 pb-2.5 text-sm font-semibold text-slate-700">
                <input type="checkbox" name="is_active" value="1" <?= (int) $couponForm['is_active'] === 1 ? 'checked' : '' ?> class="h-4 w-4 rounded accent-emerald-700">
                Active
            </label>
            <button class="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">
                <?= $editingCoupon ? 'Save coupon' : 'Create coupon' ?>
            </button>
        </div>
    </form>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto p-4 sm:p-5">
        <table class="js-datatable display stripe hover w-full">
            <thead>
                <tr><th>Code</th><th>Discount</th><th>Min Spend</th><th>Usage</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($coupons as $c): ?>
                    <tr>
                        <td>
                            <p class="font-black text-slate-900"><?= e($c['code']) ?></p>
                            <p class="text-xs text-slate-500"><?= e($c['description']) ?></p>
                        </td>
                        <td class="font-semibold text-emerald-700">
                            <?= $c['discount_type'] === 'percent' ? e(number_format((float) $c['discount_value'], 0) . '% off') : e(money($c['discount_value']) . ' off') ?>
                        </td>
                        <td><?= money($c['min_order_amount']) ?></td>
                        <td><?= (int) $c['used_count'] ?> / <?= $c['max_uses'] !== null ? (int) $c['max_uses'] : '&infin;' ?></td>
                        <td>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-bold <?= (int) $c['is_active'] === 1 ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                                <?= (int) $c['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                            </span>
                            <?php if ($c['expires_at']): ?>
                                <span class="block text-[11px] text-slate-400">Exp: <?= e(date('M j, Y', strtotime($c['expires_at']))) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                <a href="admin/coupons.php?edit_coupon=<?= (int) $c['id'] ?>" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-bold text-slate-700 hover:border-emerald-500">Edit</a>
                                <form action="actions/admin-coupon-delete.php" method="post" class="confirm-action"
                                    data-title="Delete coupon <?= e($c['code']) ?>?"
                                    data-message="This promo code will no longer work at checkout."
                                    data-confirm="Delete coupon">
                                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="coupon_id" value="<?= (int) $c['id'] ?>">
                                    <button class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-50">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
