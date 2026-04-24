<?php
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/db.php';
require_once __DIR__ . '/app/helpers.php';

// get product id from url
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$product_id) {
    header('location: /wisteria/404.php');
    exit;
}

// fetch product with category info
$product = Database::fetchOne(
    "select p.*, c.name as category_name, c.slug as category_slug,
            c.parent_id, pc.name as parent_category_name, pc.slug as parent_slug
     from products p
     join categories c on p.category_id = c.id
     left join categories pc on c.parent_id = pc.id
     where p.id = ?",
    [$product_id]
);

if (!$product) {
    header('location: /wisteria/404.php');
    exit;
}

// fetch product images (exactly 2 per product in seed)
$images = Database::query(
    "select * from product_images where product_id = ? order by sort_order",
    [$product_id]
);

// fetch sizes
$sizes = Database::query(
    "select * from product_sizes where product_id = ? order by id",
    [$product_id]
);

// fetch reviews
$reviews = Database::query(
    "select * from reviews where product_id = ? order by created_at desc",
    [$product_id]
);

// calculate average rating
$avg_rating  = 0;
$review_count = count($reviews);
if ($review_count > 0) {
    $avg_rating = array_sum(array_column($reviews, 'rating')) / $review_count;
}

// fetch recommended products (same subcategory, exclude current)
$recommended = Database::query(
    "select p.*,
     (select image_path from product_images where product_id = p.id order by sort_order limit 1) as image
     from products p
     where p.category_id = ? and p.id != ?
     order by p.popularity_score desc
     limit 4",
    [$product['category_id'], $product_id]
);

// fetch "complete the fit" products:
// same parent category (men/women), different subcategory, same style
$complete_fit = Database::query(
    "select p.*,
     (select image_path from product_images where product_id = p.id order by sort_order limit 1) as image
     from products p
     join categories c on p.category_id = c.id
     where c.parent_id = ? and p.category_id != ? and p.id != ?
     and p.style = ?
     order by p.popularity_score desc
     limit 4",
    [
        $product['parent_id'] ?? $product['category_id'],
        $product['category_id'],
        $product_id,
        $product['style']
    ]
);

// stock indicator logic
function get_stock_indicator($total_qty) {
    if ($total_qty === 0)    return ['label' => 'out of stock',   'class' => 'stock-out'];
    if ($total_qty <= 3)     return ['label' => 'only ' . $total_qty . ' left', 'class' => 'stock-low'];
    if ($total_qty <= 10)    return ['label' => 'limited drop',   'class' => 'stock-limited'];
    return ['label' => 'in stock', 'class' => 'stock-good'];
}

$total_stock = array_sum(array_column($sizes, 'in_stock_qty'));
$stock_info  = get_stock_indicator($total_stock);

// check if product is in user wishlist
$in_wishlist = false;
if (is_logged_in()) {
    $wl = Database::fetchOne(
        "select 1 from wishlists where user_id = ? and product_id = ?",
        [$_SESSION['user_id'], $product_id]
    );
    $in_wishlist = (bool)$wl;
}

$page_title = $product['title'];

include __DIR__ . '/views/header.php';
?>

