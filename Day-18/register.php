<?php
require __DIR__ . '/includes/bootstrap.php';
if (!empty($_SESSION['user'])) {
    redirect($_SESSION['user']['role'] === 'admin' ? 'admin/index.php' : safe_customer_return_path($_GET['return_to'] ?? null));
}
$returnTo = safe_customer_return_path($_GET['return_to'] ?? null);
$oldReg = $_SESSION['_old_register'] ?? [];
unset($_SESSION['_old_register']);

$pageTitle = 'Create account | Shopverse';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/top-header.php';
require __DIR__ . '/includes/main-header.php';
require __DIR__ . '/includes/navigation.php';
?>
<main class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-md rounded-3xl border border-slate-200 bg-white p-8 shadow-xl">
        <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Join the community</p>
        <h1 class="mt-2 text-3xl font-black">Create your account</h1>
        <form action="actions/register.php" method="post" class="mt-7 space-y-4">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
            <label class="block text-sm font-semibold">Full name
                <input type="text" name="name" required minlength="2" maxlength="120" autocomplete="name" value="<?= e($oldReg['name'] ?? '') ?>"
                    class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none focus:border-emerald-600">
            </label>
            <label class="block text-sm font-semibold">Email
                <input type="email" name="email" required maxlength="190" autocomplete="email" value="<?= e($oldReg['email'] ?? '') ?>"
                    class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none focus:border-emerald-600">
            </label>
            <label class="block text-sm font-semibold">Password
                <input type="password" name="password" required minlength="8" autocomplete="new-password"
                    class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none focus:border-emerald-600">
                <span class="mt-1 block text-xs font-normal text-slate-500">Use at least 8 characters.</span>
            </label>
            <button class="w-full rounded-xl bg-emerald-700 px-5 py-3 font-bold text-white transition hover:bg-emerald-800">Create account</button>
        </form>
        <p class="mt-5 text-center text-sm text-slate-600">Already registered? <a href="login.php?return_to=<?= rawurlencode($returnTo) ?>" class="font-bold text-emerald-700 hover:underline">Sign in</a></p>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
