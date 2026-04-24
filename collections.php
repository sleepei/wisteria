<?php
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/db.php';
require_once __DIR__ . '/app/helpers.php';

$page_title = 'collections';

$styles = ['goth','punk','grunge','y2k','street alt'];

// get one featured product per style
$style_products = [];
foreach ($styles as $style) {
    $p = Database::fetchOne(
        "select p.*,
         (select image_path from product_images where product_id = p.id order by sort_order limit 1) as image
         from products p
         where p.style = ?
         order by p.popularity_score desc limit 1",
        [$style]
    );
    if ($p) $style_products[$style] = $p;
}

include __DIR__ . '/views/header.php';
?>

<main class="lookbook-page">
    <div class="container">

        <div class="shop-header" data-animate>
            <h1>collections</h1>
            <p class="shop-meta">shop by aesthetic</p>
        </div>

        <div class="lookbook-grid" data-animate>
            <?php foreach ($style_products as $style => $product): ?>
            <a href="/wisteria/shop.php?style=<?= urlencode($style) ?>"
               class="lookbook-item" style="position:relative;display:block">
                <img src="/wisteria/<?= e($product['image'] ?? 'assets/images/placeholder.jpg') ?>"
                     alt="<?= e($style) ?> collection"
                     style="width:100%;height:100%;object-fit:cover"
                     loading="lazy">
                <div style="position:absolute;inset:0;
                            background:linear-gradient(to top, rgba(0,0,0,0.75) 0%, transparent 60%);
                            display:flex;align-items:flex-end;padding:20px">
                    <div>
                        <div style="font-size:0.7rem;letter-spacing:0.12em;text-transform:uppercase;
                                    color:var(--accent);margin-bottom:4px">collection</div>
                        <h3 style="color:#fff;font-style:italic;font-size:1.5rem"><?= e($style) ?></h3>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</main>

<?php include __DIR__ . '/views/footer.php'; ?>
