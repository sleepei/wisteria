// guest-cart.js - render localstorage cart for non-logged-in users

document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('guest-cart-items');
    if (!container) return;

    const cart = WisteriaCart.getGuestCart();
    const items = Object.values(cart);

    if (!items.length) {
        container.innerHTML = `
            <div class="empty-state">
                <div class="empty-state-icon">✦</div>
                <h3>your cart is empty</h3>
                <p>go find something worth wearing.</p>
                <a href="/wisteria/shop.php" class="btn btn-primary" style="margin-top:1rem">explore the shop</a>
            </div>
        `;
        return;
    }

    // fetch product data for each item
    const productIds = [...new Set(items.map(i => i.product_id))];

    Promise.all(
        productIds.map(id =>
            fetch('/wisteria/app/api/quickview.php?id=' + id).then(r => r.json())
        )
    ).then(results => {
        const productMap = {};
        results.forEach(r => { if (r.product) productMap[r.product.id] = r; });

        let total = 0;
        container.innerHTML = items.map(item => {
            const data    = productMap[item.product_id];
            if (!data) return '';
            const product = data.product;
            const image   = data.images?.[0]?.image_path || 'assets/images/placeholder.jpg';
            const subtotal = product.price * item.qty;
            total += subtotal;

            return `
                <div class="cart-item">
                    <img class="cart-item-img" src="/wisteria/${image}" alt="${product.title}" loading="lazy">
                    <div class="cart-item-info">
                        <div class="cart-item-title">
                            <a href="/wisteria/product.php?id=${product.id}">${product.title}</a>
                        </div>
                        <div class="cart-item-size">size: ${item.size}</div>
                        <div style="margin-top:8px;font-size:0.85rem;color:var(--text-muted)">qty: ${item.qty}</div>
                    </div>
                    <span class="cart-item-price">$${subtotal.toFixed(2)}</span>
                </div>
            `;
        }).join('');

        const totalEl = document.getElementById('guest-cart-total');
        if (totalEl) totalEl.textContent = '$' + total.toFixed(2);
    }).catch(() => {
        container.innerHTML = '<p style="color:var(--error)">failed to load cart</p>';
    });
});
