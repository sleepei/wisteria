<?php
// api/products.php - fetch filtered/sorted products with pagination

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../config.php';

header('content-type: application/json');

// get filters from query params
$main_category = $_GET['main_category'] ?? '';
$subcategory = $_GET['subcategory'] ?? '';
$style = $_GET['style'] ?? '';
$color = $_GET['color'] ?? '';
$price_min = $_GET['price_min'] ?? 0;
$price_max = $_GET['price_max'] ?? 9999;
$size = $_GET['size'] ?? '';
$limited_drop = isset($_GET['limited_drop']) ? (int)$_GET['limited_drop'] : null;
$sort = $_GET['sort'] ?? 'newest';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$search = $_GET['search'] ?? '';

// build query
$sql = "select p.*, c.name as category_name, c.slug as category_slug, c.parent_id,
        (select image_path from product_images where product_id = p.id order by sort_order limit 1) as image
        from products p
        join categories c on p.category_id = c.id
        where 1=1";

$params = [];

// filter by main category (men/women)
if ($main_category) {
    $sql .= " and c.parent_id = (select id from categories where slug = ? and parent_id is null)";
    $params[] = $main_category;
}

// filter by subcategory
if ($subcategory) {
    $sql .= " and c.slug = ?";
    $params[] = $subcategory;
}

// filter by style
if ($style) {
    $sql .= " and p.style = ?";
    $params[] = $style;
}

// filter by color
if ($color) {
    $sql .= " and p.color = ?";
    $params[] = $color;
}

// filter by price range
$sql .= " and p.price between ? and ?";
$params[] = $price_min;
$params[] = $price_max;

// filter by size (check if size exists in product_sizes)
if ($size) {
    $sql .= " and exists (select 1 from product_sizes where product_id = p.id and size = ?)";
    $params[] = $size;
}

// filter by limited drop
if ($limited_drop !== null) {
    $sql .= " and p.limited_drop = ?";
    $params[] = $limited_drop;
}

// filter by search query
if ($search) {
    $sql .= " and (p.title like ? or p.description like ?)";
    $search_param = '%' . $search . '%';
    $params[] = $search_param;
    $params[] = $search_param;
}

// sorting
switch ($sort) {
    case 'price-low':
        $sql .= " order by p.price asc";
        break;
    case 'price-high':
        $sql .= " order by p.price desc";
        break;
    case 'popular':
        $sql .= " order by p.popularity_score desc";
        break;
    case 'newest':
    default:
        $sql .= " order by p.created_at desc";
        break;
}

// count total results
$count_sql = "select count(*) as total from ($sql) as filtered";
$total_result = Database::fetchOne($count_sql, $params);
$total_products = $total_result['total'];
$total_pages = ceil($total_products / ITEMS_PER_PAGE);

// pagination
$offset = ($page - 1) * ITEMS_PER_PAGE;
$sql .= " limit " . ITEMS_PER_PAGE . " offset " . $offset;

// execute query
$products = Database::query($sql, $params);

// return json
echo json_encode([
    'products' => $products,
    'total' => $total_products,
    'page' => $page,
    'total_pages' => $total_pages
]);
