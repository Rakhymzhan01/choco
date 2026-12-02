<?php
// POST /api/favorite.php  deal_id=5  ->  {"ok":true,"favorite":true}   (adds or removes the deal from the user's favorites)
define('IS_API', true);
require __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Use POST'], 405);
$user = require_login();
csrf_check();

$dealId = filter_var($_POST['deal_id'] ?? '', FILTER_VALIDATE_INT);
if (!$dealId) json_out(['ok' => false, 'error' => 'Invalid deal'], 400);
if (!deal_exists($dealId)) json_out(['ok' => false, 'error' => 'Deal not found'], 404);

if (remove_favorite($user['id'], $dealId)) {
    json_out(['ok' => true, 'favorite' => false]);
}
add_favorite($user['id'], $dealId);
json_out(['ok' => true, 'favorite' => true]);
