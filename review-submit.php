<?php
// api/review-submit.php - submit product review

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../csrf.php';
require_once __DIR__ . '/../helpers.php';

header('content-type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$product_id = $data['product_id'] ?? 0;
$rating = $data['rating'] ?? 0;
$review_text = trim($data['review_text'] ?? '');
$reviewer_name = trim($data['reviewer_name'] ?? '');

// validation
if (!$product_id || $rating < 1 || $rating > 5 || !$reviewer_name) {
    json_response(['error' => 'invalid input'], 400);
}

// if logged in, associate with user
$user_id = is_logged_in() ? $_SESSION['user_id'] : null;

// insert review
Database::execute(
    "insert into reviews (product_id, user_id, rating, review_text, reviewer_name) values (?, ?, ?, ?, ?)",
    [$product_id, $user_id, $rating, $review_text, $reviewer_name]
);

json_response(['success' => true, 'message' => 'review submitted']);
