<?php
require __DIR__ . '/includes/bootstrap.php';

$search = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$minPriceRaw = trim((string) ($_GET['min_price'] ?? ''));
$maxPriceRaw = trim((string) ($_GET['max_price'] ?? ''));
$minPrice = ($minPriceRaw !== '' && is_numeric($minPriceRaw) && (float) $minPriceRaw >= 0) ? (float) $minPriceRaw : null;
$maxPrice = ($maxPriceRaw !== '' && is_numeric($maxPriceRaw) && (float) $maxPriceRaw >= 0) ? (float) $maxPriceRaw : null;
$inStockOnly = ($_GET['in_stock'] ?? '') === '1';
$onSaleOnly = ($_GET['on_sale'] ?? '') === '1';
$sort = (string) ($_GET['sort'] ?? 'featured');
$allowedSorts = [
    'featured' => 'p.is_featured DESC, p.created_at DESC, p.id DESC',
    'newest' => 'p.created_at DESC, p.id DESC',
    'price_asc' => 'p.price ASC, p.id DESC',
    'price_desc' => 'p.price DESC, p.id DESC',
    'rating' => 'avg_rating DESC, review_count DESC, p.id DESC',
    'name_asc' => 'p.name ASC',
];
if (!isset($allowedSorts[$sort])) {
    $sort = 'featured';
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 8;

$where = ['p.is_active = 1'];
$params = [];

if ($search !== '') {
    $where[] = '(p.name LIKE :search_name OR p.description LIKE :search_desc OR p.category LIKE :search_cat OR p.sku LIKE :search_sku)';
    $like = '%' . $search . '%';
    $params['search_name'] = $like;
    $params['search_desc'] = $like;
    $params['search_cat'] = $like;
    $params['search_sku'] = $like;
}
if ($category !== '') {
    $where[] = 'p.category = :category';
    $params['category'] = $category;
}
if ($minPrice !== null) {
    $where[] = 'p.price >= :min_price';
    $params['min_price'] = $minPrice;
}
if ($maxPrice !== null) {
    $where[] = 'p.price <= :max_price';
    $params['max_price'] = $maxPrice;
}
if ($inStockOnly) {
    $where[] = 'p.stock > 0';
}
if ($onSaleOnly) {
    $where[] = 'p.compare_at_price IS NOT NULL AND p.compare_at_price > p.price';
}

$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereSql");
$countStmt->execute($params);
$totalProducts = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalProducts / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$orderBy = $allowedSorts[$sort];
$sql = "SELECT p.id, p.sku, p.name, p.description, p.price, p.compare_at_price, p.image_url, p.category, p.stock, p.is_featured,
               COALESCE(AVG(r.rating), 0) AS avg_rating,
               COUNT(r.id) AS review_count
        FROM products p
        LEFT JOIN reviews r ON r.product_id = p.id
        WHERE $whereSql
        GROUP BY p.id
        ORDER BY $orderBy
        LIMIT $perPage OFFSET $offset";
$statement = $pdo->prepare($sql);
$statement->execute($params);
$products = $statement->fetchAll();

$categories = active_categories($pdo);
$wishlistedIds = wishlist_product_ids($pdo, $_SESSION['user']['id'] ?? null);
$hasActiveFilters = $search !== '' || $category !== '' || $minPrice !== null || $maxPrice !== null || $inStockOnly || $onSaleOnly || $sort !== 'featured';

$baseFilterQuery = array_filter([
    'q' => $search !== '' ? $search : null,
    'category' => $category !== '' ? $category : null,
    'min_price' => $minPrice !== null ? (string) $minPrice : null,
    'max_price' => $maxPrice !== null ? (string) $maxPrice : null,
    'in_stock' => $inStockOnly ? '1' : null,
    'on_sale' => $onSaleOnly ? '1' : null,
    'sort' => $sort !== 'featured' ? $sort : null,
], static fn($v): bool => $v !== null);

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/top-header.php';
require __DIR__ . '/includes/main-header.php';
require __DIR__ . '/includes/navigation.php';
?>

<main>
    <?php require __DIR__ . '/includes/hero.php'; ?>

    <section id="products" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.2em] text-emerald-700">Shop our collection</p>
                <h2 class="mt-1.5 text-3xl font-black text-slate-900">
                    <?= $onSaleOnly ? 'On sale & deals' : ($category !== '' ? e($category) : 'Popular products') ?>
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Showing <?= count($products) ?> of <?= $totalProducts ?> product<?= $totalProducts === 1 ? '' : 's' ?>
                    <?= $search !== '' ? ' for "' . e($search) . '"' : '' ?>
                </p>
            </div>
            <?php if ($hasActiveFilters): ?>
                <a href="index.php#products" class="inline-flex items-center gap-1.5 rounded-full border border-slate-300 px-4 py-2 text-xs font-bold text-slate-700 hover:border-rose-300 hover:text-rose-700">
                    <i class="fa-solid fa-xmark"></i> Clear all filters
                </a>
            <?php endif; ?>
        </div>

        <div class="mb-6 flex flex-wrap gap-2">
            <a href="index.php#products"
               class="rounded-full px-4 py-2 text-xs font-bold transition <?= $category === '' && !$onSaleOnly ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:border-emerald-600 hover:text-emerald-700' ?>">
                All items
            </a>
            <a href="index.php?on_sale=1#products"
               class="rounded-full px-4 py-2 text-xs font-bold transition <?= $onSaleOnly ? 'bg-rose-600 text-white' : 'border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' ?>">
                <i class="fa-solid fa-tag mr-1"></i>Deals
            </a>
            <?php foreach ($categories as $item): ?>
                <a href="index.php?category=<?= rawurlencode($item['category']) ?>#products"
                   class="rounded-full px-4 py-2 text-xs font-bold transition <?= $category === $item['category'] ? 'bg-emerald-700 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:border-emerald-600 hover:text-emerald-700' ?>">
                    <?= e($item['category']) ?> <span class="opacity-70">(<?= (int) $item['product_count'] ?>)</span>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="get" action="index.php#products" class="mb-8 grid gap-3 rounded-2xl border border-slate-200 bg-slate-50/80 p-4 sm:grid-cols-2 lg:grid-cols-6">
            <div>
                <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500" for="filter-q">Keyword</label>
                <input id="filter-q" name="q" value="<?= e($search) ?>" placeholder="Search name, SKU..."
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm outline-none focus:border-emerald-600">
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500" for="filter-category">Category</label>
                <select id="filter-category" name="category" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-emerald-600">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $item): ?>
                        <option value="<?= e($item['category']) ?>" <?= $category === $item['category'] ? 'selected' : '' ?>><?= e($item['category']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500" for="filter-min">Min $</label>
                    <input id="filter-min" name="min_price" type="number" min="0" step="0.01" value="<?= $minPrice !== null ? e($minPriceRaw) : '' ?>" placeholder="0"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-emerald-600">
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500" for="filter-max">Max $</label>
                    <input id="filter-max" name="max_price" type="number" min="0" step="0.01" value="<?= $maxPrice !== null ? e($maxPriceRaw) : '' ?>" placeholder="Any"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-emerald-600">
                </div>
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500" for="filter-sort">Sort by</label>
                <select id="filter-sort" name="sort" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-emerald-600">
                    <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Featured</option>
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest arrivals</option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to high</option>
                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to low</option>
                    <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Top rated</option>
                    <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name (A–Z)</option>
                </select>
            </div>
            <div class="flex flex-col justify-end gap-2">
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="checkbox" name="in_stock" value="1" <?= $inStockOnly ? 'checked' : '' ?> class="h-4 w-4 rounded accent-emerald-700">
                    In stock only
                </label>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="checkbox" name="on_sale" value="1" <?= $onSaleOnly ? 'checked' : '' ?> class="h-4 w-4 rounded accent-rose-600">
                    On sale only
                </label>
            </div>
            <div class="flex items-end">
                <button class="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">
                    Apply filters
                </button>
            </div>
        </form>

        <?php if (!$products): ?>
            <div class="rounded-3xl border border-dashed border-slate-300 py-16 text-center">
                <i class="fa-solid fa-magnifying-glass text-3xl text-slate-300"></i>
                <p class="mt-3 text-lg font-bold text-slate-700">No products match your filters.</p>
                <p class="mt-1 text-sm text-slate-500">Try clearing a filter or searching for another item.</p>
                <a href="index.php#products" class="mt-5 inline-block rounded-full bg-emerald-700 px-6 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">Reset filters</a>
            </div>
        <?php else: ?>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <?php foreach ($products as $product): ?>
                    <?php require __DIR__ . '/includes/product-card.php'; ?>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="mt-10 flex items-center justify-center gap-2" aria-label="Product pagination">
                    <?php if ($page > 1): ?>
                        <?php $prevQuery = http_build_query($baseFilterQuery + ['page' => $page - 1]); ?>
                        <a href="index.php?<?= e($prevQuery) ?>#products" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-bold text-slate-700 hover:border-emerald-600 hover:text-emerald-700">
                            <i class="fa-solid fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php $pageQuery = http_build_query($baseFilterQuery + ['page' => $p]); ?>
                        <a href="index.php?<?= e($pageQuery) ?>#products"
                           class="rounded-xl px-4 py-2 text-sm font-bold <?= $p === $page ? 'bg-emerald-700 text-white' : 'border border-slate-300 text-slate-700 hover:border-emerald-600 hover:text-emerald-700' ?>">
                            <?= $p ?>
                        </a>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <?php $nextQuery = http_build_query($baseFilterQuery + ['page' => $page + 1]); ?>
                        <a href="index.php?<?= e($nextQuery) ?>#products" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-bold text-slate-700 hover:border-emerald-600 hover:text-emerald-700">
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <section class="bg-emerald-50">
        <div class="mx-auto grid max-w-7xl gap-5 px-4 py-10 sm:grid-cols-3 sm:px-6 lg:px-8">
            <?php foreach ([
                ['fa-truck-fast', 'Free shipping over $50', 'Flat $5.99 shipping on smaller carts'],
                ['fa-ticket', 'Promo codes supported', 'Apply WELCOME10 or SAVE15 at checkout'],
                ['fa-arrow-rotate-left', 'Easy order tracking', 'Track status and cancel pending orders anytime'],
            ] as [$icon, $title, $detail]): ?>
                <div class="flex items-center gap-4 rounded-2xl bg-white p-5 shadow-sm">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xl text-emerald-700"><i class="fa-solid <?= e($icon) ?>"></i></span>
                    <div><p class="font-bold text-slate-900"><?= e($title) ?></p><p class="mt-1 text-sm text-slate-500"><?= e($detail) ?></p></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
