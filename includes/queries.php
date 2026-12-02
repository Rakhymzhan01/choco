<?php
// All SQL of the site lives here, one function per query. Pages call these functions and never write SQL themselves.
// Values always go through prepared statements; only fixed pieces (ORDER BY, extra WHERE parts) are put into the text.

const PAGE_SIZE = 6;

// the base of every deal list: deal + merchant + category + district, plus rating (LEFT JOIN reviews) and units sold
const DEAL_SELECT = "SELECT d.id, d.title, d.old_price, d.price, d.image, d.valid_until,
        m.name AS merchant, c.id AS category_id, c.name AS category, dis.name AS district,
        COALESCE(ROUND(AVG(r.rating), 1), 0) AS avg_rating, COUNT(DISTINCT r.id) AS review_count,
        (SELECT COALESCE(SUM(oi.qty), 0) FROM order_items oi JOIN orders o ON o.id = oi.order_id
          WHERE oi.deal_id = d.id AND o.status <> 'Cancelled') AS bought,
        EXISTS (SELECT 1 FROM favorites f WHERE f.deal_id = d.id AND f.user_id = :uid) AS is_fav
    FROM deals d
    JOIN merchants m ON m.id = d.merchant_id
    JOIN categories c ON c.id = d.category_id
    JOIN districts dis ON dis.id = d.district_id
    LEFT JOIN reviews r ON r.deal_id = d.id";

const DEAL_GROUP = ' GROUP BY d.id, m.name, c.id, c.name, dis.name';

function run(string $sql, array $params = []): PDOStatement {
    global $pdo;
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st;
}

// count rows, then work out how many pages there are and which one to show
function page_info(string $countSql, array $params, int $perPage, $wanted): array {
    $total = (int) run($countSql, $params)->fetchColumn();
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, (int) $wanted), $pages);
    return ['total' => $total, 'pages' => $pages, 'page' => $page, 'offset' => ($page - 1) * $perPage];
}

/* ---------- users ---------- */

function email_taken(string $email): bool {
    return (bool) run('SELECT 1 FROM users WHERE lower(email) = ?', [$email])->fetchColumn();
}

function create_user(string $first, string $last, string $email, string $hash, string $phone, ?string $dob): int {
    return (int) run('INSERT INTO users (first_name, last_name, email, password_hash, phone, dob) VALUES (?, ?, ?, ?, ?, ?) RETURNING id',
        [$first, $last, $email, $hash, $phone, $dob])->fetchColumn();
}

function find_login(string $email): ?array {
    return run('SELECT id, password_hash FROM users WHERE lower(email) = ?', [$email])->fetch() ?: null;
}

function find_user(int $id): ?array {
    return run('SELECT id, first_name, last_name, email, role, phone, dob, created_at FROM users WHERE id = ?', [$id])->fetch() ?: null;
}

function password_hash_of(int $id): string {
    return (string) run('SELECT password_hash FROM users WHERE id = ?', [$id])->fetchColumn();
}

function update_profile(int $id, string $first, string $last, string $phone, ?string $dob): void {
    run('UPDATE users SET first_name = ?, last_name = ?, phone = ?, dob = ? WHERE id = ?', [$first, $last, $phone, $dob, $id]);
}

function set_password(int $id, string $hash): void {
    run('UPDATE users SET password_hash = ? WHERE id = ?', [$hash, $id]);
}

function delete_user(int $id): void {
    run('DELETE FROM users WHERE id = ?', [$id]);
}

