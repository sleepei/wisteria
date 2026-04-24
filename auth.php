<?php
// auth.php - authentication helpers

require_once __DIR__ . '/db.php';

// check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// get current user data
function current_user() {
    if (!is_logged_in()) return null;
    
    $user = Database::fetchOne(
        "select id, name, email, role from users where id = ?",
        [$_SESSION['user_id']]
    );
    return $user;
}

// require authentication (redirect to login if not logged in)
function require_auth() {
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('location: /wisteria/login.php');
        exit;
    }
}

// check if current user is an admin
function is_admin(): bool {
    if (!is_logged_in()) return false;
    $user = current_user();
    return isset($user['role']) && $user['role'] === 'admin';
}

// require admin or redirect
function require_admin(): void {
    if (!is_admin()) {
        if (!is_logged_in()) {
            redirect('login.php');
        } else {
            // logged in but not admin
            redirect('index.php');
        }
    }
}


// login user
function login_user($user_id) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user_id;
    
    // load user theme preference
    $pref = Database::fetchOne(
        "select theme from user_preferences where user_id = ?",
        [$user_id]
    );
    if ($pref) {
        $_SESSION['theme'] = $pref['theme'];
    }
}

// logout user
function logout_user() {
    session_destroy();
    session_start();
    session_regenerate_id(true);
}

// register new user
function register_user($name, $email, $password) {
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    try {
        Database::execute(
            "insert into users (name, email, password_hash) values (?, ?, ?)",
            [$name, $email, $password_hash]
        );
        $user_id = Database::lastInsertId();
        
        // create default preferences
        Database::execute(
            "insert into user_preferences (user_id, theme) values (?, 'dark')",
            [$user_id]
        );
        
        return $user_id;
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { // duplicate email
            return false;
        }
        throw $e;
    }
}


// verify login credentials
function verify_login($email, $password) {
    $user = Database::fetchOne(
        "select id, password_hash from users where email = ?",
        [$email]
    );
    
    if ($user && password_verify($password, $user['password_hash'])) {
        return $user['id'];
    }
    return false;
}
