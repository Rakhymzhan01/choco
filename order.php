<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

// the owner or an admin; anyone else gets the same "not found" so order numbers cannot be probed
$st = $pdo->prepare('SELECT o.*, u.first_name, u.last_name, u.email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ? AND (o.user_id = ? OR ?)');
$st->execute([$id ?: 0, $user['id'], $user['role'] === 'admin' ? 'true' : 'false']);
$order = $st->fetch();
if (!$order) {
    http_response_code(404);
    $title = 'Booking not found';
    include __DIR__ . '/includes/header.php';
    echo '<div class="container page-body"><div class="empty"><h2>Booking not found</h2><a class="btn btn-primary" href="' . BASE . '/orders.php">My bookings</a></div></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$st = $pdo->prepare('SELECT oi.id, oi.title, oi.price, oi.qty, oi.deal_id FROM order_items oi WHERE oi.order_id = ? ORDER BY oi.id');
$st->execute([$id]);
$items = $st->fetchAll();
$st = $pdo->prepare('SELECT cc.order_item_id, cc.code, cc.redeemed FROM coupon_codes cc JOIN order_items oi ON oi.id = cc.order_item_id WHERE oi.order_id = ? ORDER BY cc.id');
$st->execute([$id]);
$codes = [];
foreach ($st as $c) $codes[$c['order_item_id']][] = $c;

$title = 'Booking #' . $id;
$page = 'orders';
include __DIR__ . '/includes/header.php';
?>
<div class="container page-body">
  <div class="success-card">
    <?php if (isset($_GET['new'])): ?><div class="success-icon">✓</div><h1>Booking confirmed!</h1><p class="lead">Thank you, <?= e($order['first_name']) ?>. Show the coupon codes below at the venue.</p>
    <?php else: ?><h1>Booking #<?= (int) $order['id'] ?></h1><?php endif; ?>
    <dl class="details-list">
      <div><dt>Booking number</dt><dd>#<?= (int) $order['id'] ?></dd></div>
      <div><dt>Status</dt><dd><span class="status status-<?= e(strtolower($order['status'])) ?>"><?= e($order['status']) ?></span></dd></div>
      <div><dt>Visit</dt><dd><?= e(date('d M Y', strtotime($order['usage_date']))) ?> at <?= e(substr($order['usage_time'], 0, 5)) ?></dd></div>
      <div><dt>People</dt><dd><?= (int) $order['people'] ?></dd></div>
      <div><dt>Phone</dt><dd><?= e($order['phone']) ?></dd></div>
      <div><dt>Payment</dt><dd><?= e($order['payment']) ?></dd></div>
      <?php if ($order['comment'] !== ''): ?><div><dt>Comment</dt><dd><?= e($order['comment']) ?></dd></div><?php endif; ?>
      <div><dt>Total</dt><dd><strong><?= money($order['total']) ?></strong></dd></div>
    </dl>
    <h2 class="small-h">Coupons</h2>
    <?php foreach ($items as $i): ?>
      <p><strong><?= e($i['title']) ?></strong> × <?= (int) $i['qty'] ?> · <?= money($i['price']) ?> each</p>
      <ul class="coupon-list"><?php foreach ($codes[$i['id']] ?? [] as $c): ?><li><code><?= e($c['code']) ?></code><?= $c['redeemed'] ? ' <small>used</small>' : '' ?></li><?php endforeach; ?></ul>
    <?php endforeach; ?>
    <div class="success-actions"><a class="btn btn-primary" href="<?= BASE ?>/orders.php">My bookings</a><a class="btn btn-outline" href="<?= BASE ?>/deals.php">More deals</a></div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
