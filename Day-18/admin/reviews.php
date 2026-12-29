<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$reviews = $pdo->query(
    'SELECT r.id, r.rating, r.title, r.comment, r.created_at,
            p.id AS product_id, p.name AS product_name,
            u.name AS customer_name, u.email AS customer_email
     FROM reviews r
     JOIN products p ON p.id = r.product_id
     JOIN users u ON u.id = r.user_id
     ORDER BY r.created_at DESC, r.id DESC'
)->fetchAll();

$adminSection = 'reviews';
$pageTitle = 'Reviews | Shopverse Admin';
require __DIR__ . '/_layout_top.php';
?>

<div class="mb-6">
    <p class="text-xs font-bold uppercase tracking-[.18em] text-emerald-700">Feedback</p>
    <h1 class="mt-1 text-3xl font-black tracking-tight text-slate-950">Customer reviews</h1>
    <p class="mt-1 text-sm text-slate-500">Monitor ratings and moderate customer reviews across your catalog.</p>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto p-4 sm:p-5">
        <table class="js-datatable display stripe hover w-full">
            <thead>
                <tr><th>Product</th><th>Customer</th><th>Rating</th><th>Review</th><th>Date</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($reviews as $rev): ?>
                    <tr>
                        <td>
                            <a href="product.php?id=<?= (int) $rev['product_id'] ?>#reviews" class="font-bold text-emerald-800 hover:underline"><?= e($rev['product_name']) ?></a>
                        </td>
                        <td>
                            <p class="font-semibold text-slate-800"><?= e($rev['customer_name']) ?></p>
                            <p class="text-xs text-slate-400"><?= e($rev['customer_email']) ?></p>
                        </td>
                        <td data-order="<?= (int) $rev['rating'] ?>"><?= render_stars((float) $rev['rating']) ?></td>
                        <td class="max-w-md">
                            <p class="font-bold text-slate-900"><?= e($rev['title']) ?></p>
                            <p class="line-clamp-2 text-xs text-slate-600"><?= e($rev['comment']) ?></p>
                        </td>
                        <td data-order="<?= e($rev['created_at']) ?>" class="text-xs text-slate-500"><?= e(date('M j, Y', strtotime($rev['created_at']))) ?></td>
                        <td>
                            <form action="actions/admin-review-delete.php" method="post" class="confirm-action"
                                data-title="Delete this review?"
                                data-message="This review will be permanently removed from the product page."
                                data-confirm="Delete review">
                                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="review_id" value="<?= (int) $rev['id'] ?>">
                                <button class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-50">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
