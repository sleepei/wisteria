<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

header('Content-Type: application/json');

// admin only
if (!is_admin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'forbidden']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$data   = json_decode(file_get_contents('php://input'), true) ?? [];

// ─── POST: create new product ───
if ($method === 'POST') {

    $title       = trim($data['title'] ?? '');
    $price       = (float)($data['price'] ?? 0);
    $category_id = (int)($data['category_id'] ?? 0);
    $style       = trim($data['style'] ?? '');
    $color       = trim($data['color'] ?? '');
    $limited     = (int)(!empty($data['limited_drop']));
    $description = trim($data['description'] ?? '');

    if (!$title || !$price || !$category_id) {
        echo json_encode(['success' => false, 'error' => 'missing required fields']);
        exit;
    }

    // generate slug from title
    $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $title), '-'));

    Database::execute(
        "insert into products
         (title, slug, description, price, category_id, style, color, limited_drop, popularity_score)
         values (?, ?, ?, ?, ?, ?, ?, ?, 0)",
        [$title, $slug, $description, $price, $category_id, $style, $color, $limited]
    );

    $new_id = Database::lastInsertId();

    // insert placeholder image rows so product renders without errors
    $placeholder = 'assets/images/placeholder.jpg';
    Database::execute(
        "insert into product_images (product_id, image_path, sort_order) values (?, ?, 1)",
        [$new_id, $placeholder]
    );
    Database::execute(
        "insert into product_images (product_id, image_path, sort_order) values (?, ?, 2)",
        [$new_id, $placeholder]
    );

    // insert default sizes
    $default_sizes = ['xs', 's', 'm', 'l', 'xl', 'xxl'];
    foreach ($default_sizes as $size) {
        Database::execute(
            "insert into product_sizes (product_id, size, in_stock_qty) values (?, ?, 10)",
            [$new_id, $size]
        );
    }

    // handle optional image paths
    if (!empty($data['img1'])) {
        Database::execute(
            "update product_images set image_path = ? where product_id = ? and sort_order = 1",
            [$data['img1'], $new_id]
        );
    }
    if (!empty($data['img2'])) {
        Database::execute(
            "update product_images set image_path = ? where product_id = ? and sort_order = 2",
            [$data['img2'], $new_id]
        );
    }

    echo json_encode(['success' => true, 'id' => $new_id]);
    exit;
}

// ─── PUT: update existing product ───
if ($method === 'PUT') {

    $id          = (int)($data['id'] ?? 0);
    $title       = trim($data['title'] ?? '');
    $price       = (float)($data['price'] ?? 0);
    $category_id = (int)($data['category_id'] ?? 0);
    $style       = trim($data['style'] ?? '');
    $color       = trim($data['color'] ?? '');
    $limited     = (int)(!empty($data['limited_drop']));
    $description = trim($data['description'] ?? '');

    if (!$id || !$title || !$price || !$category_id) {
        echo json_encode(['success' => false, 'error' => 'missing required fields']);
        exit;
    }

    Database::execute(
        "update products
         set title = ?, description = ?, price = ?,
             category_id = ?, style = ?, color = ?, limited_drop = ?
         where id = ?",
        [$title, $description, $price, $category_id, $style, $color, $limited, $id]
    );

    // update images if provided
    if (!empty($data['img1'])) {
        Database::execute(
            "update product_images set image_path = ?
             where product_id = ? and sort_order = 1",
            [$data['img1'], $id]
        );
    }
    if (!empty($data['img2'])) {
        Database::execute(
            "update product_images set image_path = ?
             where product_id = ? and sort_order = 2",
            [$data['img2'], $id]
        );
    }

    echo json_encode(['success' => true]);
    exit;
}

// ─── DELETE: remove product ───
if ($method === 'DELETE') {

    $id = (int)($data['id'] ?? 0);

    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'missing product id']);
        exit;
    }

    // delete related records first (foreign key safety)
    Database::execute("delete from product_images where product_id = ?", [$id]);
    Database::execute("delete from product_sizes  where product_id = ?", [$id]);
    Database::execute("delete from wishlists       where product_id = ?", [$id]);
    Database::execute("delete from reviews         where product_id = ?", [$id]);
    // note: order_items are kept for order history integrity
    Database::execute("delete from products        where id = ?",         [$id]);

    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'error' => 'method not allowed']);
