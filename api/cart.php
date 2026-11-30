<?php
// POST /api/cart.php  action=add|set|remove  deal_id=5  qty=2   ->  {"ok":true,"count":3,...}
define('IS_API', true);
require __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Use POST'], 405);
$user = require_login();
csrf_check();

$action = $_POST['action'] ?? '';
$dealId = filter_var($_POST['deal_id'] ?? '', FILTER_VALIDATE_INT);
$qty = filter_var($_POST['qty'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
if (!$dealId || !in_array($action, ['add', 'set', 'remove'], true)) json_out(['ok' => false, 'error' => 'Invalid request'], 400);
if ($action !== 'remove' && !$qty) json_out(['ok' => false, 'error' => 'Quantity must be from 1 to 10'], 400);

if ($action === 'remove') {
    $pdo->prepare('DELETE FROM cart_items WHERE user_id = ? AND deal_id = ?')->execute([$user['id'], $dealId]);
} else {
    $st = $pdo->prepare('SELECT valid_until >= current_date FROM deals WHERE id = ?');
    $st->execute([$dealId]);
    $active = $st->fetchColumn();
    if ($active === false) json_out(['ok' => false, 'error' => 'Deal not found'], 404);
    if (!$active) json_out(['ok' => false, 'error' => 'This deal has expired'], 409);
    // adding the same deal again increases the quantity, but never above 10
    $sql = $action === 'add'
        ? 'INSERT INTO cart_items (user_id, deal_id, qty) VALUES (:u, :d, :q) ON CONFLICT (user_id, deal_id) DO UPDATE SET qty = LEAST(10, cart_items.qty + EXCLUDED.qty)'
        : 'INSERT INTO cart_items (user_id, deal_id, qty) VALUES (:u, :d, :q) ON CONFLICT (user_id, deal_id) DO UPDATE SET qty = EXCLUDED.qty';
    $pdo->prepare($sql)->execute(['u' => $user['id'], 'd' => $dealId, 'q' => $qty]);
}

$st = $pdo->prepare('SELECT COALESCE(SUM(c.qty), 0) AS count, COALESCE(SUM(c.qty * d.price), 0) AS total FROM cart_items c JOIN deals d ON d.id = c.deal_id WHERE c.user_id = ?');
$st->execute([$user['id']]);
$sum = $st->fetch();
json_out(['ok' => true, 'count' => (int) $sum['count'], 'total' => (int) $sum['total'], 'total_text' => money($sum['total'])]);
