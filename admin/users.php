<?php
require __DIR__ . '/../includes/admin.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id === (int) $admin['id']) {
        flash('error', 'You cannot change or delete your own account here.');   // so the last admin cannot lock everyone out
    } elseif (($_POST['action'] ?? '') === 'delete') {
        delete_user($id);
        flash('success', 'User deleted.');
    } elseif (($_POST['action'] ?? '') === 'role' && in_array($_POST['role'] ?? '', ['user', 'admin'], true)) {
        set_user_role($id, $_POST['role']);
        flash('success', 'Role changed.');
    }
    redirect('admin/users.php');
}

$q = trim($_GET['q'] ?? '');
$res = admin_users($q, $_GET['page'] ?? 1);
$users = $res['rows'];
$pages = $res['pages'];
$p = $res['page'];

admin_start('Users', 'users');
?>
<form class="tools" method="get"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search users…" aria-label="Search users"><button class="btn btn-outline" type="submit">Search</button></form>
<div class="table-wrap"><table class="table"><thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Bookings</th><th>Spent</th><th>Registered</th><th></th></tr></thead><tbody>
<?php foreach ($users as $u): $self = $u['id'] == $admin['id']; ?>
  <tr><td><?= (int) $u['id'] ?></td><td><?= e($u['first_name'] . ' ' . $u['last_name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['phone']) ?></td>
    <td><?php if ($self): ?><?= e($u['role']) ?> (you)<?php else: ?>
      <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
        <select name="role" onchange="this.form.submit()" aria-label="Role of <?= e($u['email']) ?>"><option<?= $u['role'] === 'user' ? ' selected' : '' ?>>user</option><option<?= $u['role'] === 'admin' ? ' selected' : '' ?>>admin</option></select></form><?php endif; ?></td>
    <td><?= (int) $u['orders'] ?></td><td><?= money($u['spent']) ?></td><td><?= e(date('d M Y', strtotime($u['created_at']))) ?></td>
    <td><?php if (!$self): ?><form method="post" class="inline-form" data-confirm="Delete <?= e($u['email']) ?> and all their bookings?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><button class="btn btn-danger btn-sm" type="submit">Delete</button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$users) echo '<tr><td colspan="9">No users found.</td></tr>'; ?>
</tbody></table></div>
<?= pager($p, $pages, ['q' => $q]) ?>
<?php admin_end(); ?>
