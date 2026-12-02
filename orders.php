<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $oid = (int) ($_POST['order_id'] ?? 0);
    $done = cancel_order($oid, $user['id']);
    flash($done ? 'success' : 'error', $done ? 'Booking #' . $oid . ' was cancelled.' : 'This booking cannot be cancelled.');
    redirect('orders.php');
}

$status = $_GET['status'] ?? '';
$res = user_orders($user['id'], $status, $_GET['page'] ?? 1);
$orders = $res['rows'];
$pages = $res['pages'];
$p = $res['page'];

$title = 'My bookings';
$page = 'orders';
include __DIR__ . '/includes/header.php';
?>
<section class="page-head"><div class="container"><h1>My bookings</h1></div></section>
<div class="container page-body">
  <form method="get" class="tools"><label class="sr-only" for="status">Filter by status</label>
    <select id="status" name="status" onchange="this.form.submit()"><option value="">All statuses</option>
      <?php foreach (['Pending', 'Confirmed', 'Completed', 'Cancelled'] as $s): ?><option<?= $status === $s ? ' selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
    <noscript><button class="btn btn-outline btn-sm" type="submit">Filter</button></noscript></form>
  <?php if (!$orders): ?>
    <div class="empty"><h2>No bookings yet</h2><a class="btn btn-primary" href="<?= BASE ?>/deals.php">Browse deals</a></div>
  <?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>#</th><th>Deals</th><th>Visit</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
      <?php foreach ($orders as $o): ?>
        <tr><td><a href="<?= BASE ?>/order.php?id=<?= (int) $o['id'] ?>"><?= (int) $o['id'] ?></a></td><td><?= e($o['items']) ?></td>
          <td><?= e(date('d M Y', strtotime($o['usage_date']))) ?> <?= e(substr($o['usage_time'], 0, 5)) ?></td><td><?= money($o['total']) ?></td>
          <td><span class="status status-<?= e(strtolower($o['status'])) ?>"><?= e($o['status']) ?></span></td>
          <td><?php if (in_array($o['status'], ['Pending', 'Confirmed'], true)): ?>
            <form method="post" data-confirm="Cancel booking #<?= (int) $o['id'] ?>?"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>"><button class="btn btn-outline btn-sm" type="submit">Cancel</button></form>
          <?php endif; ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php if ($pages > 1): ?><nav class="pagination" aria-label="Pages"><?php for ($i = 1; $i <= $pages; $i++) echo $i === $p ? "<span class=\"current\">$i</span>" : '<a href="?' . e(http_build_query(['status' => $status, 'page' => $i])) . "\">$i</a>"; ?></nav><?php endif; ?>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
