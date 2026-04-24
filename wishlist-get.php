<?php
// api/wishlist-get.php - get user wishlist

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../helpers.php';

header('content-type: application/json');

if (!is_logged_in()) {
    json_response(['error' => 'authentication required'], 401);
}

$wishlist = Database::query(
    "select p.id, p.title, p.slug, p.price,
     (select image_path from product_images where product_id = p.id order by sort_order limit 1) as image
     from wishlists w
     join products p on w.product_id = p.id
     where w.user_id = ?
     order by w.created_at desc",
    [$_SESSION['user_id']]
);

json_response(['wishlist' => $wishlist]);
