<?php
// config.php - environment configuration

// database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'wisteria_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // default xampp mysql has no password

// site settings
define('SITE_NAME', 'wisteria');
define('SITE_URL', 'http://localhost/wisteria');
define('ITEMS_PER_PAGE', 12);

// session settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Lax');

// start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
