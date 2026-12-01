<?php
require __DIR__ . '/includes/bootstrap.php';
$user = current_user();
$uid = $user['id'] ?? 0;
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

$deal = null;
if ($id) {
    $st = $pdo->prepare(DEAL_SELECT . ' WHERE d.id = :id GROUP BY d.id, m.name, c.id, c.name, dis.name');
    $st->execute(['id' => $id, 'uid' => $uid]);
    $deal = $st->fetch();
}
if (!$deal) {
    http_response_code(404);
    $title = 'Deal not found';
    include __DIR__ . '/includes/header.php';
    echo '<div class="container page-body"><div class="empty"><h2>Deal not found</h2><p>It may have been removed.</p><a class="btn btn-primary" href="' . BASE . '/deals.php">Browse deals</a></div></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$extra = $pdo->prepare('SELECT d.description, d.features, d.conditions, m.address, m.phone FROM deals d JOIN merchants m ON m.id = d.merchant_id WHERE d.id = ?');
$extra->execute([$id]);
$extra = $extra->fetch();

$errors = [];
$canReview = false;
$myReview = null;
if ($user) {
    // only people who bought the deal (and did not cancel) can review it
    $st = $pdo->prepare("SELECT EXISTS (SELECT 1 FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE oi.deal_id = ? AND o.user_id = ? AND o.status <> 'Cancelled')");
    $st->execute([$id, $user['id']]);
    $canReview = $st->fetchColumn();
    $st = $pdo->prepare('SELECT * FROM reviews WHERE deal_id = ? AND user_id = ?');
    $st->execute([$id, $user['id']]);
    $myReview = $st->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $user = require_login();
    $action = $_POST['action'] ?? '';
    if ($action === 'review') {
        $rating = filter_var($_POST['rating'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        $comment = clean('comment');
        if (!$canReview) $errors['comment'] = 'You can review a deal after you have booked it.';
        if (!$rating) $errors['rating'] = 'Choose a rating from 1 to 5.';
        if (mb_strlen($comment) < 5 || mb_strlen($comment) > 500) $errors['comment'] = 'Write 5–500 characters.';
        if (!$errors) {
            // adding a second review just updates the first one (UNIQUE deal_id + user_id)
            $pdo->prepare('INSERT INTO reviews (deal_id, user_id, rating, comment) VALUES (?, ?, ?, ?)
                ON CONFLICT (deal_id, user_id) DO UPDATE SET rating = EXCLUDED.rating, comment = EXCLUDED.comment, created_at = now()')
                ->execute([$id, $user['id'], $rating, $comment]);
            flash('success', 'Thanks for your review!');
            redirect('deal.php?id=' . $id . '#reviews');
        }
    } elseif ($action === 'delete_review') {
        // a user can delete only their own review, an admin can delete any
        $rid = (int) ($_POST['review_id'] ?? 0);
        $st = $pdo->prepare('DELETE FROM reviews WHERE id = ? AND deal_id = ? AND (user_id = ? OR ?)');
        $st->execute([$rid, $id, $user['id'], $user['role'] === 'admin' ? 'true' : 'false']);
        flash($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Review deleted.' : 'You cannot delete this review.');
        redirect('deal.php?id=' . $id . '#reviews');
    }
}

$st = $pdo->prepare('SELECT r.id, r.rating, r.comment, r.created_at, r.user_id, u.first_name, u.last_name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.deal_id = ? ORDER BY r.created_at DESC');
$st->execute([$id]);
$reviews = $st->fetchAll();

// other deals from the same category
$st = $pdo->prepare(DEAL_SELECT . ' WHERE d.category_id = :cat AND d.id <> :id AND d.valid_until >= current_date GROUP BY d.id, m.name, c.id, c.name, dis.name ORDER BY bought DESC LIMIT 4');
$st->execute(['cat' => $deal['category_id'], 'id' => $id, 'uid' => $uid]);
$related = $st->fetchAll();

$off = round(($deal['old_price'] - $deal['price']) / $deal['old_price'] * 100);
$expired = $deal['valid_until'] < date('Y-m-d');
$title = $deal['title'];
$page = 'deal';
include __DIR__ . '/includes/header.php';
?>
<div class="container page-body">
  <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="<?= BASE ?>/index.php">Home</a> / <a href="<?= BASE ?>/deals.php">All</a> / <a href="<?= BASE ?>/deals.php?category=<?= e($deal['category_id']) ?>"><?= e($deal['category']) ?></a> / <span><?= e($deal['merchant']) ?></span></nav>
  <h1 class="deal-title"><?= e($deal['title']) ?></h1>
  <p class="meta deal-sub"><span class="stars">★</span> <strong><?= number_format($deal['avg_rating'], 1) ?></strong> / <a href="#reviews"><?= (int) $deal['review_count'] ?> reviews</a> · <?= (int) $deal['bought'] ?> bought · 📍 <?= e($deal['district']) ?></p>
  <div class="deal-layout">
    <div class="deal-main">
      <div class="details-media"><img src="<?= BASE ?>/<?= e($deal['image']) ?>" alt="<?= e($deal['title']) ?>"><span class="badge-discount big">-<?= $off ?>%</span></div>
      <nav class="tabs deal-tabs" aria-label="Deal sections"><a href="#info" class="active">Information</a><a href="#reviews">Reviews (<?= count($reviews) ?>)</a><a href="#contacts">Contacts</a></nav>
  <div class="details-body">
    <section id="info"><h2>Important information</h2><ul class="check-list"><?php foreach (array_filter(explode("\n", $extra['features'])) as $f) echo '<li>' . e($f) . '</li>'; ?></ul>
      <h3>Conditions</h3><p><?= nl2br(e($extra['conditions'])) ?></p>
      <h3>Description</h3><p><?= nl2br(e($extra['description'])) ?></p></section>
    <section id="contacts"><h2>Contacts</h2><p><strong><?= e($deal['merchant']) ?></strong><br><?= e($extra['address']) ?><br>
      <button class="btn btn-outline btn-sm" type="button" data-reveal="<?= e($extra['phone']) ?>">Show phone number</button></p></section>
    <section id="reviews"><h2>Reviews (<?= count($reviews) ?>)</h2>
      <?php if ($user && $canReview): ?>
        <form method="post" class="panel" novalidate>
          <?= csrf_field() ?><input type="hidden" name="action" value="review">
          <h3><?= $myReview ? 'Edit your review' : 'Write a review' ?></h3>
          <div class="field"><label for="rating">Rating</label>
            <select id="rating" name="rating"><option value="">Choose…</option><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"<?= (int) ($_POST['rating'] ?? $myReview['rating'] ?? 0) === $i ? ' selected' : '' ?>><?= $i ?> ★</option><?php endfor; ?></select><?= err($errors, 'rating') ?></div>
          <div class="field"><label for="comment">Comment</label><textarea id="comment" name="comment" rows="3" maxlength="500"><?= e($_POST['comment'] ?? $myReview['comment'] ?? '') ?></textarea><?= err($errors, 'comment') ?></div>
          <button class="btn btn-primary" type="submit">Save review</button>
        </form>
      <?php elseif ($user): ?><p><small>Book this deal to leave a review.</small></p>
      <?php else: ?><p><small><a href="<?= BASE ?>/login.php?next=<?= urlencode('/deal.php?id=' . $id) ?>">Log in</a> to review deals you have booked.</small></p><?php endif; ?>
      <?php foreach ($reviews as $r): ?>
        <div class="review">
          <strong><?= e($r['first_name'] . ' ' . mb_substr($r['last_name'], 0, 1)) ?>.</strong> <span class="stars"><?= stars($r['rating']) ?></span> <small><?= e(date('d M Y', strtotime($r['created_at']))) ?></small>
          <p><?= e($r['comment']) ?></p>
          <?php if ($user && ($user['id'] == $r['user_id'] || $user['role'] === 'admin')): ?>
            <form method="post" data-confirm="Delete this review?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_review"><input type="hidden" name="review_id" value="<?= (int) $r['id'] ?>"><button class="btn btn-outline btn-sm" type="submit">Delete</button></form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </section>
  </div>
    </div>
    <aside class="buy-box">
      <div class="buy-box-head"><span class="badge-inline">-<?= $off ?>%</span><s class="old-price"><?= money($deal['old_price']) ?></s></div>
      <div class="price big"><?= money($deal['price']) ?></div>
      <p class="save">You save <?= money($deal['old_price'] - $deal['price']) ?></p>
      <dl class="buy-facts">
        <div><dt>Bought</dt><dd><?= (int) $deal['bought'] ?></dd></div>
        <div><dt>Reviews</dt><dd><?= (int) $deal['review_count'] ?></dd></div>
        <div><dt>Valid until</dt><dd><?= e(date('d.m.Y', strtotime($deal['valid_until']))) ?></dd></div>
      </dl>
      <?php if ($expired): ?>
        <div class="alert alert-error">This deal has expired.</div>
      <?php else: ?>
        <div class="buy-row">
          <label for="qty">Quantity</label>
          <select id="qty"><?php for ($i = 1; $i <= 10; $i++) echo "<option>$i</option>"; ?></select>
        </div>
        <button class="btn btn-primary btn-lg btn-block" type="button" data-add-cart="<?= $id ?>" data-qty-from="qty" data-go="cart.php">Buy</button>
        <button class="btn btn-outline btn-block" type="button" data-add-cart="<?= $id ?>" data-qty-from="qty">Add to cart</button>
        <button class="btn btn-outline btn-block fav-btn<?= $deal['is_fav'] ? ' on' : '' ?>" type="button" data-fav="<?= $id ?>" aria-pressed="<?= $deal['is_fav'] ? 'true' : 'false' ?>" aria-label="Favorite"><?= $deal['is_fav'] ? '♥' : '♡' ?></button>
      <?php endif; ?>
    </aside>
  </div>
  <?php if ($related): ?>
    <h2 class="section-title">Similar deals</h2>
    <div class="grid"><?= implode('', array_map('deal_card', $related)) ?></div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
