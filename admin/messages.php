<?php
require __DIR__ . '/../includes/admin.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $pdo->prepare('DELETE FROM messages WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
    flash('success', 'Message deleted.');
    redirect('admin/messages.php');
}
$messages = $pdo->query('SELECT m.*, u.email AS account FROM messages m LEFT JOIN users u ON u.id = m.user_id ORDER BY m.created_at DESC')->fetchAll();

admin_start('Messages', 'messages');
foreach ($messages as $m): ?>
  <div class="panel">
    <h3><?= e($m['subject']) ?></h3>
    <p><small><?= e($m['name']) ?> · <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a> · <?= e(date('d M Y H:i', strtotime($m['created_at']))) ?><?= $m['account'] ? ' · registered user' : ' · guest' ?></small></p>
    <p><?= nl2br(e($m['message'])) ?></p>
    <form method="post" data-confirm="Delete this message?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><button class="btn btn-outline btn-sm" type="submit">Delete</button></form>
  </div>
<?php endforeach; if (!$messages) echo '<p>No messages.</p>'; admin_end(); ?>
