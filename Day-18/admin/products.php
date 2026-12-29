<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$editingProductId = filter_var($_GET['edit_product'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$editingProduct = null;
if ($editingProductId) {
    $editQuery = $pdo->prepare(
        'SELECT id, sku, name, description, price, compare_at_price, image_url, category, stock, is_featured, is_active
         FROM products WHERE id = :id'
    );
    $editQuery->execute(['id' => $editingProductId]);
    $editingProduct = $editQuery->fetch() ?: null;
    if (!$editingProduct) {
        set_flash('error', 'That product no longer exists.');
        redirect('admin/products.php');
    }
}

$oldProductValues = $_SESSION['_old_product'] ?? null;
$oldProductId = $_SESSION['_old_product_id'] ?? null;
unset($_SESSION['_old_product'], $_SESSION['_old_product_id']);

$productForm = $oldProductValues ?? $editingProduct ?? [
    'sku' => '',
    'name' => '',
    'description' => '',
    'price' => '',
    'compare_at_price' => '',
    'image_url' => '',
    'category' => '',
    'stock' => 10,
    'is_featured' => 0,
    'is_active' => 1,
];
$formProductId = $oldProductId ?: ($editingProduct['id'] ?? null);

$filter = (string) ($_GET['filter'] ?? 'all');
$whereSql = match ($filter) {
    'featured' => 'WHERE is_featured = 1',
    'on_sale' => 'WHERE compare_at_price IS NOT NULL AND compare_at_price > price',
    'low_stock' => 'WHERE is_active = 1 AND stock > 0 AND stock <= 5',
    'out_of_stock' => 'WHERE is_active = 1 AND stock = 0',
    'hidden' => 'WHERE is_active = 0',
    default => '',
};

$products = $pdo->query(
    "SELECT id, sku, name, category, price, compare_at_price, stock, image_url, is_featured, is_active, created_at
     FROM products $whereSql ORDER BY created_at DESC, id DESC"
)->fetchAll();
$categorySuggestions = $pdo->query('SELECT DISTINCT category FROM products ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);

$adminSection = 'products';
$pageTitle = 'Products | Shopverse Admin';
require __DIR__ . '/_layout_top.php';
?>

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-xs font-bold uppercase tracking-[.18em] text-emerald-700">Catalog</p>
        <h1 class="mt-1 text-3xl font-black tracking-tight text-slate-950">Products</h1>
        <p class="mt-1 text-sm text-slate-500">Add, edit, upload product photos, manage sale prices, and control stock.</p>
    </div>
    <a href="admin/products.php#product-form" class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-800">
        <i class="fa-solid fa-plus"></i> Add product
    </a>
</div>

<div id="product-form" class="mb-6 scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
    <div class="mb-5 flex items-start justify-between gap-4">
        <div>
            <h2 class="text-lg font-black text-slate-950"><?= $formProductId ? 'Edit product #' . (int) $formProductId : 'Add a new product' ?></h2>
            <p class="mt-1 text-sm text-slate-500">Upload a JPG/PNG/WEBP image or paste an image URL.</p>
        </div>
        <?php if ($formProductId): ?>
            <a href="admin/products.php" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50">Cancel edit</a>
        <?php endif; ?>
    </div>

    <form action="actions/admin-product-save.php" method="post" enctype="multipart/form-data" class="grid gap-4 md:grid-cols-2">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="product_id" value="<?= e($formProductId ?? '') ?>">

        <label class="block text-sm font-semibold text-slate-700">Product name
            <input type="text" name="name" required maxlength="180" value="<?= e($productForm['name']) ?>"
                class="mt-1.5 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal outline-none focus:border-emerald-600">
        </label>
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block text-sm font-semibold text-slate-700">Category
                <input type="text" name="category" required maxlength="80" list="category-options" value="<?= e($productForm['category']) ?>" placeholder="Fashion, Electronics..."
                    class="mt-1.5 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal outline-none focus:border-emerald-600">
                <datalist id="category-options">
                    <?php foreach ($categorySuggestions as $cat): ?>
                        <option value="<?= e($cat) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </label>
            <label class="block text-sm font-semibold text-slate-700">SKU <span class="font-normal text-slate-400">(optional)</span>
                <input type="text" name="sku" maxlength="64" value="<?= e($productForm['sku'] ?? '') ?>" placeholder="SV-ACC-004"
                    class="mt-1.5 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal uppercase outline-none focus:border-emerald-600">
            </label>
        </div>

        <div class="grid gap-4 sm:grid-cols-3 md:col-span-2">
            <label class="block text-sm font-semibold text-slate-700">Sale Price (USD)
                <input type="number" name="price" required min="0.01" max="99999999.99" step="0.01" value="<?= e($productForm['price']) ?>"
                    class="mt-1.5 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal outline-none focus:border-emerald-600">
            </label>
            <label class="block text-sm font-semibold text-slate-700">Original / Compare-at Price <span class="font-normal text-slate-400">(optional)</span>
                <input type="number" name="compare_at_price" min="0.01" max="99999999.99" step="0.01" value="<?= e($productForm['compare_at_price'] ?? '') ?>" placeholder="Leave blank if not on sale"
                    class="mt-1.5 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal outline-none focus:border-emerald-600">
            </label>
            <label class="block text-sm font-semibold text-slate-700">Available stock
                <input type="number" name="stock" required min="0" max="4294967295" step="1" value="<?= e($productForm['stock']) ?>"
                    class="mt-1.5 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal outline-none focus:border-emerald-600">
            </label>
        </div>

        <label class="block text-sm font-semibold text-slate-700">Image URL <span class="font-normal text-slate-400">(or upload file on right)</span>
            <input id="product-image-url" type="text" name="image_url" maxlength="1000" value="<?= e($productForm['image_url']) ?>" placeholder="https://example.com/image.jpg"
                class="mt-1.5 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal outline-none focus:border-emerald-600">
        </label>
        <label class="block text-sm font-semibold text-slate-700">Upload Image <span class="font-normal text-slate-400">(JPG, PNG, WEBP, max 3MB)</span>
            <input id="product-image-file" type="file" name="image_file" accept="image/jpeg,image/png,image/webp"
                class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-normal text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-emerald-800 hover:file:bg-emerald-100">
        </label>

        <label class="block text-sm font-semibold text-slate-700 md:col-span-2">Description
            <textarea name="description" rows="3" required maxlength="65535"
                class="mt-1.5 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-normal outline-none focus:border-emerald-600"><?= e($productForm['description']) ?></textarea>
        </label>

        <div class="flex flex-wrap items-center justify-between gap-4 md:col-span-2">
            <div class="flex flex-wrap items-center gap-6">
                <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
                    <input type="checkbox" name="is_active" value="1" <?= (int) $productForm['is_active'] === 1 ? 'checked' : '' ?> class="h-4 w-4 rounded accent-emerald-700">
                    Visible in storefront
                </label>
                <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
                    <input type="checkbox" name="is_featured" value="1" <?= (int) ($productForm['is_featured'] ?? 0) === 1 ? 'checked' : '' ?> class="h-4 w-4 rounded accent-emerald-700">
                    Featured highlight
                </label>
            </div>
            <button class="inline-flex items-center gap-2 rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">
                <i class="fa-solid <?= $formProductId ? 'fa-floppy-disk' : 'fa-plus' ?>"></i>
                <?= $formProductId ? 'Save changes' : 'Create product' ?>
            </button>
        </div>
    </form>
</div>

<div class="mb-4 flex flex-wrap gap-2">
    <?php foreach ([
        'all' => 'All products',
        'featured' => 'Featured',
        'on_sale' => 'On sale',
        'low_stock' => 'Low stock (1–5)',
        'out_of_stock' => 'Out of stock',
        'hidden' => 'Hidden',
    ] as $key => $label): ?>
        <a href="admin/products.php<?= $key === 'all' ? '' : '?filter=' . e($key) ?>"
           class="rounded-full px-4 py-1.5 text-xs font-bold transition <?= $filter === $key ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:border-emerald-600 hover:text-emerald-700' ?>">
            <?= e($label) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto p-4 sm:p-5">
        <table class="js-datatable display stripe hover w-full">
            <thead>
                <tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Flags</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($products as $product): ?>
                <?php $disc = discount_percentage($product['price'], $product['compare_at_price']); ?>
                <tr>
                    <td>
                        <div class="flex min-w-[220px] items-center gap-3">
                            <img src="<?= e($product['image_url']) ?>" alt="" class="h-11 w-11 rounded-xl bg-slate-100 object-cover">
                            <div>
                                <p class="font-bold text-slate-800"><?= e($product['name']) ?></p>
                                <p class="text-xs text-slate-400">#<?= (int) $product['id'] ?><?= $product['sku'] ? ' &middot; ' . e($product['sku']) : '' ?></p>
                            </div>
                        </div>
                    </td>
                    <td><?= e($product['category']) ?></td>
                    <td data-order="<?= e($product['price']) ?>">
                        <span class="font-semibold text-slate-900"><?= money($product['price']) ?></span>
                        <?php if ($disc !== null): ?>
                            <span class="block text-xs text-slate-400 line-through"><?= money($product['compare_at_price']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td data-order="<?= (int) $product['stock'] ?>">
                        <span class="font-semibold <?= (int) $product['stock'] === 0 ? 'text-rose-700' : ((int) $product['stock'] <= 5 ? 'text-amber-700' : 'text-slate-700') ?>"><?= (int) $product['stock'] ?></span>
                        <?php if ((int) $product['stock'] === 0): ?>
                            <span class="ml-1 text-[10px] font-bold uppercase text-rose-600">Out</span>
                        <?php elseif ((int) $product['stock'] <= 5): ?>
                            <span class="ml-1 text-[10px] font-bold uppercase text-amber-600">Low</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="flex flex-wrap gap-1">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-bold <?= (int) $product['is_active'] === 1 ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                                <?= (int) $product['is_active'] === 1 ? 'Active' : 'Hidden' ?>
                            </span>
                            <?php if ((int) $product['is_featured'] === 1): ?>
                                <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-bold text-amber-700">Featured</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <div class="flex items-center gap-2">
                            <a href="admin/products.php?edit_product=<?= (int) $product['id'] ?>#product-form" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-bold text-slate-700 hover:border-emerald-500 hover:text-emerald-700">Edit</a>
                            <form action="actions/admin-product-delete.php" method="post" class="confirm-action"
                                data-title="Remove this product?"
                                data-message="If it has order history it will be hidden from the store so past order records remain intact."
                                data-confirm="Remove product">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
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
