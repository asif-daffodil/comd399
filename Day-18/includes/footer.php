<footer id="benefits" class="no-print mt-16 bg-slate-950 py-12 text-slate-300">
    <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
        <div>
            <a href="index.php" class="text-xl font-black text-white">SHOP<span class="text-emerald-400">VERSE</span></a>
            <p class="mt-3 text-sm leading-6 text-slate-400">Thoughtful finds, everyday essentials, and reliable doorstep delivery.</p>
        </div>
        <div>
            <h3 class="text-xs font-bold uppercase tracking-widest text-white">Shop</h3>
            <ul class="mt-3 space-y-2 text-sm text-slate-400">
                <li><a href="index.php#products" class="hover:text-emerald-400">All products</a></li>
                <li><a href="index.php?on_sale=1#products" class="hover:text-emerald-400">Deals &amp; discounts</a></li>
                <li><a href="index.php?sort=newest#products" class="hover:text-emerald-400">New arrivals</a></li>
            </ul>
        </div>
        <div>
            <h3 class="text-xs font-bold uppercase tracking-widest text-white">Customer</h3>
            <ul class="mt-3 space-y-2 text-sm text-slate-400">
                <li><a href="cart.php" class="hover:text-emerald-400">Shopping cart</a></li>
                <li><a href="<?= is_customer_logged_in() ? 'orders.php' : 'login.php?return_to=orders.php' ?>" class="hover:text-emerald-400">Order history</a></li>
                <li><a href="<?= is_customer_logged_in() ? 'wishlist.php' : 'login.php?return_to=wishlist.php' ?>" class="hover:text-emerald-400">Saved wishlist</a></li>
                <li><a href="<?= is_customer_logged_in() ? 'account.php' : 'login.php?return_to=account.php' ?>" class="hover:text-emerald-400">Account settings</a></li>
            </ul>
        </div>
        <div>
            <h3 class="text-xs font-bold uppercase tracking-widest text-white">Store</h3>
            <ul class="mt-3 space-y-2 text-sm text-slate-400">
                <li><a href="admin/login.php" class="hover:text-emerald-400">Admin portal</a></li>
                <li><a href="mailto:support@shopverse.test" class="hover:text-emerald-400">support@shopverse.test</a></li>
                <li class="text-xs text-slate-500">Promo: <span class="text-emerald-400">WELCOME10</span> &middot; <span class="text-emerald-400">SAVE15</span></li>
            </ul>
        </div>
    </div>
    <div class="mx-auto mt-10 max-w-7xl border-t border-slate-800 px-4 pt-6 text-center text-xs text-slate-500 sm:px-6 lg:px-8">
        &copy; <?= date('Y') ?> Shopverse. All rights reserved.
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    window.shopverseToast = function (type, message) {
        if (typeof Toastify !== 'function') return;
        const colors = { success: '#047857', error: '#b91c1c', info: '#334155' };
        Toastify({
            text: message,
            duration: 3200,
            gravity: 'top',
            position: 'right',
            style: { background: colors[type] || colors.info, borderRadius: '12px' },
            stopOnFocus: true
        }).showToast();
    };

    if (window.shopverseFlash && window.shopverseFlash.message) {
        window.shopverseToast(window.shopverseFlash.type, window.shopverseFlash.message);
    }

    document.addEventListener('submit', (event) => {
        const confirmForm = event.target.closest('.confirm-action');
        if (confirmForm) {
            event.preventDefault();
            Swal.fire({
                title: confirmForm.dataset.title || 'Are you sure?',
                text: confirmForm.dataset.message || 'This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#047857',
                confirmButtonText: confirmForm.dataset.confirm || 'Continue'
            }).then((result) => {
                if (result.isConfirmed) {
                    confirmForm.classList.remove('confirm-action');
                    confirmForm.submit();
                }
            });
            return;
        }

        const cartForm = event.target.closest('.add-to-cart-form[data-ajax-cart]');
        if (cartForm) {
            event.preventDefault();
            const submitBtn = cartForm.querySelector('button[type="submit"], button:not([type])');
            if (submitBtn) submitBtn.disabled = true;
            fetch(cartForm.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: new FormData(cartForm)
            })
            .then((res) => res.json())
            .then((data) => {
                if (typeof data.cart_count === 'number') {
                    document.querySelectorAll('[data-cart-count]').forEach((badge) => {
                        badge.textContent = String(data.cart_count);
                    });
                }
                window.shopverseToast(data.ok ? 'success' : 'error', data.message || 'Cart updated.');
            })
            .catch(() => {
                cartForm.removeAttribute('data-ajax-cart');
                cartForm.submit();
            })
            .finally(() => {
                if (submitBtn) submitBtn.disabled = false;
            });
            return;
        }

        const wishForm = event.target.closest('.wishlist-toggle-form');
        if (wishForm) {
            event.preventDefault();
            fetch(wishForm.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: new FormData(wishForm)
            })
            .then((res) => res.json().then((data) => ({ status: res.status, data })))
            .then(({ status, data }) => {
                if (status === 401 && data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }
                if (data.ok) {
                    const icon = wishForm.querySelector('i.fa-heart');
                    const btn = wishForm.querySelector('button');
                    if (icon && btn) {
                        icon.classList.toggle('fa-solid', !!data.in_wishlist);
                        icon.classList.toggle('fa-regular', !data.in_wishlist);
                        btn.classList.toggle('text-rose-600', !!data.in_wishlist);
                        btn.classList.toggle('text-slate-500', !data.in_wishlist);
                    }
                    if (typeof data.wishlist_count === 'number') {
                        document.querySelectorAll('[data-wishlist-count]').forEach((badge) => {
                            badge.textContent = String(data.wishlist_count);
                            badge.classList.toggle('hidden', data.wishlist_count === 0);
                        });
                    }
                    window.shopverseToast('success', data.message);
                } else {
                    window.shopverseToast('error', data.message || 'Could not update wishlist.');
                }
            })
            .catch(() => wishForm.submit());
        }
    });
</script>
</body>
</html>
