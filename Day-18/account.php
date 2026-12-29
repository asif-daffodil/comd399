<?php
require __DIR__ . '/includes/bootstrap.php';
require_login('account.php');

$stmt = $pdo->prepare('SELECT id, name, email, phone, address, city, postal_code, country, created_at FROM users WHERE id = :id');
$stmt->execute(['id' => (int) $_SESSION['user']['id']]);
$user = $stmt->fetch();
if (!$user) {
    redirect('actions/logout.php');
}

$pageTitle = 'Account settings | Shopverse';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/top-header.php';
require __DIR__ . '/includes/main-header.php';
require __DIR__ . '/includes/navigation.php';
?>
<main class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Customer account</p>
            <h1 class="mt-1.5 text-3xl font-black text-slate-950">Account settings</h1>
            <p class="mt-1 text-sm text-slate-500">Manage your saved delivery address and security details.</p>
        </div>
        <a href="orders.php" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-700 hover:border-emerald-600 hover:text-emerald-700">View my orders</a>
    </div>

    <div class="grid gap-8 lg:grid-cols-[1.2fr_.8fr]">
        <form action="actions/account.php" method="post" class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_type" value="profile">
            <h2 class="text-xl font-black text-slate-950">Profile &amp; default delivery address</h2>
            <p class="mt-1 text-xs text-slate-500">Your saved address automatically fills checkout for faster ordering.</p>

            <div class="mt-6 grid gap-4 sm:grid-cols-2">
                <label class="block text-sm font-semibold text-slate-700">Full name
                    <input type="text" name="name" required minlength="2" maxlength="120" value="<?= e($user['name']) ?>"
                        class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 font-normal outline-none focus:border-emerald-600">
                </label>
                <label class="block text-sm font-semibold text-slate-700">Email address
                    <input type="email" value="<?= e($user['email']) ?>" disabled
                        class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 font-normal text-slate-500">
                </label>
                <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">Phone number
                    <input type="tel" name="phone" maxlength="40" value="<?= e($user['phone']) ?>" placeholder="+880 1XXX-XXXXXX"
                        class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 font-normal outline-none focus:border-emerald-600">
                </label>
                <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">Street address
                    <input type="text" name="address" maxlength="255" value="<?= e($user['address']) ?>"
                        class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 font-normal outline-none focus:border-emerald-600">
                </label>
                <label class="block text-sm font-semibold text-slate-700">City / District
                    <input type="text" name="city" maxlength="100" value="<?= e($user['city']) ?>"
                        class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 font-normal outline-none focus:border-emerald-600">
                </label>
                <label class="block text-sm font-semibold text-slate-700">Postal code
                    <input type="text" name="postal_code" maxlength="40" value="<?= e($user['postal_code']) ?>"
                        class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 font-normal outline-none focus:border-emerald-600">
                </label>
                <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">Country
                    <input type="text" name="country" maxlength="100" value="<?= e($user['country'] ?: 'Bangladesh') ?>"
                        class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 font-normal outline-none focus:border-emerald-600">
                </label>
            </div>
            <button class="mt-6 rounded-xl bg-emerald-700 px-6 py-3 text-sm font-bold text-white hover:bg-emerald-800">Save profile</button>
        </form>

        <form action="actions/account.php" method="post" class="h-fit rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="form_type" value="password">
            <h2 class="text-xl font-black text-slate-950">Change password</h2>
            <p class="mt-1 text-xs text-slate-500">Member since <?= e(date('M j, Y', strtotime($user['created_at']))) ?></p>
            <div class="mt-6 space-y-4">
                <label class="block text-sm font-semibold text-slate-700">Current password
                    <input type="password" name="current_password" required autocomplete="current-password"
                        class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 font-normal outline-none focus:border-emerald-600">
                </label>
                <label class="block text-sm font-semibold text-slate-700">New password
                    <input type="password" name="new_password" required minlength="8" autocomplete="new-password"
                        class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 font-normal outline-none focus:border-emerald-600">
                </label>
                <label class="block text-sm font-semibold text-slate-700">Confirm new password
                    <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password"
                        class="mt-1.5 w-full rounded-xl border border-slate-300 px-4 py-2.5 font-normal outline-none focus:border-emerald-600">
                </label>
            </div>
            <button class="mt-6 w-full rounded-xl bg-slate-900 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-700">Update password</button>
        </form>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
