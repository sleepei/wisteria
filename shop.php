<?php
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/db.php';
require_once __DIR__ . '/app/helpers.php';

$page_title = 'shop';

// fetch all main categories for filter
$main_categories = Database::query(
    "select * from categories where parent_id is null order by sort_order"
);

// fetch all subcategories grouped by parent
$all_subcategories = Database::query(
    "select * from categories where parent_id is not null order by parent_id, sort_order"
);

// fetch distinct styles and colors for filter chips
$styles = Database::query("select distinct style from products where style is not null order by style");
$colors = Database::query("select distinct color from products where color is not null order by color");

// read url params for pre-selecting filters (from navbar links, etc.)
$pre_main     = $_GET['main_category'] ?? '';
$pre_sub      = $_GET['subcategory']   ?? '';
$pre_style    = $_GET['style']         ?? '';
$pre_limited  = $_GET['limited_drop']  ?? '';
$pre_search   = $_GET['search']        ?? '';

include __DIR__ . '/views/header.php';
?>

<main class="shop-page">
    <div class="container">

        <div class="shop-header" data-animate>
            <h1>shop</h1>
            <p class="shop-meta">
                <?php if ($pre_search): ?>
                    results for "<?= e($pre_search) ?>"
                <?php elseif ($pre_main): ?>
                    <?= e($pre_main) ?>'s clothing
                <?php else: ?>
                    all products
                <?php endif; ?>
            </p>
        </div>

        <!-- mobile filter toggle -->
        <button class="btn btn-outline btn-sm" id="mobile-filter-btn"
                style="margin-bottom:1.5rem;display:none" aria-expanded="false">
            ⊞ filters
        </button>

        <div class="shop-layout">

            <!-- ─── filter sidebar ─── -->
            <aside class="filter-sidebar" id="filter-sidebar" aria-label="product filters">
                <div class="filter-header">
                    <h3>filters</h3>
                    <button class="filter-clear" id="clear-filters">clear all</button>
                </div>

                <!-- main category: men / women -->
                <div class="filter-section">
                    <div class="filter-section-title">gender</div>
                    <div class="filter-chips">
                        <?php foreach ($main_categories as $cat): ?>
                        <button class="chip <?= $pre_main === $cat['slug'] ? 'active' : '' ?>"
                                data-filter="main_category"
                                data-value="<?= e($cat['slug']) ?>">
                            <?= e($cat['name']) ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- subcategory (all shown; shop.js hides irrelevant ones if needed) -->
                <div class="filter-section">
                    <div class="filter-section-title">category</div>
                    <div class="filter-chips">
                        <?php foreach ($all_subcategories as $sub): ?>
                        <button class="chip <?= $pre_sub === $sub['slug'] ? 'active' : '' ?>"
                                data-filter="subcategory"
                                data-value="<?= e($sub['slug']) ?>"
                                data-parent="<?= e($sub['parent_id']) ?>">
                            <?= e($sub['name']) ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- style -->
                <div class="filter-section">
                    <div class="filter-section-title">style</div>
                    <div class="filter-chips">
                        <?php foreach ($styles as $s): ?>
                        <button class="chip <?= $pre_style === $s['style'] ? 'active' : '' ?>"
                                data-filter="style"
                                data-value="<?= e($s['style']) ?>">
                            <?= e($s['style']) ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- color -->
                <div class="filter-section">
                    <div class="filter-section-title">color</div>
                    <div class="filter-chips">
                        <?php foreach ($colors as $c): ?>
                        <button class="chip"
                                data-filter="color"
                                data-value="<?= e($c['color']) ?>">
                            <?= e($c['color']) ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- price range -->
                <div class="filter-section">
                    <div class="filter-section-title">max price</div>
                    <div class="price-range">
                        <input type="range" class="price-slider" id="price-max"
                               min="0" max="500" value="500" step="5"
                               aria-label="maximum price">
                        <div class="price-labels">
                            <span>$0</span>
                            <span id="price-max-label">$500</span>
                        </div>
                    </div>
                </div>

                <!-- size -->
                <div class="filter-section">
                    <div class="filter-section-title">size</div>
                    <div class="filter-chips">
                        <?php
                        $sizes = ['xs','s','m','l','xl','xxl','28','30','32','34','36','6','7','8','9','10','11','12','one size'];
                        foreach ($sizes as $sz):
                        ?>
                        <button class="chip" data-filter="size" data-value="<?= e($sz) ?>">
                            <?= e($sz) ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- limited drop toggle -->
                <div class="filter-section">
                    <div class="toggle-wrap">
                        <label for="limited-drop-toggle">limited drops only</label>
                        <label class="toggle">
                            <input type="checkbox" id="limited-drop-toggle"
                                   <?= $pre_limited ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                </div>
            </aside>

            <!-- ─── product main area ─── -->
            <section class="shop-main" aria-label="product listing">

                <!-- toolbar: count + sort -->
                <div class="shop-toolbar">
                    <span class="shop-count" id="product-count">loading...</span>
                    <select class="form-select sort-select" id="sort-select" aria-label="sort products">
                        <option value="newest">newest</option>
                        <option value="popular">most popular</option>
                        <option value="price-low">price: low to high</option>
                        <option value="price-high">price: high to low</option>
                    </select>
                </div>

                <!-- product grid (populated by shop.js ajax) -->
                <div class="product-grid" id="product-grid">
                    <!-- skeleton placeholders while js loads -->
                    <?php for ($i = 0; $i < 12; $i++): ?>
                    <div class="product-card skeleton-card">
                        <div class="skeleton skeleton-img"></div>
                        <div class="skeleton skeleton-text"></div>
                        <div class="skeleton skeleton-text-sm"></div>
                    </div>
                    <?php endfor; ?>
                </div>

                <!-- pagination -->
                <div class="pagination" id="pagination"></div>

            </section>
        </div>
    </div>
</main>

<!-- pass pre-selected filters to shop.js via data attributes -->
<script>
    // pre-select filters from url if present
    window.SHOP_PREFILTERS = {
        main_category: '<?= e($pre_main) ?>',
        subcategory:   '<?= e($pre_sub) ?>',
        style:         '<?= e($pre_style) ?>',
        search:        '<?= e($pre_search) ?>',
        limited_drop:  '<?= e($pre_limited) ?>'
    };
</script>
<script src="/wisteria/assets/js/shop.js"></script>

<?php include __DIR__ . '/views/footer.php'; ?>
