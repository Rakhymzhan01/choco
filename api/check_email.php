<?php
// GET /api/check_email.php?email=a@b.kz  ->  {"ok":true,"available":false}   (used by the register form)
define('IS_API', true);
require __DIR__ . '/../includes/bootstrap.php';
$email = strtolower(trim((string) ($_GET['email'] ?? '')));
if (!valid_email($email)) json_out(['ok' => false, 'error' => 'Invalid email'], 400);
json_out(['ok' => true, 'available' => !email_taken($email)]);
