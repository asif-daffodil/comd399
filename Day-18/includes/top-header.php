<div class="no-print bg-slate-950 text-white">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-2 text-xs sm:px-6 lg:px-8">
        <p class="flex items-center gap-2">
            <i class="fa-solid fa-truck-fast text-emerald-400"></i>
            <span>Free shipping over $50 <span class="hidden text-slate-400 sm:inline">&middot; Use code <strong class="text-emerald-300">WELCOME10</strong> for 10% off $30+</span></span>
        </p>
        <div class="hidden items-center gap-5 sm:flex">
            <a href="<?= is_customer_logged_in() ? 'orders.php' : 'login.php?return_to=orders.php' ?>" class="hover:text-emerald-300">Track orders</a>
            <a href="<?= is_customer_logged_in() ? 'wishlist.php' : 'login.php?return_to=wishlist.php' ?>" class="hover:text-emerald-300">Wishlist</a>
            <a href="mailto:support@shopverse.test" class="hover:text-emerald-300">Help &amp; support</a>
        </div>
    </div>
</div>
