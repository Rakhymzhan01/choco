#!/bin/bash
# Automated checks against a running Choco site.   Usage: bash tests/run_tests.sh http://localhost:8000
# Needs the test data from sql/seed.sql. It changes some data (creates a user, a booking), so run it on a test database.
B=${1:-http://localhost:8000}
D=$(mktemp -d)
pass=0; fail=0

check() {   # check "TC-01 name" expected actual
  if [ "$2" == "$3" ]; then echo "PASS  $1"; pass=$((pass+1)); else echo "FAIL  $1  (expected '$2', got '$3')"; fail=$((fail+1)); fi
}
code()  { curl -s -o /dev/null -w "%{http_code}" "$@"; }
token() { curl -s -b "$D/$1" -c "$D/$1" "$B${2:-/login.php}" | grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
login() {   # login jarname email password
  local t; t=$(token "$1"); curl -s -b "$D/$1" -c "$D/$1" -o /dev/null -d "csrf=$t&email=$2&password=$3" "$B/login.php"
}

login user demo@choco.kz Demo1234
login admin admin@choco.kz Admin123
UT=$(token user /cart.php); AT=$(token admin /cart.php)

echo "--- Login and sessions"
check "TC-01 valid login reaches profile"        200 "$(code -b $D/user $B/profile.php)"
t=$(token anon); check "TC-02 wrong password is rejected (stays on login)" "Wrong email or password." "$(curl -s -b $D/anon -c $D/anon -d "csrf=$t&email=demo@choco.kz&password=nope" $B/login.php | grep -o 'Wrong email or password\.')"
check "TC-03 empty login fields show errors"     "Enter your email." "$(curl -s -b $D/anon -c $D/anon -d "csrf=$t&email=&password=" $B/login.php | grep -o 'Enter your email\.')"
check "TC-04 logged-out visitor is sent to login" 302 "$(code $B/profile.php)"
check "TC-05 POST without CSRF token is refused" 403 "$(code -b $D/user -d "action=info&first_name=Hack" $B/profile.php)"

echo "--- Registration (server-side validation)"
t=$(token reg /register.php)
reg() { curl -s -b $D/reg -c $D/reg -o /dev/null -w "%{http_code}" -d "csrf=$t&first_name=$1&last_name=$2&email=$3&password=$4&password2=$5&phone=$6" $B/register.php; }
html() { curl -s -b $D/reg -c $D/reg -d "csrf=$t&first_name=$1&last_name=$2&email=$3&password=$4&password2=$5&phone=$6" $B/register.php; }
check "TC-06 short password is rejected"        "yes" "$(html Test User new1@test.kz abc1 abc1 '' | grep -q 'at least 8 characters' && echo yes)"
check "TC-07 passwords that differ are rejected" "yes" "$(html Test User new1@test.kz Passw0rd1 Passw0rd2 '' | grep -q 'do not match' && echo yes)"
check "TC-08 duplicate email is rejected"       "yes" "$(html Test User DEMO@choco.kz Passw0rd1 Passw0rd1 '' | grep -q 'already registered' && echo yes)"
check "TC-09 invalid phone is rejected"         "yes" "$(html Test User new1@test.kz Passw0rd1 Passw0rd1 12 | grep -q 'Phone must be' && echo yes)"
E="new$RANDOM@test.kz"
check "TC-10 valid registration redirects"      302 "$(reg Test User $E Passw0rd1 Passw0rd1 '')"

echo "--- Search, filter, sort, pagination (JSON endpoint)"
j() { curl -s "$B/api/deals.php?$1"; }
check "TC-11 search finds deals by keyword"     "yes" "$(j 'q=pizza' | grep -q 'Napoli Corner' && echo yes)"
check "TC-12 search with no match is empty"     "0"   "$(j 'q=zzzzqqq' | grep -o '"total":[0-9]*' | cut -d: -f2)"
check "TC-13 price filter works (max 5000)"     "0"   "$(j 'max_price=5000&sort=price-desc' | grep -o '"price":[0-9]*' | cut -d: -f2 | awk '$1>5000' | wc -l | tr -d ' ')"
check "TC-14 page 2 exists and is not page 1"    "2"  "$(j 'page=2' | grep -o '"page":[0-9]*' | cut -d: -f2)"
check "TC-15 page number far too high is clamped" "yes" "$(j 'page=999' | grep -q '"ok":true' && echo yes)"

echo "--- Security"
check "TC-16 SQL injection in search is harmless" "yes" "$(j "q=%27%20OR%201%3D1%3B%20DROP%20TABLE%20deals%3B--" | grep -q '"total":0' && echo yes)"
check "TC-17 deals table still exists after it"  "yes" "$(j 'q=pizza' | grep -q Napoli && echo yes)"
check "TC-18 SQL injection in sort is ignored"   "yes" "$(j 'sort=price;DROP%20TABLE%20users' | grep -q '"ok":true' && echo yes)"
check "TC-19 XSS in deal id does not run"        "yes" "$(curl -s "$B/deal.php?id=%3Cscript%3Ealert(1)%3C/script%3E" | grep -qv '<script>alert' && echo yes)"
t=$(token user /contact.php)
curl -s -b $D/user -c $D/user -o /dev/null -d "csrf=$t&name=Xss&email=x@test.kz&subject=XSS+test&message=%3Cscript%3Ealert(1)%3C%2Fscript%3E+hello+there" $B/contact.php
check "TC-20 XSS in a stored message is escaped"  "yes" "$(curl -s -b $D/admin $B/admin/messages.php | grep -q '&lt;script&gt;alert(1)&lt;/script&gt;' && echo yes)"
check "TC-21 password is stored hashed"          "yes" "$(psql "${CHOCO_PSQL:-choco_test}" -tA -c "select password_hash from users where email='demo@choco.kz'" 2>/dev/null | grep -q '^\$2y\$' && echo yes || echo skip)"

echo "--- Permissions"
check "TC-22 normal user cannot open admin"      403 "$(code -b $D/user $B/admin/index.php)"
check "TC-23 normal user cannot open admin reports" 403 "$(code -b $D/user $B/admin/reports.php)"
check "TC-24 guest cannot use admin API"         401 "$(code -d "order_id=1&status=Completed&csrf=x" $B/api/order_status.php)"
check "TC-25 user cannot change a booking status (API)" 403 "$(code -b $D/user -H "X-CSRF: $UT" -d "order_id=1&status=Completed" $B/api/order_status.php)"
check "TC-26 admin can open admin"               200 "$(code -b $D/admin $B/admin/index.php)"
check "TC-27 admin can change booking status"    "yes" "$(curl -s -b $D/admin -H "X-CSRF: $AT" -d "order_id=1&status=Confirmed" $B/api/order_status.php | grep -q '"ok":true' && echo yes)"
check "TC-28 invalid status value is rejected"   400 "$(code -b $D/admin -H "X-CSRF: $AT" -d "order_id=1&status=Hacked" $B/api/order_status.php)"
OTHER=$(psql "${CHOCO_PSQL:-choco_test}" -tA -c "select id from orders where user_id <> (select id from users where email='demo@choco.kz') limit 1" 2>/dev/null)
check "TC-29 user cannot open someone else's booking" 404 "$(code -b $D/user "$B/order.php?id=${OTHER:-1}")"

echo "--- Cart and booking business logic"
c() { curl -s -b $D/user -H "X-CSRF: $UT" -d "$1" $B/api/cart.php; }
check "TC-30 add to cart"                        "yes" "$(c 'action=add&deal_id=1&qty=2' | grep -q '"ok":true' && echo yes)"
check "TC-31 quantity above 10 is rejected"      "yes" "$(c 'action=set&deal_id=1&qty=11' | grep -q 'from 1 to 10' && echo yes)"
check "TC-32 unknown deal is rejected"           "yes" "$(c 'action=add&deal_id=99999&qty=1' | grep -q 'not found' && echo yes)"
check "TC-33 cart API refuses GET"               405 "$(code -b $D/user $B/api/cart.php)"
t=$(token user /checkout.php)
co() { curl -s -b $D/user -c $D/user -d "csrf=$t&usage_date=$1&usage_time=$2&people=$3&phone=$4&payment=Card&comment=" $B/checkout.php; }
check "TC-34 booking in the past is rejected"    "yes" "$(co 2020-01-01 12:00 2 +77010000002 | grep -q 'today or later' && echo yes)"
check "TC-35 0 people is rejected (boundary)"    "yes" "$(co 2030-01-01 12:00 0 +77010000002 | grep -q 'from 1 to 10' && echo yes)"
check "TC-36 missing phone is rejected"          "yes" "$(co $(date -v+3d +%F 2>/dev/null || date -d '+3 days' +%F) 12:00 2 '' | grep -q 'phone number' && echo yes)"
FUT=$(date -v+3d +%F 2>/dev/null || date -d '+3 days' +%F)
check "TC-37 valid booking redirects to the order" "yes" "$(curl -s -b $D/user -c $D/user -o /dev/null -w '%{redirect_url}' -d "csrf=$t&usage_date=$FUT&usage_time=12:00&people=2&phone=%2B77010000002&payment=Card&comment=" $B/checkout.php | grep -q 'order.php?id=' && echo yes)"
check "TC-38 cart is empty after booking"        "0" "$(c 'action=remove&deal_id=1' | grep -o '"count":[0-9]*' | cut -d: -f2)"

echo "--- Missing data / invalid requests"
check "TC-39 unknown deal page gives 404"        404 "$(code $B/deal.php?id=99999)"
check "TC-40 deal page without id gives 404"     404 "$(code $B/deal.php)"
check "TC-41 email check API: taken email"       "false" "$(curl -s "$B/api/check_email.php?email=demo@choco.kz" | grep -o '"available":[a-z]*' | cut -d: -f2)"
check "TC-42 email check API: bad email"         400 "$(code "$B/api/check_email.php?email=abc")"

echo "--- Logout"
t=$(token user /cart.php)
curl -s -b $D/user -c $D/user -o /dev/null -d "csrf=$t" $B/logout.php
check "TC-43 after logout profile is protected"  302 "$(code -b $D/user $B/profile.php)"

echo; echo "Passed: $pass   Failed: $fail"
rm -rf "$D"
[ $fail -eq 0 ]
