<?php
require __DIR__ . '/includes/bootstrap.php';
$user = current_user();
$errors = [];
$ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = clean('name');
    $email = strtolower(clean('email'));
    $subject = clean('subject');
    $message = clean('message');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) $errors['name'] = 'Enter your name (2–80 characters).';
    if (!valid_email($email)) $errors['email'] = 'Enter a valid email address.';
    if (mb_strlen($subject) < 3 || mb_strlen($subject) > 120) $errors['subject'] = 'Subject must be 3–120 characters.';
    if (mb_strlen($message) < 10 || mb_strlen($message) > 2000) $errors['message'] = 'Message must be 10–2000 characters.';

    if (!$errors) {
        $pdo->prepare('INSERT INTO messages (user_id, name, email, subject, message) VALUES (?, ?, ?, ?, ?)')
            ->execute([$user['id'] ?? null, $name, $email, $subject, $message]);
        if ($ajax) json_out(['ok' => true, 'message' => 'Thank you! Your message was sent.']);
        flash('success', 'Thank you! Your message was sent.');
        redirect('contact.php');
    }
    if ($ajax) json_out(['ok' => false, 'errors' => $errors], 422);
}

$title = 'Contact';
$page = 'contact';
$scripts = ['contact'];
include __DIR__ . '/includes/header.php';
?>
<section class="page-head"><div class="container"><h1>Contact us</h1><p>Questions about a coupon or a partnership? Write to us.</p></div></section>
<div class="container page-body contact-grid">
  <form method="post" id="contact-form" novalidate>
    <?= csrf_field() ?>
    <div class="alert alert-success" id="contact-ok" hidden></div>
    <div class="field"><label for="name">Name <span class="req">*</span></label><input id="name" name="name" type="text" value="<?= old('name', $user ? $user['first_name'] . ' ' . $user['last_name'] : '') ?>" required><?= err($errors, 'name') ?></div>
    <div class="field"><label for="email">Email <span class="req">*</span></label><input id="email" name="email" type="email" value="<?= old('email', $user['email'] ?? '') ?>" required><?= err($errors, 'email') ?></div>
    <div class="field"><label for="subject">Subject <span class="req">*</span></label><input id="subject" name="subject" type="text" value="<?= old('subject') ?>" required><?= err($errors, 'subject') ?></div>
    <div class="field"><label for="message">Message <span class="req">*</span></label><textarea id="message" name="message" rows="5" maxlength="2000" required><?= old('message') ?></textarea><small class="hint" id="message-count"></small><?= err($errors, 'message') ?></div>
    <button class="btn btn-primary" type="submit">Send message</button>
  </form>
  <aside class="panel"><h2>Choco office</h2><p>Almaty, Tole Bi St 59<br>Mon–Fri, 09:00–18:00</p><p>+7 727 200 00 00<br>hello@choco.kz</p></aside>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
