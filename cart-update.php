<?php
// api/cart-update.php - update cart item quantity

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../helpers.php';

header('content-type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$cart_id = $data['cart_id'] ?? 0;
$qty = $data['qty'] ?? 1;

if (!$cart_id || $qty < 1) {
    json_response(['error' => 'invalid data'], 400);
}

if (!is_logged_in()) {
    json_response(['error' => 'authentication required'], 401);
}

// update cart
Database::execute(
    "update carts set qty = ? where id = ? and user_id = ?",
    [$qty, $cart_id, $_SESSION['user_id']]
);

json_response(['success' => true]);
