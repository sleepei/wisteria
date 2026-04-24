// product.js - product detail page interactions

document.addEventListener('DOMContentLoaded', function () {
    const gallery = document.querySelector('.product-gallery-main');
    const thumbs = document.querySelectorAll('.gallery-thumb');
    const sizeButtons = document.querySelectorAll('.size-btn:not(.out-of-stock)');
    const qtyDisplay = document.querySelector('.qty-display');
    const qtyMinus = document.querySelector('.qty-btn.minus');
    const qtyPlus = document.querySelector('.qty-btn.plus');
    const addToCartBtn = document.getElementById('add-to-cart-btn');

    // gallery thumb switching
    thumbs.forEach(thumb => {
        thumb.addEventListener('click', function () {
            thumbs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            gallery.classList.toggle('show-alt', this.dataset.img === '2');
        });
    });

    // size selection
    sizeButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            sizeButtons.forEach(b => b.classList.remove('selected'));
            this.classList.add('selected');
        });
    });

    // qty selector
    let qty = 1;

    function updateQty(newQty) {
        qty = Math.max(1, Math.min(99, newQty));
        if (qtyDisplay) qtyDisplay.textContent = qty;
    }

    if (qtyMinus) qtyMinus.addEventListener('click', () => updateQty(qty - 1));
    if (qtyPlus)  qtyPlus.addEventListener('click',  () => updateQty(qty + 1));

    // add to cart
    if (addToCartBtn) {
        addToCartBtn.addEventListener('click', function () {
            const selected = document.querySelector('.size-btn.selected');

            if (!selected) {
                showToast('please select a size', 'error');
                // briefly highlight the size selector to draw attention
                const sizeSelector = document.querySelector('.size-selector');
                if (sizeSelector) {
                    sizeSelector.style.outline = '2px solid var(--error)';
                    sizeSelector.style.borderRadius = '8px';
                    setTimeout(() => sizeSelector.style.outline = '', 1200);
                }
                return;
            }

            this.classList.add('loading');
            WisteriaCart.add(
                this.dataset.productId,
                selected.dataset.size,
                qty
            ).finally(() => {
                this.classList.remove('loading');
            });
        });
    }

    // ─── review form ───

    // star rating selection
    let selectedRating = 0;

    document.querySelectorAll('.star-input input').forEach(input => {
        input.addEventListener('change', function () {
            selectedRating = parseInt(this.value);
        });
    });

    const reviewForm = document.getElementById('review-form');

    if (reviewForm) {
        reviewForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const nameField    = document.getElementById('review-name');
            const textField    = document.getElementById('review-text');
            const productId    = this.dataset.productId;
            const submitBtn    = this.querySelector('[type="submit"]');

            // basic validation
            if (!selectedRating) {
                showToast('please select a star rating', 'error');
                return;
            }

            if (!nameField.value.trim()) {
                showToast('please enter your name', 'error');
                nameField.focus();
                return;
            }

            submitBtn.classList.add('loading');

            fetch('/wisteria/app/api/review-submit.php', {
                method: 'POST',
                headers: { 'content-type': 'application/json' },
                body: JSON.stringify({
                    product_id:    productId,
                    rating:        selectedRating,
                    reviewer_name: nameField.value.trim(),
                    review_text:   textField?.value.trim() || ''
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast('review submitted — thank you!', 'success');

                    // inject the new review into the list without reload
                    const reviewsList = document.getElementById('reviews-list');
                    if (reviewsList) {
                        const card = document.createElement('div');
                        card.className = 'review-card';
                        card.innerHTML = `
                            <div class="review-card-header">
                                <div>
                                    <span class="reviewer-name">${escapeHtml(nameField.value.trim())}</span>
                                    <div class="star-rating" style="margin-top:4px">
                                        ${buildStars(selectedRating)}
                                    </div>
                                </div>
                                <span class="review-date">just now</span>
                            </div>
                            <p class="review-text">${escapeHtml(textField?.value.trim() || '')}</p>
                        `;
                        reviewsList.prepend(card);
                    }

                    // recalculate average
                    recalcAverage(selectedRating);

                    // reset form
                    reviewForm.reset();
                    selectedRating = 0;

                } else {
                    showToast(data.error || 'failed to submit review', 'error');
                }
            })
            .catch(() => showToast('network error, please try again', 'error'))
            .finally(() => submitBtn.classList.remove('loading'));
        });
    }

    // ─── helpers ───

    // build star html string from a numeric rating
    function buildStars(rating) {
        return [1,2,3,4,5].map(i =>
            `<span class="star ${i <= rating ? 'filled' : ''}">★</span>`
        ).join('');
    }

    // recalculate and update the displayed average after a new review
    function recalcAverage(newRating) {
        const scoreEl = document.querySelector('.reviews-avg-score');
        const countEl = document.querySelector('.reviews-count');
        if (!scoreEl || !countEl) return;

        const oldCount = parseInt(countEl.dataset.count || '0');
        const oldAvg   = parseFloat(scoreEl.textContent || '0');
        const newCount = oldCount + 1;
        const newAvg   = ((oldAvg * oldCount) + newRating) / newCount;

        scoreEl.textContent = newAvg.toFixed(1);
        countEl.textContent = newCount + ' review' + (newCount !== 1 ? 's' : '');
        countEl.dataset.count = newCount;
    }

    // safe html escape to prevent xss when injecting review text into dom
    function escapeHtml(str) {
        const div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }
});
