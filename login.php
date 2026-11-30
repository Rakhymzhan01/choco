<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) {
    redirect('index.php');
}

$errors = [];
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(clean('email'));
    $pass = $_POST['password'] ?? '';

    if (($_SESSION['locked_until'] ?? 0) > time()) {
        $errors['form'] = 'Too many failed attempts. Try again in a minute.';
    } elseif ($email === '' || $pass === '') {
        if ($email === '') $errors['email'] = 'Enter your email.';
        if ($pass === '') $errors['password'] = 'Enter your password.';
    } else {
        $st = $pdo->prepare('SELECT id, password_hash FROM users WHERE lower(email) = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if ($u && password_verify($pass, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $u['id'];
            unset($_SESSION['fails'], $_SESSION['locked_until']);
            redirect($next ?: 'index.php');
        }
        // same message for a wrong email and a wrong password, so nobody can find out which emails exist
        $errors['form'] = 'Wrong email or password.';
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
        if ($_SESSION['fails'] >= 5) {
            $_SESSION['locked_until'] = time() + 60;
            $_SESSION['fails'] = 0;
        }
    }
}

$title = 'Login';
$page = 'login';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap"><div class="auth-card">
  <h1>Welcome back</h1>
  <p class="auth-sub">Log in to your Choco account.</p>
  <?php if (isset($errors['form'])): ?><div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <form method="post" id="login-form" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="<?= old('email') ?>" autocomplete="email" required><?= err($errors, 'email') ?></div>
    <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required><?= err($errors, 'password') ?></div>
    <button class="btn btn-primary btn-block" type="submit">Log in</button>
  </form>
  <div class="auth-links"><p>No account yet? <a href="<?= BASE ?>/register.php">Register</a></p></div>
  <div class="demo-box"><strong>Test accounts</strong><br>User: <code>demo@choco.kz</code> / <code>Demo1234</code><br>Admin: <code>admin@choco.kz</code> / <code>Admin123</code></div>
</div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
