<?php
// Search, filter, sort and paginate deals. Used by deals.php (first page load) and api/deals.php (live updates).
const PAGE_SIZE = 6;

function search_deals(PDO $pdo, array $in, int $uid): array {
    $where = ['d.valid_until >= current_date'];
    $params = [];
    $having = [];

    $q = trim((string) ($in['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(d.title ILIKE :q OR m.name ILIKE :q OR d.description ILIKE :q)';
        $params['q'] = '%' . addcslashes(mb_substr($q, 0, 60), '%_\\') . '%';
    }
    if (!empty($in['category'])) {
        $where[] = 'd.category_id = :cat';
        $params['cat'] = (string) $in['category'];
    }
    if (!empty($in['district'])) {
        $where[] = 'dis.name = :district';
        $params['district'] = (string) $in['district'];
    }
    if (!empty($in['max_price']) && ctype_digit((string) $in['max_price'])) {
        $where[] = 'd.price <= :maxp';
        $params['maxp'] = (int) $in['max_price'];
    }
    if (!empty($in['min_rating']) && is_numeric($in['min_rating'])) {
        $having[] = 'COALESCE(AVG(r.rating), 0) >= :minr';
        $params['minr'] = (float) $in['min_rating'];
    }

    $orders = [
        'popular' => 'bought DESC, d.id',
        'discount' => '(d.old_price - d.price)::float / d.old_price DESC, d.id',
        'price-asc' => 'd.price ASC, d.id',
        'price-desc' => 'd.price DESC, d.id',
        'rating' => 'avg_rating DESC, review_count DESC, d.id',
        'newest' => 'd.created_at DESC, d.id',
    ];
    $sort = $orders[$in['sort'] ?? ''] ?? $orders['popular'];   // only values from this list reach the SQL

    $inner = DEAL_SELECT . ' WHERE ' . implode(' AND ', $where)
        . ' GROUP BY d.id, m.name, c.id, c.name, dis.name'
        . ($having ? ' HAVING ' . implode(' AND ', $having) : '');

    $count = $pdo->prepare("SELECT COUNT(*) FROM ($inner) t");
    $count->execute($params + ['uid' => $uid]);
    $total = (int) $count->fetchColumn();

    $pages = max(1, (int) ceil($total / PAGE_SIZE));
    $page = min(max(1, (int) ($in['page'] ?? 1)), $pages);

    $st = $pdo->prepare("$inner ORDER BY $sort LIMIT " . PAGE_SIZE . ' OFFSET ' . (($page - 1) * PAGE_SIZE));
    $st->execute($params + ['uid' => $uid]);
    return ['deals' => $st->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function pagination_html(int $page, int $pages, array $query = []): string {
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav class="pagination" aria-label="Pages">';
    for ($i = 1; $i <= $pages; $i++) {
        $html .= $i === $page
            ? '<span class="current" aria-current="page">' . $i . '</span>'
            : '<a href="?' . e(http_build_query(array_merge($query, ['page' => $i]))) . '" data-page="' . $i . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}
