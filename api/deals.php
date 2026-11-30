<?php
// GET /api/deals.php?q=&category=&district=&max_price=&min_rating=&sort=&page=  ->  JSON list of deals
define('IS_API', true);
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/search.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_out(['ok' => false, 'error' => 'Use GET'], 405);
}
$user = current_user();
$res = search_deals($pdo, $_GET, $user['id'] ?? 0);

json_out([
    'ok' => true,
    'total' => $res['total'],
    'page' => $res['page'],
    'pages' => $res['pages'],
    'deals' => array_map(fn($d) => [
        'id' => (int) $d['id'], 'title' => $d['title'], 'merchant' => $d['merchant'], 'category' => $d['category'], 'district' => $d['district'],
        'price' => (int) $d['price'], 'old_price' => (int) $d['old_price'], 'rating' => (float) $d['avg_rating'], 'reviews' => (int) $d['review_count'],
        'bought' => (int) $d['bought'],
    ], $res['deals']),
    'html' => implode('', array_map('deal_card', $res['deals'])),
    'pagination' => pagination_html($res['page'], $res['pages']),
]);
