<?php
// api/cart-add.php - add item to cart

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../helpers.php';

header('content-type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$product_id = $data['product_id'] ?? 0;
$size = $data['size'] ?? '';
$qty = $data['qty'] ?? 1;

if (!$product_id || !$size) {
    json_response(['error' => 'missing required fields'], 400);
}

// if user is logged in, save to database
if (is_logged_in()) {
    $user_id = $_SESSION['user_id'];
    
    // check if item already in cart
    $existing = Database::fetchOne(
        "select id, qty from carts where user_id = ? and product_id = ? and size = ?",
        [$user_id, $product_id, $size]
    );
    
    if ($existing) {
        // update qty
        Database::execute(
            "update carts set qty = qty + ? where id = ?",
            [$qty, $existing['id']]
        );
    } else {
        // insert new cart item
        Database::execute(
            "insert into carts (user_id, product_id, size, qty) values (?, ?, ?, ?)",
            [$user_id, $product_id, $size, $qty]
        );
    }
    
    json_response(['success' => true, 'message' => 'added to cart']);
} else {
    // guest user: client handles localstorage
    json_response(['success' => true, 'message' => 'added to cart (guest)']);
}
