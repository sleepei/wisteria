<?php
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/db.php';
require_once __DIR__ . '/app/helpers.php';

$page_title = 'cart';

// fetch db cart for logged-in users
$cart_items = [];
$cart_total = 0;

if (is_logged_in()) {
    $cart_items = Database::query(
        "select c.id as cart_id, c.qty, c.size,
                p.id as product_id, p.title, p.price, p.slug,
                (select image_path from product_images where product_id = p.id order by sort_order limit 1) as image
         from carts c
         join products p on c.product_id = p.id
         where c.user_id = ?
         order by c.added_at desc",
        [$_SESSION['user_id']]
    );
    foreach ($cart_items as $item) {
        $cart_total += $item['price'] * $item['qty'];
    }
}

include __DIR__ . '/views/header.php';
?>

<main class="cart-page">
    <div class="container">
        <h1>your cart</h1>

        <?php if (is_logged_in()): ?>

            <?php if (empty($cart_items)): ?>
            <!-- empty state -->
            <div class="empty-state">
                <div class="empty-state-icon">✦</div>
                <h3>your cart is empty</h3>
                <p>nothing here yet — go find something worth wearing.</p>
                <a href="/wisteria/shop.php" class="btn btn-primary" style="margin-top:1rem">explore the shop</a>
            </div>

            <?php else: ?>
            <div class="cart-layout">

                <!-- cart items -->
                <div id="cart-items-list">
                    <?php foreach ($cart_items as $item): ?>
                    <div class="cart-item" id="cart-item-<?= $item['cart_id'] ?>">
                        <img class="cart-item-img"
                             src="/wisteria/<?= e($item['image'] ?? 'assets/images/placeholder.jpg') ?>"
                             alt="<?= e($item['title']) ?>"
                             loading="lazy">

                        <div class="cart-item-info">
                            <div class="cart-item-title">
                                <a href="/wisteria/product.php?id=<?= $item['product_id'] ?>">
                                    <?= e($item['title']) ?>
                                </a>
                            </div>
                            <div class="cart-item-size">size: <?= e($item['size']) ?></div>

                            <!-- inline qty selector -->
                            <div class="qty-selector" style="margin-top:8px"
                                 role="group" aria-label="quantity">
                                <button class="qty-btn minus"
                                        data-cart-id="<?= $item['cart_id'] ?>"
                                        data-action="decrease"
                                        aria-label="decrease quantity">−</button>
                                <span class="qty-display"
                                      id="qty-<?= $item['cart_id'] ?>"><?= $item['qty'] ?></span>
                                <button class="qty-btn plus"
                                        data-cart-id="<?= $item['cart_id'] ?>"
                                        data-action="increase"
                                        aria-label="increase quantity">+</button>
                            </div>
                        </div>

                        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:8px">
                            <span class="cart-item-price" id="price-<?= $item['cart_id'] ?>">
                                <?= format_price($item['price'] * $item['qty']) ?>
                            </span>
                            <button class="cart-item-remove"
                                    data-cart-id="<?= $item['cart_id'] ?>"
                                    aria-label="remove item">✕ remove</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- cart summary -->
                <aside class="cart-summary">
                    <h3>order summary</h3>
                    <div class="summary-row">
                        <span>subtotal</span>
                        <span id="cart-subtotal"><?= format_price($cart_total) ?></span>
                    </div>
                    <div class="summary-row">
                        <span>shipping</span>
                        <span><?= $cart_total >= 75 ? 'free' : '$8.00' ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>total</span>
                        <span id="cart-total">
                            <?= format_price($cart_total + ($cart_total >= 75 ? 0 : 8)) ?>
                        </span>
                    </div>
                    <a href="/wisteria/checkout.php" class="btn btn-primary btn-full"
                       style="margin-top:1.5rem">proceed to checkout</a>
                    <a href="/wisteria/shop.php" class="btn btn-ghost btn-full"
                       style="margin-top:0.5rem">continue shopping</a>
                </aside>

            </div>
            <?php endif; ?>

        <?php else: ?>
        <!-- guest: show localstorage cart via js -->
        <div id="guest-cart-container">
            <div class="cart-layout">
                <div id="guest-cart-items">
                    <div class="empty-state">
                        <div class="empty-state-icon">✦</div>
                        <h3>loading your cart...</h3>
                    </div>
                </div>
                <aside class="cart-summary">
                    <h3>order summary</h3>
                    <div class="summary-row total">
                        <span>total</span>
                        <span id="guest-cart-total">$0.00</span>
                    </div>
                    <a href="/wisteria/login.php" class="btn btn-primary btn-full"
                       style="margin-top:1.5rem">login to checkout</a>
                </aside>
            </div>
        </div>
        <script src="/wisteria/assets/js/guest-cart.js"></script>
        <?php endif; ?>

    </div>
</main>

<script>
// cart.php inline script: handle qty updates and removals for logged-in users
document.addEventListener('DOMContentLoaded', function () {
    const isLoggedIn = document.body.dataset.loggedIn === '1';
    if (!isLoggedIn) return;

    // qty buttons
    document.querySelectorAll('.qty-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const cartId   = this.dataset.cartId;
            const action   = this.dataset.action;
            const qtyEl    = document.getElementById('qty-' + cartId);
            const priceEl  = document.getElementById('price-' + cartId);
            let qty        = parseInt(qtyEl.textContent);

            // get unit price from data attribute or calculate
            const cartItem = this.closest('.cart-item');
            const unitPrice = parseFloat(cartItem.dataset.unitPrice || 0);

            if (action === 'decrease') { if (qty <= 1) return; qty--; }
            else { qty++; }

            fetch('/wisteria/app/api/cart-update.php', {
                method: 'POST',
                headers: { 'content-type': 'application/json' },
                body: JSON.stringify({ cart_id: cartId, qty })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    qtyEl.textContent = qty;
                    // reload to recalculate totals cleanly
                    window.location.reload();
                }
            })
            .catch(() => showToast('update failed', 'error'));
        });
    });

    // remove buttons
    document.querySelectorAll('.cart-item-remove').forEach(btn => {
        btn.addEventListener('click', function () {
            const cartId  = this.dataset.cartId;
            const itemEl  = document.getElementById('cart-item-' + cartId);

            fetch('/wisteria/app/api/cart-remove.php', {
                method: 'POST',
                headers: { 'content-type': 'application/json' },
                body: JSON.stringify({ cart_id: cartId })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    itemEl.style.opacity = '0';
                    itemEl.style.transform = 'translateX(-20px)';
                    itemEl.style.transition = 'opacity 0.3s, transform 0.3s';
                    setTimeout(() => {
                        itemEl.remove();
                        window.location.reload();
                    }, 300);
                }
            })
            .catch(() => showToast('remove failed', 'error'));
        });
    });
});
</script>

<?php include __DIR__ . '/views/footer.php'; ?>
