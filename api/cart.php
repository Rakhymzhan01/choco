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
    cart_remove($user['id'], $dealId);
} else {
    $active = deal_is_active($dealId);
    if ($active === null) json_out(['ok' => false, 'error' => 'Deal not found'], 404);
    if (!$active) json_out(['ok' => false, 'error' => 'This deal has expired'], 409);
    cart_put($user['id'], $dealId, $qty, $action === 'add');   // "add" on a deal already in the cart increases the quantity
}

$sum = cart_totals($user['id']);
json_out(['ok' => true, 'count' => (int) $sum['count'], 'total' => (int) $sum['total'], 'total_text' => money($sum['total'])]);
