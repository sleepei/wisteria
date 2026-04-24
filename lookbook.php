<?php
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/db.php';
require_once __DIR__ . '/app/helpers.php';

$page_title = 'lookbook';

// fetch 9 most popular products for lookbook grid
$lookbook_products = Database::query(
    "select p.*,
     (select image_path from product_images where product_id = p.id order by sort_order limit 1) as image
     from products p
     order by p.popularity_score desc
     limit 9"
);

include __DIR__ . '/views/header.php';
?>

<main class="lookbook-page">
    <div class="container">

        <div class="shop-header" data-animate>
            <h1>lookbook</h1>
            <p class="shop-meta">the wisteria edit — season unknown</p>
        </div>

        <div class="lookbook-grid" data-animate>
            <?php foreach ($lookbook_products as $i => $product): ?>
            <a href="/wisteria/product.php?id=<?= $product['id'] ?>"
               class="lookbook-item"
               style="<?= $i === 0 ? 'grid-row: span 2' : '' ?>;position:relative;display:block">
                <img src="/wisteria/<?= e($product['image'] ?? 'assets/images/placeholder.jpg') ?>"
                     alt="<?= e($product['title']) ?>"
                     style="width:100%;height:100%;object-fit:cover"
                     loading="lazy">
                <div style="position:absolute;inset:0;
                            background:linear-gradient(to top, rgba(0,0,0,0.65) 0%, transparent 55%);
                            display:flex;align-items:flex-end;padding:16px;
                            opacity:0;transition:opacity 0.3s"
                     class="lookbook-overlay">
                    <div>
                        <div style="font-size:0.85rem;font-weight:500;color:#fff">
                            <?= e($product['title']) ?>
                        </div>
                        <div style="font-size:0.8rem;color:rgba(255,255,255,0.7)">
                            <?= format_price($product['price']) ?>
                        </div>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</main>

<style>
.lookbook-item:hover .lookbook-overlay { opacity: 1 !important; }
</style>

<?php include __DIR__ . '/views/footer.php'; ?>
