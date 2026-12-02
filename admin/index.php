<?php
require __DIR__ . '/../includes/admin.php';

$t = dashboard_totals();
$byStatus = orders_by_status();
$maxN = max(1, ...array_column($byStatus, 'n'));
$recent = recent_orders();

admin_start('Dashboard', 'index');
?>
<div class="stat-cards">
  <div class="stat-card"><strong><?= (int) $t['users'] ?></strong><small>Users</small></div>
  <div class="stat-card"><strong><?= (int) $t['deals'] ?></strong><small>Deals</small></div>
  <div class="stat-card"><strong><?= (int) $t['orders'] ?></strong><small>Bookings</small></div>
  <div class="stat-card"><strong><?= money($t['revenue']) ?></strong><small>Revenue (without cancelled)</small></div>
</div>
<div class="two-col">
  <div class="panel"><h2>Bookings by status</h2>
    <?php foreach ($byStatus as $s): ?>
      <div class="bar-row"><span><?= e($s['status']) ?> (<?= (int) $s['n'] ?>)</span><div class="bar"><i class="status-<?= e(strtolower($s['status'])) ?>" style="width:<?= round($s['n'] / $maxN * 100) ?>%"></i></div><small><?= money($s['sum']) ?></small></div>
    <?php endforeach; ?>
  </div>
  <div class="panel"><h2>Recent bookings</h2>
    <ul class="recent-list"><?php foreach ($recent as $r): ?>
      <li><a href="<?= BASE ?>/order.php?id=<?= (int) $r['id'] ?>">#<?= (int) $r['id'] ?></a> <?= e($r['first_name'] . ' ' . $r['last_name']) ?> · <?= money($r['total']) ?> <span class="status status-<?= e(strtolower($r['status'])) ?>"><?= e($r['status']) ?></span></li>
    <?php endforeach; ?></ul>
    <a href="<?= BASE ?>/admin/reports.php">See full reports →</a>
  </div>
</div>
<?php admin_end(); ?>
