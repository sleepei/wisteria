<?php
// api/cart-get.php - get user cart items

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../helpers.php';

header('content-type: application/json');

if (!is_logged_in()) {
    json_response(['error' => 'authentication required'], 401);
}

$cart_items = Database::query(
    "select c.id as cart_id, c.qty, c.size, p.id as product_id, p.title, p.price, p.slug,
     (select image_path from product_images where product_id = p.id order by sort_order limit 1) as image
     from carts c
     join products p on c.product_id = p.id
     where c.user_id = ?
     order by c.added_at desc",
    [$_SESSION['user_id']]
);

json_response(['cart' => $cart_items]);
