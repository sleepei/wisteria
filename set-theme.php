<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$data  = json_decode(file_get_contents('php://input'), true) ?? [];
$theme = $data['theme'] ?? 'dark';

$allowed = ['dark', 'light', 'purple-twilight', 'crimson-moon'];

if (!in_array($theme, $allowed)) {
    echo json_encode(['success' => false, 'error' => 'invalid theme']);
    exit;
}

// save to session
$_SESSION['theme'] = $theme;

echo json_encode(['success' => true, 'theme' => $theme]);
