<?php
// api/search.php - live search suggestions

require_once __DIR__ . '/../db.php';

header('content-type: application/json');

$query = $_GET['q'] ?? '';

if (strlen($query) < 2) {
    echo json_encode(['suggestions' => []]);
    exit;
}

// search products by title
$sql = "select id, title, slug, price,
        (select image_path from product_images where product_id = products.id order by sort_order limit 1) as image
        from products
        where title like ?
        order by popularity_score desc
        limit 6";

$suggestions = Database::query($sql, ['%' . $query . '%']);

echo json_encode(['suggestions' => $suggestions]);
