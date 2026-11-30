<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$st = $pdo->prepare('SELECT d.id, d.title, d.price, d.image, d.valid_until, m.name AS merchant, c.qty
    FROM cart_items c JOIN deals d ON d.id = c.deal_id JOIN merchants m ON m.id = d.merchant_id
    WHERE c.user_id = ? ORDER BY d.title');
$st->execute([$user['id']]);
$items = $st->fetchAll();
$total = 0;
$hasExpired = false;
foreach ($items as $i) {
    $total += $i['price'] * $i['qty'];
    $hasExpired = $hasExpired || $i['valid_until'] < date('Y-m-d');
}

$title = 'Cart';
$page = 'cart';
$scripts = ['cart'];
include __DIR__ . '/includes/header.php';
?>
<section class="page-head"><div class="container"><h1>My cart</h1></div></section>
<div class="container page-body">
<?php if (!$items): ?>
  <div class="empty"><h2>Your cart is empty</h2><p>Find a deal you like and add it here.</p><a class="btn btn-primary" href="<?= BASE ?>/deals.php">Browse deals</a></div>
<?php else: ?>
  <div class="cart-grid">
    <div id="cart-list">
      <?php foreach ($items as $i): ?>
        <div class="cart-item" data-deal="<?= (int) $i['id'] ?>" data-price="<?= (int) $i['price'] ?>">
          <img src="<?= BASE ?>/<?= e($i['image']) ?>" alt="">
          <div>
            <h3><a href="<?= BASE ?>/deal.php?id=<?= (int) $i['id'] ?>"><?= e($i['title']) ?></a></h3>
            <p class="merchant"><?= e($i['merchant']) ?></p>
            <?php if ($i['valid_until'] < date('Y-m-d')): ?><p class="error show">This deal has expired, remove it to continue.</p><?php endif; ?>
            <div class="price"><?= money($i['price']) ?></div>
          </div>
          <div class="cart-item-actions">
            <label class="sr-only" for="qty-<?= (int) $i['id'] ?>">Quantity</label>
            <select id="qty-<?= (int) $i['id'] ?>" class="qty-select"><?php for ($n = 1; $n <= 10; $n++) echo '<option' . ($n == $i['qty'] ? ' selected' : '') . ">$n</option>"; ?></select>
            <button class="btn btn-outline btn-sm remove-btn" type="button">Remove</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <aside class="summary card-flat">
      <h2>Summary</h2>
      <div class="sum-row"><span>Total</span><strong id="cart-total"><?= money($total) ?></strong></div>
      <?php if ($hasExpired): ?><p class="error show">Remove expired deals first.</p>
      <?php else: ?><a class="btn btn-primary btn-block" id="checkout-btn" href="<?= BASE ?>/checkout.php">Continue to booking</a><?php endif; ?>
    </aside>
  </div>
  <div class="empty" id="cart-empty" hidden><h2>Your cart is empty</h2><a class="btn btn-primary" href="<?= BASE ?>/deals.php">Browse deals</a></div>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
