<?php
require __DIR__ . '/includes/bootstrap.php';

$productId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$product = null;
$reviews = [];
$ratingStats = ['avg' => 0.0, 'count' => 0, 'breakdown' => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]];
$userReview = null;
$relatedProducts = [];

if ($productId) {
    $statement = $pdo->prepare(
        'SELECT id, sku, name, description, price, compare_at_price, image_url, category, stock, is_featured
         FROM products WHERE id = :id AND is_active = 1'
    );
    $statement->execute(['id' => $productId]);
    $product = $statement->fetch() ?: null;
}

if (!$product) {
    http_response_code(404);
} else {
    $reviewsStmt = $pdo->prepare(
        'SELECT r.id, r.user_id, r.rating, r.title, r.comment, r.created_at, u.name AS reviewer_name
         FROM reviews r
         JOIN users u ON u.id = r.user_id
         WHERE r.product_id = :product_id
         ORDER BY r.created_at DESC, r.id DESC'
    );
    $reviewsStmt->execute(['product_id' => $productId]);
    $reviews = $reviewsStmt->fetchAll();

    $sum = 0;
    foreach ($reviews as $rev) {
        $stars = (int) $rev['rating'];
        $sum += $stars;
        if (isset($ratingStats['breakdown'][$stars])) {
            $ratingStats['breakdown'][$stars]++;
        }
        if (is_customer_logged_in() && (int) $rev['user_id'] === (int) $_SESSION['user']['id']) {
            $userReview = $rev;
        }
    }
    $ratingStats['count'] = count($reviews);
    $ratingStats['avg'] = $ratingStats['count'] > 0 ? $sum / $ratingStats['count'] : 0.0;

    $relatedStmt = $pdo->prepare(
        'SELECT p.id, p.name, p.description, p.price, p.compare_at_price, p.image_url, p.category, p.stock,
                COALESCE(AVG(r.rating), 0) AS avg_rating, COUNT(r.id) AS review_count
         FROM products p
         LEFT JOIN reviews r ON r.product_id = p.id
         WHERE p.is_active = 1 AND p.category = :category AND p.id != :id
         GROUP BY p.id
         ORDER BY p.is_featured DESC, p.created_at DESC
         LIMIT 4'
    );
    $relatedStmt->execute(['category' => $product['category'], 'id' => $productId]);
    $relatedProducts = $relatedStmt->fetchAll();
}

$wishlistedIds = wishlist_product_ids($pdo, $_SESSION['user']['id'] ?? null);
$inWishlist = $product ? !empty($wishlistedIds[(int) $product['id']]) : false;

