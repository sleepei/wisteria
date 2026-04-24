<?php
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/db.php';
require_once __DIR__ . '/app/helpers.php';

require_admin();

$page_title = 'admin';

// fetch all products with category name
$products = Database::query(
    "select p.*, c.name as category_name
     from products p
     join categories c on p.category_id = c.id
     order by p.created_at desc"
);

// fetch all leaf categories (subcategories only) for product form
$categories = Database::query(
    "select c.*, pc.name as parent_name
     from categories c
     left join categories pc on c.parent_id = pc.id
     where c.parent_id is not null
     order by pc.name, c.name"
);

// fetch recent orders
$recent_orders = Database::query(
    "select o.*, u.name as customer_name
     from orders o
     left join users u on o.user_id = u.id
     order by o.created_at desc
     limit 20"
);

// fetch quick stats
$stats = [
    'products' => Database::fetchOne("select count(*) as cnt from products")['cnt'],
    'orders'   => Database::fetchOne("select count(*) as cnt from orders")['cnt'],
    'users'    => Database::fetchOne("select count(*) as cnt from users")['cnt'],
    'revenue'  => Database::fetchOne("select coalesce(sum(total),0) as total from orders where status != 'cancelled'")['total'],
];

include __DIR__ . '/views/header.php';
?>

