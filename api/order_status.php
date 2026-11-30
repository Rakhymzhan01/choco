<?php
// POST /api/order_status.php  order_id=12  status=Confirmed   (admin only)
define('IS_API', true);
require __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Use POST'], 405);
require_admin();
csrf_check();

$status = $_POST['status'] ?? '';
$id = filter_var($_POST['order_id'] ?? '', FILTER_VALIDATE_INT);
if (!$id || !in_array($status, ['Pending', 'Confirmed', 'Completed', 'Cancelled'], true)) json_out(['ok' => false, 'error' => 'Invalid booking or status'], 400);

$st = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
$st->execute([$status, $id]);
if (!$st->rowCount()) json_out(['ok' => false, 'error' => 'Booking not found'], 404);
json_out(['ok' => true, 'status' => $status]);
