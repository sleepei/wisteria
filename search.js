// search.js - live search overlay with suggestions

document.addEventListener('DOMContentLoaded', function () {
    const searchBtn = document.getElementById('search-btn');
    const searchOverlay = document.getElementById('search-overlay');
    const searchClose = document.getElementById('search-close');
    const searchInput = document.getElementById('search-input');
    const suggestions = document.getElementById('search-suggestions');

    let debounceTimer = null;

    function openSearch() {
        searchOverlay.removeAttribute('hidden');
        document.body.style.overflow = 'hidden';
        setTimeout(() => searchInput.focus(), 50);
    }

    function closeSearch() {
        searchOverlay.setAttribute('hidden', '');
        document.body.style.overflow = '';
        searchInput.value = '';
        suggestions.innerHTML = '';
    }

    if (searchBtn) searchBtn.addEventListener('click', openSearch);
    if (searchClose) searchClose.addEventListener('click', closeSearch);

    // close on overlay background click
    searchOverlay.addEventListener('click', function (e) {
        if (e.target === searchOverlay) closeSearch();
    });

    // close on escape key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !searchOverlay.hasAttribute('hidden')) closeSearch();
    });

    // live search with debounce
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            const q = this.value.trim();

            if (q.length < 2) {
                suggestions.innerHTML = '';
                return;
            }

            debounceTimer = setTimeout(() => fetchSuggestions(q), 280);
        });

        // keyboard navigation
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                const q = this.value.trim();
                if (q) {
                    closeSearch();
                    window.location.href = '/wisteria/shop.php?search=' + encodeURIComponent(q);
                }
            }
        });
    }

    function fetchSuggestions(q) {
        fetch('/wisteria/app/api/search.php?q=' + encodeURIComponent(q))
            .then(r => r.json())
            .then(data => {
                renderSuggestions(data.suggestions || []);
            })
            .catch(() => {});
    }

    function renderSuggestions(items) {
        if (!items.length) {
            suggestions.innerHTML = '<div class="search-suggestion-item"><span style="color:var(--text-muted);font-size:0.85rem">no results found</span></div>';
            return;
        }

        suggestions.innerHTML = items.map(item => `
            <div class="search-suggestion-item" role="option" tabindex="0" data-slug="${item.slug}" data-id="${item.id}">
                <img class="search-suggestion-img" src="/wisteria/${item.image || 'assets/images/placeholder.jpg'}" alt="${item.title}" loading="lazy">
                <div class="search-suggestion-text">
                    <div class="search-suggestion-title">${item.title}</div>
                    <div class="search-suggestion-price">$${parseFloat(item.price).toFixed(2)}</div>
                </div>
            </div>
        `).join('');

        // click to navigate
        suggestions.querySelectorAll('.search-suggestion-item').forEach(el => {
            el.addEventListener('click', () => {
                closeSearch();
                window.location.href = '/wisteria/product.php?id=' + el.dataset.id;
            });

            // keyboard accessibility
            el.addEventListener('keydown', e => {
                if (e.key === 'Enter') el.click();
            });
        });
    }
});
