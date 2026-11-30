<?php
require __DIR__ . '/includes/bootstrap.php';
$user = current_user();
$uid = $user['id'] ?? 0;

$catTiles = $pdo->query('SELECT c.id, c.name, c.icon, COUNT(d.id) AS deals
    FROM categories c LEFT JOIN deals d ON d.category_id = c.id AND d.valid_until >= current_date
    GROUP BY c.id ORDER BY c.sort_order')->fetchAll();

$st = $pdo->prepare(DEAL_SELECT . ' WHERE d.valid_until >= current_date GROUP BY d.id, m.name, c.id, c.name, dis.name ORDER BY bought DESC, d.id LIMIT 6');
$st->execute(['uid' => $uid]);
$hot = $st->fetchAll();

// numbers for the strip at the bottom
$stats = $pdo->query("SELECT (SELECT COUNT(*) FROM deals WHERE valid_until >= current_date) AS deals,
    (SELECT COUNT(*) FROM merchants) AS merchants,
    (SELECT COUNT(*) FROM users) AS users,
    (SELECT COALESCE(SUM(oi.qty), 0) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.status <> 'Cancelled') AS coupons")->fetch();

$title = 'Home';
$page = 'home';
include __DIR__ . '/includes/header.php';
?>
<section class="hero"><div class="container hero-inner">
  <div class="hero-text">
    <span class="eyebrow">Almaty's coupon marketplace</span>
    <h1>Save up to 70% at the best places in your city</h1>
    <p>Pools, spas, restaurants, clinics, beauty and more. Buy a coupon, show it at the venue and enjoy the discount.</p>
    <form class="hero-search" action="<?= BASE ?>/deals.php" method="get" role="search">
      <input type="search" name="q" placeholder="Search pools, spa, pizza…" aria-label="Search deals">
      <button class="btn btn-primary" type="submit">Search</button>
    </form>
    <div class="hero-actions">
      <?php if ($user): ?><a class="btn btn-lg btn-dark" href="<?= BASE ?>/deals.php">Browse deals</a>
      <?php else: ?><a class="btn btn-lg btn-dark" href="<?= BASE ?>/register.php">Get started</a><?php endif; ?>
      <a class="btn btn-lg btn-outline-light" href="<?= BASE ?>/about.php">How it works</a>
    </div>
  </div>
  <div class="hero-art" aria-hidden="true"><span class="hero-badge">Up to -70%</span><span></span><span></span><span></span><span></span><span></span><span></span></div>
</div></section>

<section class="section"><div class="container">
  <h2 class="section-title">Browse by category</h2>
  <div class="cat-grid">
    <?php foreach ($catTiles as $c): ?>
      <a class="cat-tile" href="<?= BASE ?>/deals.php?category=<?= e($c['id']) ?>"><span class="cat-icon"><?= $c['icon'] ?></span><strong><?= e($c['name']) ?></strong><small><?= (int) $c['deals'] ?> deals</small></a>
    <?php endforeach; ?>
  </div>
</div></section>

<section class="section alt"><div class="container">
  <div class="section-head"><h2 class="section-title">Hot deals</h2><a class="btn btn-outline btn-sm" href="<?= BASE ?>/deals.php">See all deals →</a></div>
  <div class="grid"><?= implode('', array_map('deal_card', $hot)) ?></div>
</div></section>

<section class="stats"><div class="container stats-grid">
  <div><strong><?= (int) $stats['deals'] ?></strong><span>Active deals</span></div>
  <div><strong><?= (int) $stats['merchants'] ?></strong><span>Partner venues</span></div>
  <div><strong><?= (int) $stats['users'] ?></strong><span>Members</span></div>
  <div><strong><?= (int) $stats['coupons'] ?></strong><span>Coupons sold</span></div>
</div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>
