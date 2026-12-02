---
title: Choco
emoji: 🎟️
colorFrom: yellow
colorTo: blue
sdk: docker
app_port: 7860
pinned: false
---

# Choco

Coupon and discount website for Almaty (end-term project, Web Programming). Users search deals, put them in a cart, book a visit and get coupon codes. Admins manage deals, merchants, users and bookings and see reports.

PHP (PDO), PostgreSQL, HTML, CSS and plain JavaScript. Author: Yerassyl Kaiyrzhan.

The course examples use MySQL, I used PostgreSQL. The SQL is standard apart from `ILIKE`, `date_trunc` and `string_agg`.

## Setup

Needs PHP 8+ with `pdo_pgsql` and PostgreSQL.

```bash
createdb choco
psql choco -f sql/schema.sql
psql choco -f sql/seed.sql
php -S localhost:8000
```

Then open http://localhost:8000. Running `schema.sql` again resets all data. Connection can be changed with the env variables `CHOCO_DSN`, `CHOCO_DB_USER`, `CHOCO_DB_PASSWORD` (and `CHOCO_BASE` if the site lives in a sub-folder).

Test accounts:

| Role  | Email           | Password |
|-------|-----------------|----------|
| User  | demo@choco.kz   | Demo1234 |
| Admin | admin@choco.kz  | Admin123 |

Tests: `bash tests/run_tests.sh http://localhost:8000` runs 43 checks (list and explanations in [tests/TEST_CASES.md](tests/TEST_CASES.md)). They create a user and a booking, so use a test database.

Deployment: SnapDeploy (free Docker hosting, no card). Deployed link: _to be added_.

- On snapdeploy.dev: sign in with GitHub, choose "Deploy from GitHub", pick this repository and the `main` branch. The `Dockerfile` is used as is; SnapDeploy passes the port in `PORT`. No environment variables are needed.
- Free containers sleep after about 15 minutes without visitors; the first visit after that shows a wake page for about a minute.

- `Dockerfile` builds one container with PHP 8.3 and PostgreSQL 15. `docker/start.sh` creates the database from `sql/schema.sql` and `sql/seed.sql` on every start, so each restart (or wake-up after sleep) is a fresh copy of the demo data. PostgreSQL listens only on a local socket.
- `docker/router.php` hides `sql/`, `tests/`, `includes/`, `docker/` and dotfiles from visitors.
- Run it locally: `docker build -t choco . && docker run -p 7860:7860 choco`, then open http://localhost:7860.
- Hugging Face Spaces also work (Docker SDK, which needs a paid account): `docker/deploy-hf.sh <user>/<space>`, then open `https://<user>-<space>.hf.space` directly, not inside the huggingface.co page.

## Where each requirement is done

### 1. Structure and functionality
- **Pages:** user side `index`, `deals`, `deal`, `cart`, `checkout`, `order`, `orders`, `favorites`, `profile`, `login`, `register`, `about`, `contact`, `privacy`, `terms` (all `.php` in the root); admin side in `admin/`: `index`, `reports`, `deals`, `deal_form`, `merchants`, `orders`, `users`, `messages`.
- **Header, navigation, footer:** `includes/header.php` and `includes/footer.php`, included by every page. The menu differs for guests, users and admins.
- **Design:** one stylesheet, `css/style.css`.
- **Search, filter, sort, pagination:** `deals.php` with `search_deals()` in `includes/queries.php` (text, category, district, max price, min rating, 6 sort orders, 6 deals per page). Admin lists and "My bookings" have their own filters and paging.
- **User / admin interfaces:** user pages use `require_login()`, everything in `admin/` goes through `includes/admin.php` which calls `require_admin()`.

### 2. HTML and CSS
- Semantic tags (`header`, `nav`, `main`, `section`, `article`, `aside`, `footer`), one `h1` per page.
- Reusable classes in `css/style.css`: `.btn`, `.card`, `.field`, `.table`, `.panel`, `.alert`, `.pagination`. Colors and sizes are CSS variables in `:root`.
- Responsive with media queries and a burger menu (`js/main.js`).
- Forms: every input has a `label`, error messages use `role="alert"`, icon buttons have `aria-label`, there is a skip link.
- Images have `alt` text, tables for bookings/admin data, lists for features and coupon codes.

### 3. PHP
- **Register, login, logout, profile:** `register.php`, `login.php`, `logout.php`, `profile.php` (edit data, change password, delete account).
- **Validation and errors:** validators in `includes/bootstrap.php` (`valid_email`, `valid_phone`, ...). Each form collects `$errors` and shows them under the fields.
- **Data from the database:** all pages read from PostgreSQL.
- **CRUD:**
  - deals: `admin/deals.php`, `admin/deal_form.php`
  - merchants: `admin/merchants.php`
  - users: register / profile / delete account, and `admin/users.php` (role, delete)
  - bookings: created in `checkout.php`, read in `orders.php` and `order.php`, cancelled in `orders.php`, status and delete in `admin/orders.php`
  - reviews: `deal.php`; cart and favorites: `api/cart.php`, `api/favorite.php`; messages: `contact.php` and `admin/messages.php`
