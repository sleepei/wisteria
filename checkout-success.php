<?php
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/db.php';
require_once __DIR__ . '/app/helpers.php';

require_auth();

$order_id = isset($_GET['order']) ? (int)$_GET['order'] : 0;

// verify order belongs to current user
$order = Database::fetchOne(
    "select * from orders where id = ? and user_id = ?",
    [$order_id, $_SESSION['user_id']]
);

if (!$order) {
    redirect('account.php');
}

// fetch order items
$order_items = Database::query(
    "select oi.*, p.slug,
     (select image_path from product_images where product_id = oi.product_id order by sort_order limit 1) as image
     from order_items oi
     left join products p on oi.product_id = p.id
     where oi.order_id = ?",
    [$order_id]
);

$page_title = 'order confirmed';

include __DIR__ . '/views/header.php';
?>

<main style="padding:4rem 0 6rem">
    <div class="container" style="max-width:680px">

        <div style="text-align:center;margin-bottom:3rem" data-animate>
            <div style="font-size:3rem;margin-bottom:1rem">✦</div>
            <h1 style="font-size:clamp(2rem,5vw,3.2rem);font-style:italic;margin-bottom:0.75rem">
                order confirmed
            </h1>
            <p style="font-size:1rem;color:var(--text-secondary)">
                thank you, <?= e($order['shipping_name']) ?>.<br>
                your wisteria order is on its way to the dreamscape.
            </p>
            <div style="display:inline-block;margin-top:1rem;padding:6px 16px;
                        background:var(--accent-subtle);border:1px solid var(--accent);
                        border-radius:99px;font-size:0.78rem;color:var(--accent);
                        font-weight:600;letter-spacing:0.08em">
                order #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?>
            </div>
        </div>

        <!-- order items -->
        <div class="account-content-block" data-animate>
            <h2>your items</h2>
            <?php foreach ($order_items as $item): ?>
            <div style="display:flex;gap:14px;padding:14px 0;border-bottom:1px solid var(--border)">
                <img src="/wisteria/<?= e($item['image'] ?? 'assets/images/placeholder.jpg') ?>"
                     alt="<?= e($item['product_title']) ?>"
                     style="width:62px;height:78px;object-fit:cover;border-radius:8px;background:var(--bg-tertiary)"
                     loading="lazy">
                <div style="flex:1">
                    <div style="font-weight:500;color:var(--text-primary);margin-bottom:4px">
                        <?= e($item['product_title']) ?>
                    </div>
                    <div style="font-size:0.78rem;color:var(--text-muted)">
                        size: <?= e($item['size']) ?> · qty: <?= $item['qty'] ?>
                    </div>
                </div>
                <span style="font-weight:600;color:var(--text-primary)">
                    <?= format_price($item['unit_price'] * $item['qty']) ?>
                </span>
            </div>
            <?php endforeach; ?>

            <div style="display:flex;justify-content:space-between;padding:16px 0 0;
                        font-weight:600;font-size:1rem;color:var(--text-primary)">
                <span>total</span>
                <span><?= format_price($order['total']) ?></span>
            </div>
        </div>

        <!-- shipping info -->
        <div class="account-content-block" data-animate style="margin-top:1rem">
            <h2>shipping to</h2>
            <p style="line-height:2">
                <?= e($order['shipping_address']) ?><br>
                <?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> <?= e($order['shipping_zip']) ?><br>
                <?= e($order['shipping_country']) ?>
            </p>
        </div>

        <div style="display:flex;gap:12px;margin-top:2rem;justify-content:center"
             data-animate>
            <a href="/wisteria/account.php#orders" class="btn btn-outline">view order history</a>
            <a href="/wisteria/shop.php" class="btn btn-primary">keep shopping</a>
        </div>

    </div>
</main>

<?php include __DIR__ . '/views/footer.php'; ?>
