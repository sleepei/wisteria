// shop.js - ajax filtering, sorting, pagination

document.addEventListener('DOMContentLoaded', function () {
    const productGrid = document.getElementById('product-grid');
    const productCount = document.getElementById('product-count');
    const paginationContainer = document.getElementById('pagination');
    const sortSelect = document.getElementById('sort-select');

    let currentPage = 1;
    let isLoading = false;

    // collect all filter values
    function getFilters() {
        const filters = { page: currentPage };

        const mainCat = document.querySelector('.chip[data-filter="main_category"].active');
        if (mainCat) filters.main_category = mainCat.dataset.value;

        const subCat = document.querySelector('.chip[data-filter="subcategory"].active');
        if (subCat) filters.subcategory = subCat.dataset.value;

        const style = document.querySelector('.chip[data-filter="style"].active');
        if (style) filters.style = style.dataset.value;

        const color = document.querySelector('.chip[data-filter="color"].active');
        if (color) filters.color = color.dataset.value;

        const priceMax = document.getElementById('price-max');
        if (priceMax) filters.price_max = priceMax.value;

        const size = document.querySelector('.chip[data-filter="size"].active');
        if (size) filters.size = size.dataset.value;

        const limitedDrop = document.getElementById('limited-drop-toggle');
        if (limitedDrop?.checked) filters.limited_drop = 1;

        if (sortSelect) filters.sort = sortSelect.value;

        // preserve search query from url
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('search')) filters.search = urlParams.get('search');

        return filters;
    }

    // build query string
    function buildQuery(filters) {
        return Object.entries(filters)
            .filter(([, v]) => v !== undefined && v !== '')
            .map(([k, v]) => encodeURIComponent(k) + '=' + encodeURIComponent(v))
            .join('&');
    }

    // show skeleton loaders while fetching
    function showSkeletons() {
        productGrid.innerHTML = Array(12).fill(0).map(() => `
            <div class="product-card skeleton-card">
                <div class="skeleton skeleton-img"></div>
                <div class="skeleton skeleton-text"></div>
                <div class="skeleton skeleton-text-sm"></div>
            </div>
        `).join('');
    }

    // render product cards
    function renderProducts(products) {
        if (!products.length) {
            productGrid.innerHTML = `
                <div class="empty-state" style="grid-column:1/-1">
                    <div class="empty-state-icon">✦</div>
                    <h3>nothing found</h3>
                    <p>try adjusting your filters</p>
                </div>
            `;
            return;
        }

        productGrid.innerHTML = products.map(p => `
            <div class="product-card" data-product-id="${p.id}" data-animate>
                <div class="product-card-image">
                    <img class="img-main" src="/wisteria/${p.image || 'assets/images/placeholder.jpg'}" alt="${p.title}" loading="lazy">
                    ${p.image ? `<img class="img-alt" src="/wisteria/${p.image.replace('-1.', '-2.')}" alt="${p.title} alt" loading="lazy">` : ''}
                    ${p.limited_drop == 1 ? '<span class="badge badge-limited badge-position">limited drop</span>' : ''}
                    <button class="btn-wishlist" data-product-id="${p.id}" aria-label="add to wishlist">
                        <span class="heart-icon">♡</span>
                    </button>
                    <button class="btn-quick-add btn-quick-view" data-product-id="${p.id}">quick view</button>
                </div>
                <div class="product-card-info">
                    <h3 class="product-title">
                        <a href="/wisteria/product.php?id=${p.id}">${p.title}</a>
                    </h3>
                    <p class="product-price">$${parseFloat(p.price).toFixed(2)}</p>
                </div>
            </div>
        `).join('');

        // trigger scroll animations
        requestAnimationFrame(() => {
            productGrid.querySelectorAll('[data-animate]').forEach((el, i) => {
                setTimeout(() => el.classList.add('animated'), i * 50);
            });
        });
    }

    // render pagination
    function renderPagination(current, total) {
        if (!paginationContainer) return;
        if (total <= 1) { paginationContainer.innerHTML = ''; return; }

        let html = `<button class="page-btn" data-page="${current - 1}" ${current === 1 ? 'disabled' : ''}>← prev</button>`;

        for (let i = 1; i <= total; i++) {
            if (i === 1 || i === total || (i >= current - 2 && i <= current + 2)) {
                html += `<button class="page-btn ${i === current ? 'active' : ''}" data-page="${i}">${i}</button>`;
            } else if (i === current - 3 || i === current + 3) {
                html += `<span style="color:var(--text-muted);padding:0 4px">…</span>`;
            }
        }

        html += `<button class="page-btn" data-page="${current + 1}" ${current === total ? 'disabled' : ''}>next →</button>`;
        paginationContainer.innerHTML = html;

        // wire up page buttons
        paginationContainer.querySelectorAll('.page-btn:not([disabled])').forEach(btn => {
            btn.addEventListener('click', function () {
                currentPage = parseInt(this.dataset.page);
                loadProducts();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
    }

    // main load function
    function loadProducts() {
        if (isLoading) return;
        isLoading = true;

        showSkeletons();

        const filters = getFilters();
        const query = buildQuery(filters);

        fetch('/wisteria/app/api/products.php?' + query)
            .then(r => r.json())
            .then(data => {
                renderProducts(data.products || []);
                renderPagination(data.page, data.total_pages);
                if (productCount) {
                    productCount.textContent = data.total + ' product' + (data.total !== 1 ? 's' : '');
                }
            })
            .catch(() => {
                productGrid.innerHTML = '<p style="color:var(--error);grid-column:1/-1">failed to load products</p>';
            })
            .finally(() => {
                isLoading = false;
            });
    }

    // filter chip toggle
    document.querySelectorAll('.chip[data-filter]').forEach(chip => {
        chip.addEventListener('click', function () {
            const filter = this.dataset.filter;
            const wasActive = this.classList.contains('active');

            // deactivate all chips in same filter group
            document.querySelectorAll(`.chip[data-filter="${filter}"]`).forEach(c => c.classList.remove('active'));

            // toggle this chip (allows deselect)
            if (!wasActive) this.classList.add('active');

            currentPage = 1;
            loadProducts();
        });
    });

    // sort change
    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            currentPage = 1;
            loadProducts();
        });
    }

    // price slider
    const priceSlider = document.getElementById('price-max');
    const priceLabel = document.getElementById('price-max-label');
    if (priceSlider) {
        priceSlider.addEventListener('input', function () {
            if (priceLabel) priceLabel.textContent = '$' + this.value;
        });
        priceSlider.addEventListener('change', function () {
            currentPage = 1;
            loadProducts();
        });
    }

    // limited drop toggle
    const limitedToggle = document.getElementById('limited-drop-toggle');
    if (limitedToggle) {
        limitedToggle.addEventListener('change', function () {
            currentPage = 1;
            loadProducts();
        });
    }

    // clear all filters
    const clearBtn = document.getElementById('clear-filters');
    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            document.querySelectorAll('.chip[data-filter]').forEach(c => c.classList.remove('active'));
            if (priceSlider) { priceSlider.value = priceSlider.max; if (priceLabel) priceLabel.textContent = '$' + priceSlider.max; }
            if (limitedToggle) limitedToggle.checked = false;
            if (sortSelect) sortSelect.value = 'newest';
            currentPage = 1;
            loadProducts();
        });
    }

    // initial load
    loadProducts();
});
