<?php
require __DIR__ . '/includes/bootstrap.php';
$user = current_user();
$uid = $user['id'] ?? 0;

// the home page is a set of rows; each row is a group of categories (or all deals) in a given order
$rows = [
    ['Top deals of the day', [], 'bought DESC, d.id', 'deals.php?sort=popular'],
    ['Kids and family', ['kids', 'fun', 'pools'], 'bought DESC, d.id', 'deals.php?category=kids'],
    ['Saunas, baths and SPA', ['spa', 'pools', 'beauty'], 'bought DESC, d.id', 'deals.php?category=spa'],
    ['Health and sport', ['medical', 'sport'], 'bought DESC, d.id', 'deals.php?category=medical'],
    ['Biggest discounts', [], '(d.old_price - d.price)::float / d.old_price DESC, d.id', 'deals.php?sort=discount'],
    ['New on Choco', [], 'd.created_at DESC, d.id DESC', 'deals.php?sort=newest'],
];

$sections = [];
foreach ($rows as [$name, $cats, $order, $link]) {
    $params = ['uid' => $uid];
    $where = 'd.valid_until >= current_date';
    if ($cats) {
        $marks = [];
        foreach ($cats as $i => $c) {
            $marks[] = ":c$i";
            $params["c$i"] = $c;
        }
        $where .= ' AND d.category_id IN (' . implode(', ', $marks) . ')';
    }
    $st = $pdo->prepare(DEAL_SELECT . " WHERE $where GROUP BY d.id, m.name, c.id, c.name, dis.name ORDER BY $order LIMIT 9");
    $st->execute($params);
    if ($deals = $st->fetchAll()) {
        $sections[] = [$name, $link, $deals];
    }
}

$title = 'Coupons and discounts in Almaty';
$page = 'home';
include __DIR__ . '/includes/header.php';
?>
<div class="container page-body">
  <h1 class="sr-only">Coupons and discounts in Almaty</h1>
  <div class="banners">
    <a class="banner" href="<?= BASE ?>/deals.php?category=pools" style="background-image: url('<?= BASE ?>/images/deals/photo-01.jpg')"><strong>Pools and water parks up to -50%</strong><span>See the deals</span></a>
    <a class="banner" href="<?= BASE ?>/deals.php?category=travel" style="background-image: url('<?= BASE ?>/images/deals/photo-04.jpg')"><strong>Weekend in the mountains with a discount</strong><span>See the deals</span></a>
  </div>
  <?php foreach ($sections as [$name, $link, $deals]): ?>
    <section class="deal-row">
      <div class="row-head"><h2><?= e($name) ?></h2><a href="<?= BASE ?>/<?= e($link) ?>">Show all</a></div>
      <button class="row-arrow prev" type="button" aria-label="Previous deals" hidden>←</button>
      <div class="row-track"><?= implode('', array_map('deal_card', $deals)) ?></div>
      <button class="row-arrow next" type="button" aria-label="More deals">→</button>
    </section>
  <?php endforeach; ?>
  <?php if (!$sections): ?>
    <div class="empty"><h2>No active deals right now</h2><p>Check back soon.</p></div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
