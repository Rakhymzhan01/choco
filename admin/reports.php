<?php
require __DIR__ . '/../includes/admin.php';

// revenue and coupons sold per category
$byCategory = $pdo->query("SELECT c.name, c.icon, COUNT(DISTINCT o.id) AS orders, SUM(oi.qty) AS coupons, SUM(oi.qty * oi.price) AS revenue
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id AND o.status <> 'Cancelled'
    JOIN deals d ON d.id = oi.deal_id
    JOIN categories c ON c.id = d.category_id
    GROUP BY c.id ORDER BY revenue DESC")->fetchAll();

// bookings per month for the last 6 months
$monthly = $pdo->query("SELECT to_char(date_trunc('month', created_at), 'Mon YYYY') AS month, COUNT(*) AS orders,
        SUM(total) AS revenue, ROUND(AVG(total)) AS avg_order, MAX(total) AS biggest
    FROM orders WHERE status <> 'Cancelled' AND created_at >= date_trunc('month', now()) - interval '5 months'
    GROUP BY date_trunc('month', created_at) ORDER BY date_trunc('month', created_at)")->fetchAll();

// merchants with at least 5 coupons sold
$topMerchants = $pdo->query("SELECT m.name, COUNT(DISTINCT d.id) AS deals, SUM(oi.qty) AS coupons, SUM(oi.qty * oi.price) AS revenue
    FROM merchants m
    JOIN deals d ON d.merchant_id = m.id
    JOIN order_items oi ON oi.deal_id = d.id
    JOIN orders o ON o.id = oi.order_id AND o.status <> 'Cancelled'
    GROUP BY m.id HAVING SUM(oi.qty) >= 5 ORDER BY revenue DESC LIMIT 8")->fetchAll();

// deals that nobody has booked yet
$unsold = $pdo->query("SELECT d.id, d.title, m.name AS merchant, d.price
    FROM deals d JOIN merchants m ON m.id = d.merchant_id
    LEFT JOIN order_items oi ON oi.deal_id = d.id
    WHERE oi.id IS NULL ORDER BY d.created_at DESC")->fetchAll();

// customers who spent more than the average customer
$bigSpenders = $pdo->query("SELECT u.first_name, u.last_name, u.email, COUNT(o.id) AS orders, SUM(o.total) AS spent
    FROM users u JOIN orders o ON o.user_id = u.id AND o.status <> 'Cancelled'
    GROUP BY u.id
    HAVING SUM(o.total) > (SELECT AVG(per_user) FROM (SELECT SUM(total) AS per_user FROM orders WHERE status <> 'Cancelled' GROUP BY user_id) x)
    ORDER BY spent DESC")->fetchAll();

// deals that expire in the next 30 days
$expiring = $pdo->query("SELECT d.id, d.title, d.valid_until, d.valid_until - current_date AS days_left
    FROM deals d WHERE d.valid_until BETWEEN current_date AND current_date + 30 ORDER BY d.valid_until")->fetchAll();

// best rated deals with at least 2 reviews
$bestRated = $pdo->query("SELECT d.id, d.title, m.name AS merchant, ROUND(AVG(r.rating), 2) AS rating, COUNT(r.id) AS reviews
    FROM deals d JOIN merchants m ON m.id = d.merchant_id JOIN reviews r ON r.deal_id = d.id
    GROUP BY d.id, m.name HAVING COUNT(r.id) >= 2 AND AVG(r.rating) >= 4 ORDER BY rating DESC, reviews DESC LIMIT 5")->fetchAll();

// bookings per district and payment method
$byDistrict = $pdo->query("SELECT dis.name AS district, o.payment, COUNT(DISTINCT o.id) AS orders, SUM(oi.qty * oi.price) AS revenue
    FROM order_items oi JOIN orders o ON o.id = oi.order_id JOIN deals d ON d.id = oi.deal_id JOIN districts dis ON dis.id = d.district_id
    WHERE o.status IN ('Confirmed', 'Completed') GROUP BY dis.name, o.payment ORDER BY revenue DESC LIMIT 10")->fetchAll();

admin_start('Reports', 'reports');
function report(string $title, array $head, array $rows, callable $cells): void {
    echo '<div class="panel"><h2>' . e($title) . '</h2><div class="table-wrap"><table class="table"><thead><tr>';
    foreach ($head as $h) echo '<th>' . e($h) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) echo '<tr><td>' . implode('</td><td>', array_map('strval', $cells($r))) . '</td></tr>';
    if (!$rows) echo '<tr><td colspan="' . count($head) . '">No data</td></tr>';
    echo '</tbody></table></div></div>';
}
report('Revenue by category', ['Category', 'Bookings', 'Coupons', 'Revenue'], $byCategory, fn($r) => [e($r['icon'] . ' ' . $r['name']), $r['orders'], $r['coupons'], money($r['revenue'])]);
report('Last 6 months', ['Month', 'Bookings', 'Revenue', 'Average booking', 'Biggest booking'], $monthly, fn($r) => [e($r['month']), $r['orders'], money($r['revenue']), money($r['avg_order']), money($r['biggest'])]);
report('Top merchants (5+ coupons sold)', ['Merchant', 'Deals', 'Coupons', 'Revenue'], $topMerchants, fn($r) => [e($r['name']), $r['deals'], $r['coupons'], money($r['revenue'])]);
report('Deals nobody has booked yet', ['ID', 'Deal', 'Merchant', 'Price'], $unsold, fn($r) => [$r['id'], e($r['title']), e($r['merchant']), money($r['price'])]);
report('Customers who spent more than the average customer', ['Customer', 'Email', 'Bookings', 'Spent'], $bigSpenders, fn($r) => [e($r['first_name'] . ' ' . $r['last_name']), e($r['email']), $r['orders'], money($r['spent'])]);
report('Deals expiring in the next 30 days', ['ID', 'Deal', 'Valid until', 'Days left'], $expiring, fn($r) => [$r['id'], e($r['title']), e($r['valid_until']), $r['days_left']]);
report('Best rated deals (2+ reviews, 4.0+)', ['Deal', 'Merchant', 'Rating', 'Reviews'], $bestRated, fn($r) => [e($r['title']), e($r['merchant']), $r['rating'], $r['reviews']]);
report('Revenue by district and payment (confirmed and completed)', ['District', 'Payment', 'Bookings', 'Revenue'], $byDistrict, fn($r) => [e($r['district']), e($r['payment']), $r['orders'], money($r['revenue'])]);
admin_end();
