<?php
// views/header.php - shared header + navbar for all pages

require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/helpers.php';

$current_user = current_user();
$current_page = basename($_SERVER['PHP_SELF'], '.php');

// get wishlist count if logged in
$wishlist_count = 0;
$cart_count = 0;

if (is_logged_in()) {
    $wishlist_row = Database::fetchOne(
        "select count(*) as cnt from wishlists where user_id = ?",
        [$_SESSION['user_id']]
    );
    $wishlist_count = $wishlist_row['cnt'] ?? 0;

    $cart_row = Database::fetchOne(
        "select sum(qty) as cnt from carts where user_id = ?",
        [$_SESSION['user_id']]
    );
    $cart_count = (int)($cart_row['cnt'] ?? 0);
}

// theme is controlled client-side via localStorage only
// 'dark' here is just a server-side fallback that gets
// overwritten instantly by the inline script below
$active_theme = 'dark';

?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($active_theme) ?>" style="color-scheme:dark">

<head>
<script>
(function(){
    var t = localStorage.getItem('wisteria-theme');
    var ok = ['dark','light','purple-twilight','crimson-moon'];
    document.documentElement.setAttribute(
        'data-theme',
        (t && ok.indexOf(t) !== -1) ? t : 'dark'
    );
})();
</script>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? e($page_title) . ' — wisteria' : 'wisteria' ?></title>
    <meta name="description" content="wisteria — alternative fashion for dreamers.">

    <!-- preconnect for google fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- fonts: cormorant garamond (heading) + dm sans (body) -->
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">

    <!-- styles -->
    <link rel="stylesheet" href="/wisteria/assets/css/main.css">
    <link rel="stylesheet" href="/wisteria/assets/css/components.css">
    <link rel="stylesheet" href="/wisteria/assets/css/pages.css">

    <link rel="icon" type="image/x-icon" href="/wisteria/assets/images/logo.ico">
<meta name="theme-color" content="#9b7fe8">

</head>
<body data-logged-in="<?= is_logged_in() ? '1' : '0' ?>">


<!-- toast container -->
<div id="toast-container" aria-live="polite" aria-atomic="true"></div>

<!-- quick view modal (populated by js) -->
<div id="quickview-modal" class="modal" role="dialog" aria-modal="true" aria-label="quick view" hidden>
    <div class="modal-overlay" id="quickview-overlay"></div>
    <div class="modal-content" id="quickview-content">
        <button class="modal-close" id="quickview-close" aria-label="close quick view">✕</button>
        <div class="modal-body" id="quickview-body">
            <!-- populated by quickview.js -->
        </div>
    </div>
</div>

<!-- search overlay -->
<div id="search-overlay" class="search-overlay" hidden>
    <div class="search-overlay-inner">
        <button class="search-close" id="search-close" aria-label="close search">✕</button>
        <div class="search-input-wrap">
            <input type="text" id="search-input" placeholder="search wisteria..." autocomplete="off" aria-label="search products">
            <span class="search-icon">⌕</span>
        </div>
        <div id="search-suggestions" class="search-suggestions" role="listbox" aria-label="search suggestions"></div>
    </div>
</div>