- **Sessions and roles:** `includes/bootstrap.php` (`session_start`, `current_user()`, `require_login()`, `require_admin()`); roles are `user` and `admin` in `users.role`.
- **Business logic (`checkout.php` and others):** price is taken from the database, visit date must be today to +90 days and not after the deal expires, expired deals can't be bought, one unique code per coupon, only buyers can review a deal, only Pending/Confirmed bookings can be cancelled, an admin can't delete or demote themselves.
- **Invalid requests and DB errors:** 404 for unknown deals and bookings, 403/401/405 for forbidden or wrong requests, unique and foreign-key errors are caught (`23505`, `23503`) and shown as messages, other exceptions go to `fail_server()` in `bootstrap.php` (logged, visitor sees a short message).

### 4. Database and SQL
All SQL is in one file, `includes/queries.php`, one function per query (for example `search_deals()`, `create_booking()`, `report_unsold_deals()`). The pages only call these functions.

Schema in `sql/schema.sql`, data in `sql/seed.sql` (30 users, 20 deals, 19 merchants, 130 bookings, 64 reviews, etc.).

- **12 tables:** `users`, `categories`, `districts`, `merchants`, `deals`, `reviews`, `favorites`, `cart_items`, `orders`, `order_items`, `coupon_codes`, `messages`.
- **Keys and constraints:** primary and foreign keys (with `CASCADE`, `SET NULL` or `RESTRICT` as needed), `UNIQUE` on email / coupon code / one review per user per deal, `CHECK` on role, status, rating, quantity and `price < old_price`.
- **INSERT / SELECT / UPDATE / DELETE:** all four are used by the forms listed above.
- **Queries:**
  - JOIN of several tables: `DEAL_SELECT` in `includes/queries.php` (deals, merchants, categories, districts)
  - LEFT JOIN: same query (reviews), the "deals nobody booked" report, category counts on the home page
  - subqueries: `bought` and `is_fav` in `DEAL_SELECT`, "customers above average" report, totals on `admin/index.php`
  - COUNT, AVG, SUM, MAX: ratings, "last 6 months" report
  - GROUP BY / HAVING: "top merchants" and "best rated deals" reports, min-rating filter
  - several filters plus sorting: `search_deals()`, admin bookings filter
  - date-based: "last 6 months" (`date_trunc`), "expiring in 30 days"
  - 3+ queries joining tables with aggregates: revenue by category, top merchants, revenue by district and payment, best rated deals, last 6 months

  The eight reports are in `admin/reports.php`.
- **Transaction:** `create_booking()` in `includes/queries.php` (called from `checkout.php`) saves the order, items, coupon codes and empties the cart in one `beginTransaction()` / `commit()`, with `rollBack()` on error.

### 5. JavaScript (`js/`)
- `deals.js`: live search, filters, sorting and paging without reload.
- `main.js`: add to cart and favorite buttons, toasts, `confirm()` dialogs (forms with `data-confirm`), burger menu.
- `cart.js`: change quantity / remove item, totals update in the page.
- `validate.js`: client-side validation of all forms.
- `contact.js`: sends the contact form with fetch, character counter.
- `admin.js`: change booking status in the table.

### 6. AJAX and JSON
- Fetch is used for: deal search, cart, favorites, email check on register, contact form, booking status.
- JSON endpoints in `api/`: `deals.php`, `cart.php`, `favorite.php`, `check_email.php`, `order_status.php`. Answers look like `{"ok":true,...}` or `{"ok":false,"error":"..."}` with the matching HTTP status.
- Loading and results: deals page shows "Loading...", an empty-state block for 0 results and an error toast if the request fails; buttons are disabled while waiting; the register form shows "Checking..." for the email.
- Page parts that update without reload: deal grid and pager, cart total and badge, hearts, booking status.

### 7. Security
- **Prepared statements:** every query with user input uses PDO `prepare()` with real (non-emulated) prepares. Sort order, status and page size come from fixed lists.
- **Passwords:** `password_hash()` and `password_verify()`.
- **Validation:** server-side checks on every form, `filter_var` for ids, length limits.
- **XSS:** output goes through `e()` (`htmlspecialchars`).
- **Permissions on the server:** `require_login()` / `require_admin()` on pages and APIs, role read from the database on each request.
- **Other users' data:** `order.php` only returns your own booking (404 otherwise); cancel and delete-review check the owner in the SQL `WHERE`; cart and favorites use the session user id.
- **Sessions:** `session_regenerate_id()` on login, register and password change, `HttpOnly` + `SameSite` cookie, logout is a POST that clears the session, login is blocked for a minute after 5 wrong tries.
- **CSRF:** token in every POST form and in the `X-CSRF` header of fetch calls (`csrf_check()`).
- **Testing:** SQL injection, XSS, missing token and unauthorized requests are in `tests/run_tests.sh`.

### 8. Testing
43 test cases (valid, invalid, missing data, boundary, business logic, permissions) in `tests/run_tests.sh`, listed in `tests/TEST_CASES.md` together with 5 edge cases and how they are handled.

### 9. Submission
Source code in this repo, database in `sql/`, images in `images/` (deal photos are public domain, sources listed in `images/deals/CREDITS.md`; no external libraries), setup and test accounts above, history in git.
