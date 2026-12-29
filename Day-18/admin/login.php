<?php
require __DIR__ . '/../includes/bootstrap.php';
if (is_admin_logged_in()) {
    redirect('admin/index.php');
}
$oldEmail = (string) ($_SESSION['_old_login_email'] ?? '');
unset($_SESSION['_old_login_email']);

$pageTitle = 'Admin sign in | Shopverse';
require __DIR__ . '/../includes/header.php';
?>
<main class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-md rounded-3xl border border-slate-200 bg-white p-8 shadow-xl">
        <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 text-xl text-emerald-800"><i class="fa-solid fa-shield-halved"></i></div>
        <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Restricted area</p>
        <h1 class="mt-2 text-3xl font-black">Administrator sign in</h1>
        <p class="mt-2 text-sm text-slate-500">Only accounts with the admin role can access the dashboard.</p>
        <form action="actions/login.php" method="post" class="mt-7 space-y-4">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="portal" value="admin">
            <label class="block text-sm font-semibold">Admin email
                <input type="email" name="email" required autocomplete="username" value="<?= e($oldEmail) ?>"
                    class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none focus:border-emerald-600">
            </label>
            <label class="block text-sm font-semibold">Password
                <input type="password" name="password" required autocomplete="current-password"
                    class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none focus:border-emerald-600">
            </label>
            <button class="w-full rounded-xl bg-slate-950 px-5 py-3 font-bold text-white transition hover:bg-emerald-800">Sign in to dashboard</button>
        </form>
        <a href="index.php" class="mt-5 block text-center text-sm text-slate-500 hover:text-emerald-700">Back to Shopverse</a>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
