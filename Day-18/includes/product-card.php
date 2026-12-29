<?php
$discountPct = discount_percentage($product['price'], $product['compare_at_price'] ?? null);
$inWishlist = !empty($wishlistedIds[(int) $product['id']]);
$avgRating = (float) ($product['avg_rating'] ?? 0);
$reviewCount = (int) ($product['review_count'] ?? 0);
$stock = (int) $product['stock'];
?>
<article class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:-translate-y-1 hover:shadow-xl">
    <div class="relative aspect-[4/3] overflow-hidden bg-slate-100">
        <a href="product.php?id=<?= (int) $product['id'] ?>" class="block h-full w-full">
            <img src="<?= e($product['image_url']) ?>" alt="<?= e($product['name']) ?>" loading="lazy"
                class="h-full w-full object-cover transition duration-500 group-hover:scale-105 <?= $stock < 1 ? 'opacity-60' : '' ?>">
        </a>
        <div class="pointer-events-none absolute left-3 top-3 flex flex-wrap gap-1.5">
            <span class="rounded-full bg-white/95 px-3 py-1 text-xs font-bold text-slate-700 shadow-sm"><?= e($product['category']) ?></span>
            <?php if ($discountPct !== null): ?>
                <span class="rounded-full bg-rose-600 px-2.5 py-1 text-xs font-black text-white shadow-sm">-<?= $discountPct ?>%</span>
            <?php endif; ?>
        </div>

        <?php if (!is_admin_logged_in()): ?>
            <form action="actions/wishlist.php" method="post" class="wishlist-toggle-form absolute right-3 top-3">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                <input type="hidden" name="return_to" value="<?= e('index.php') ?>">
                <button type="submit"
                    class="flex h-9 w-9 items-center justify-center rounded-full bg-white/95 shadow-sm transition hover:scale-105 <?= $inWishlist ? 'text-rose-600' : 'text-slate-500 hover:text-rose-600' ?>"
                    aria-label="<?= $inWishlist ? 'Remove from wishlist' : 'Save to wishlist' ?>"
                    title="<?= $inWishlist ? 'Remove from wishlist' : 'Save to wishlist' ?>">
                    <i class="<?= $inWishlist ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                </button>
            </form>
        <?php endif; ?>

        <?php if ($stock > 0 && $stock <= 5): ?>
            <span class="pointer-events-none absolute bottom-3 left-3 rounded-full bg-amber-100/95 px-2.5 py-1 text-[11px] font-bold text-amber-900">Only <?= $stock ?> left</span>
        <?php elseif ($stock < 1): ?>
            <span class="pointer-events-none absolute inset-x-0 bottom-0 bg-slate-900/80 py-1.5 text-center text-xs font-bold uppercase tracking-wider text-white">Out of stock</span>
        <?php endif; ?>
    </div>

    <div class="flex flex-1 flex-col p-4">
        <a href="product.php?id=<?= (int) $product['id'] ?>" class="line-clamp-1 text-lg font-bold text-slate-900 hover:text-emerald-700"><?= e($product['name']) ?></a>
        <div class="mt-1 flex items-center gap-1.5 text-xs text-slate-500">
            <?php if ($reviewCount > 0): ?>
                <?= render_stars($avgRating) ?>
                <span class="font-semibold text-slate-700"><?= number_format($avgRating, 1) ?></span>
                <span>(<?= $reviewCount ?>)</span>
            <?php else: ?>
                <span class="text-slate-400">No reviews yet</span>
            <?php endif; ?>
        </div>
        <p class="mt-2 line-clamp-2 min-h-10 text-sm leading-5 text-slate-500"><?= e($product['description']) ?></p>

        <div class="mt-auto flex items-center justify-between gap-3 pt-4">
            <div>
                <div class="flex items-baseline gap-2">
                    <p class="text-lg font-black text-slate-900"><?= money($product['price']) ?></p>
                    <?php if ($discountPct !== null): ?>
                        <p class="text-xs font-semibold text-slate-400 line-through"><?= money($product['compare_at_price']) ?></p>
                    <?php endif; ?>
                </div>
                <p class="text-xs text-slate-500"><?= $stock > 0 ? $stock . ' in stock' : 'Unavailable' ?></p>
            </div>
            <?php if (!is_admin_logged_in()): ?>
                <form action="actions/cart.php" method="post" class="add-to-cart-form" data-ajax-cart>
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                    <input type="hidden" name="redirect_back" value="index.php#products">
                    <button <?= $stock < 1 ? 'disabled' : '' ?>
                        class="flex h-11 w-11 items-center justify-center rounded-full bg-emerald-700 text-white transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:bg-slate-300"
                        aria-label="Add <?= e($product['name']) ?> to cart" title="Add to cart">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</article>
