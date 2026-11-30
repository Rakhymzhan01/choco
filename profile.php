<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'info') {
        $first = clean('first_name');
        $last = clean('last_name');
        $phone = clean('phone');
        $dob = clean('dob');
        if (!valid_name($first)) $errors['first_name'] = 'Enter your first name (letters only, 2–50 characters).';
        if (!valid_name($last)) $errors['last_name'] = 'Enter your last name (letters only, 2–50 characters).';
        if ($phone !== '' && !valid_phone($phone)) $errors['phone'] = 'Phone must be 10–18 digits.';
        if ($dob !== '' && (!valid_date($dob) || $dob > date('Y-m-d') || $dob < '1900-01-01')) $errors['dob'] = 'Enter a real date of birth.';
        if (!$errors) {
            $pdo->prepare('UPDATE users SET first_name = ?, last_name = ?, phone = ?, dob = ? WHERE id = ?')
                ->execute([$first, $last, $phone, $dob ?: null, $user['id']]);
            flash('success', 'Profile updated.');
            redirect('profile.php');
        }
    } elseif ($action === 'password') {
        $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $st->execute([$user['id']]);
        $new = $_POST['new_password'] ?? '';
        if (!password_verify($_POST['old_password'] ?? '', $st->fetchColumn())) $errors['old_password'] = 'Current password is wrong.';
        if (!valid_password($new)) $errors['new_password'] = 'Password needs at least 8 characters with a letter and a number.';
        elseif ($new !== ($_POST['new_password2'] ?? '')) $errors['new_password2'] = 'Passwords do not match.';
        if (!$errors) {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            flash('success', 'Password changed.');
            redirect('profile.php');
        }
    } elseif ($action === 'delete') {
        $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $st->execute([$user['id']]);
        if (!password_verify($_POST['confirm_password'] ?? '', $st->fetchColumn())) {
            $errors['confirm_password'] = 'Wrong password, the account was not deleted.';
        } else {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$user['id']]);
            $_SESSION = [];
            session_regenerate_id(true);
            flash('info', 'Your account has been deleted.');
            redirect('index.php');
        }
    }
}

// counts for the stat boxes
$st = $pdo->prepare('SELECT (SELECT COUNT(*) FROM orders WHERE user_id = :u) AS orders,
        (SELECT COALESCE(SUM(total), 0) FROM orders WHERE user_id = :u AND status <> \'Cancelled\') AS spent,
        (SELECT COUNT(*) FROM favorites WHERE user_id = :u) AS favs,
        (SELECT COUNT(*) FROM reviews WHERE user_id = :u) AS reviews');
$st->execute(['u' => $user['id']]);
$stats = $st->fetch();

$title = 'Profile';
$page = 'profile';
include __DIR__ . '/includes/header.php';
$v = fn($k, $d) => isset($_POST[$k]) ? e($_POST[$k]) : e($d);
?>
<section class="page-head"><div class="container"><h1>My profile</h1><p>Signed in as <?= e($user['email']) ?> · <?= e($user['role']) ?></p></div></section>
<div class="container page-body">
  <div class="stat-cards">
    <div class="stat-card"><strong><?= (int) $stats['orders'] ?></strong><small>Bookings</small></div>
    <div class="stat-card"><strong><?= money($stats['spent']) ?></strong><small>Spent</small></div>
    <div class="stat-card"><strong><?= (int) $stats['favs'] ?></strong><small>Favorites</small></div>
    <div class="stat-card"><strong><?= (int) $stats['reviews'] ?></strong><small>Reviews</small></div>
  </div>
  <div class="two-col">
    <div class="panel">
      <h2>Personal information</h2>
      <form method="post" id="info-form" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="info">
        <div class="row-2">
          <div class="field"><label for="first_name">First name</label><input id="first_name" name="first_name" type="text" value="<?= $v('first_name', $user['first_name']) ?>" required><?= err($errors, 'first_name') ?></div>
          <div class="field"><label for="last_name">Last name</label><input id="last_name" name="last_name" type="text" value="<?= $v('last_name', $user['last_name']) ?>" required><?= err($errors, 'last_name') ?></div>
        </div>
        <div class="field"><label for="email">Email</label><input id="email" type="email" value="<?= e($user['email']) ?>" disabled><small class="hint">Email cannot be changed.</small></div>
        <div class="row-2">
          <div class="field"><label for="phone">Phone</label><input id="phone" name="phone" type="tel" value="<?= $v('phone', $user['phone']) ?>"><?= err($errors, 'phone') ?></div>
          <div class="field"><label for="dob">Date of birth</label><input id="dob" name="dob" type="date" value="<?= $v('dob', $user['dob'] ?? '') ?>"><?= err($errors, 'dob') ?></div>
        </div>
        <button class="btn btn-primary" type="submit">Save changes</button>
      </form>
    </div>
    <div class="panel">
      <h2>Change password</h2>
      <form method="post" id="password-form" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <div class="field"><label for="old_password">Current password</label><input id="old_password" name="old_password" type="password" autocomplete="current-password" required><?= err($errors, 'old_password') ?></div>
        <div class="field"><label for="new_password">New password</label><input id="new_password" name="new_password" type="password" autocomplete="new-password" required><?= err($errors, 'new_password') ?></div>
        <div class="field"><label for="new_password2">Repeat new password</label><input id="new_password2" name="new_password2" type="password" autocomplete="new-password" required><?= err($errors, 'new_password2') ?></div>
        <button class="btn btn-primary" type="submit">Change password</button>
      </form>
      <h2 style="margin-top:28px">Delete account</h2>
      <p>This removes your bookings, favorites and reviews and cannot be undone.</p>
      <form method="post" id="delete-form" data-confirm="Delete your account for good? This cannot be undone." novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="delete">
        <div class="field"><label for="confirm_password">Your password</label><input id="confirm_password" name="confirm_password" type="password" autocomplete="current-password" required><?= err($errors, 'confirm_password') ?></div>
        <button class="btn btn-danger" type="submit">Delete my account</button>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
