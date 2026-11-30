<?php
// expects $title (and optionally $page) from the page that includes it
$user = current_user();
$page = $page ?? '';
$cartCount = cart_count();
$cats = $pdo->query('SELECT id, name, icon FROM categories ORDER BY sort_order')->fetchAll();
$activeCat = $_GET['category'] ?? '';
function nav_link(string $key, string $file, string $text, string $page): string {
    return '<a href="' . BASE . '/' . $file . '"' . ($page === $key ? ' class="active" aria-current="page"' : '') . '>' . $text . '</a>';
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> | Choco</title>
<meta name="description" content="Save up to 70% at the best places in Almaty with Choco coupons.">
<link rel="icon" href="<?= BASE ?>/images/logo.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= BASE ?>/css/style.css">
</head>
<body data-base="<?= BASE ?>" data-csrf="<?= csrf_token() ?>">
<a class="sr-only" href="#main">Skip to content</a>
<header class="site-header">
  <div class="container nav">
    <a class="logo" href="<?= BASE ?>/index.php" aria-label="Choco home"><img src="<?= BASE ?>/images/logo.svg" alt="" width="34" height="34"><span>Choco</span></a>
    <button class="nav-toggle" id="nav-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="nav-links">☰</button>
    <nav class="nav-links" id="nav-links" aria-label="Main navigation">
      <?= nav_link('home', 'index.php', 'Home', $page) ?>
      <?= nav_link('deals', 'deals.php', 'Deals', $page) ?>
      <?= nav_link('about', 'about.php', 'About', $page) ?>
      <?= nav_link('contact', 'contact.php', 'Contact', $page) ?>
      <?php if ($user): ?>
        <?= nav_link('favorites', 'favorites.php', '♥ Favorites', $page) ?>
        <?= nav_link('cart', 'cart.php', 'Cart <span class="cart-badge" id="cart-badge"' . ($cartCount ? '' : ' hidden') . '>' . $cartCount . '</span>', $page) ?>
        <?= nav_link('orders', 'orders.php', 'My bookings', $page) ?>
        <?= nav_link('profile', 'profile.php', 'Profile', $page) ?>
        <?php if ($user['role'] === 'admin') echo nav_link('admin', 'admin/index.php', 'Admin', $page); ?>
        <form method="post" action="<?= BASE ?>/logout.php" class="inline-form"><?= csrf_field() ?><button type="submit" class="btn btn-outline btn-sm">Logout</button></form>
      <?php else: ?>
        <?= nav_link('login', 'login.php', 'Login', $page) ?>
        <a class="btn btn-primary btn-sm" href="<?= BASE ?>/register.php">Register</a>
      <?php endif; ?>
    </nav>
  </div>
  <div class="cat-bar"><div class="container cat-bar-inner">
    <?php foreach ($cats as $c): ?>
      <a href="<?= BASE ?>/deals.php?category=<?= e($c['id']) ?>"<?= $page === 'deals' && $activeCat === $c['id'] ? ' class="active"' : '' ?>><?= $c['icon'] ?> <?= e($c['name']) ?></a>
    <?php endforeach; ?>
  </div></div>
</header>
<main id="main">
<?php foreach ($_SESSION['flash'] ?? [] as [$type, $text]): ?>
  <div class="container"><div class="alert alert-<?= e($type) ?>" role="status"><?= e($text) ?></div></div>
<?php endforeach; unset($_SESSION['flash']); ?>
