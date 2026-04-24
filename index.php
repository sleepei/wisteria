<?php
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/db.php';
require_once __DIR__ . '/app/helpers.php';

$page_title = 'home';

// fetch featured products
$featured_products = Database::query(
    "select p.*, (select image_path from product_images where product_id = p.id order by sort_order limit 1) as image
     from products p
     order by p.popularity_score desc
     limit 8"
);

// fetch main categories
$main_categories = Database::query(
    "select * from categories where parent_id is null order by sort_order"
);

include __DIR__ . '/views/header.php';
?>

<main class="home-page">
    <!-- hero section -->
    <section class="hero" data-animate>
        <div class="hero-content">
            <h1 class="hero-title">step into wisteria</h1>
            <p class="hero-subtitle">where dreams wear dark fabrics</p>
            <a href="/wisteria/shop.php" class="btn btn-primary">explore collection</a>
        </div>
        <!-- note: add hero background image to assets/images/hero-bg.jpg -->
        <div class="hero-bg"></div>
    </section>

    <!-- trust strip -->
    <section class="trust-strip">
        <div class="container">
            <div class="trust-items">
                <div class="trust-item">
                    <span class="trust-icon">✦</span>
                    <span>free shipping over $75</span>
                </div>
                <div class="trust-item">
                    <span class="trust-icon">✦</span>
                    <span>30-day returns</span>
                </div>
                <div class="trust-item">
                    <span class="trust-icon">✦</span>
                    <span>limited drops weekly</span>
                </div>
                <div class="trust-item">
                    <span class="trust-icon">✦</span>
                    <span>ethically crafted</span>
                </div>
            </div>
        </div>
    </section>

    <!-- featured categories -->
    <section class="featured-categories" data-animate>
        <div class="container">
            <h2 class="section-title">shop by collection</h2>
            <div class="category-grid">
                <?php foreach ($main_categories as $cat): ?>
                <a href="/wisteria/shop.php?main_category=<?= e($cat['slug']) ?>" class="category-card">
                    <div class="category-card-inner">
                        <h3><?= e($cat['name']) ?></h3>
                        <span class="category-arrow">→</span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- featured products -->
    <section class="featured-products" data-animate>
        <div class="container">
            <h2 class="section-title">fan favorites</h2>
            <div class="product-grid">
                <?php foreach ($featured_products as $product): ?>
                <div class="product-card" data-product-id="<?= $product['id'] ?>">
                    <div class="product-card-image">
                        <img src="/wisteria/<?= e($product['image']) ?>" alt="<?= e($product['title']) ?>" loading="lazy">
                        <?php if ($product['limited_drop']): ?>
                        <span class="badge badge-limited">limited drop</span>
                        <?php endif; ?>
                        <button class="btn-icon btn-wishlist" data-product-id="<?= $product['id'] ?>" aria-label="add to wishlist">
                            <span class="heart-icon">♡</span>
                        </button>
                    </div>
                    <div class="product-card-info">
                        <h3 class="product-title">
                            <a href="/wisteria/product.php?id=<?= $product['id'] ?>"><?= e($product['title']) ?></a>
                        </h3>
                        <p class="product-price"><?= format_price($product['price']) ?></p>
                        <button class="btn btn-secondary btn-quick-view" data-product-id="<?= $product['id'] ?>">quick view</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="section-cta">
                <a href="/wisteria/shop.php" class="btn btn-outline">view all products</a>
            </div>
        </div>
    </section>

    <!-- newsletter -->
    <section class="newsletter" data-animate>
        <div class="container">
            <div class="newsletter-inner">
                <h2>join the dreamscape</h2>
                <p>early access to drops, exclusive styles, and midnight musings</p>
                <form class="newsletter-form" id="newsletter-form">
                    <input type="email" placeholder="your email" required>
                    <button type="submit" class="btn btn-primary">subscribe</button>
                </form>
                <p class="newsletter-note">we respect your inbox. unsubscribe anytime.</p>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/views/footer.php'; ?>
