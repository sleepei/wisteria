<?php
// api/quickview.php - get product data for quick view modal

require_once __DIR__ . '/../db.php';

header('content-type: application/json');

$product_id = $_GET['id'] ?? 0;

if (!$product_id) {
    http_response_code(400);
    echo json_encode(['error' => 'product id required']);
    exit;
}

// fetch product
$product = Database::fetchOne(
    "select p.*, c.name as category_name
     from products p
     join categories c on p.category_id = c.id
     where p.id = ?",
    [$product_id]
);

if (!$product) {
    http_response_code(404);
    echo json_encode(['error' => 'product not found']);
    exit;
}

// fetch images
$images = Database::query(
    "select image_path from product_images where product_id = ? order by sort_order",
    [$product_id]
);

// fetch sizes
$sizes = Database::query(
    "select size, in_stock_qty from product_sizes where product_id = ? order by id",
    [$product_id]
);

echo json_encode([
    'product' => $product,
    'images' => $images,
    'sizes' => $sizes
]);
