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
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> | Choco</title>
<meta name="description" content="Save up to 70% at the best places in Almaty with Choco coupons.">
<link rel="icon" href="<?= BASE ?>/images/logo.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Roboto:wght@400;500;700;900&family=Noto+Sans:wght@500&display=swap">
<link rel="stylesheet" href="<?= BASE ?>/css/style.css">
</head>
<body data-base="<?= BASE ?>" data-csrf="<?= csrf_token() ?>">
<a class="sr-only" href="#main">Skip to content</a>
<header class="site-header"><div class="header-box">
  <div class="topbar"><div class="topbar-inner">
    <nav class="svc-tabs" aria-label="Choco sections">
      <a class="on" href="<?= BASE ?>/index.php"><span>Choco</span>Coupons and discounts</a>
      <a href="<?= BASE ?>/about.php"><span>How it works</span>Buy, show, save</a>
      <a href="<?= BASE ?>/contact.php?topic=partner"><span>For business</span>Place your offer</a>
      <a href="<?= BASE ?>/orders.php"><span>My coupons</span>Codes and bookings</a>
    </nav>
    <div class="topbar-right">
      <a class="help-pill" href="<?= BASE ?>/contact.php"><span aria-hidden="true">ⓘ</span> Help</a>
      <div class="lang" aria-label="Language"><span class="on">Eng</span></div>
    </div>
  </div></div>
  <div class="nav">
    <?php if (is_file(__DIR__ . '/../images/brand/logo.svg')): // local demo only, the file is not in git ?>
      <a class="logo logo-brand" href="<?= BASE ?>/index.php" aria-label="Home"><img src="<?= BASE ?>/images/brand/logo.svg" alt="" width="132" height="26"></a>
    <?php else: ?>
      <a class="logo" href="<?= BASE ?>/index.php" aria-label="Choco home"><span>choco</span><svg class="logo-tag" viewBox="0 0 40 28" aria-hidden="true"><path d="M6 2h28a4 4 0 0 1 4 4v5a3 3 0 0 0 0 6v5a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4v-5a3 3 0 0 0 0-6V6a4 4 0 0 1 4-4z" fill="#f7da3b"/><text x="20" y="20" text-anchor="middle" font-family="Montserrat, Roboto, sans-serif" font-size="15" font-weight="700" fill="#2d2f7b">%</text></svg></a>
    <?php endif; ?>
    <span class="city-pill" title="Your city"><svg viewBox="0 0 16 20" aria-hidden="true"><path d="M8 0a8 8 0 0 0-8 8c0 6 8 12 8 12s8-6 8-12a8 8 0 0 0-8-8zm0 11a3 3 0 1 1 0-6 3 3 0 0 1 0 6z" fill="#1f1f1f"/></svg> Almaty</span>
    <form class="header-search" action="<?= BASE ?>/deals.php" method="get" role="search">
      <input type="search" name="q" value="<?= e($searchQ) ?>" placeholder="I'm looking for…" aria-label="Search deals">
      <button type="submit">Find</button>
    </form>
    <button class="nav-toggle" id="nav-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="nav-links">☰</button>
    <nav class="nav-links" id="nav-links" aria-label="Main navigation">
      <?php if ($user): ?>
        <a class="btn btn-login" href="<?= BASE ?>/profile.php"<?= $page === 'profile' ? ' aria-current="page"' : '' ?>><?= e($user['first_name']) ?></a>
        <a class="text-link<?= $page === 'favorites' ? ' active' : '' ?>" href="<?= BASE ?>/favorites.php">Favorites</a>
        <?php if ($user['role'] === 'admin'): ?><a class="text-link<?= $page === 'admin' ? ' active' : '' ?>" href="<?= BASE ?>/admin/index.php">Admin</a><?php endif; ?>
        <form method="post" action="<?= BASE ?>/logout.php" class="inline-form"><?= csrf_field() ?><button type="submit" class="link-btn">Log out</button></form>
      <?php else: ?>
        <a class="btn btn-login" href="<?= BASE ?>/login.php"<?= $page === 'login' ? ' aria-current="page"' : '' ?>>Log in</a>
        <a class="text-link<?= $page === 'register' ? ' active' : '' ?>" href="<?= BASE ?>/register.php">Create account</a>
      <?php endif; ?>
      <a class="cart-link" href="<?= BASE ?>/cart.php"<?= $page === 'cart' ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#1f1f1f" d="M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM1 2v2h2l3.6 7.6-1.4 2.4A2 2 0 0 0 7 17h12v-2H7.4a.25.25 0 0 1-.2-.4l.9-1.6h7.4a2 2 0 0 0 1.8-1l3.6-6.5A1 1 0 0 0 20 4H5.2l-.9-2H1zm16 16a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg><span class="cart-text">Cart</span><span class="cart-badge" id="cart-badge"<?= $cartCount ? '' : ' hidden' ?>><?= $cartCount ?></span></a>
    </nav>
  </div>
  <nav class="cat-bar" aria-label="Categories"><div class="cat-bar-inner">
    <?php foreach ($cats as $c): ?>
      <a href="<?= BASE ?>/deals.php?category=<?= e($c['id']) ?>"<?= $page === 'deals' && $activeCat === $c['id'] ? ' class="active" aria-current="page"' : '' ?>><?= e($c['name']) ?></a>
    <?php endforeach; ?>
  </div></nav>
</div></header>
<main id="main">
<?php foreach ($_SESSION['flash'] ?? [] as [$type, $text]): ?>
  <div class="container"><div class="alert alert-<?= e($type) ?>" role="status"><?= e($text) ?></div></div>
<?php endforeach; unset($_SESSION['flash']); ?>
