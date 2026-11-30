<?php
define('BASE', rtrim(getenv('CHOCO_BASE') ?: '', '/'));
$isApi = defined('IS_API');

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

try {
    $pdo = new PDO(getenv('CHOCO_DSN') ?: 'pgsql:host=localhost;dbname=choco', getenv('CHOCO_DB_USER') ?: null, getenv('CHOCO_DB_PASSWORD') ?: null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    fail_server($e);
}

// database errors and other crashes end up here: details go to the log, the visitor sees a plain message
set_exception_handler('fail_server');
function fail_server(Throwable $e): void {
    error_log($e);
    http_response_code(500);
    if (defined('IS_API')) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'Server error, please try again later']);
    } else {
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Error | Choco</title></head><body style="font-family:sans-serif;text-align:center;padding:60px"><h1>Something went wrong</h1><p>We could not load this page. Please try again in a moment.</p><p><a href="' . BASE . '/index.php">Back to the home page</a></p></body></html>';
    }
    exit;
}

function e($text): string {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function money($n): string {
    return number_format((int) $n, 0, '.', ' ') . ' ₸';
}

function redirect(string $path): void {
    header('Location: ' . BASE . '/' . ltrim($path, '/'));
    exit;
}

function flash(string $type, string $text): void {
    $_SESSION['flash'][] = [$type, $text];
}

/* ---------- CSRF ---------- */

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

// every POST must carry the token, either as a form field or in the X-CSRF header (fetch)
function csrf_check(): void {
    $sent = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        if (defined('IS_API')) {
            json_out(['ok' => false, 'error' => 'Invalid security token, reload the page'], 403);
        }
        http_response_code(403);
        exit('Invalid security token. Go back, reload the page and try again.');
    }
}

/* ---------- users and access ---------- */

function current_user(): ?array {
    global $pdo;
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $st = $pdo->prepare('SELECT id, first_name, last_name, email, role, phone, dob, created_at FROM users WHERE id = ?');
            $st->execute([$_SESSION['user_id']]);
            $user = $st->fetch() ?: null;
            if (!$user) {
                unset($_SESSION['user_id']);   // the account was deleted while logged in
            }
        }
    }
    return $user;
}

function require_login(): array {
    $user = current_user();
    if (!$user) {
        if (defined('IS_API')) {
            json_out(['ok' => false, 'error' => 'Please log in first'], 401);
        }
        flash('info', 'Please log in to continue.');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
    }
    return $user;
}

function require_admin(): array {
    global $pdo;
    $user = require_login();
    if ($user['role'] !== 'admin') {
        if (defined('IS_API')) {
            json_out(['ok' => false, 'error' => 'Admins only'], 403);
        }
        http_response_code(403);
        $title = 'Access denied';
        include __DIR__ . '/header.php';
        echo '<div class="container page-body"><div class="empty"><div class="empty-icon"></div><h2>Access denied</h2><p>This page is only for administrators.</p><a class="btn btn-primary" href="' . BASE . '/index.php">Back home</a></div></div>';
        include __DIR__ . '/footer.php';
        exit;
    }
    return $user;
}

function cart_count(): int {
    global $pdo;
    $user = current_user();
    if (!$user) {
        return 0;
    }
    $st = $pdo->prepare('SELECT COALESCE(SUM(qty), 0) FROM cart_items WHERE user_id = ?');
    $st->execute([$user['id']]);
    return (int) $st->fetchColumn();
}