<!-- navbar -->
<header class="navbar" id="navbar" role="banner">
    <div class="navbar-inner">

        <!-- logo -->
        <a href="/wisteria/" class="navbar-logo" aria-label="wisteria home">
            <!-- note: place your logo at assets/images/logo.svg -->
            <span class="logo-text">wisteria</span>
        </a>

        <!-- main nav links -->
        <nav class="navbar-nav" aria-label="main navigation">
            <a href="/wisteria/shop.php" class="nav-link <?= $current_page === 'shop' ? 'active' : '' ?>">shop</a>
            <a href="/wisteria/collections.php" class="nav-link <?= $current_page === 'collections' ? 'active' : '' ?>">collections</a>
            <a href="/wisteria/lookbook.php" class="nav-link <?= $current_page === 'lookbook' ? 'active' : '' ?>">lookbook</a>
            <a href="/wisteria/about.php" class="nav-link <?= $current_page === 'about' ? 'active' : '' ?>">about</a>
            <a href="/wisteria/contact.php" class="nav-link <?= $current_page === 'contact' ? 'active' : '' ?>">contact</a>
        </nav>

        <!-- navbar icons -->
        <div class="navbar-icons">

            <!-- search -->
            <button class="icon-btn" id="search-btn" aria-label="open search">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                </svg>
            </button>

            <!-- wishlist -->
            <a href="/wisteria/wishlist.php" class="icon-btn" aria-label="wishlist">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                </svg>
                <?php if ($wishlist_count > 0): ?>
                <span class="icon-badge" id="wishlist-badge"><?= $wishlist_count ?></span>
                <?php else: ?>
                <span class="icon-badge" id="wishlist-badge" hidden>0</span>
                <?php endif; ?>
            </a>

            <!-- cart -->
            <a href="/wisteria/cart.php" class="icon-btn" aria-label="cart">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/>
                </svg>
                <span class="icon-badge" id="cart-badge" <?= $cart_count === 0 ? 'hidden' : '' ?>><?= $cart_count ?></span>
            </a>

            <!-- account icon -->
            <?php if (is_logged_in()): ?>
            <a href="/wisteria/account.php" class="icon-btn" aria-label="account">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                </svg>
            </a>
            <?php else: ?>
            <a href="/wisteria/login.php" class="icon-btn" aria-label="login">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/>
                </svg>
            </a>
            <?php endif; ?>

<!-- theme switcher dropdown -->
<div class="theme-dropdown" id="theme-dropdown">
    <button class="icon-btn" id="theme-dropdown-btn" aria-label="switch theme"
            aria-haspopup="true" aria-expanded="false">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="1.5">
            <circle cx="12" cy="12" r="5"/>
            <line x1="12" y1="1" x2="12" y2="3"/>
            <line x1="12" y1="21" x2="12" y2="23"/>
            <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/>
            <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
            <line x1="1" y1="12" x2="3" y2="12"/>
            <line x1="21" y1="12" x2="23" y2="12"/>
            <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/>
            <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
        </svg>
    </button>
    <div class="theme-dropdown-menu" id="theme-dropdown-menu" hidden>
        <button class="theme-dropdown-item" data-theme-value="dark">
            <span class="theme-dot" style="background:#9b7fe8"></span> dark
        </button>
        <button class="theme-dropdown-item" data-theme-value="light">
            <span class="theme-dot" style="background:#7c5cbf"></span> light
        </button>
        <button class="theme-dropdown-item" data-theme-value="purple-twilight">
            <span class="theme-dot" style="background:#c084fc"></span> twilight
        </button>
        <button class="theme-dropdown-item" data-theme-value="crimson-moon">
            <span class="theme-dot" style="background:#e05555"></span> crimson
        </button>
    </div>
</div>


            <!-- mobile hamburger -->
            <button class="icon-btn hamburger" id="hamburger-btn" aria-label="open menu" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>

    <!-- mobile nav drawer -->
    <div class="mobile-nav" id="mobile-nav" aria-hidden="true">
        <a href="/wisteria/shop.php" class="mobile-nav-link">shop</a>
        <a href="/wisteria/collections.php" class="mobile-nav-link">collections</a>
        <a href="/wisteria/lookbook.php" class="mobile-nav-link">lookbook</a>
        <a href="/wisteria/about.php" class="mobile-nav-link">about</a>
        <a href="/wisteria/contact.php" class="mobile-nav-link">contact</a>
        <?php if (is_logged_in()): ?>
        <a href="/wisteria/account.php" class="mobile-nav-link">account</a>
        <a href="/wisteria/logout.php" class="mobile-nav-link">logout</a>
        <?php else: ?>
        <a href="/wisteria/login.php" class="mobile-nav-link">login</a>
        <a href="/wisteria/register.php" class="mobile-nav-link">register</a>
        <?php endif; ?>
    </div>
</header>

<!-- update- toast must load first as other scripts depend on showToast() -->
<script src="/wisteria/assets/js/theme.js"></script>
<script src="/wisteria/assets/js/toast.js"></script>
<script src="/wisteria/assets/js/nav.js"></script>
<script src="/wisteria/assets/js/search.js"></script>
<script src="/wisteria/assets/js/wishlist.js"></script>
<script src="/wisteria/assets/js/quickview.js"></script>
<script src="/wisteria/assets/js/cart.js"></script>

</body>