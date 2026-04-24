<?php
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/helpers.php';
require_once __DIR__ . '/app/csrf.php';

// redirect if already logged in
if (is_logged_in()) redirect('account.php');

$page_title = 'login';
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'invalid form token, please refresh and try again';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            $error = 'please fill in all fields';
        } else {
            $user_id = verify_login($email, $password);

            if ($user_id) {
                login_user($user_id);

                // merge guest localstorage cart handled client-side via js
                // redirect to intended page or account
                $redirect = $_SESSION['redirect_after_login'] ?? '/wisteria/account.php';
                unset($_SESSION['redirect_after_login']);
                header('location: ' . $redirect);
                exit;
            } else {
                $error = 'invalid email or password';
            }
        }
    }
}

include __DIR__ . '/views/header.php';
?>

<main class="auth-page">
    <div class="auth-card" data-animate>

        <div class="auth-header">
            <h1>welcome back</h1>
            <p>enter the dreamscape</p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-error">
            <span>✕</span> <?= e($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" id="login-form" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="email">email</label>
                <input class="form-input" type="email" id="email" name="email"
                       value="<?= e($email) ?>"
                       placeholder="your@email.com"
                       autocomplete="email" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">password</label>
                <input class="form-input" type="password" id="password" name="password"
                       placeholder="••••••••"
                       autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-full btn-lg"
                    id="login-btn" style="margin-top:0.5rem">
                login
            </button>
        </form>

        <div class="auth-footer">
            don't have an account?
            <a href="/wisteria/register.php">create one</a>
        </div>
    </div>
</main>

<script>
document.getElementById('login-form')?.addEventListener('submit', function () {
    const btn = document.getElementById('login-btn');
    if (btn) btn.classList.add('loading');
});

// merge guest cart after login (runs if redirected back here with merge flag)
// actual merge happens in cart.js WisteriaCart.mergeGuestCart() called on account page
</script>

<?php include __DIR__ . '/views/footer.php'; ?>
