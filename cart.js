// cart.js - cart management (db for logged in, localstorage for guests)

const WisteriaCart = {

    // add item to cart
    add(productId, size, qty = 1) {
        const isLoggedIn = document.body.dataset.loggedIn === '1';

        if (isLoggedIn) {
            return fetch('/wisteria/app/api/cart-add.php', {
                method: 'POST',
                headers: { 'content-type': 'application/json' },
                body: JSON.stringify({ product_id: productId, size, qty })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    this.updateBadge(1, true);
                    showToast('added to cart', 'success');
                } else {
                    showToast(data.error || 'failed to add to cart', 'error');
                }
                return data;
            });
        } else {
            // guest cart in localstorage
            const cart = this.getGuestCart();
            const key = productId + '-' + size;
            cart[key] = {
                product_id: productId,
                size,
                qty: (cart[key]?.qty || 0) + qty
            };
            localStorage.setItem('wisteria_cart', JSON.stringify(cart));
            this.updateBadge(this.getGuestCartCount());
            showToast('added to cart', 'success');
            return Promise.resolve({ success: true });
        }
    },

    // get guest cart
    getGuestCart() {
        try {
            return JSON.parse(localStorage.getItem('wisteria_cart') || '{}');
        } catch { return {}; }
    },

    // get guest cart total item count
    getGuestCartCount() {
        const cart = this.getGuestCart();
        return Object.values(cart).reduce((sum, item) => sum + item.qty, 0);
    },

    // update badge number
    updateBadge(count, increment = false) {
        const badge = document.getElementById('cart-badge');
        if (!badge) return;
        const current = parseInt(badge.textContent) || 0;
        const newCount = increment ? current + count : count;
        badge.textContent = newCount;
        badge.toggleAttribute('hidden', newCount === 0);
    },

    // merge guest cart into user cart after login
    mergeGuestCart() {
        const cart = this.getGuestCart();
        const items = Object.values(cart);
        if (!items.length) return;

        const promises = items.map(item =>
            fetch('/wisteria/app/api/cart-add.php', {
                method: 'POST',
                headers: { 'content-type': 'application/json' },
                body: JSON.stringify(item)
            })
        );

        Promise.all(promises).then(() => {
            localStorage.removeItem('wisteria_cart');
        }).catch(() => {});
    }
};

document.addEventListener('DOMContentLoaded', function () {
    // init guest cart badge count
    const isLoggedIn = document.body.dataset.loggedIn === '1';
    if (!isLoggedIn) {
        const count = WisteriaCart.getGuestCartCount();
        if (count > 0) WisteriaCart.updateBadge(count);
    }

    // wire up any add-to-cart buttons on the page
    document.querySelectorAll('[data-add-to-cart]').forEach(btn => {
        btn.addEventListener('click', function () {
            const productId = this.dataset.productId;
            const size = this.dataset.size || document.querySelector('.size-btn.selected')?.dataset.size;
            const qty = parseInt(document.querySelector('.qty-display')?.textContent || '1');

            if (!size) {
                showToast('please select a size', 'error');
                return;
            }

            this.classList.add('loading');
            WisteriaCart.add(productId, size, qty).finally(() => {
                this.classList.remove('loading');
            });
        });
    });
});
