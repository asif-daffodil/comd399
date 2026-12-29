<?php
require __DIR__ . '/includes/bootstrap.php';
require_login('wishlist.php');

$userId = (int) $_SESSION['user']['id'];
$stmt = $pdo->prepare(
    'SELECT p.id, p.name, p.category, p.price, p.compare_at_price, p.image_url, p.stock, p.is_active
     FROM wishlists w
     JOIN products p ON p.id = w.product_id
     WHERE w.user_id = :user_id AND p.is_active = 1
     ORDER BY w.created_at DESC'
);
$stmt->execute(['user_id' => $userId]);
$products = $stmt->fetchAll();

$pageTitle = 'My wishlist | Shopverse';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/top-header.php';
require __DIR__ . '/includes/main-header.php';
require __DIR__ . '/includes/navigation.php';
?>
<main class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Saved items</p>
            <h1 class="mt-1.5 text-3xl font-black text-slate-950">My wishlist</h1>
            <p class="mt-1 text-sm text-slate-500">Items you saved for later.</p>
        </div>
        <a href="index.php#products" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-700 hover:border-emerald-600 hover:text-emerald-700">Browse catalog</a>
    </div>

    <?php if (!$products): ?>
        <div class="rounded-3xl border border-dashed border-slate-300 py-16 text-center">
            <i class="fa-regular fa-heart text-4xl text-slate-300"></i>
            <h2 class="mt-4 text-xl font-bold text-slate-900">Your wishlist is empty</h2>
            <p class="mt-1 text-sm text-slate-500">Tap the heart icon on any product to save it here.</p>
            <a href="index.php#products" class="mt-6 inline-block rounded-full bg-emerald-700 px-6 py-3 text-sm font-bold text-white hover:bg-emerald-800">Explore products</a>
        </div>
    <?php else: ?>
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            <?php foreach ($products as $item): ?>
                <?php $discountPct = discount_percentage($item['price'], $item['compare_at_price']); ?>
                <article class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <a href="product.php?id=<?= (int) $item['id'] ?>" class="relative block aspect-[4/3] overflow-hidden bg-slate-100">
                        <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['name']) ?>" class="h-full w-full object-cover">
                        <?php if ($discountPct !== null): ?>
                            <span class="absolute left-3 top-3 rounded-full bg-rose-600 px-2.5 py-1 text-xs font-black text-white">-<?= $discountPct ?>%</span>
                        <?php endif; ?>
                    </a>
                    <div class="flex flex-1 flex-col p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700"><?= e($item['category']) ?></p>
                        <a href="product.php?id=<?= (int) $item['id'] ?>" class="mt-1 truncate text-base font-bold text-slate-900 hover:text-emerald-700"><?= e($item['name']) ?></a>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="text-lg font-black text-slate-950"><?= money($item['price']) ?></span>
                            <?php if ($discountPct !== null): ?>
                                <span class="text-xs text-slate-400 line-through"><?= money($item['compare_at_price']) ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="mt-1 text-xs text-slate-500"><?= (int) $item['stock'] > 0 ? (int) $item['stock'] . ' in stock' : 'Out of stock' ?></p>

                        <div class="mt-auto flex items-center gap-2 pt-4">
                            <form action="actions/cart.php" method="post" class="add-to-cart-form flex-1" data-ajax-cart>
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                <input type="hidden" name="redirect_back" value="wishlist.php">
                                <button <?= (int) $item['stock'] < 1 ? 'disabled' : '' ?> class="w-full rounded-xl bg-emerald-700 px-3 py-2.5 text-xs font-bold text-white hover:bg-emerald-800 disabled:bg-slate-300">
                                    Add to cart
                                </button>
                            </form>
                            <form action="actions/wishlist.php" method="post">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                <input type="hidden" name="return_to" value="wishlist.php">
                                <button class="rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-bold text-slate-500 hover:border-rose-300 hover:text-rose-700" title="Remove from wishlist">
                                    <i class="fa-regular fa-trash-can"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
