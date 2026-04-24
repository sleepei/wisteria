<?php
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/db.php';
require_once __DIR__ . '/app/helpers.php';
require_once __DIR__ . '/app/csrf.php';

// require login to checkout
require_auth();

$page_title = 'checkout';

// fetch cart
$cart_items = Database::query(
    "select c.id as cart_id, c.qty, c.size,
            p.id as product_id, p.title, p.price,
            (select image_path from product_images where product_id = p.id order by sort_order limit 1) as image
     from carts c
     join products p on c.product_id = p.id
     where c.user_id = ?
     order by c.added_at desc",
    [$_SESSION['user_id']]
);

if (empty($cart_items)) {
    redirect('cart.php');
}

$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['qty'];
}
$shipping = $subtotal >= 75 ? 0 : 8;
$total    = $subtotal + $shipping;

$errors = [];
$form   = [];

// handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // csrf check
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'invalid form token, please try again';
    } else {
        // collect and validate fields
        $fields = ['name','email','address','city','state','zip','country'];
        foreach ($fields as $field) {
            $form[$field] = trim($_POST[$field] ?? '');
        }

        if (!$form['name'])    $errors[] = 'full name is required';
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'valid email is required';
        if (!$form['address']) $errors[] = 'address is required';
        if (!$form['city'])    $errors[] = 'city is required';
        if (!$form['zip'])     $errors[] = 'zip/postal code is required';
        if (!$form['country']) $errors[] = 'country is required';

        if (empty($errors)) {
            // create order record
            Database::execute(
                "insert into orders
                 (user_id, total, shipping_name, shipping_email, shipping_address,
                  shipping_city, shipping_state, shipping_zip, shipping_country, status)
                 values (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')",
                [
                    $_SESSION['user_id'],
                    $total,
                    $form['name'],
                    $form['email'],
                    $form['address'],
                    $form['city'],
                    $form['state'],
                    $form['zip'],
                    $form['country']
                ]
            );

            $order_id = Database::lastInsertId();

            // insert order items
            foreach ($cart_items as $item) {
                Database::execute(
                    "insert into order_items
                     (order_id, product_id, product_title, size, qty, unit_price)
                     values (?, ?, ?, ?, ?, ?)",
                    [
                        $order_id,
                        $item['product_id'],
                        $item['title'],
                        $item['size'],
                        $item['qty'],
                        $item['price']
                    ]
                );
            }

            // clear user cart
            Database::execute(
                "delete from carts where user_id = ?",
                [$_SESSION['user_id']]
            );

            // redirect to confirmation page
            redirect('checkout-success.php?order=' . $order_id);
        }
    }
}

include __DIR__ . '/views/header.php';
?>

<main class="checkout-page">
    <div class="container">
        <h1>checkout</h1>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-error" style="margin-bottom:1.5rem">
            <span>✕</span>
            <div><?= implode('<br>', array_map('e', $errors)) ?></div>
        </div>
        <?php endif; ?>

        <div class="checkout-layout">

            <!-- ─── shipping form ─── -->
            <div>
                <form method="POST" id="checkout-form" novalidate>
                    <?= csrf_field() ?>

                    <div class="checkout-form-section">
                        <div class="checkout-section-title">shipping information</div>

                        <div class="form-group">
                            <label class="form-label" for="name">full name</label>
                            <input class="form-input" type="text" id="name" name="name"
                                   value="<?= e($form['name'] ?? $current_user['name'] ?? '') ?>"
                                   placeholder="your full name" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="email">email address</label>
                            <input class="form-input" type="email" id="email" name="email"
                                   value="<?= e($form['email'] ?? $current_user['email'] ?? '') ?>"
                                   placeholder="your@email.com" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="address">street address</label>
                            <input class="form-input" type="text" id="address" name="address"
                                   value="<?= e($form['address'] ?? '') ?>"
                                   placeholder="123 main street" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="city">city</label>
                                <input class="form-input" type="text" id="city" name="city"
                                       value="<?= e($form['city'] ?? '') ?>"
                                       placeholder="city" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="state">state / province</label>
                                <input class="form-input" type="text" id="state" name="state"
                                       value="<?= e($form['state'] ?? '') ?>"
                                       placeholder="state">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="zip">zip / postal code</label>
                                <input class="form-input" type="text" id="zip" name="zip"
                                       value="<?= e($form['zip'] ?? '') ?>"
                                       placeholder="00000" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="country">country</label>
                                <input class="form-input" type="text" id="country" name="country"
                                       value="<?= e($form['country'] ?? '') ?>"
                                       placeholder="country" required>
                            </div>
                        </div>
                    </div>

                    <!-- mock payment note -->
                    <div class="checkout-form-section" style="margin-top:1.5rem">
                        <div class="checkout-section-title">payment</div>
                        <div class="alert alert-success">
                            <span>✓</span>
                            <span>this is a demo — no real payment is processed. clicking "place order" will create your order record.</span>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full btn-lg"
                            style="margin-top:1.5rem" id="place-order-btn">
                        place order — <?= format_price($total) ?>
                    </button>
                </form>
            </div>

            <!-- ─── order summary ─── -->
            <aside class="cart-summary">
                <h3>order summary</h3>

                <?php foreach ($cart_items as $item): ?>
                <div style="display:flex;gap:12px;padding:12px 0;border-bottom:1px solid var(--border)">
                    <img src="/wisteria/<?= e($item['image'] ?? 'assets/images/placeholder.jpg') ?>"
                         alt="<?= e($item['title']) ?>"
                         style="width:52px;height:65px;object-fit:cover;border-radius:6px;background:var(--bg-tertiary)"
                         loading="lazy">
                    <div style="flex:1">
                        <div style="font-size:0.88rem;font-weight:500;color:var(--text-primary)">
                            <?= e($item['title']) ?>
                        </div>
                        <div style="font-size:0.75rem;color:var(--text-muted);margin-top:2px">
                            size: <?= e($item['size']) ?> · qty: <?= $item['qty'] ?>
                        </div>
                    </div>
                    <span style="font-size:0.9rem;font-weight:600;color:var(--text-primary)">
                        <?= format_price($item['price'] * $item['qty']) ?>
                    </span>
                </div>
                <?php endforeach; ?>

                <div class="summary-row">
                    <span>subtotal</span>
                    <span><?= format_price($subtotal) ?></span>
                </div>
                <div class="summary-row">
                    <span>shipping</span>
                    <span><?= $shipping === 0 ? 'free' : format_price($shipping) ?></span>
                </div>
                <div class="summary-row total">
                    <span>total</span>
                    <span><?= format_price($total) ?></span>
                </div>
            </aside>

        </div>
    </div>
</main>

<script>
// add loading state on form submit
document.getElementById('checkout-form')?.addEventListener('submit', function () {
    const btn = document.getElementById('place-order-btn');
    if (btn) btn.classList.add('loading');
});
</script>

<?php include __DIR__ . '/views/footer.php'; ?>
