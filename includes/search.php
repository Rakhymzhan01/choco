<?php
// HTML for the page numbers under the deal list (also returned by api/deals.php)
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
