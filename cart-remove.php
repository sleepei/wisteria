<?php
// api/cart-remove.php - remove item from cart

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../helpers.php';

header('content-type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$cart_id = $data['cart_id'] ?? 0;

if (!$cart_id) {
    json_response(['error' => 'cart id required'], 400);
}

if (!is_logged_in()) {
    json_response(['error' => 'authentication required'], 401);
}

Database::execute(
    "delete from carts where id = ? and user_id = ?",
    [$cart_id, $_SESSION['user_id']]
);

json_response(['success' => true]);
