<?php
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/helpers.php';

http_response_code(404);
$page_title = 'lost in wisteria';

include __DIR__ . '/views/header.php';
?>

<main class="error-page">
    <div class="error-page-inner" data-animate>
        <span class="error-eyebrow">404</span>
        <h1 class="error-title">you got lost<br><em>in wisteria</em></h1>
        <p class="error-subtitle">
            this page wandered off somewhere between the goth section and the void.<br>
            it happens to the best of us.
        </p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
            <a href="/wisteria/" class="btn btn-primary">take me home</a>
            <a href="/wisteria/shop.php" class="btn btn-outline">browse the shop</a>
        </div>
    </div>
</main>

<?php include __DIR__ . '/views/footer.php'; ?>
