<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/search.php';

$user = current_user();
$res = search_deals($pdo, $_GET, $user['id'] ?? 0);   // works without JavaScript too
$categories = $pdo->query('SELECT id, name, icon FROM categories ORDER BY sort_order')->fetchAll();
$districts = $pdo->query('SELECT name FROM districts ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
$g = fn($k) => (string) ($_GET[$k] ?? '');

$title = 'All deals';
$page = 'deals';
$scripts = ['deals'];
include __DIR__ . '/includes/header.php';
?>
<section class="page-head"><div class="container"><h1>All deals</h1><p>Search and filter the best offers in Almaty</p></div></section>
<div class="container page-body">
  <form class="filters" id="filters" method="get" role="search">
    <div class="search-line">
      <input type="search" id="f-q" name="q" value="<?= e($g('q')) ?>" placeholder="Search by name, place or keyword…" aria-label="Search deals">
      <button class="btn btn-primary" type="submit">Search</button>
      <a class="btn btn-outline" href="<?= BASE ?>/deals.php" id="reset-filters">Reset</a>
    </div>
    <div class="filter-grid">
      <div><label for="f-category">Category</label><select id="f-category" name="category"><option value="">All categories</option>
        <?php foreach ($categories as $c): ?><option value="<?= e($c['id']) ?>"<?= $g('category') === $c['id'] ? ' selected' : '' ?>><?= $c['icon'] . ' ' . e($c['name']) ?></option><?php endforeach; ?></select></div>
      <div><label for="f-district">District</label><select id="f-district" name="district"><option value="">All districts</option>
        <?php foreach ($districts as $d): ?><option<?= $g('district') === $d ? ' selected' : '' ?>><?= e($d) ?></option><?php endforeach; ?></select></div>
      <div><label for="f-price">Max price</label><select id="f-price" name="max_price"><option value="">Any price</option>
        <?php foreach ([5000, 10000, 15000, 25000, 100000] as $p): ?><option value="<?= $p ?>"<?= $g('max_price') == $p ? ' selected' : '' ?>>up to <?= money($p) ?></option><?php endforeach; ?></select></div>
      <div><label for="f-rating">Min rating</label><select id="f-rating" name="min_rating"><option value="">Any rating</option>
        <?php foreach (['4', '4.5'] as $r): ?><option value="<?= $r ?>"<?= $g('min_rating') === $r ? ' selected' : '' ?>><?= $r ?>+ ★</option><?php endforeach; ?></select></div>
      <div><label for="f-sort">Sort by</label><select id="f-sort" name="sort">
        <?php foreach (['popular' => 'Most popular', 'discount' => 'Biggest discount', 'price-asc' => 'Price: low to high', 'price-desc' => 'Price: high to low', 'rating' => 'Top rated', 'newest' => 'Newest'] as $k => $t): ?>
          <option value="<?= $k ?>"<?= $g('sort') === $k ? ' selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
    </div>
  </form>
  <div class="result-bar"><strong id="result-count"><?= $res['total'] ?> deal<?= $res['total'] == 1 ? '' : 's' ?> found</strong> <span class="loader" id="loader" hidden>Loading…</span></div>
  <div class="grid" id="deals-grid" aria-live="polite"><?= implode('', array_map('deal_card', $res['deals'])) ?></div>
  <div class="empty" id="empty-state"<?= $res['total'] ? ' hidden' : '' ?>><h2>No deals found</h2><p>Try changing your search or filters.</p></div>
  <div id="pagination"><?= pagination_html($res['page'], $res['pages'], array_filter($_GET, fn($v) => is_string($v) && $v !== '')) ?></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
