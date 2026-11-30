<?php
require __DIR__ . '/../includes/admin.php';
$errors = [];
$edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'delete') {
        try {
            $pdo->prepare('DELETE FROM merchants WHERE id = ?')->execute([$id]);
            flash('success', 'Merchant deleted.');
        } catch (PDOException $e) {
            if ($e->getCode() !== '23503') throw $e;      // foreign key: the merchant still has deals
            flash('error', 'This merchant still has deals. Delete or move them first.');
        }
        redirect('admin/merchants.php');
    }
    $name = clean('name');
    $address = clean('address');
    $phone = clean('phone');
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors['name'] = 'Name must be 2–100 characters.';
    if (mb_strlen($address) > 200) $errors['address'] = 'Address is too long.';
    if ($phone !== '' && !valid_phone($phone)) $errors['phone'] = 'Phone must be 10–18 digits.';
    if (!$errors) {
        try {
            if ($id) {
                $pdo->prepare('UPDATE merchants SET name = ?, address = ?, phone = ? WHERE id = ?')->execute([$name, $address, $phone, $id]);
            } else {
                $pdo->prepare('INSERT INTO merchants (name, address, phone) VALUES (?, ?, ?)')->execute([$name, $address, $phone]);
            }
            flash('success', 'Merchant saved.');
            redirect('admin/merchants.php');
        } catch (PDOException $e) {
            if ($e->getCode() !== '23505') throw $e;
            $errors['name'] = 'A merchant with this name already exists.';
        }
    }
    $edit = ['id' => $id, 'name' => $name, 'address' => $address, 'phone' => $phone];
} elseif (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM merchants WHERE id = ?');
    $st->execute([(int) $_GET['edit']]);
    $edit = $st->fetch() ?: null;
}

$merchants = $pdo->query('SELECT m.*, COUNT(d.id) AS deals FROM merchants m LEFT JOIN deals d ON d.merchant_id = m.id GROUP BY m.id ORDER BY m.name')->fetchAll();
admin_start('Merchants', 'merchants');
?>
<div class="two-col">
  <div class="table-wrap"><table class="table"><thead><tr><th>Name</th><th>Address</th><th>Deals</th><th></th></tr></thead><tbody>
    <?php foreach ($merchants as $m): ?>
      <tr><td><?= e($m['name']) ?></td><td><?= e($m['address']) ?><br><small><?= e($m['phone']) ?></small></td><td><?= (int) $m['deals'] ?></td>
        <td><a class="btn btn-outline btn-sm" href="?edit=<?= (int) $m['id'] ?>">Edit</a>
          <form method="post" class="inline-form" data-confirm="Delete <?= e($m['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><button class="btn btn-danger btn-sm" type="submit">Delete</button></form></td></tr>
    <?php endforeach; ?>
  </tbody></table></div>
  <form method="post" class="panel" novalidate>
    <h2><?= $edit && $edit['id'] ? 'Edit merchant' : 'Add merchant' ?></h2>
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
    <div class="field"><label for="name">Name</label><input id="name" name="name" type="text" value="<?= e($edit['name'] ?? '') ?>" required><?= err($errors, 'name') ?></div>
    <div class="field"><label for="address">Address</label><input id="address" name="address" type="text" value="<?= e($edit['address'] ?? '') ?>"><?= err($errors, 'address') ?></div>
    <div class="field"><label for="phone">Phone</label><input id="phone" name="phone" type="tel" value="<?= e($edit['phone'] ?? '') ?>"><?= err($errors, 'phone') ?></div>
    <button class="btn btn-primary" type="submit">Save</button> <?php if ($edit): ?><a class="btn btn-outline" href="<?= BASE ?>/admin/merchants.php">Cancel</a><?php endif; ?>
  </form>
</div>
<?php admin_end(); ?>
