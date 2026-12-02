<?php
require __DIR__ . '/../includes/admin.php';

$byCategory = report_revenue_by_category();
$monthly = report_last_months();
$topMerchants = report_top_merchants();
$unsold = report_unsold_deals();
$bigSpenders = report_big_spenders();
$expiring = report_expiring_deals();
$bestRated = report_best_rated();
$byDistrict = report_by_district();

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
