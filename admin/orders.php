<?php
require __DIR__ . '/../includes/admin.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    delete_order((int) ($_POST['id'] ?? 0));
    flash('success', 'Booking deleted.');
    redirect('admin/orders.php');
}

$status = $_GET['status'] ?? '';
$q = trim($_GET['q'] ?? '');
$from = $_GET['from'] ?? '';
$res = admin_orders($status, $q, $from, $_GET['page'] ?? 1);
$orders = $res['rows'];
$pages = $res['pages'];
$p = $res['page'];

admin_start('Bookings', 'orders');
?>
<form class="tools" method="get">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Name, email or booking #" aria-label="Search bookings">
  <select name="status" aria-label="Status"><option value="">All statuses</option><?php foreach (['Pending', 'Confirmed', 'Completed', 'Cancelled'] as $s): ?><option<?= $status === $s ? ' selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
  <label class="sr-only" for="from">Booked since</label><input id="from" type="date" name="from" value="<?= e($from) ?>">
  <button class="btn btn-outline" type="submit">Filter</button>
</form>
<div class="table-wrap"><table class="table"><thead><tr><th>#</th><th>Customer</th><th>Items</th><th>Visit</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($orders as $o): ?>
  <tr><td><a href="<?= BASE ?>/order.php?id=<?= (int) $o['id'] ?>"><?= (int) $o['id'] ?></a></td>
    <td><?= e($o['first_name'] . ' ' . $o['last_name']) ?><br><small><?= e($o['email']) ?></small></td><td><?= e($o['items']) ?></td>
    <td><?= e($o['usage_date']) ?></td><td><?= money($o['total']) ?></td>
    <td><select class="status-select" data-order="<?= (int) $o['id'] ?>" aria-label="Status of booking <?= (int) $o['id'] ?>"><?php foreach (['Pending', 'Confirmed', 'Completed', 'Cancelled'] as $s): ?><option<?= $o['status'] === $s ? ' selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></td>
    <td><form method="post" class="inline-form" data-confirm="Delete booking #<?= (int) $o['id'] ?> for good?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $o['id'] ?>"><button class="btn btn-danger btn-sm" type="submit">Delete</button></form></td></tr>
<?php endforeach; if (!$orders) echo '<tr><td colspan="7">No bookings found.</td></tr>'; ?>
</tbody></table></div>
<?= pager($p, $pages, ['q' => $q, 'status' => $status, 'from' => $from]) ?>
<?php admin_end(); ?>
