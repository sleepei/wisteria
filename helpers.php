<?php
// helpers.php - utility functions

// sanitize output
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// format price
function format_price($price) {
    return '$' . number_format($price, 2);
}

// time ago helper
function time_ago($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 2592000) return floor($diff / 86400) . ' days ago';
    return date('M j, Y', $timestamp);
}

// generate slug from string
function slugify($string) {
    $string = strtolower(trim($string));
    $string = preg_replace('/[^a-z0-9-]/', '-', $string);
    $string = preg_replace('/-+/', '-', $string);
    return trim($string, '-');
}

// redirect helper
function redirect($path) {
    header('location: /wisteria/' . ltrim($path, '/'));
    exit;
}

// json response helper
function json_response($data, $status = 200) {
    http_response_code($status);
    header('content-type: application/json');
    echo json_encode($data);
    exit;
}
