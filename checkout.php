<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$st = $pdo->prepare('SELECT d.id, d.title, d.price, d.valid_until, c.qty FROM cart_items c JOIN deals d ON d.id = c.deal_id WHERE c.user_id = ? ORDER BY d.id');
$st->execute([$user['id']]);
$items = $st->fetchAll();
if (!$items) {
    flash('info', 'Your cart is empty.');
    redirect('cart.php');
}

$errors = [];
$payments = ['Card', 'Kaspi', 'Cash at venue'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $date = clean('usage_date');
    $time = clean('usage_time');
    $people = filter_var($_POST['people'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
    $phone = clean('phone');
    $comment = clean('comment');
    $payment = clean('payment');

    if (!valid_date($date) || $date < date('Y-m-d')) $errors['usage_date'] = 'Choose a visit date that is today or later.';
    elseif ($date > date('Y-m-d', strtotime('+90 days'))) $errors['usage_date'] = 'You can book up to 90 days ahead.';
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) $errors['usage_time'] = 'Choose a visit time.';
    if (!$people) $errors['people'] = 'Number of people must be from 1 to 10.';
    if (!valid_phone($phone)) $errors['phone'] = 'Enter a phone number with 10–18 digits.';
    if (mb_strlen($comment) > 300) $errors['comment'] = 'Comment is too long (300 characters max).';
    if (!in_array($payment, $payments, true)) $errors['payment'] = 'Choose a payment method.';
    foreach ($items as $i) {
        if ($i['valid_until'] < date('Y-m-d')) $errors['cart'] = 'Some deals in your cart have expired.';
        elseif ($date !== '' && $date > $i['valid_until'] && !isset($errors['usage_date'])) $errors['usage_date'] = '"' . $i['title'] . '" is valid only until ' . $i['valid_until'] . '.';
    }

    if (!$errors) {
        // all or nothing: the order, its items, the coupon codes and the emptied cart are saved in one transaction
        $pdo->beginTransaction();
        try {
            $total = 0;
            foreach ($items as $i) $total += $i['price'] * $i['qty'];   // price comes from the database, not from the browser
            $st = $pdo->prepare('INSERT INTO orders (user_id, usage_date, usage_time, people, phone, comment, payment, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?) RETURNING id');
            $st->execute([$user['id'], $date, $time, $people, $phone, $comment, $payment, $total]);
            $orderId = (int) $st->fetchColumn();
            $addItem = $pdo->prepare('INSERT INTO order_items (order_id, deal_id, title, price, qty) VALUES (?, ?, ?, ?, ?) RETURNING id');
            $addCode = $pdo->prepare('INSERT INTO coupon_codes (order_item_id, code) VALUES (?, ?)');
            foreach ($items as $i) {
                $addItem->execute([$orderId, $i['id'], $i['title'], $i['price'], $i['qty']]);
                $itemId = (int) $addItem->fetchColumn();
                for ($n = 0; $n < $i['qty']; $n++) {
                    $addCode->execute([$itemId, 'CHK-' . strtoupper(bin2hex(random_bytes(4)))]);
                }
            }
            $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([$user['id']]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        redirect('order.php?id=' . $orderId . '&new=1');
    }
}

$total = 0;
foreach ($items as $i) $total += $i['price'] * $i['qty'];

$title = 'Booking';
$page = 'cart';
include __DIR__ . '/includes/header.php';
?>
<section class="page-head"><div class="container"><h1>Booking details</h1></div></section>
<div class="container page-body">
  <?php if (isset($errors['cart'])): ?><div class="alert alert-error"><?= e($errors['cart']) ?> <a href="<?= BASE ?>/cart.php">Go to cart</a></div><?php endif; ?>
  <div class="checkout-grid">
    <form method="post" id="checkout-form" class="card-flat" novalidate>
      <?= csrf_field() ?>
      <div class="row-2">
        <div class="field"><label for="usage_date">Visit date <span class="req">*</span></label><input id="usage_date" name="usage_date" type="date" min="<?= date('Y-m-d') ?>" value="<?= old('usage_date') ?>" required><?= err($errors, 'usage_date') ?></div>
        <div class="field"><label for="usage_time">Visit time <span class="req">*</span></label><select id="usage_time" name="usage_time" required><option value="">Choose…</option>
          <?php foreach (['10:00', '12:00', '14:00', '16:00', '18:00', '20:00'] as $t): ?><option<?= ($_POST['usage_time'] ?? '') === $t ? ' selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select><?= err($errors, 'usage_time') ?></div>
      </div>
      <div class="row-2">
        <div class="field"><label for="people">Number of people <span class="req">*</span></label><input id="people" name="people" type="number" min="1" max="10" value="<?= old('people', '2') ?>" required><?= err($errors, 'people') ?></div>
        <div class="field"><label for="phone">Phone <span class="req">*</span></label><input id="phone" name="phone" type="tel" value="<?= old('phone', $user['phone']) ?>" placeholder="+7 701 123 45 67" required><?= err($errors, 'phone') ?></div>
      </div>
      <div class="field"><label for="payment">Payment method <span class="req">*</span></label><select id="payment" name="payment" required>
        <?php foreach ($payments as $p): ?><option<?= ($_POST['payment'] ?? '') === $p ? ' selected' : '' ?>><?= $p ?></option><?php endforeach; ?></select><?= err($errors, 'payment') ?></div>
      <div class="field"><label for="comment">Comment <span class="opt">(optional)</span></label><textarea id="comment" name="comment" rows="3" maxlength="300"><?= old('comment') ?></textarea><?= err($errors, 'comment') ?></div>
      <button class="btn btn-primary btn-lg" type="submit">Confirm booking</button>
    </form>
    <aside class="summary card-flat">
      <h2>Your order</h2>
      <ul class="order-list"><?php foreach ($items as $i): ?><li><span><?= e($i['title']) ?> × <?= (int) $i['qty'] ?></span><strong><?= money($i['price'] * $i['qty']) ?></strong></li><?php endforeach; ?></ul>
      <div class="sum-row"><span>Total</span><strong><?= money($total) ?></strong></div>
    </aside>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
