<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$st = $pdo->prepare(DEAL_SELECT . ' JOIN favorites fv ON fv.deal_id = d.id AND fv.user_id = :uid GROUP BY d.id, m.name, c.id, c.name, dis.name, fv.created_at ORDER BY fv.created_at DESC');
$st->execute(['uid' => $user['id']]);
$deals = $st->fetchAll();

$title = 'Favorites';
$page = 'favorites';
include __DIR__ . '/includes/header.php';
?>
<section class="page-head"><div class="container"><h1>My favorites</h1></div></section>
<div class="container page-body">
  <?php if ($deals): ?><div class="grid" id="deals-grid"><?= implode('', array_map('deal_card', $deals)) ?></div>
  <?php else: ?><div class="empty"><h2>No favorites yet</h2><p>Tap the heart on a deal to save it here.</p><a class="btn btn-primary" href="<?= BASE ?>/deals.php">Browse deals</a></div><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
