<?php
require __DIR__ . '/bootstrap.php';
$admin = require_admin();

function admin_start(string $title, string $active): void {
    global $pdo, $user, $scripts;
    $GLOBALS['title'] = $title;
    $GLOBALS['page'] = 'admin';
    $scripts = ['admin'];
    include __DIR__ . '/header.php';
    $links = ['index' => 'Dashboard', 'reports' => 'Reports', 'deals' => 'Deals', 'merchants' => 'Merchants', 'orders' => 'Bookings', 'users' => 'Users', 'messages' => 'Messages'];
    echo '<div class="container admin-wrap"><aside class="admin-side"><h3>ADMIN PANEL</h3><nav aria-label="Admin navigation">';
    foreach ($links as $k => $text) {
        echo '<a href="' . BASE . '/admin/' . $k . '.php"' . ($active === $k ? ' class="active"' : '') . '>' . $text . '</a>';
    }
    echo '<a href="' . BASE . '/index.php">← Back to site</a></nav></aside><div class="admin-main"><h1>' . e($title) . '</h1>';
}

function admin_end(): void {
    echo '</div></div>';
    include __DIR__ . '/footer.php';
}

function pager(int $page, int $pages, array $query = []): string {
    if ($pages <= 1) return '';
    $html = '<nav class="pagination" aria-label="Pages">';
    for ($i = 1; $i <= $pages; $i++) {
        $html .= $i === $page ? "<span class=\"current\" aria-current=\"page\">$i</span>" : '<a href="?' . e(http_build_query(array_merge($query, ['page' => $i]))) . "\">$i</a>";
    }
    return $html . '</nav>';
}
