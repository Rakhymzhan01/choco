<?php
require __DIR__ . '/includes/bootstrap.php';
$user = current_user();
$uid = $user['id'] ?? 0;

// the home page is one big grid of active deals, with a few sort tabs on top
$tabs = [
    'popular' => ['Popular', 'bought DESC, d.id'],
    'new' => ['New', 'd.created_at DESC, d.id DESC'],
    'discount' => ['Biggest discount', '(d.old_price - d.price)::float / d.old_price DESC, d.id'],
    'rating' => ['Top rated', 'avg_rating DESC, review_count DESC, d.id'],
];
$tab = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'popular';

$st = $pdo->prepare(DEAL_SELECT . ' WHERE d.valid_until >= current_date GROUP BY d.id, m.name, c.id, c.name, dis.name ORDER BY ' . $tabs[$tab][1] . ' LIMIT 24');
$st->execute(['uid' => $uid]);
$deals = $st->fetchAll();

$maxOff = (int) $pdo->query('SELECT COALESCE(MAX(ROUND((old_price - price) * 100.0 / old_price)), 0) FROM deals WHERE valid_until >= current_date')->fetchColumn();

$title = 'Coupons and discounts in Almaty';
$page = 'home';
include __DIR__ . '/includes/header.php';
?>
<div class="container page-body">
  <section class="promo">
    <div>
      <h1>Coupons and discounts in Almaty</h1>
      <p>Buy a coupon online, show the code at the venue and save up to <?= $maxOff ?>%.</p>
    </div>
    <a class="btn btn-primary btn-lg" href="<?= BASE ?>/deals.php">All deals</a>
  </section>

  <nav class="tabs" aria-label="Sort deals">
    <?php foreach ($tabs as $k => [$label]): ?>
      <a href="<?= BASE ?>/index.php<?= $k === 'popular' ? '' : '?tab=' . $k ?>"<?= $tab === $k ? ' class="active" aria-current="page"' : '' ?>><?= $label ?></a>
    <?php endforeach; ?>
  </nav>

  <?php if ($deals): ?>
    <div class="grid"><?= implode('', array_map('deal_card', $deals)) ?></div>
    <p class="center"><a class="btn btn-outline btn-lg" href="<?= BASE ?>/deals.php">Show all deals</a></p>
  <?php else: ?>
    <div class="empty"><h2>No active deals right now</h2><p>Check back soon.</p></div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
