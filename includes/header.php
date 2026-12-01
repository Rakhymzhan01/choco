<?php
// expects $title (and optionally $page) from the page that includes it
$user = current_user();
$page = $page ?? '';
$cartCount = cart_count();
// categories with the number of active deals, for the category bar
$cats = $pdo->query('SELECT c.id, c.name, c.icon, COUNT(d.id) AS deals
    FROM categories c LEFT JOIN deals d ON d.category_id = c.id AND d.valid_until >= current_date
    GROUP BY c.id ORDER BY c.sort_order')->fetchAll();
$activeCat = $_GET['category'] ?? '';
$searchQ = $page === 'deals' ? (string) ($_GET['q'] ?? '') : '';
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
  <div class="topbar"><div class="container topbar-inner">
    <span class="topbar-tagline">Coupons and discounts in Almaty</span>
    <nav class="topbar-links" aria-label="Service links">
      <a href="<?= BASE ?>/about.php">How it works</a>
      <a href="<?= BASE ?>/contact.php">Help</a>
      <a href="<?= BASE ?>/contact.php?topic=partner">For business</a>
    </nav>
  </div></div>
  <div class="container nav">
    <a class="logo" href="<?= BASE ?>/index.php" aria-label="Choco home"><img src="<?= BASE ?>/images/logo.svg" alt="" width="34" height="34"><span>Choco</span></a>
    <span class="city-pill" title="Your city">📍 Almaty</span>
    <form class="header-search" action="<?= BASE ?>/deals.php" method="get" role="search">
      <input type="search" name="q" value="<?= e($searchQ) ?>" placeholder="Search deals, places and services" aria-label="Search deals">
      <button class="btn btn-primary" type="submit">Find</button>
    </form>
    <button class="nav-toggle" id="nav-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="nav-links">☰</button>
    <nav class="nav-links" id="nav-links" aria-label="Main navigation">
      <?php if ($user): ?>
        <?= nav_link('favorites', 'favorites.php', '♡ Favorites', $page) ?>
        <?= nav_link('orders', 'orders.php', 'My coupons', $page) ?>
        <?= nav_link('profile', 'profile.php', e($user['first_name']), $page) ?>
        <?php if ($user['role'] === 'admin') echo nav_link('admin', 'admin/index.php', 'Admin', $page); ?>
        <form method="post" action="<?= BASE ?>/logout.php" class="inline-form"><?= csrf_field() ?><button type="submit" class="link-btn">Log out</button></form>
      <?php else: ?>
        <?= nav_link('login', 'login.php', 'Log in', $page) ?>
        <?= nav_link('register', 'register.php', 'Create account', $page) ?>
      <?php endif; ?>
      <a class="cart-link<?= $page === 'cart' ? ' active' : '' ?>" href="<?= BASE ?>/cart.php">🛒 Cart <span class="cart-badge" id="cart-badge"<?= $cartCount ? '' : ' hidden' ?>><?= $cartCount ?></span></a>
    </nav>
  </div>
  <div class="cat-bar"><div class="container cat-bar-inner">
    <a href="<?= BASE ?>/deals.php"<?= $page === 'deals' && $activeCat === '' ? ' class="active"' : '' ?>>All deals</a>
    <?php foreach ($cats as $c): ?>
      <a href="<?= BASE ?>/deals.php?category=<?= e($c['id']) ?>"<?= $page === 'deals' && $activeCat === $c['id'] ? ' class="active"' : '' ?>><?= $c['icon'] ?> <?= e($c['name']) ?> <small><?= (int) $c['deals'] ?></small></a>
    <?php endforeach; ?>
  </div></div>
</header>
<main id="main">
<?php foreach ($_SESSION['flash'] ?? [] as [$type, $text]): ?>
  <div class="container"><div class="alert alert-<?= e($type) ?>" role="status"><?= e($text) ?></div></div>
<?php endforeach; unset($_SESSION['flash']); ?>
