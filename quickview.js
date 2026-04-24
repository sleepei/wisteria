// quickview.js - quick view modal with keyboard accessibility

document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('quickview-modal');
    const modalBody = document.getElementById('quickview-body');
    const closeBtn = document.getElementById('quickview-close');
    const overlay = document.getElementById('quickview-overlay');

    let lastFocused = null;

    function openQuickview(productId) {
        lastFocused = document.activeElement;

        // show skeleton while loading
        modal.removeAttribute('hidden');
        document.body.style.overflow = 'hidden';
        modalBody.innerHTML = `
            <div class="skeleton skeleton-img" style="height:300px;border-radius:12px;margin-bottom:1rem"></div>
            <div class="skeleton skeleton-text"></div>
            <div class="skeleton skeleton-text-sm"></div>
        `;

        fetch('/wisteria/app/api/quickview.php?id=' + productId)
            .then(r => r.json())
            .then(data => renderQuickview(data))
            .catch(() => {
                modalBody.innerHTML = '<p style="color:var(--error)">failed to load product</p>';
            });

        closeBtn.focus();
    }

    function renderQuickview(data) {
        const p = data.product;
        const images = data.images;
        const sizes = data.sizes;

        const sizesHtml = sizes.map(s => `
            <button class="size-btn ${s.in_stock_qty < 1 ? 'out-of-stock' : ''}"
                    data-size="${s.size}"
                    ${s.in_stock_qty < 1 ? 'disabled' : ''}>
                ${s.size}
            </button>
        `).join('');

        modalBody.innerHTML = `
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem">
                <div class="product-gallery-main" style="border-radius:12px;overflow:hidden;aspect-ratio:3/4">
                    <img src="/wisteria/${images[0]?.image_path || 'assets/images/placeholder.jpg'}" alt="${p.title}" style="width:100%;height:100%;object-fit:cover">
                </div>
                <div style="display:flex;flex-direction:column;gap:1rem">
                    <span class="product-category-label">${p.category_name}</span>
                    <h2 style="font-size:1.6rem;font-style:italic;font-weight:300">${p.title}</h2>
                    <p class="product-info-price">$${parseFloat(p.price).toFixed(2)}</p>
                    <p style="font-size:0.88rem;color:var(--text-secondary)">${p.description}</p>
                    <div>
                        <div class="filter-section-title" style="margin-bottom:8px">select size</div>
                        <div class="size-selector" id="qv-sizes">${sizesHtml}</div>
                    </div>
                    <button class="btn btn-primary btn-full" id="qv-add-cart" data-product-id="${p.id}">add to cart</button>
                    <a href="/wisteria/product.php?id=${p.id}" class="btn btn-outline btn-full">view full details</a>
                </div>
            </div>
        `;

        // wire up sizes
        modalBody.querySelectorAll('#qv-sizes .size-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                modalBody.querySelectorAll('#qv-sizes .size-btn').forEach(b => b.classList.remove('selected'));
                this.classList.add('selected');
            });
        });

        // wire up add to cart
        const addBtn = document.getElementById('qv-add-cart');
        if (addBtn) {
            addBtn.addEventListener('click', function () {
                const selectedSize = modalBody.querySelector('#qv-sizes .size-btn.selected');
                if (!selectedSize) {
                    showToast('please select a size', 'error');
                    return;
                }
                this.classList.add('loading');
                WisteriaCart.add(p.id, selectedSize.dataset.size, 1).finally(() => {
                    this.classList.remove('loading');
                    closeQuickview();
                });
            });
        }

        // focus trap setup
        setupFocusTrap(modal);
    }

    function closeQuickview() {
        modal.setAttribute('hidden', '');
        document.body.style.overflow = '';
        if (lastFocused) lastFocused.focus();
    }

    // close events
    closeBtn.addEventListener('click', closeQuickview);
    overlay.addEventListener('click', closeQuickview);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hasAttribute('hidden')) closeQuickview();
    });

    // focus trap: keep focus inside modal
    function setupFocusTrap(container) {
        const focusable = container.querySelectorAll(
            'a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])'
        );
        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        container.addEventListener('keydown', function trap(e) {
            if (e.key !== 'Tab') return;
            if (e.shiftKey) {
                if (document.activeElement === first) { e.preventDefault(); last.focus(); }
            } else {
                if (document.activeElement === last) { e.preventDefault(); first.focus(); }
            }
        });
    }

    // open quick view on button click
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-quick-view');
        if (btn) {
            e.preventDefault();
            openQuickview(btn.dataset.productId);
        }
    });
});
