<?php
require_once __DIR__ . '/app/config.php';
require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/helpers.php';
require_once __DIR__ . '/app/csrf.php';

if (is_logged_in()) redirect('account.php');

$page_title = 'register';
$errors = [];
$form   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'invalid form token';
    } else {
        $form['name']     = trim($_POST['name'] ?? '');
        $form['email']    = trim($_POST['email'] ?? '');
        $password         = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        if (!$form['name'])               $errors[] = 'name is required';
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'valid email is required';
        if (strlen($password) < 8)        $errors[] = 'password must be at least 8 characters';
        if ($password !== $password_confirm) $errors[] = 'passwords do not match';

        if (empty($errors)) {
            $user_id = register_user($form['name'], $form['email'], $password);

            if ($user_id === false) {
                $errors[] = 'an account with that email already exists';
            } else {
                login_user($user_id);
                redirect('account.php');
            }
        }
    }
}

include __DIR__ . '/views/header.php';
?>

<main class="auth-page">
    <div class="auth-card" data-animate>

        <div class="auth-header">
            <h1>join wisteria</h1>
            <p>create your account</p>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <span>✕</span>
            <div><?= implode('<br>', array_map('e', $errors)) ?></div>
        </div>
        <?php endif; ?>

        <form method="POST" id="register-form" novalidate>
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="name">full name</label>
                <input class="form-input" type="text" id="name" name="name"
                       value="<?= e($form['name'] ?? '') ?>"
                       placeholder="your name"
                       autocomplete="name" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="email">email</label>
                <input class="form-input" type="email" id="email" name="email"
                       value="<?= e($form['email'] ?? '') ?>"
                       placeholder="your@email.com"
                       autocomplete="email" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="password">password</label>
                <input class="form-input" type="password" id="password" name="password"
                       placeholder="at least 8 characters"
                       autocomplete="new-password" required>
                <span class="form-hint">minimum 8 characters</span>
            </div>

            <div class="form-group">
                <label class="form-label" for="password_confirm">confirm password</label>
                <input class="form-input" type="password" id="password_confirm"
                       name="password_confirm"
                       placeholder="repeat password"
                       autocomplete="new-password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-full btn-lg"
                    id="register-btn" style="margin-top:0.5rem">
                create account
            </button>
        </form>

        <div class="auth-footer">
            already have an account?
            <a href="/wisteria/login.php">login</a>
        </div>
    </div>
</main>

<script>
document.getElementById('register-form')?.addEventListener('submit', function () {
    document.getElementById('register-btn')?.classList.add('loading');
});
</script>

<?php include __DIR__ . '/views/footer.php'; ?>