function json_out(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------- validation helpers (the same rules are repeated in js/validate.js for instant feedback) ---------- */

function valid_email(string $s): bool {
    return filter_var($s, FILTER_VALIDATE_EMAIL) !== false && strlen($s) <= 120;
}

function valid_phone(string $s): bool {
    return (bool) preg_match('/^\+?[0-9 ()-]{10,18}$/', $s);
}

function valid_password(string $s): bool {
    return strlen($s) >= 8 && preg_match('/[A-Za-z]/', $s) && preg_match('/[0-9]/', $s);
}

function valid_name(string $s): bool {
    return mb_strlen($s) >= 2 && mb_strlen($s) <= 50 && preg_match('/^[\p{L}\' -]+$/u', $s);
}

function valid_date(string $s): bool {
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}

function clean(string $key): string {
    return trim((string) ($_POST[$key] ?? ''));
}

function stars(float $rating): string {
    $full = (int) round($rating);
    return str_repeat('★', $full) . str_repeat('☆', 5 - $full);
}

// shared by the deals page, the home page and the JSON endpoint
function deal_card(array $d): string {
    $off = round(($d['old_price'] - $d['price']) / $d['old_price'] * 100);
    $id = (int) $d['id'];
    $rating = (float) $d['avg_rating'];
    $fav = !empty($d['is_fav']);
    return '<article class="card deal-card">'
        . '<a class="card-img" href="' . BASE . '/deal.php?id=' . $id . '" aria-label="' . e($d['title']) . '">'
        . '<img src="' . BASE . '/' . e($d['image']) . '" alt="' . e($d['title']) . '" loading="lazy">'
        . '<span class="badge-discount">-' . $off . '%</span><span class="badge-district">' . e($d['district']) . '</span></a>'
        . '<div class="card-body"><p class="merchant">' . e($d['merchant']) . '</p>'
        . '<h3 class="card-title"><a href="' . BASE . '/deal.php?id=' . $id . '">' . e($d['title']) . '</a></h3>'
        . '<p class="meta"><span class="stars">' . stars($rating) . '</span> <span>' . ($d['review_count'] ? number_format($rating, 1) . ' (' . (int) $d['review_count'] . ')' : 'no reviews yet') . '</span> · <span>' . (int) $d['bought'] . ' bought</span></p>'
        . '<div class="price-row"><span class="price">' . money($d['price']) . '</span><s class="old-price">' . money($d['old_price']) . '</s></div>'
        . '<div class="card-actions"><a class="btn btn-primary btn-sm" href="' . BASE . '/deal.php?id=' . $id . '">View details</a>'
        . '<button class="btn btn-outline btn-sm" type="button" data-add-cart="' . $id . '" title="Add to cart">Add</button>'
        . '<button class="btn btn-outline btn-sm fav-btn' . ($fav ? ' on' : '') . '" type="button" data-fav="' . $id . '" aria-pressed="' . ($fav ? 'true' : 'false') . '" aria-label="Favorite">' . ($fav ? '♥' : '♡') . '</button></div>'
        . '</div></article>';
}

// the base of every deal list query: deal + merchant + category + district, plus rating (LEFT JOIN reviews) and units sold
const DEAL_SELECT = "SELECT d.id, d.title, d.old_price, d.price, d.image, d.valid_until,
        m.name AS merchant, c.id AS category_id, c.name AS category, dis.name AS district,
        COALESCE(ROUND(AVG(r.rating), 1), 0) AS avg_rating, COUNT(DISTINCT r.id) AS review_count,
        (SELECT COALESCE(SUM(oi.qty), 0) FROM order_items oi JOIN orders o ON o.id = oi.order_id
          WHERE oi.deal_id = d.id AND o.status <> 'Cancelled') AS bought,
        EXISTS (SELECT 1 FROM favorites f WHERE f.deal_id = d.id AND f.user_id = :uid) AS is_fav
    FROM deals d
    JOIN merchants m ON m.id = d.merchant_id
    JOIN categories c ON c.id = d.category_id
    JOIN districts dis ON dis.id = d.district_id
    LEFT JOIN reviews r ON r.deal_id = d.id";

// form helpers: the error text under a field, and the value the user typed before
function err(array $errors, string $key): string {
    return '<small class="error' . (isset($errors[$key]) ? ' show' : '') . '" role="alert">' . e($errors[$key] ?? '') . '</small>';
}

function old(string $key, string $default = ''): string {
    return e($_POST[$key] ?? $default);
}

// only allow redirects inside our own site
function safe_next(string $next): string {
    return preg_match('#^/[^/\\\\]#', $next) ? $next : '';
}
