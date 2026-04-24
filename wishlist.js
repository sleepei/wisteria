// wishlist.js - toggle wishlist + update badge

document.addEventListener('DOMContentLoaded', function () {
    const isLoggedIn = document.body.dataset.loggedIn === '1';

    document.querySelectorAll('.btn-wishlist').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();

            if (!isLoggedIn) {
                showToast('please login to save to wishlist', 'info');
                return;
            }

            const productId = this.dataset.productId;

            fetch('/wisteria/app/api/wishlist-toggle.php', {
                method: 'POST',
                headers: { 'content-type': 'application/json' },
                body: JSON.stringify({ product_id: productId })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const isAdded = data.action === 'added';
                    this.classList.toggle('active', isAdded);
                    this.querySelector('.heart-icon').textContent = isAdded ? '♥' : '♡';
                    updateWishlistBadge(isAdded ? 1 : -1);
                    showToast(isAdded ? 'saved to wishlist' : 'removed from wishlist', 'info');
                } else {
                    showToast(data.error || 'something went wrong', 'error');
                }
            })
            .catch(() => showToast('network error', 'error'));
        });
    });

    function updateWishlistBadge(delta) {
        const badge = document.getElementById('wishlist-badge');
        if (!badge) return;
        const current = parseInt(badge.textContent) || 0;
        const newCount = Math.max(0, current + delta);
        badge.textContent = newCount;
        badge.toggleAttribute('hidden', newCount === 0);
    }
});