// four tables counted in one query
function profile_stats(int $id): array {
    return run("SELECT (SELECT COUNT(*) FROM orders WHERE user_id = :u) AS orders,
            (SELECT COALESCE(SUM(total), 0) FROM orders WHERE user_id = :u AND status <> 'Cancelled') AS spent,
            (SELECT COUNT(*) FROM favorites WHERE user_id = :u) AS favs,
            (SELECT COUNT(*) FROM reviews WHERE user_id = :u) AS reviews", ['u' => $id])->fetch();
}

/* ---------- categories, districts ---------- */

// categories with the number of active deals, for the menu bar
function categories_with_counts(): array {
    return run('SELECT c.id, c.name, c.icon, COUNT(d.id) AS deals
        FROM categories c LEFT JOIN deals d ON d.category_id = c.id AND d.valid_until >= current_date
        GROUP BY c.id ORDER BY c.sort_order')->fetchAll();
}

function categories(): array {
    return run('SELECT id, name, icon FROM categories ORDER BY sort_order')->fetchAll();
}

function districts(): array {
    return run('SELECT id, name FROM districts ORDER BY name')->fetchAll();
}

/* ---------- deals ---------- */

// search page and JSON endpoint: text, category, district, max price, min rating, sorting, pagination
function search_deals(array $in, int $uid): array {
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

    $inner = DEAL_SELECT . ' WHERE ' . implode(' AND ', $where) . DEAL_GROUP . ($having ? ' HAVING ' . implode(' AND ', $having) : '');
    $params['uid'] = $uid;

    $p = page_info("SELECT COUNT(*) FROM ($inner) t", $params, PAGE_SIZE, $in['page'] ?? 1);
    $deals = run("$inner ORDER BY $sort LIMIT " . PAGE_SIZE . ' OFFSET ' . $p['offset'], $params)->fetchAll();
    return ['deals' => $deals, 'total' => $p['total'], 'page' => $p['page'], 'pages' => $p['pages']];
}

// home page rows: active deals, optionally only some categories; $order comes from a fixed list in index.php
function top_deals(int $uid, array $cats, string $order, int $limit): array {
    $params = ['uid' => $uid];
    $where = 'd.valid_until >= current_date';
    if ($cats) {
        $marks = [];
        foreach ($cats as $i => $c) {
            $marks[] = ":c$i";
            $params["c$i"] = $c;
        }
        $where .= ' AND d.category_id IN (' . implode(', ', $marks) . ')';
    }
    return run(DEAL_SELECT . " WHERE $where" . DEAL_GROUP . " ORDER BY $order LIMIT $limit", $params)->fetchAll();
}

function get_deal(int $id, int $uid): ?array {
    return run(DEAL_SELECT . ' WHERE d.id = :id' . DEAL_GROUP, ['id' => $id, 'uid' => $uid])->fetch() ?: null;
}

function deal_details(int $id): array {
    return run('SELECT d.description, d.features, d.conditions, m.address, m.phone
        FROM deals d JOIN merchants m ON m.id = d.merchant_id WHERE d.id = ?', [$id])->fetch();
}

function related_deals(string $category, int $id, int $uid): array {
    return run(DEAL_SELECT . ' WHERE d.category_id = :cat AND d.id <> :id AND d.valid_until >= current_date' . DEAL_GROUP . ' ORDER BY bought DESC LIMIT 4',
        ['cat' => $category, 'id' => $id, 'uid' => $uid])->fetchAll();
}

function favorite_deals(int $uid): array {
    return run(DEAL_SELECT . ' JOIN favorites fv ON fv.deal_id = d.id AND fv.user_id = :uid' . DEAL_GROUP . ', fv.created_at ORDER BY fv.created_at DESC',
        ['uid' => $uid])->fetchAll();
}

function deal_exists(int $id): bool {
    return (bool) run('SELECT 1 FROM deals WHERE id = ?', [$id])->fetchColumn();
}

// true / false when the deal exists, null when it does not
function deal_is_active(int $id): ?bool {
    $v = run('SELECT valid_until >= current_date FROM deals WHERE id = ?', [$id])->fetchColumn();
    return $v === false ? null : (bool) $v;
}

/* ---------- reviews ---------- */

// only people who booked the deal (and did not cancel) can review it
function user_bought_deal(int $dealId, int $uid): bool {
    return (bool) run("SELECT EXISTS (SELECT 1 FROM order_items oi JOIN orders o ON o.id = oi.order_id
        WHERE oi.deal_id = ? AND o.user_id = ? AND o.status <> 'Cancelled')", [$dealId, $uid])->fetchColumn();
}

function get_review(int $dealId, int $uid): ?array {
    return run('SELECT * FROM reviews WHERE deal_id = ? AND user_id = ?', [$dealId, $uid])->fetch() ?: null;
}

// a second review from the same user updates the first one (UNIQUE deal_id + user_id)
function save_review(int $dealId, int $uid, int $rating, string $comment): void {
    run('INSERT INTO reviews (deal_id, user_id, rating, comment) VALUES (?, ?, ?, ?)
        ON CONFLICT (deal_id, user_id) DO UPDATE SET rating = EXCLUDED.rating, comment = EXCLUDED.comment, created_at = now()',
        [$dealId, $uid, $rating, $comment]);
}

// the owner can delete their review, an admin can delete any; returns false when nothing was deleted
function delete_review(int $reviewId, int $dealId, int $uid, bool $isAdmin): bool {
    return run('DELETE FROM reviews WHERE id = ? AND deal_id = ? AND (user_id = ? OR ?)',
        [$reviewId, $dealId, $uid, $isAdmin ? 'true' : 'false'])->rowCount() > 0;
}

function deal_reviews(int $dealId): array {
    return run('SELECT r.id, r.rating, r.comment, r.created_at, r.user_id, u.first_name, u.last_name
        FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.deal_id = ? ORDER BY r.created_at DESC', [$dealId])->fetchAll();
}

/* ---------- favorites and cart ---------- */

// removes the deal from favorites if it is there; returns false when it was not
function remove_favorite(int $uid, int $dealId): bool {
    return run('DELETE FROM favorites WHERE user_id = ? AND deal_id = ?', [$uid, $dealId])->rowCount() > 0;
}

function add_favorite(int $uid, int $dealId): void {
    run('INSERT INTO favorites (user_id, deal_id) VALUES (?, ?)', [$uid, $dealId]);
}

function cart_count(int $uid): int {
    return (int) run('SELECT COALESCE(SUM(qty), 0) FROM cart_items WHERE user_id = ?', [$uid])->fetchColumn();
}

function cart_items(int $uid): array {
    return run('SELECT d.id, d.title, d.price, d.image, d.valid_until, m.name AS merchant, c.qty
        FROM cart_items c JOIN deals d ON d.id = c.deal_id JOIN merchants m ON m.id = d.merchant_id
        WHERE c.user_id = ? ORDER BY d.title', [$uid])->fetchAll();
}

// "add" increases the quantity (never above 10), "set" replaces it
function cart_put(int $uid, int $dealId, int $qty, bool $add): void {
    $update = $add ? 'LEAST(10, cart_items.qty + EXCLUDED.qty)' : 'EXCLUDED.qty';
    run("INSERT INTO cart_items (user_id, deal_id, qty) VALUES (:u, :d, :q) ON CONFLICT (user_id, deal_id) DO UPDATE SET qty = $update",
        ['u' => $uid, 'd' => $dealId, 'q' => $qty]);
}

function cart_remove(int $uid, int $dealId): void {
    run('DELETE FROM cart_items WHERE user_id = ? AND deal_id = ?', [$uid, $dealId]);
}

function cart_totals(int $uid): array {
    return run('SELECT COALESCE(SUM(c.qty), 0) AS count, COALESCE(SUM(c.qty * d.price), 0) AS total
        FROM cart_items c JOIN deals d ON d.id = c.deal_id WHERE c.user_id = ?', [$uid])->fetch();
}

/* ---------- bookings ---------- */

function cart_for_checkout(int $uid): array {
    return run('SELECT d.id, d.title, d.price, d.valid_until, c.qty FROM cart_items c JOIN deals d ON d.id = c.deal_id WHERE c.user_id = ? ORDER BY d.id', [$uid])->fetchAll();
}

// the order, its items, the coupon codes and the emptied cart are saved together or not at all
function create_booking(int $uid, array $f, array $items): int {
    global $pdo;
    $pdo->beginTransaction();
    try {
        $total = 0;
        foreach ($items as $i) $total += $i['price'] * $i['qty'];   // price comes from the database, not from the browser
        $orderId = (int) run('INSERT INTO orders (user_id, usage_date, usage_time, people, phone, comment, payment, total) VALUES (?, ?, ?, ?, ?, ?, ?, ?) RETURNING id',
            [$uid, $f['date'], $f['time'], $f['people'], $f['phone'], $f['comment'], $f['payment'], $total])->fetchColumn();
        $addItem = $pdo->prepare('INSERT INTO order_items (order_id, deal_id, title, price, qty) VALUES (?, ?, ?, ?, ?) RETURNING id');
        $addCode = $pdo->prepare('INSERT INTO coupon_codes (order_item_id, code) VALUES (?, ?)');
        foreach ($items as $i) {
            $addItem->execute([$orderId, $i['id'], $i['title'], $i['price'], $i['qty']]);
            $itemId = (int) $addItem->fetchColumn();
            for ($n = 0; $n < $i['qty']; $n++) {
                $addCode->execute([$itemId, 'CHK-' . strtoupper(bin2hex(random_bytes(4)))]);
            }
        }
        run('DELETE FROM cart_items WHERE user_id = ?', [$uid]);
        $pdo->commit();
        return $orderId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// one booking: the owner or an admin, nobody else
function get_order(int $id, int $uid, bool $isAdmin): ?array {
    return run('SELECT o.*, u.first_name, u.last_name, u.email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ? AND (o.user_id = ? OR ?)',
        [$id, $uid, $isAdmin ? 'true' : 'false'])->fetch() ?: null;
}

function order_items(int $orderId): array {
    return run('SELECT id, title, price, qty, deal_id FROM order_items WHERE order_id = ? ORDER BY id', [$orderId])->fetchAll();
}

function order_coupons(int $orderId): array {
    return run('SELECT cc.order_item_id, cc.code, cc.redeemed FROM coupon_codes cc JOIN order_items oi ON oi.id = cc.order_item_id
        WHERE oi.order_id = ? ORDER BY cc.id', [$orderId])->fetchAll();
}

// my bookings, with the deal names joined into one text; optional status filter, 5 per page
function user_orders(int $uid, string $status, $page): array {
    $where = 'o.user_id = :u';
    $params = ['u' => $uid];
    if (in_array($status, ['Pending', 'Confirmed', 'Completed', 'Cancelled'], true)) {
        $where .= ' AND o.status = :s';
        $params['s'] = $status;
    }
    $p = page_info("SELECT COUNT(*) FROM orders o WHERE $where", $params, 5, $page);
    $p['rows'] = run("SELECT o.id, o.status, o.usage_date, o.usage_time, o.total, o.created_at,
            string_agg(oi.title || ' × ' || oi.qty, ', ' ORDER BY oi.id) AS items
        FROM orders o LEFT JOIN order_items oi ON oi.order_id = o.id
        WHERE $where GROUP BY o.id ORDER BY o.created_at DESC LIMIT 5 OFFSET " . $p['offset'], $params)->fetchAll();
    return $p;
}

// only the user's own booking, and only while it is not finished
function cancel_order(int $id, int $uid): bool {
    return run("UPDATE orders SET status = 'Cancelled' WHERE id = ? AND user_id = ? AND status IN ('Pending', 'Confirmed')", [$id, $uid])->rowCount() > 0;
}

/* ---------- contact messages ---------- */

function add_message(?int $uid, string $name, string $email, string $subject, string $message): void {
    run('INSERT INTO messages (user_id, name, email, subject, message) VALUES (?, ?, ?, ?, ?)', [$uid, $name, $email, $subject, $message]);
}

function all_messages(): array {
    return run('SELECT m.*, u.email AS account FROM messages m LEFT JOIN users u ON u.id = m.user_id ORDER BY m.created_at DESC')->fetchAll();
}

function delete_message(int $id): void {
    run('DELETE FROM messages WHERE id = ?', [$id]);
}

/* ---------- admin: dashboard ---------- */

function dashboard_totals(): array {
    return run("SELECT (SELECT COUNT(*) FROM users) AS users, (SELECT COUNT(*) FROM deals) AS deals, (SELECT COUNT(*) FROM orders) AS orders,
        (SELECT COALESCE(SUM(total), 0) FROM orders WHERE status <> 'Cancelled') AS revenue, (SELECT COUNT(*) FROM messages) AS messages")->fetch();
}

function orders_by_status(): array {
    return run('SELECT status, COUNT(*) AS n, COALESCE(SUM(total), 0) AS sum FROM orders GROUP BY status ORDER BY n DESC')->fetchAll();
}

function recent_orders(): array {
    return run('SELECT o.id, o.total, o.status, o.created_at, u.first_name, u.last_name
        FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC LIMIT 6')->fetchAll();
}

/* ---------- admin: reports ---------- */

// JOIN of 4 tables + SUM + GROUP BY
function report_revenue_by_category(): array {
    return run("SELECT c.name, c.icon, COUNT(DISTINCT o.id) AS orders, SUM(oi.qty) AS coupons, SUM(oi.qty * oi.price) AS revenue
        FROM order_items oi
        JOIN orders o ON o.id = oi.order_id AND o.status <> 'Cancelled'
        JOIN deals d ON d.id = oi.deal_id
        JOIN categories c ON c.id = d.category_id
        GROUP BY c.id ORDER BY revenue DESC")->fetchAll();
}

// date-based, COUNT + SUM + AVG + MAX
function report_last_months(): array {
    return run("SELECT to_char(date_trunc('month', created_at), 'Mon YYYY') AS month, COUNT(*) AS orders,
            SUM(total) AS revenue, ROUND(AVG(total)) AS avg_order, MAX(total) AS biggest
        FROM orders WHERE status <> 'Cancelled' AND created_at >= date_trunc('month', now()) - interval '5 months'
        GROUP BY date_trunc('month', created_at) ORDER BY date_trunc('month', created_at)")->fetchAll();
}

// GROUP BY + HAVING: merchants with at least 5 coupons sold
function report_top_merchants(): array {
    return run("SELECT m.name, COUNT(DISTINCT d.id) AS deals, SUM(oi.qty) AS coupons, SUM(oi.qty * oi.price) AS revenue
        FROM merchants m
        JOIN deals d ON d.merchant_id = m.id
        JOIN order_items oi ON oi.deal_id = d.id
        JOIN orders o ON o.id = oi.order_id AND o.status <> 'Cancelled'
        GROUP BY m.id HAVING SUM(oi.qty) >= 5 ORDER BY revenue DESC LIMIT 8")->fetchAll();
}

// LEFT JOIN: deals that nobody has booked yet
function report_unsold_deals(): array {
    return run('SELECT d.id, d.title, m.name AS merchant, d.price
        FROM deals d JOIN merchants m ON m.id = d.merchant_id
        LEFT JOIN order_items oi ON oi.deal_id = d.id
        WHERE oi.id IS NULL ORDER BY d.created_at DESC')->fetchAll();
}

// subquery: customers who spent more than the average customer
function report_big_spenders(): array {
    return run("SELECT u.first_name, u.last_name, u.email, COUNT(o.id) AS orders, SUM(o.total) AS spent
        FROM users u JOIN orders o ON o.user_id = u.id AND o.status <> 'Cancelled'
        GROUP BY u.id
        HAVING SUM(o.total) > (SELECT AVG(per_user) FROM (SELECT SUM(total) AS per_user FROM orders WHERE status <> 'Cancelled' GROUP BY user_id) x)
        ORDER BY spent DESC")->fetchAll();
}

// date-based: deals that expire in the next 30 days
function report_expiring_deals(): array {
    return run('SELECT d.id, d.title, d.valid_until, d.valid_until - current_date AS days_left
        FROM deals d WHERE d.valid_until BETWEEN current_date AND current_date + 30 ORDER BY d.valid_until')->fetchAll();
}

// AVG + COUNT + HAVING with two conditions
function report_best_rated(): array {
    return run('SELECT d.id, d.title, m.name AS merchant, ROUND(AVG(r.rating), 2) AS rating, COUNT(r.id) AS reviews
        FROM deals d JOIN merchants m ON m.id = d.merchant_id JOIN reviews r ON r.deal_id = d.id
        GROUP BY d.id, m.name HAVING COUNT(r.id) >= 2 AND AVG(r.rating) >= 4 ORDER BY rating DESC, reviews DESC LIMIT 5')->fetchAll();
}

// statistics by district and payment method
function report_by_district(): array {
    return run("SELECT dis.name AS district, o.payment, COUNT(DISTINCT o.id) AS orders, SUM(oi.qty * oi.price) AS revenue
        FROM order_items oi JOIN orders o ON o.id = oi.order_id JOIN deals d ON d.id = oi.deal_id JOIN districts dis ON dis.id = d.district_id
        WHERE o.status IN ('Confirmed', 'Completed') GROUP BY dis.name, o.payment ORDER BY revenue DESC LIMIT 10")->fetchAll();
}

/* ---------- admin: deals ---------- */

function admin_deals(string $q, string $cat, $page): array {
    $where = ['TRUE'];
    $params = [];
    if ($q !== '') {
        $where[] = '(d.title ILIKE :q OR m.name ILIKE :q)';
        $params['q'] = '%' . addcslashes($q, '%_\\') . '%';
    }
    if ($cat !== '') {
        $where[] = 'd.category_id = :cat';
        $params['cat'] = $cat;
    }
    $from = 'FROM deals d JOIN merchants m ON m.id = d.merchant_id JOIN categories c ON c.id = d.category_id WHERE ' . implode(' AND ', $where);
    $p = page_info("SELECT COUNT(*) $from", $params, 8, $page);
    $p['rows'] = run("SELECT d.id, d.title, d.price, d.old_price, d.image, d.valid_until, m.name AS merchant, c.name AS category,
            (SELECT COALESCE(SUM(oi.qty), 0) FROM order_items oi WHERE oi.deal_id = d.id) AS sold
        $from ORDER BY d.id DESC LIMIT 8 OFFSET " . $p['offset'], $params)->fetchAll();
    return $p;
}

function deal_row(int $id): ?array {
    return run('SELECT * FROM deals WHERE id = ?', [$id])->fetch() ?: null;
}

// $f holds the 11 form values in this order: title, merchant, category, district, old price, price, image, valid until, description, features, conditions
function save_deal(int $id, array $f): void {
    if ($id) {
        run('UPDATE deals SET title=?, merchant_id=?, category_id=?, district_id=?, old_price=?, price=?, image=?, valid_until=?, description=?, features=?, conditions=? WHERE id=?', [...$f, $id]);
    } else {
        run('INSERT INTO deals (title, merchant_id, category_id, district_id, old_price, price, image, valid_until, description, features, conditions) VALUES (?,?,?,?,?,?,?,?,?,?,?)', $f);
    }
}

// old bookings keep their own copy of the title and price
function delete_deal(int $id): void {
    run('DELETE FROM deals WHERE id = ?', [$id]);
}

/* ---------- admin: merchants ---------- */

function merchant_list(): array {
    return run('SELECT id, name FROM merchants ORDER BY name')->fetchAll();
}

function merchants_with_deals(): array {
    return run('SELECT m.*, COUNT(d.id) AS deals FROM merchants m LEFT JOIN deals d ON d.merchant_id = m.id GROUP BY m.id ORDER BY m.name')->fetchAll();
}

function get_merchant(int $id): ?array {
    return run('SELECT * FROM merchants WHERE id = ?', [$id])->fetch() ?: null;
}

function save_merchant(int $id, string $name, string $address, string $phone): void {
    if ($id) {
        run('UPDATE merchants SET name = ?, address = ?, phone = ? WHERE id = ?', [$name, $address, $phone, $id]);
    } else {
        run('INSERT INTO merchants (name, address, phone) VALUES (?, ?, ?)', [$name, $address, $phone]);
    }
}

// fails with a foreign key error while the merchant still has deals
function delete_merchant(int $id): void {
    run('DELETE FROM merchants WHERE id = ?', [$id]);
}

/* ---------- admin: bookings and users ---------- */

function admin_orders(string $status, string $q, string $from, $page): array {
    $where = ['TRUE'];
    $params = [];
    if (in_array($status, ['Pending', 'Confirmed', 'Completed', 'Cancelled'], true)) {
        $where[] = 'o.status = :s';
        $params['s'] = $status;
    }
    if ($q !== '') {
        $where[] = "(u.email ILIKE :q OR u.first_name || ' ' || u.last_name ILIKE :q OR o.id::text = :id)";
        $params['q'] = '%' . addcslashes($q, '%_\\') . '%';
        $params['id'] = $q;
    }
    if (valid_date($from)) {
        $where[] = 'o.created_at >= :from';
        $params['from'] = $from;
    }
    $base = 'FROM orders o JOIN users u ON u.id = o.user_id WHERE ' . implode(' AND ', $where);
    $p = page_info("SELECT COUNT(*) $base", $params, 10, $page);
    $p['rows'] = run("SELECT o.id, o.total, o.status, o.usage_date, o.created_at, u.first_name, u.last_name, u.email,
            (SELECT string_agg(oi.title || ' × ' || oi.qty, ', ') FROM order_items oi WHERE oi.order_id = o.id) AS items
        $base ORDER BY o.created_at DESC LIMIT 10 OFFSET " . $p['offset'], $params)->fetchAll();
    return $p;
}

function set_order_status(int $id, string $status): bool {
    return run('UPDATE orders SET status = ? WHERE id = ?', [$status, $id])->rowCount() > 0;
}

function delete_order(int $id): void {
    run('DELETE FROM orders WHERE id = ?', [$id]);
}

// users with their number of bookings and money spent
function admin_users(string $q, $page): array {
    $where = 'TRUE';
    $params = [];
    if ($q !== '') {
        $where = "(u.email ILIKE :q OR u.first_name || ' ' || u.last_name ILIKE :q)";
        $params['q'] = '%' . addcslashes($q, '%_\\') . '%';
    }
    $p = page_info("SELECT COUNT(*) FROM users u WHERE $where", $params, 10, $page);
    $p['rows'] = run("SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.role, u.created_at, COUNT(o.id) AS orders,
            COALESCE(SUM(o.total) FILTER (WHERE o.status <> 'Cancelled'), 0) AS spent
        FROM users u LEFT JOIN orders o ON o.user_id = u.id WHERE $where GROUP BY u.id ORDER BY u.id LIMIT 10 OFFSET " . $p['offset'], $params)->fetchAll();
    return $p;
}

function set_user_role(int $id, string $role): void {
    run('UPDATE users SET role = ? WHERE id = ?', [$role, $id]);
}