<main class="product-detail-page">
    <div class="container">

        <!-- breadcrumb -->
        <nav class="product-breadcrumb" aria-label="breadcrumb">
            <a href="/wisteria/">home</a>
            <span>/</span>
            <a href="/wisteria/shop.php">shop</a>
            <?php if ($product['parent_slug']): ?>
            <span>/</span>
            <a href="/wisteria/shop.php?main_category=<?= e($product['parent_slug']) ?>">
                <?= e($product['parent_category_name']) ?>
            </a>
            <?php endif; ?>
            <span>/</span>
            <a href="/wisteria/shop.php?subcategory=<?= e($product['category_slug']) ?>">
                <?= e($product['category_name']) ?>
            </a>
            <span>/</span>
            <span><?= e($product['title']) ?></span>
        </nav>

        <!-- main product grid -->
        <div class="product-detail-grid">

            <!-- ─── image gallery ─── -->
            <div class="product-gallery">
                <div class="product-gallery-main" id="gallery-main">

                    <!-- note: first product image -->
                    <img class="gallery-img-1"
                         src="/wisteria/<?= e($images[0]['image_path'] ?? 'assets/images/placeholder.jpg') ?>"
                         alt="<?= e($product['title']) ?> — view 1"
                         width="600" height="800">

                    <!-- note: second product image -->
                    <img class="gallery-img-2"
                         src="/wisteria/<?= e($images[1]['image_path'] ?? 'assets/images/placeholder.jpg') ?>"
                         alt="<?= e($product['title']) ?> — view 2"
                         width="600" height="800">

                </div>

                <!-- thumbnail row -->
                <div class="product-gallery-thumbs">
                    <?php foreach ($images as $i => $img): ?>
                    <img class="gallery-thumb <?= $i === 0 ? 'active' : '' ?>"
                         src="/wisteria/<?= e($img['image_path']) ?>"
                         alt="thumbnail <?= $i + 1 ?>"
                         data-img="<?= $i + 1 ?>"
                         loading="lazy">
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- ─── product info ─── -->
            <div class="product-info">

                <div class="product-info-header">
                    <span class="product-category-label">
                        <?= e($product['parent_category_name'] ?? $product['category_name']) ?>
                        <?= $product['parent_category_name'] ? ' — ' . e($product['category_name']) : '' ?>
                    </span>

                    <h1 class="product-info-title"><?= e($product['title']) ?></h1>

                    <!-- star rating summary -->
                    <?php if ($review_count > 0): ?>
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:0.5rem">
                        <div class="star-rating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <span class="star <?= $i <= round($avg_rating) ? 'filled' : '' ?>">★</span>
                            <?php endfor; ?>
                        </div>
                        <span style="font-size:0.82rem;color:var(--text-muted)">
                            <?= number_format($avg_rating, 1) ?> (<?= $review_count ?> reviews)
                        </span>
                    </div>
                    <?php endif; ?>

                    <div class="product-info-price"><?= format_price($product['price']) ?></div>
                </div>

                <!-- badges -->
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <?php if ($product['limited_drop']): ?>
                    <span class="badge badge-limited">limited drop</span>
                    <?php endif; ?>
                    <span class="stock-indicator <?= e($stock_info['class']) ?>">
                        <?= e($stock_info['label']) ?>
                    </span>
                </div>

                <p class="product-info-desc"><?= e($product['description']) ?></p>

                <!-- ─── size selector ─── -->
                <div class="product-actions">
                    <div>
                        <div class="filter-section-title" style="margin-bottom:10px">select size</div>
                        <div class="size-selector">
                            <?php foreach ($sizes as $size): ?>
                            <button class="size-btn <?= $size['in_stock_qty'] < 1 ? 'out-of-stock' : '' ?>"
                                    data-size="<?= e($size['size']) ?>"
                                    <?= $size['in_stock_qty'] < 1 ? 'disabled aria-disabled="true"' : '' ?>
                                    aria-label="size <?= e($size['size']) ?>">
                                <?= e($size['size']) ?>
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- qty selector -->
                    <div>
                        <div class="filter-section-title" style="margin-bottom:10px">quantity</div>
                        <div class="qty-selector" role="group" aria-label="quantity selector">
                            <button class="qty-btn minus" aria-label="decrease quantity">−</button>
                            <span class="qty-display" aria-live="polite">1</span>
                            <button class="qty-btn plus" aria-label="increase quantity">+</button>
                        </div>
                    </div>

                    <!-- add to cart + wishlist -->
                    <div class="product-actions-row">
                        <button class="btn btn-primary"
                                id="add-to-cart-btn"
                                data-product-id="<?= $product['id'] ?>"
                                style="flex:1"
                                <?= $total_stock < 1 ? 'disabled' : '' ?>>
                            <?= $total_stock < 1 ? 'out of stock' : 'add to cart' ?>
                        </button>

                        <button class="btn btn-outline btn-wishlist <?= $in_wishlist ? 'active' : '' ?>"
                                id="add-to-wishlist-btn"
                                data-product-id="<?= $product['id'] ?>"
                                aria-label="<?= $in_wishlist ? 'remove from wishlist' : 'add to wishlist' ?>"
                                style="width:50px">
                            <span class="heart-icon"><?= $in_wishlist ? '♥' : '♡' ?></span>
                        </button>
                    </div>

                    <!-- style tag -->
                    <?php if ($product['style']): ?>
                    <div style="padding-top:0.5rem">
                        <a href="/wisteria/shop.php?style=<?= e($product['style']) ?>"
                           class="chip" style="text-decoration:none">
                            # <?= e($product['style']) ?>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>

        <!-- ─── recommended products ─── -->
        <?php if (!empty($recommended)): ?>
        <div class="related-section" data-animate>
            <h2 class="section-title">more from <?= e($product['category_name']) ?></h2>
            <div class="product-grid">
                <?php foreach ($recommended as $rp): ?>
                <div class="product-card">
                    <div class="product-card-image">
                        <img class="img-main"
                             src="/wisteria/<?= e($rp['image'] ?? 'assets/images/placeholder.jpg') ?>"
                             alt="<?= e($rp['title']) ?>"
                             loading="lazy">
                        <?php if ($rp['limited_drop']): ?>
                        <span class="badge badge-limited badge-position">limited drop</span>
                        <?php endif; ?>
                        <button class="btn-wishlist" data-product-id="<?= $rp['id'] ?>" aria-label="add to wishlist">
                            <span class="heart-icon">♡</span>
                        </button>
                        <button class="btn-quick-add btn-quick-view" data-product-id="<?= $rp['id'] ?>">quick view</button>
                    </div>
                    <div class="product-card-info">
                        <h3 class="product-title">
                            <a href="/wisteria/product.php?id=<?= $rp['id'] ?>"><?= e($rp['title']) ?></a>
                        </h3>
                        <p class="product-price"><?= format_price($rp['price']) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ─── complete the fit ─── -->
        <?php if (!empty($complete_fit)): ?>
        <div class="complete-fit-section" data-animate>
            <h2 class="section-title">complete the fit</h2>
            <p style="margin-bottom:1.5rem;font-size:0.88rem">pairs well with these <?= e($product['style']) ?> pieces</p>
            <div class="product-grid">
                <?php foreach ($complete_fit as $cp): ?>
                <div class="product-card">
                    <div class="product-card-image">
                        <img class="img-main"
                             src="/wisteria/<?= e($cp['image'] ?? 'assets/images/placeholder.jpg') ?>"
                             alt="<?= e($cp['title']) ?>"
                             loading="lazy">
                        <button class="btn-wishlist" data-product-id="<?= $cp['id'] ?>" aria-label="add to wishlist">
                            <span class="heart-icon">♡</span>
                        </button>
                        <button class="btn-quick-add btn-quick-view" data-product-id="<?= $cp['id'] ?>">quick view</button>
                    </div>
                    <div class="product-card-info">
                        <h3 class="product-title">
                            <a href="/wisteria/product.php?id=<?= $cp['id'] ?>"><?= e($cp['title']) ?></a>
                        </h3>
                        <p class="product-price"><?= format_price($cp['price']) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ─── reviews section ─── -->
        <div class="reviews-section" data-animate>
            <div class="reviews-header">
                <h2 class="section-title" style="margin-bottom:0">reviews</h2>
                <?php if ($review_count > 0): ?>
                <div class="reviews-avg">
                    <span class="reviews-avg-score"><?= number_format($avg_rating, 1) ?></span>
                    <div>
                        <div class="star-rating">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <span class="star <?= $i <= round($avg_rating) ? 'filled' : '' ?>">★</span>
                            <?php endfor; ?>
                        </div>
                        <span class="reviews-count"
                              data-count="<?= $review_count ?>"
                              style="font-size:0.78rem;color:var(--text-muted)">
                            <?= $review_count ?> review<?= $review_count !== 1 ? 's' : '' ?>
                        </span>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- review list -->
            <div id="reviews-list">
                <?php if (empty($reviews)): ?>
                <div class="empty-state" style="padding:2rem 0">
                    <div class="empty-state-icon">✦</div>
                    <p>no reviews yet — be the first</p>
                </div>
                <?php else: ?>
                    <?php foreach ($reviews as $review): ?>
                    <div class="review-card">
                        <div class="review-card-header">
                            <div>
                                <span class="reviewer-name"><?= e($review['reviewer_name']) ?></span>
                                <div class="star-rating" style="margin-top:4px">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <span class="star <?= $i <= $review['rating'] ? 'filled' : '' ?>">★</span>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <span class="review-date"><?= time_ago($review['created_at']) ?></span>
                        </div>
                        <?php if ($review['review_text']): ?>
                        <p class="review-text"><?= e($review['review_text']) ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- leave a review form -->
            <div class="review-form">
                <h3>leave a review</h3>
                <form id="review-form" data-product-id="<?= $product['id'] ?>">
                    <div class="form-group">
                        <label class="form-label" for="review-name">your name</label>
                        <input class="form-input" type="text" id="review-name"
                               placeholder="e.g. alex k."
                               value="<?= is_logged_in() ? e($current_user['name']) : '' ?>"
                               required maxlength="100">
                    </div>

                    <div class="form-group">
                        <label class="form-label">rating</label>
                        <div class="star-input" role="radiogroup" aria-label="star rating">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" name="rating" id="star-<?= $i ?>" value="<?= $i ?>">
                            <label for="star-<?= $i ?>" aria-label="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>">★</label>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="review-text">review (optional)</label>
                        <textarea class="form-textarea" id="review-text"
                                  placeholder="what did you think?"
                                  rows="4" maxlength="1000"></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">submit review</button>
                </form>
            </div>
        </div>

    </div>
</main>

<script src="/wisteria/assets/js/product.js"></script>

<?php include __DIR__ . '/views/footer.php'; ?>
