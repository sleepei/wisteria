<?php
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/db.php';
require_once __DIR__ . '/app/helpers.php';
require_once __DIR__ . '/app/csrf.php';

require_auth();

$page_title    = 'account';
$user          = current_user();
$success_msg   = '';
$errors        = [];

// fetch preferences
$prefs = Database::fetchOne(
    "select * from user_preferences where user_id = ?",
    [$_SESSION['user_id']]
);

// fetch order history
$orders = Database::query(
    "select o.*, count(oi.id) as item_count
     from orders o
     left join order_items oi on o.id = oi.order_id
     where o.user_id = ?
     group by o.id
     order by o.created_at desc",
    [$_SESSION['user_id']]
);

// handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'invalid form token';
    } elseif ($_POST['action'] === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        if (!$name) { $errors[] = 'name is required'; }
        else {
            Database::execute(
                "update users set name = ? where id = ?",
                [$name, $_SESSION['user_id']]
            );
            $success_msg = 'profile updated';
            $user['name'] = $name;
        }
    } elseif ($_POST['action'] === 'update_sizes') {
        $top      = $_POST['saved_sizes_top']      ?? '';
        $bottom   = $_POST['saved_sizes_bottom']   ?? '';
        $footwear = $_POST['saved_sizes_footwear'] ?? '';

        Database::execute(
            "update user_preferences
             set saved_sizes_top = ?, saved_sizes_bottom = ?, saved_sizes_footwear = ?
             where user_id = ?",
            [$top, $bottom, $footwear, $_SESSION['user_id']]
        );
        $success_msg = 'sizes saved';
        $prefs['saved_sizes_top']      = $top;
        $prefs['saved_sizes_bottom']   = $bottom;
        $prefs['saved_sizes_footwear'] = $footwear;
    }
}

// active section from url hash
$active_section = $_GET['section'] ?? 'profile';

include __DIR__ . '/views/header.php';

// merge guest cart into db cart if coming from login
?>

<main class="account-page">
    <div class="container">

        <div class="account-grid">

            <!-- sidebar nav -->
            <aside class="account-sidebar" aria-label="account navigation">
                <a href="?section=profile"
                   class="account-nav-link <?= $active_section === 'profile' ? 'active' : '' ?>">
                    ◈ profile
                </a>
                <a href="?section=sizes"
                   class="account-nav-link <?= $active_section === 'sizes' ? 'active' : '' ?>">
                    ◈ saved sizes
                </a>
                <a href="?section=orders"
                   class="account-nav-link <?= $active_section === 'orders' ? 'active' : '' ?>">
                    ◈ order history
                </a>
                <a href="/wisteria/wishlist.php"
                   class="account-nav-link">
                    ◈ wishlist
                </a>
                <div class="divider"></div>
                <a href="/wisteria/logout.php"
                   class="account-nav-link" style="color:var(--error)">
                    ◈ logout
                </a>
            </aside>

            <!-- content area -->
            <div>

                <?php if ($success_msg): ?>
                <div class="alert alert-success" style="margin-bottom:1.5rem">
                    <span>✓</span> <?= e($success_msg) ?>
                </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                <div class="alert alert-error" style="margin-bottom:1.5rem">
                    <span>✕</span>
                    <?= implode('<br>', array_map('e', $errors)) ?>
                </div>
                <?php endif; ?>

                <!-- ─── profile section ─── -->
                <?php if ($active_section === 'profile'): ?>
                <div class="account-content-block">
                    <h2>profile</h2>
                    <form method="POST" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_profile">

                        <div class="form-group">
                            <label class="form-label" for="name">full name</label>
                            <input class="form-input" type="text" id="name" name="name"
                                   value="<?= e($user['name']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">email</label>
                            <input class="form-input" type="email"
                                   value="<?= e($user['email']) ?>" disabled>
                            <span class="form-hint">email cannot be changed</span>
                        </div>

                        <button type="submit" class="btn btn-primary">save changes</button>
                    </form>
                </div>

                <!-- ─── sizes section ─── -->
                <?php elseif ($active_section === 'sizes'): ?>
                <div class="account-content-block">
                    <h2>saved sizes</h2>
                    <p style="margin-bottom:1.5rem;font-size:0.88rem">
                        save your sizes to get faster product recommendations.
                    </p>
                    <form method="POST" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_sizes">

                        <div class="form-group">
                            <label class="form-label">top size</label>
                            <select class="form-select" name="saved_sizes_top">
                                <option value="">select size</option>
                                <?php foreach (['xs','s','m','l','xl','xxl'] as $sz): ?>
                                <option value="<?= $sz ?>"
                                    <?= ($prefs['saved_sizes_top'] ?? '') === $sz ? 'selected' : '' ?>>
                                    <?= strtoupper($sz) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">bottom size (waist)</label>
                            <select class="form-select" name="saved_sizes_bottom">
                                <option value="">select size</option>
                                <?php foreach (['28','30','32','34','36'] as $sz): ?>
                                <option value="<?= $sz ?>"
                                    <?= ($prefs['saved_sizes_bottom'] ?? '') === $sz ? 'selected' : '' ?>>
                                    <?= $sz ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">footwear size</label>
                            <select class="form-select" name="saved_sizes_footwear">
                                <option value="">select size</option>
                                <?php foreach (['6','7','8','9','10','11','12'] as $sz): ?>
                                <option value="<?= $sz ?>"
                                    <?= ($prefs['saved_sizes_footwear'] ?? '') === $sz ? 'selected' : '' ?>>
                                    <?= $sz ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary">save sizes</button>
                    </form>
                </div>

                <!-- ─── orders section ─── -->
                <?php elseif ($active_section === 'orders'): ?>
                <div class="account-content-block" id="orders">
                    <h2>order history</h2>

                    <?php if (empty($orders)): ?>
                    <div class="empty-state" style="padding:2rem 0">
                        <div class="empty-state-icon">✦</div>
                        <h3>no orders yet</h3>
                        <p>your orders will appear here after checkout.</p>
                        <a href="/wisteria/shop.php" class="btn btn-outline"
                           style="margin-top:1rem">start shopping</a>
                    </div>
                    <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                        <div class="order-card">
                            <div class="order-card-header">
                                <div>
                                    <span class="order-id">
                                        order #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?>
                                    </span>
                                    <div style="font-size:0.78rem;color:var(--text-muted);margin-top:2px">
                                        <?= date('M j, Y', strtotime($order['created_at'])) ?>
                                        · <?= $order['item_count'] ?> item<?= $order['item_count'] != 1 ? 's' : '' ?>
                                    </div>
                                </div>
                                <div style="display:flex;align-items:center;gap:12px">
                                    <span class="order-status status-<?= e($order['status']) ?>">
                                        <?= e($order['status']) ?>
                                    </span>
                                    <span style="font-weight:600;color:var(--text-primary)">
                                        <?= format_price($order['total']) ?>
                                    </span>
                                </div>
                            </div>
                            <div style="font-size:0.82rem;color:var(--text-muted)">
                                shipping to: <?= e($order['shipping_city']) ?>, <?= e($order['shipping_country']) ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</main>

<script>
// merge guest cart into user cart on login
document.addEventListener('DOMContentLoaded', function () {
    if (document.body.dataset.loggedIn === '1') {
        WisteriaCart.mergeGuestCart();
    }
});
</script>

<?php include __DIR__ . '/views/footer.php'; ?>
