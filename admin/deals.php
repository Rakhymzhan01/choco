<?php
require __DIR__ . '/../includes/admin.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $pdo->prepare('DELETE FROM deals WHERE id = ?')->execute([$id]);   // old bookings keep their copy of title and price
    flash('success', 'Deal deleted.');
    redirect('admin/deals.php');
}

$q = trim($_GET['q'] ?? '');
$cat = $_GET['category'] ?? '';
$where = ['TRUE'];
$params = [];
if ($q !== '') {
    $where[] = '(d.title ILIKE :q OR m.name ILIKE :q)';
    $params['q'] = '%' . addcslashes($q, '%_\\') . '%';
}
if ($cat !== '') {
    $where[] = 'd.category_id = :cat';
    $params['cat'] = $cat;
}
$from = 'FROM deals d JOIN merchants m ON m.id = d.merchant_id JOIN categories c ON c.id = d.category_id WHERE ' . implode(' AND ', $where);
$perPage = 8;
$st = $pdo->prepare("SELECT COUNT(*) $from");
$st->execute($params);
$pages = max(1, (int) ceil($st->fetchColumn() / $perPage));
$p = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);

$st = $pdo->prepare("SELECT d.id, d.title, d.price, d.old_price, d.image, d.valid_until, m.name AS merchant, c.name AS category,
        (SELECT COALESCE(SUM(oi.qty), 0) FROM order_items oi WHERE oi.deal_id = d.id) AS sold
    $from ORDER BY d.id DESC LIMIT $perPage OFFSET " . (($p - 1) * $perPage));
$st->execute($params);
$deals = $st->fetchAll();
$cats = $pdo->query('SELECT id, name FROM categories ORDER BY sort_order')->fetchAll();

admin_start('Deals', 'deals');
?>
<form class="tools" method="get">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search deals…" aria-label="Search deals">
  <select name="category" aria-label="Category"><option value="">All categories</option><?php foreach ($cats as $c): ?><option value="<?= e($c['id']) ?>"<?= $cat === $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
  <button class="btn btn-outline" type="submit">Filter</button>
  <a class="btn btn-primary" href="<?= BASE ?>/admin/deal_form.php">+ Add deal</a>
</form>
<div class="table-wrap"><table class="table"><thead><tr><th>Image</th><th>Title</th><th>Category</th><th>Price</th><th>Valid until</th><th>Sold</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($deals as $d): ?>
  <tr><td><img class="thumb" src="<?= BASE ?>/<?= e($d['image']) ?>" alt=""></td>
    <td><?= e($d['title']) ?><br><small><?= e($d['merchant']) ?></small></td><td><?= e($d['category']) ?></td>
    <td><?= money($d['price']) ?> <s><small><?= money($d['old_price']) ?></small></s></td>
    <td><?= e($d['valid_until']) ?><?= $d['valid_until'] < date('Y-m-d') ? ' <small class="error show">expired</small>' : '' ?></td><td><?= (int) $d['sold'] ?></td>
    <td><a class="btn btn-outline btn-sm" href="<?= BASE ?>/admin/deal_form.php?id=<?= (int) $d['id'] ?>">Edit</a>
      <form method="post" class="inline-form" data-confirm="Delete this deal? Bookings that already contain it are kept."><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><button class="btn btn-danger btn-sm" type="submit">Delete</button></form></td></tr>
<?php endforeach; if (!$deals) echo '<tr><td colspan="7">No deals found.</td></tr>'; ?>
</tbody></table></div>
<?= pager($p, $pages, ['q' => $q, 'category' => $cat]) ?>
<?php admin_end(); ?>
