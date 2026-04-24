<?php
// api/theme-update.php - update user theme preference

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../helpers.php';

header('content-type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$theme = $data['theme'] ?? 'dark';

$allowed_themes = ['dark', 'light', 'purple-twilight', 'crimson-moon'];

if (!in_array($theme, $allowed_themes)) {
    json_response(['error' => 'invalid theme'], 400);
}

if (is_logged_in()) {
    $user_id = $_SESSION['user_id'];
    
    // check if preferences exist
    $exists = Database::fetchOne(
        "select user_id from user_preferences where user_id = ?",
        [$user_id]
    );
    
    if ($exists) {
        Database::execute(
            "update user_preferences set theme = ? where user_id = ?",
            [$theme, $user_id]
        );
    } else {
        Database::execute(
            "insert into user_preferences (user_id, theme) values (?, ?)",
            [$user_id, $theme]
        );
    }
    
    $_SESSION['theme'] = $theme;
}

json_response(['success' => true]);
