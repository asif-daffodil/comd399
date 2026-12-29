<?php
require __DIR__ . '/includes/bootstrap.php';
if (!empty($_SESSION['user'])) {
    redirect($_SESSION['user']['role'] === 'admin' ? 'admin/index.php' : safe_customer_return_path($_GET['return_to'] ?? null));
}
$returnTo = safe_customer_return_path($_GET['return_to'] ?? null);
$oldEmail = (string) ($_SESSION['_old_login_email'] ?? '');
unset($_SESSION['_old_login_email']);

$pageTitle = 'Sign in | Shopverse';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/top-header.php';
require __DIR__ . '/includes/main-header.php';
require __DIR__ . '/includes/navigation.php';
?>
<main class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-md rounded-3xl border border-slate-200 bg-white p-8 shadow-xl">
        <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Welcome back</p>
        <h1 class="mt-2 text-3xl font-black">Sign in to Shopverse</h1>
        <p class="mt-2 text-sm text-slate-500">Sign in to track orders, save favorites, and speed through checkout.</p>
        <form action="actions/login.php" method="post" class="mt-7 space-y-4">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="portal" value="customer">
            <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
            <label class="block text-sm font-semibold">Email
                <input type="email" name="email" required autocomplete="email" value="<?= e($oldEmail) ?>"
                    class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none focus:border-emerald-600">
            </label>
            <label class="block text-sm font-semibold">Password
                <input type="password" name="password" required autocomplete="current-password"
                    class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none focus:border-emerald-600">
            </label>
            <button class="w-full rounded-xl bg-emerald-700 px-5 py-3 font-bold text-white transition hover:bg-emerald-800">Sign in</button>
        </form>
        <p class="mt-5 text-center text-sm text-slate-600">New here? <a href="register.php?return_to=<?= rawurlencode($returnTo) ?>" class="font-bold text-emerald-700 hover:underline">Create an account</a></p>
        <p class="mt-5 border-t border-slate-100 pt-4 text-center text-xs text-slate-400"><a href="admin/login.php" class="hover:text-emerald-700">Administrator sign in</a></p>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
