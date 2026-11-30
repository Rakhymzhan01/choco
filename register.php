<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) {
    redirect('index.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $first = clean('first_name');
    $last = clean('last_name');
    $email = strtolower(clean('email'));
    $phone = clean('phone');
    $dob = clean('dob');
    $pass = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (!valid_name($first)) $errors['first_name'] = 'Enter your first name (letters only, 2–50 characters).';
    if (!valid_name($last)) $errors['last_name'] = 'Enter your last name (letters only, 2–50 characters).';
    if (!valid_email($email)) $errors['email'] = 'Enter a valid email address.';
    if ($phone !== '' && !valid_phone($phone)) $errors['phone'] = 'Phone must be 10–18 digits, for example +7 701 123 45 67.';
    if ($dob !== '' && (!valid_date($dob) || $dob > date('Y-m-d') || $dob < '1900-01-01')) $errors['dob'] = 'Enter a real date of birth.';
    if (!valid_password($pass)) $errors['password'] = 'Password needs at least 8 characters with a letter and a number.';
    elseif ($pass !== $pass2) $errors['password2'] = 'Passwords do not match.';
    if (!isset($errors['email'])) {
        $st = $pdo->prepare('SELECT 1 FROM users WHERE lower(email) = ?');
        $st->execute([$email]);
        if ($st->fetchColumn()) $errors['email'] = 'This email is already registered.';
    }

    if (!$errors) {
        try {
            $st = $pdo->prepare('INSERT INTO users (first_name, last_name, email, password_hash, phone, dob) VALUES (?, ?, ?, ?, ?, ?) RETURNING id');
            $st->execute([$first, $last, $email, password_hash($pass, PASSWORD_DEFAULT), $phone, $dob ?: null]);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $st->fetchColumn();
            flash('success', 'Welcome to Choco, ' . $first . '! Your account is ready.');
            redirect('index.php');
        } catch (PDOException $e) {
            if ($e->getCode() !== '23505') throw $e;     // someone registered the same email a moment ago
            $errors['email'] = 'This email is already registered.';
        }
    }
}

$title = 'Register';
$page = 'register';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap"><div class="auth-card">
  <h1>Create your account</h1>
  <p class="auth-sub">Join Choco and start saving today.</p>
  <?php if ($errors): ?><div class="alert alert-error" role="alert">Please fix the highlighted fields.</div><?php endif; ?>
  <form method="post" id="register-form" novalidate>
    <?= csrf_field() ?>
    <div class="row-2">
      <div class="field"><label for="first_name">First name <span class="req">*</span></label><input id="first_name" name="first_name" type="text" value="<?= old('first_name') ?>" autocomplete="given-name" required><?= err($errors, 'first_name') ?></div>
      <div class="field"><label for="last_name">Last name <span class="req">*</span></label><input id="last_name" name="last_name" type="text" value="<?= old('last_name') ?>" autocomplete="family-name" required><?= err($errors, 'last_name') ?></div>
    </div>
    <div class="field"><label for="email">Email <span class="req">*</span></label><input id="email" name="email" type="email" value="<?= old('email') ?>" autocomplete="email" required><?= err($errors, 'email') ?><small class="hint" id="email-hint"></small></div>
    <div class="row-2">
      <div class="field"><label for="phone">Phone <span class="opt">(optional)</span></label><input id="phone" name="phone" type="tel" value="<?= old('phone') ?>" placeholder="+7 701 123 45 67" autocomplete="tel"><?= err($errors, 'phone') ?></div>
      <div class="field"><label for="dob">Date of birth <span class="opt">(optional)</span></label><input id="dob" name="dob" type="date" value="<?= old('dob') ?>"><?= err($errors, 'dob') ?></div>
    </div>
    <div class="row-2">
      <div class="field"><label for="password">Password <span class="req">*</span></label><input id="password" name="password" type="password" autocomplete="new-password" required><?= err($errors, 'password') ?><small class="hint" id="pass-hint">At least 8 characters, a letter and a number.</small></div>
      <div class="field"><label for="password2">Repeat password <span class="req">*</span></label><input id="password2" name="password2" type="password" autocomplete="new-password" required><?= err($errors, 'password2') ?></div>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Register</button>
  </form>
  <div class="auth-links"><p>Already have an account? <a href="<?= BASE ?>/login.php">Log in</a></p></div>
</div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
