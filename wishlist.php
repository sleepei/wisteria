<?php
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/db.php';
require_once __DIR__ . '/app/helpers.php';

require_auth();

$page_title = 'wishlist';

$wishlist = Database::query(
    "select p.id, p.title, p.slug, p.price, p.limited_drop,
     (select image_path from product_images where product_id = p.id order by sort_order limit 1) as image
     from wishlists w
     join products p on w.product_id = p.id
     where w.user_id = ?
     order by w.created_at desc",
    [$_SESSION['user_id']]
);

include __DIR__ . '/views/header.php';
?>

<main class="wishlist-page">
    <div class="container">
        <h1>wishlist</h1>

        <?php if (empty($wishlist)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">♡</div>
            <h3>your wishlist is empty</h3>
            <p>save pieces you love by tapping the heart icon on any product.</p>
            <a href="/wisteria/shop.php" class="btn btn-primary" style="margin-top:1rem">explore the shop</a>
        </div>

        <?php else: ?>
        <div class="product-grid" id="wishlist-grid">
            <?php foreach ($wishlist as $product): ?>
            <div class="product-card" id="wl-product-<?= $product['id'] ?>" data-animate>
                <div class="product-card-image">
                    <img class="img-main"
                         src="/wisteria/<?= e($product['image'] ?? 'assets/images/placeholder.jpg') ?>"
                         alt="<?= e($product['title']) ?>"
                         loading="lazy">
                    <?php if ($product['limited_drop']): ?>
                    <span class="badge badge-limited badge-position">limited drop</span>
                    <?php endif; ?>
                    <button class="btn-wishlist active"
                            data-product-id="<?= $product['id'] ?>"
                            aria-label="remove from wishlist">
                        <span class="heart-icon">♥</span>
                    </button>
                    <button class="btn-quick-add btn-quick-view"
                            data-product-id="<?= $product['id'] ?>">quick view</button>
                </div>
                <div class="product-card-info">
                    <h3 class="product-title">
                        <a href="/wisteria/product.php?id=<?= $product['id'] ?>">
                            <?= e($product['title']) ?>
                        </a>
                    </h3>
                    <p class="product-price"><?= format_price($product['price']) ?></p>
                    <a href="/wisteria/product.php?id=<?= $product['id'] ?>"
                       class="btn btn-outline btn-sm btn-full" style="margin-top:8px">
                        view product
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </div>
</main>

<script>
// when wishlist heart is toggled and item is removed, fade out the card
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-wishlist').forEach(btn => {
        btn.addEventListener('click', function () {
            const productId = this.dataset.productId;
            const card      = document.getElementById('wl-product-' + productId);

            fetch('/wisteria/app/api/wishlist-toggle.php', {
                method: 'POST',
                headers: { 'content-type': 'application/json' },
                body: JSON.stringify({ product_id: productId })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success && data.action === 'removed' && card) {
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.95)';
                    card.style.transition = 'opacity 0.35s, transform 0.35s';
                    setTimeout(() => {
                        card.remove();
                        // show empty state if no items left
                        const grid = document.getElementById('wishlist-grid');
                        if (grid && !grid.children.length) {
                            grid.outerHTML = `
                                <div class="empty-state">
                                    <div class="empty-state-icon">♡</div>
                                    <h3>wishlist cleared</h3>
                                    <p>go find something worth saving.</p>
                                    <a href="/wisteria/shop.php" class="btn btn-primary" style="margin-top:1rem">explore the shop</a>
                                </div>
                            `;
                        }
                    }, 350);
                    showToast('removed from wishlist', 'info');
                }
            });
        });
    });
});
</script>

<?php include __DIR__ . '/views/footer.php'; ?>
