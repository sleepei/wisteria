<?php
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/db.php';

header('Content-Type: application/json');

// must be logged in
if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'not logged in']);
    exit;
}

// must be POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'invalid method']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$product_id = isset($data['product_id']) ? (int)$data['product_id'] : 0;

if (!$product_id) {
    echo json_encode(['success' => false, 'message' => 'missing product_id']);
    exit;
}

$user_id = $_SESSION['user_id'];

// check if already in wishlist
$existing = Database::fetchOne(
    "SELECT 1 FROM wishlists WHERE user_id = ? AND product_id = ?",
    [$user_id, $product_id]
);

if ($existing) {
    // remove from wishlist
    Database::query(
        "DELETE FROM wishlists WHERE user_id = ? AND product_id = ?",
        [$user_id, $product_id]
    );
    echo json_encode(['success' => true, 'action' => 'removed']);
} else {
    // add to wishlist
    Database::query(
        "INSERT IGNORE INTO wishlists (user_id, product_id) VALUES (?, ?)",
        [$user_id, $product_id]
    );
    echo json_encode(['success' => true, 'action' => 'added']);
}
exit;