$pageTitle = $product ? $product['name'] . ' | Shopverse' : 'Product not found | Shopverse';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/top-header.php';
require __DIR__ . '/includes/main-header.php';
require __DIR__ . '/includes/navigation.php';
?>
<main class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <?php if (!$product): ?>
        <div class="rounded-3xl border border-slate-200 p-12 text-center">
            <h1 class="text-2xl font-black">Product not found</h1>
            <p class="mt-2 text-sm text-slate-500">This item may have been removed or hidden from the catalog.</p>
            <a href="index.php#products" class="mt-5 inline-block rounded-full bg-emerald-700 px-6 py-3 text-sm font-bold text-white">Back to shop</a>
        </div>
    <?php else: ?>
        <?php
        $discountPct = discount_percentage($product['price'], $product['compare_at_price'] ?? null);
        $stock = (int) $product['stock'];
        ?>
        <nav class="mb-6 flex items-center gap-2 text-xs font-semibold text-slate-500" aria-label="Breadcrumb">
            <a href="index.php" class="hover:text-emerald-700">Home</a>
            <i class="fa-solid fa-chevron-right text-[9px]"></i>
            <a href="index.php?category=<?= rawurlencode($product['category']) ?>#products" class="hover:text-emerald-700"><?= e($product['category']) ?></a>
            <i class="fa-solid fa-chevron-right text-[9px]"></i>
            <span class="truncate text-slate-800"><?= e($product['name']) ?></span>
        </nav>

        <div class="grid items-start gap-10 lg:grid-cols-2">
            <div class="relative overflow-hidden rounded-3xl border border-slate-200 bg-slate-100">
                <img src="<?= e($product['image_url']) ?>" alt="<?= e($product['name']) ?>" class="aspect-square w-full object-cover">
                <?php if ($discountPct !== null): ?>
                    <span class="absolute left-5 top-5 rounded-full bg-rose-600 px-3.5 py-1.5 text-xs font-black text-white shadow">Save <?= $discountPct ?>%</span>
                <?php endif; ?>
            </div>

            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="index.php?category=<?= rawurlencode($product['category']) ?>#products" class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold uppercase tracking-widest text-emerald-700"><?= e($product['category']) ?></a>
                    <?php if (!empty($product['sku'])): ?>
                        <span class="text-xs font-semibold text-slate-400">SKU: <?= e($product['sku']) ?></span>
                    <?php endif; ?>
                </div>

                <h1 class="mt-3 text-3xl font-black tracking-tight text-slate-950 sm:text-4xl"><?= e($product['name']) ?></h1>

                <div class="mt-3 flex items-center gap-2 text-sm">
                    <?php if ($ratingStats['count'] > 0): ?>
                        <?= render_stars($ratingStats['avg'], 'text-sm') ?>
                        <a href="product.php?id=<?= (int) $product['id'] ?>#reviews" class="font-semibold text-slate-700 hover:text-emerald-700">
                            <?= number_format($ratingStats['avg'], 1) ?> (<?= $ratingStats['count'] ?> review<?= $ratingStats['count'] === 1 ? '' : 's' ?>)
                        </a>
                    <?php else: ?>
                        <a href="product.php?id=<?= (int) $product['id'] ?>#reviews" class="text-slate-500 hover:text-emerald-700">Be the first to review</a>
                    <?php endif; ?>
                </div>

                <div class="mt-5 flex flex-wrap items-baseline gap-3">
                    <p class="text-3xl font-black text-slate-950"><?= money($product['price']) ?></p>
                    <?php if ($discountPct !== null): ?>
                        <p class="text-lg font-semibold text-slate-400 line-through"><?= money($product['compare_at_price']) ?></p>
                        <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700">
                            Save <?= money((float) $product['compare_at_price'] - (float) $product['price']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <p class="mt-5 leading-7 text-slate-600"><?= nl2br(e($product['description'])) ?></p>

                <div class="mt-5 inline-flex items-center gap-2 rounded-full px-3.5 py-1.5 text-xs font-bold <?= $stock > 0 ? ($stock <= 5 ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-800') : 'bg-rose-50 text-rose-700' ?>">
                    <span class="h-2 w-2 rounded-full <?= $stock > 0 ? ($stock <= 5 ? 'bg-amber-500' : 'bg-emerald-500') : 'bg-rose-500' ?>"></span>
                    <?= $stock > 0 ? ($stock <= 5 ? "Low stock: only $stock remaining" : "$stock in stock & ready to ship") : 'Currently out of stock' ?>
                </div>

                <?php if (!is_admin_logged_in()): ?>
                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <form action="actions/cart.php" method="post" class="add-to-cart-form flex flex-wrap items-center gap-3" data-ajax-cart>
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                            <input type="hidden" name="redirect_back" value="<?= e('product.php?id=' . (int) $product['id']) ?>">
                            <div class="flex items-center overflow-hidden rounded-full border border-slate-300 bg-white">
                                <button type="button" data-qty-step="-1" class="px-3.5 py-3 text-sm font-bold text-slate-600 hover:bg-slate-100" aria-label="Decrease quantity">&minus;</button>
                                <label class="sr-only" for="detail-qty">Quantity</label>
                                <input id="detail-qty" type="number" name="quantity" value="1" min="1" max="<?= max(1, $stock) ?>"
                                    class="w-12 border-x border-slate-200 py-3 text-center text-sm font-bold outline-none">
                                <button type="button" data-qty-step="1" class="px-3.5 py-3 text-sm font-bold text-slate-600 hover:bg-slate-100" aria-label="Increase quantity">+</button>
                            </div>
                            <button <?= $stock < 1 ? 'disabled' : '' ?> class="rounded-full bg-emerald-700 px-8 py-3.5 font-bold text-white shadow-sm transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:bg-slate-300">
                                <i class="fa-solid fa-cart-plus mr-2"></i>Add to cart
                            </button>
                        </form>

                        <form action="actions/wishlist.php" method="post" class="wishlist-toggle-form">
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                            <input type="hidden" name="return_to" value="<?= e('product.php?id=' . (int) $product['id']) ?>">
                            <button type="submit" class="flex h-12 w-12 items-center justify-center rounded-full border border-slate-300 bg-white transition hover:border-rose-300 <?= $inWishlist ? 'text-rose-600' : 'text-slate-500 hover:text-rose-600' ?>"
                                aria-label="Toggle wishlist" title="Save to wishlist">
                                <i class="<?= $inWishlist ? 'fa-solid' : 'fa-regular' ?> fa-heart text-lg"></i>
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

                <div class="mt-8 grid gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600 sm:grid-cols-3">
                    <div class="flex items-center gap-2.5"><i class="fa-solid fa-truck-fast text-base text-emerald-700"></i><span>Free shipping $50+</span></div>
                    <div class="flex items-center gap-2.5"><i class="fa-solid fa-rotate-left text-base text-emerald-700"></i><span>30-day easy returns</span></div>
                    <div class="flex items-center gap-2.5"><i class="fa-solid fa-shield-halved text-base text-emerald-700"></i><span>Verified store catalog</span></div>
                </div>
            </div>
        </div>

        <section id="reviews" class="mt-16 scroll-mt-24 border-t border-slate-200 pt-12">
            <div class="grid gap-10 lg:grid-cols-[340px_1fr]">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Customer feedback</p>
                    <h2 class="mt-1 text-2xl font-black text-slate-950">Reviews &amp; ratings</h2>
                    <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-5">
                        <div class="flex items-baseline gap-3">
                            <span class="text-4xl font-black text-slate-950"><?= number_format($ratingStats['avg'], 1) ?></span>
                            <div>
                                <?= render_stars($ratingStats['avg'], 'text-sm') ?>
                                <p class="mt-1 text-xs text-slate-500">Based on <?= $ratingStats['count'] ?> review<?= $ratingStats['count'] === 1 ? '' : 's' ?></p>
                            </div>
                        </div>
                        <div class="mt-5 space-y-2">
                            <?php for ($s = 5; $s >= 1; $s--): ?>
                                <?php $pct = $ratingStats['count'] > 0 ? (int) round(($ratingStats['breakdown'][$s] / $ratingStats['count']) * 100) : 0; ?>
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="w-8 font-semibold text-slate-600"><?= $s ?> <i class="fa-solid fa-star text-amber-400"></i></span>
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-200">
                                        <div class="h-full rounded-full bg-amber-400" style="width: <?= $pct ?>%"></div>
                                    </div>
                                    <span class="w-7 text-right text-slate-500"><?= $ratingStats['breakdown'][$s] ?></span>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <?php if (is_customer_logged_in()): ?>
                        <form action="actions/review.php" method="post" class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                            <h3 class="text-base font-black text-slate-900"><?= $userReview ? 'Update your review' : 'Write a review' ?></h3>
                            <label class="mt-3 block text-xs font-bold text-slate-700">Rating
                                <select name="rating" required class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-semibold outline-none focus:border-emerald-600">
                                    <?php for ($r = 5; $r >= 1; $r--): ?>
                                        <option value="<?= $r ?>" <?= (int) ($userReview['rating'] ?? 5) === $r ? 'selected' : '' ?>><?= $r ?> Star<?= $r === 1 ? '' : 's' ?></option>
                                    <?php endfor; ?>
                                </select>
                            </label>
                            <label class="mt-3 block text-xs font-bold text-slate-700">Headline
                                <input type="text" name="title" required maxlength="120" value="<?= e($userReview['title'] ?? '') ?>" placeholder="Summary of your experience"
                                    class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-normal outline-none focus:border-emerald-600">
                            </label>
                            <label class="mt-3 block text-xs font-bold text-slate-700">Review
                                <textarea name="comment" rows="3" required maxlength="2000" placeholder="Share what you liked..."
                                    class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-normal outline-none focus:border-emerald-600"><?= e($userReview['comment'] ?? '') ?></textarea>
                            </label>
                            <button class="mt-4 w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-700">
                                <?= $userReview ? 'Update review' : 'Submit review' ?>
                            </button>
                        </form>
                    <?php elseif (!is_admin_logged_in()): ?>
                        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 text-center">
                            <p class="text-sm text-slate-600">Have this product? Sign in to share your review.</p>
                            <a href="login.php?return_to=<?= rawurlencode('product.php?id=' . (int) $product['id']) ?>" class="mt-3 inline-block rounded-xl bg-emerald-700 px-5 py-2.5 text-xs font-bold text-white hover:bg-emerald-800">Sign in to review</a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="space-y-4">
                    <?php if (!$reviews): ?>
                        <div class="rounded-2xl border border-dashed border-slate-300 py-14 text-center text-sm text-slate-500">
                            No customer reviews yet for this product.
                        </div>
                    <?php else: ?>
                        <?php foreach ($reviews as $rev): ?>
                            <article class="rounded-2xl border border-slate-200 bg-white p-5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald-100 text-xs font-black text-emerald-800">
                                            <?= e(strtoupper(substr($rev['reviewer_name'], 0, 1))) ?>
                                        </span>
                                        <div>
                                            <p class="text-sm font-bold text-slate-900"><?= e($rev['reviewer_name']) ?></p>
                                            <p class="text-xs text-slate-400"><?= e(date('M j, Y', strtotime($rev['created_at']))) ?></p>
                                        </div>
                                    </div>
                                    <?= render_stars((float) $rev['rating']) ?>
                                </div>
                                <?php if ($rev['title'] !== ''): ?>
                                    <h4 class="mt-3 text-sm font-bold text-slate-900"><?= e($rev['title']) ?></h4>
                                <?php endif; ?>
                                <p class="mt-1.5 text-sm leading-6 text-slate-600"><?= nl2br(e($rev['comment'])) ?></p>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <?php if ($relatedProducts): ?>
            <section class="mt-16 border-t border-slate-200 pt-12">
                <div class="mb-6 flex items-end justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">More in <?= e($product['category']) ?></p>
                        <h2 class="mt-1 text-2xl font-black text-slate-950">You might also like</h2>
                    </div>
                    <a href="index.php?category=<?= rawurlencode($product['category']) ?>#products" class="text-sm font-bold text-emerald-700 hover:underline">View category</a>
                </div>
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    <?php foreach ($relatedProducts as $product): ?>
                        <?php require __DIR__ . '/includes/product-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</main>

<script>
    document.querySelectorAll('[data-qty-step]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById('detail-qty');
            if (!input) return;
            const step = Number(btn.dataset.qtyStep || 0);
            const min = Number(input.min || 1);
            const max = Number(input.max || 999);
            const next = Math.min(max, Math.max(min, (Number(input.value) || 1) + step));
            input.value = String(next);
        });
    });
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
