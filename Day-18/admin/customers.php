<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$users = $pdo->query(
    "SELECT u.id, u.name, u.email, u.role, u.phone, u.city, u.country, u.created_at,
            COUNT(o.id) AS order_count,
            COALESCE(SUM(CASE WHEN o.status != 'cancelled' THEN o.total ELSE 0 END), 0) AS total_spent
     FROM users u
     LEFT JOIN orders o ON o.user_id = u.id
     GROUP BY u.id
     ORDER BY u.created_at DESC, u.id DESC"
)->fetchAll();

$adminSection = 'customers';
$pageTitle = 'Customers | Shopverse Admin';
require __DIR__ . '/_layout_top.php';
?>

<div class="mb-6">
    <p class="text-xs font-bold uppercase tracking-[.18em] text-emerald-700">Community</p>
    <h1 class="mt-1 text-3xl font-black tracking-tight text-slate-950">Customers &amp; accounts</h1>
    <p class="mt-1 text-sm text-slate-500">Registered user accounts, locations, order counts, and net lifetime spend.</p>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto p-4 sm:p-5">
        <table class="js-datatable display stripe hover w-full">
            <thead>
                <tr><th>ID</th><th>Name</th><th>Contact</th><th>Location</th><th>Orders</th><th>Net Spent</th><th>Role</th><th>Joined</th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td>#<?= (int) $user['id'] ?></td>
                        <td class="font-bold text-slate-900"><?= e($user['name']) ?></td>
                        <td>
                            <p class="text-slate-700"><?= e($user['email']) ?></p>
                            <?php if ($user['phone'] !== ''): ?><p class="text-xs text-slate-400"><?= e($user['phone']) ?></p><?php endif; ?>
                        </td>
                        <td class="text-xs text-slate-600"><?= e(trim(($user['city'] ? $user['city'] . ', ' : '') . $user['country']) ?: '—') ?></td>
                        <td><?= (int) $user['order_count'] ?></td>
                        <td data-order="<?= e($user['total_spent']) ?>" class="font-bold text-slate-900"><?= money($user['total_spent']) ?></td>
                        <td>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-bold <?= $user['role'] === 'admin' ? 'bg-violet-50 text-violet-700' : 'bg-emerald-50 text-emerald-700' ?>">
                                <?= e(ucfirst($user['role'])) ?>
                            </span>
                        </td>
                        <td data-order="<?= e($user['created_at']) ?>" class="text-xs text-slate-500"><?= e(date('M j, Y', strtotime($user['created_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