<main class="admin-page">
    <div class="container">

        <!-- header -->
        <div style="display:flex;align-items:center;justify-content:space-between;
                    margin-bottom:2rem;flex-wrap:wrap;gap:1rem">
            <div>
                <h1 style="margin-bottom:4px">admin panel</h1>
                <p style="font-size:0.85rem">
                    logged in as <strong><?= e($current_user['email']) ?></strong>
                </p>
            </div>
            <span class="badge badge-limited">admin</span>
        </div>

        <!-- quick stats row -->
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:2.5rem"
             data-animate>
            <div class="account-content-block" style="margin-bottom:0;text-align:center;padding:20px">
                <div style="font-size:2rem;font-family:'Cormorant Garamond',serif;
                            font-style:italic;color:var(--accent)">
                    <?= $stats['products'] ?>
                </div>
                <div style="font-size:0.72rem;letter-spacing:0.1em;text-transform:uppercase;
                            color:var(--text-muted);margin-top:4px">products</div>
            </div>
            <div class="account-content-block" style="margin-bottom:0;text-align:center;padding:20px">
                <div style="font-size:2rem;font-family:'Cormorant Garamond',serif;
                            font-style:italic;color:var(--accent)">
                    <?= $stats['orders'] ?>
                </div>
                <div style="font-size:0.72rem;letter-spacing:0.1em;text-transform:uppercase;
                            color:var(--text-muted);margin-top:4px">orders</div>
            </div>
            <div class="account-content-block" style="margin-bottom:0;text-align:center;padding:20px">
                <div style="font-size:2rem;font-family:'Cormorant Garamond',serif;
                            font-style:italic;color:var(--accent)">
                    <?= $stats['users'] ?>
                </div>
                <div style="font-size:0.72rem;letter-spacing:0.1em;text-transform:uppercase;
                            color:var(--text-muted);margin-top:4px">users</div>
            </div>
            <div class="account-content-block" style="margin-bottom:0;text-align:center;padding:20px">
                <div style="font-size:2rem;font-family:'Cormorant Garamond',serif;
                            font-style:italic;color:var(--accent)">
                    <?= format_price($stats['revenue']) ?>
                </div>
                <div style="font-size:0.72rem;letter-spacing:0.1em;text-transform:uppercase;
                            color:var(--text-muted);margin-top:4px">revenue</div>
            </div>
        </div>

        <!-- tabs -->
        <div class="admin-tabs" role="tablist" aria-label="admin sections">
            <button class="admin-tab active" data-tab="products"
                    role="tab" aria-selected="true">
                products
            </button>
            <button class="admin-tab" data-tab="add-product"
                    role="tab" aria-selected="false">
                add product
            </button>
            <button class="admin-tab" data-tab="orders"
                    role="tab" aria-selected="false">
                orders
            </button>
        </div>

        <!-- ─── products panel ─── -->
        <div class="admin-panel active" id="panel-products" role="tabpanel">
            <div class="account-content-block">
                <div style="display:flex;align-items:center;
                            justify-content:space-between;margin-bottom:1.5rem">
                    <h2 style="margin-bottom:0">
                        all products
                        <span style="font-size:0.85rem;color:var(--text-muted);
                                     font-style:normal;margin-left:8px">
                            (<?= count($products) ?>)
                        </span>
                    </h2>
                    <button class="btn btn-primary btn-sm"
                            onclick="document.querySelector('[data-tab=add-product]').click()">
                        + add new
                    </button>
                </div>

                <?php if (empty($products)): ?>
                <div class="empty-state" style="padding:2rem 0">
                    <div class="empty-state-icon">✦</div>
                    <h3>no products yet</h3>
                    <p>use the "add product" tab to create your first product.</p>
                </div>

                <?php else: ?>
                <!-- search filter for product table -->
                <div style="margin-bottom:1rem">
                    <input type="text" class="form-input" id="product-table-search"
                           placeholder="search products by title or category..."
                           style="max-width:360px">
                </div>

                <div style="overflow-x:auto">
                    <table class="admin-table" id="products-table">
                        <thead>
                            <tr>
                                <th>id</th>
                                <th>title</th>
                                <th>category</th>
                                <th>style</th>
                                <th>price</th>
                                <th>limited</th>
                                <th>actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $p): ?>
                            <tr id="product-row-<?= $p['id'] ?>">
                                <td style="color:var(--text-muted);font-size:0.78rem">
                                    #<?= $p['id'] ?>
                                </td>
                                <td>
                                    <a href="/wisteria/product.php?id=<?= $p['id'] ?>"
                                       target="_blank"
                                       style="color:var(--text-primary);font-weight:500;
                                              text-decoration:none;transition:color 0.2s"
                                       onmouseover="this.style.color='var(--accent)'"
                                       onmouseout="this.style.color='var(--text-primary)'">
                                        <?= e($p['title']) ?>
                                    </a>
                                </td>
                                <td style="color:var(--text-secondary)">
                                    <?= e($p['category_name']) ?>
                                </td>
                                <td style="color:var(--text-muted);font-size:0.82rem">
                                    <?= e($p['style'] ?? '—') ?>
                                </td>
                                <td style="font-weight:600;color:var(--text-primary)">
                                    <?= format_price($p['price']) ?>
                                </td>
                                <td>
                                    <?php if ($p['limited_drop']): ?>
                                    <span class="badge badge-limited">yes</span>
                                    <?php else: ?>
                                    <span style="color:var(--text-muted);font-size:0.82rem">no</span>
                                    <?php endif; ?>
                                </td>
                                <td style="white-space:nowrap">
                                    <button class="btn btn-secondary btn-sm edit-product-btn"
                                            data-id="<?= $p['id'] ?>"
                                            data-title="<?= e($p['title']) ?>"
                                            data-price="<?= $p['price'] ?>"
                                            data-category="<?= $p['category_id'] ?>"
                                            data-style="<?= e($p['style'] ?? '') ?>"
                                            data-color="<?= e($p['color'] ?? '') ?>"
                                            data-limited="<?= (int)$p['limited_drop'] ?>"
                                            data-desc="<?= e($p['description'] ?? '') ?>">
                                        edit
                                    </button>
                                    <button class="btn btn-danger btn-sm delete-product-btn"
                                            data-id="<?= $p['id'] ?>"
                                            data-title="<?= e($p['title']) ?>"
                                            style="margin-left:6px">
                                        delete
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ─── add / edit product panel ─── -->
        <div class="admin-panel" id="panel-add-product" role="tabpanel">
            <div class="account-content-block">
                <h2 id="product-form-title">add new product</h2>

                <form id="product-form" novalidate>
                    <input type="hidden" id="edit-product-id" value="">

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="p-title">
                                title <span style="color:var(--error)">*</span>
                            </label>
                            <input class="form-input" type="text" id="p-title"
                                   placeholder="product title" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="p-price">
                                price ($) <span style="color:var(--error)">*</span>
                            </label>
                            <input class="form-input" type="number" id="p-price"
                                   placeholder="0.00" step="0.01" min="0" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="p-category">
                                category <span style="color:var(--error)">*</span>
                            </label>
                            <select class="form-select" id="p-category" required>
                                <option value="">select category</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>">
                                    <?= e($cat['parent_name']) ?> → <?= e($cat['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="p-style">style</label>
                            <select class="form-select" id="p-style">
                                <option value="">select style</option>
                                <option value="goth">goth</option>
                                <option value="punk">punk</option>
                                <option value="grunge">grunge</option>
                                <option value="y2k">y2k</option>
                                <option value="street alt">street alt</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="p-color">color</label>
                            <input class="form-input" type="text" id="p-color"
                                   placeholder="e.g. black">
                        </div>
                        <div class="form-group"
                             style="justify-content:flex-end;padding-top:28px">
                            <label style="display:flex;align-items:center;
                                          gap:10px;cursor:pointer">
                                <input type="checkbox" id="p-limited"
                                       style="width:16px;height:16px;accent-color:var(--accent)">
                                <span class="form-label" style="margin:0">limited drop</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="p-desc">description</label>
                        <textarea class="form-textarea" id="p-desc"
                                  placeholder="product description..."
                                  rows="3"></textarea>
                    </div>

                    <!-- image paths -->
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="p-img1">image 1 path</label>
                            <input class="form-input" type="text" id="p-img1"
                                   placeholder="assets/images/products/name-1.jpg">
                            <span class="form-hint">leave blank to use placeholder</span>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="p-img2">image 2 path</label>
                            <input class="form-input" type="text" id="p-img2"
                                   placeholder="assets/images/products/name-2.jpg">
                            <span class="form-hint">leave blank to use placeholder</span>
                        </div>
                    </div>

                    <div style="display:flex;gap:12px;align-items:center;margin-top:0.5rem">
                        <button type="submit" class="btn btn-primary"
                                id="product-form-submit">
                            add product
                        </button>
                        <button type="button" class="btn btn-ghost"
                                id="product-form-cancel" hidden>
                            cancel edit
                        </button>
                        <span id="product-form-feedback"
                              style="font-size:0.82rem;color:var(--text-muted)"></span>
                    </div>
                </form>
            </div>
        </div>

        <!-- ─── orders panel ─── -->
        <div class="admin-panel" id="panel-orders" role="tabpanel">
            <div class="account-content-block">
                <h2>recent orders</h2>

                <?php if (empty($recent_orders)): ?>
                <div class="empty-state" style="padding:2rem 0">
                    <div class="empty-state-icon">✦</div>
                    <h3>no orders yet</h3>
                    <p>orders will appear here once customers checkout.</p>
                </div>

                <?php else: ?>
                <div style="overflow-x:auto">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>order id</th>
                                <th>customer</th>
                                <th>shipping to</th>
                                <th>total</th>
                                <th>status</th>
                                <th>date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_orders as $order): ?>
                            <tr>
                                <td style="color:var(--text-muted);font-size:0.78rem">
                                    #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?>
                                </td>
                                <td>
                                    <div style="font-weight:500;color:var(--text-primary)">
                                        <?= e($order['customer_name'] ?? 'guest') ?>
                                    </div>
                                    <div style="font-size:0.75rem;color:var(--text-muted)">
                                        <?= e($order['shipping_email']) ?>
                                    </div>
                                </td>
                                <td style="font-size:0.82rem;color:var(--text-secondary)">
                                    <?= e($order['shipping_city']) ?>,
                                    <?= e($order['shipping_country']) ?>
                                </td>
                                <td style="font-weight:600;color:var(--text-primary)">
                                    <?= format_price($order['total']) ?>
                                </td>
                                <td>
                                    <span class="order-status status-<?= e($order['status']) ?>">
                                        <?= e($order['status']) ?>
                                    </span>
                                </td>
                                <td style="color:var(--text-muted);font-size:0.82rem;
                                           white-space:nowrap">
                                    <?= date('M j, Y', strtotime($order['created_at'])) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</main>

<!-- product table search -->
<script>
document.getElementById('product-table-search')?.addEventListener('input', function () {
    const query = this.value.toLowerCase();
    document.querySelectorAll('#products-table tbody tr').forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(query) ? '' : 'none';
    });
});
</script>

<script src="/wisteria/assets/js/admin.js"></script>

<?php include __DIR__ . '/views/footer.php'; ?>
