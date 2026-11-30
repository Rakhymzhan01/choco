<?php
// POST /api/favorite.php  deal_id=5  ->  {"ok":true,"favorite":true}   (adds or removes the deal from the user's favorites)
define('IS_API', true);
require __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Use POST'], 405);
$user = require_login();
csrf_check();

$dealId = filter_var($_POST['deal_id'] ?? '', FILTER_VALIDATE_INT);
if (!$dealId) json_out(['ok' => false, 'error' => 'Invalid deal'], 400);
$st = $pdo->prepare('SELECT 1 FROM deals WHERE id = ?');
$st->execute([$dealId]);
if (!$st->fetchColumn()) json_out(['ok' => false, 'error' => 'Deal not found'], 404);

$del = $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND deal_id = ?');
$del->execute([$user['id'], $dealId]);
if ($del->rowCount()) {
    json_out(['ok' => true, 'favorite' => false]);
}
$pdo->prepare('INSERT INTO favorites (user_id, deal_id) VALUES (?, ?)')->execute([$user['id'], $dealId]);
json_out(['ok' => true, 'favorite' => true]);
