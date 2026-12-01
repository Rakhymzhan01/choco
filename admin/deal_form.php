<?php
require __DIR__ . '/../includes/admin.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
$deal = [];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM deals WHERE id = ?');
    $st->execute([$id]);
    $deal = $st->fetch();
    if (!$deal) {
        flash('error', 'That deal does not exist.');
        redirect('admin/deals.php');
    }
}
$merchants = $pdo->query('SELECT id, name FROM merchants ORDER BY name')->fetchAll();
$cats = $pdo->query('SELECT id, name FROM categories ORDER BY sort_order')->fetchAll();
$districts = $pdo->query('SELECT id, name FROM districts ORDER BY name')->fetchAll();
$images = array_map('basename', glob(__DIR__ . '/../images/deals/*.{svg,jpg}', GLOB_BRACE));
sort($images);

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f = [
        'title' => clean('title'), 'merchant_id' => (int) clean('merchant_id'), 'category_id' => clean('category_id'), 'district_id' => (int) clean('district_id'),
        'old_price' => clean('old_price'), 'price' => clean('price'), 'image' => 'images/deals/' . basename(clean('image')), 'valid_until' => clean('valid_until'),
        'description' => clean('description'), 'features' => clean('features'), 'conditions' => clean('conditions'),
    ];
    if (mb_strlen($f['title']) < 5 || mb_strlen($f['title']) > 150) $errors['title'] = 'Title must be 5–150 characters.';
    if (!in_array($f['merchant_id'], array_column($merchants, 'id'))) $errors['merchant_id'] = 'Choose a merchant.';
    if (!in_array($f['category_id'], array_column($cats, 'id'), true)) $errors['category_id'] = 'Choose a category.';
    if (!in_array($f['district_id'], array_column($districts, 'id'))) $errors['district_id'] = 'Choose a district.';
    if (!ctype_digit($f['old_price']) || $f['old_price'] < 1) $errors['old_price'] = 'Enter the old price as a whole number.';
    if (!ctype_digit($f['price']) || $f['price'] < 1) $errors['price'] = 'Enter the price as a whole number.';
    elseif (!isset($errors['old_price']) && (int) $f['price'] >= (int) $f['old_price']) $errors['price'] = 'The new price must be lower than the old price.';
    if (!in_array(basename($f['image']), $images, true)) $errors['image'] = 'Choose an image.';
    if (!valid_date($f['valid_until'])) $errors['valid_until'] = 'Enter a valid date.';
    if (mb_strlen($f['description']) < 20) $errors['description'] = 'Description needs at least 20 characters.';
    if ($f['features'] === '') $errors['features'] = 'Add at least one feature (one per line).';

    if (!$errors) {
        $vals = array_values($f);
        if ($id) {
            $pdo->prepare('UPDATE deals SET title=?, merchant_id=?, category_id=?, district_id=?, old_price=?, price=?, image=?, valid_until=?, description=?, features=?, conditions=? WHERE id=?')->execute([...$vals, $id]);
            flash('success', 'Deal updated.');
        } else {
            $pdo->prepare('INSERT INTO deals (title, merchant_id, category_id, district_id, old_price, price, image, valid_until, description, features, conditions) VALUES (?,?,?,?,?,?,?,?,?,?,?)')->execute($vals);
            flash('success', 'Deal created.');
        }
        redirect('admin/deals.php');
    }
    $deal = $f;
}
$v = fn($k) => e($deal[$k] ?? '');
admin_start($id ? 'Edit deal' : 'Add deal', 'deals');
?>
<form method="post" class="panel" novalidate>
  <?= csrf_field() ?>
  <div class="field"><label for="title">Title <span class="req">*</span></label><input id="title" name="title" type="text" value="<?= $v('title') ?>" required><?= err($errors, 'title') ?></div>
  <div class="row-3">
    <div class="field"><label for="merchant_id">Merchant</label><select id="merchant_id" name="merchant_id"><option value="">Choose…</option><?php foreach ($merchants as $m): ?><option value="<?= $m['id'] ?>"<?= ($deal['merchant_id'] ?? 0) == $m['id'] ? ' selected' : '' ?>><?= e($m['name']) ?></option><?php endforeach; ?></select><?= err($errors, 'merchant_id') ?></div>
    <div class="field"><label for="category_id">Category</label><select id="category_id" name="category_id"><option value="">Choose…</option><?php foreach ($cats as $c): ?><option value="<?= e($c['id']) ?>"<?= ($deal['category_id'] ?? '') === $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><?= err($errors, 'category_id') ?></div>
    <div class="field"><label for="district_id">District</label><select id="district_id" name="district_id"><option value="">Choose…</option><?php foreach ($districts as $d): ?><option value="<?= $d['id'] ?>"<?= ($deal['district_id'] ?? 0) == $d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select><?= err($errors, 'district_id') ?></div>
  </div>
  <div class="row-3">
    <div class="field"><label for="old_price">Old price, ₸</label><input id="old_price" name="old_price" type="number" min="1" value="<?= $v('old_price') ?>" required><?= err($errors, 'old_price') ?></div>
    <div class="field"><label for="price">Price, ₸</label><input id="price" name="price" type="number" min="1" value="<?= $v('price') ?>" required><?= err($errors, 'price') ?></div>
    <div class="field"><label for="valid_until">Valid until</label><input id="valid_until" name="valid_until" type="date" value="<?= $v('valid_until') ?>" required><?= err($errors, 'valid_until') ?></div>
  </div>
  <div class="field"><label for="image">Image</label><select id="image" name="image"><?php foreach ($images as $img): ?><option<?= basename($deal['image'] ?? '') === $img ? ' selected' : '' ?>><?= e($img) ?></option><?php endforeach; ?></select><?= err($errors, 'image') ?></div>
  <div class="field"><label for="description">Description</label><textarea id="description" name="description" rows="4" required><?= $v('description') ?></textarea><?= err($errors, 'description') ?></div>
  <div class="field"><label for="features">Features (one per line)</label><textarea id="features" name="features" rows="4" required><?= $v('features') ?></textarea><?= err($errors, 'features') ?></div>
  <div class="field"><label for="conditions">Conditions</label><textarea id="conditions" name="conditions" rows="3"><?= $v('conditions') ?></textarea></div>
  <button class="btn btn-primary" type="submit">Save deal</button> <a class="btn btn-outline" href="<?= BASE ?>/admin/deals.php">Cancel</a>
</form>
<?php admin_end(); ?>
