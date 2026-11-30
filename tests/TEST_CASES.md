# Test cases

Run all of them with `bash tests/run_tests.sh http://localhost:8000` (needs the seed data). Result of the last run: **43 passed, 0 failed**.

| ID | Test | Type |
|----|------|------|
| TC-01 | name | Valid input |
| TC-01 | valid login reaches profile | Valid input |
| TC-02 | wrong password is rejected (stays on login) | Invalid input |
| TC-03 | empty login fields show errors | Missing data |
| TC-04 | logged-out visitor is sent to login | Valid input |
| TC-05 | POST without CSRF token is refused | Security / permissions |
| TC-06 | short password is rejected | Boundary / invalid |
| TC-07 | passwords that differ are rejected | Invalid input |
| TC-08 | duplicate email is rejected | Invalid input |
| TC-09 | invalid phone is rejected | Invalid input |
| TC-10 | valid registration redirects | Valid input |
| TC-11 | search finds deals by keyword | Valid input |
| TC-12 | search with no match is empty | Missing data |
| TC-13 | price filter works (max 5000) | Valid input |
| TC-14 | page 2 exists and is not page 1 | Valid input |
| TC-15 | page number far too high is clamped | Boundary / invalid |
| TC-16 | SQL injection in search is harmless | Security / permissions |
| TC-17 | deals table still exists after it | Valid input |
| TC-18 | SQL injection in sort is ignored | Security / permissions |
| TC-19 | XSS in deal id does not run | Security / permissions |
| TC-20 | XSS in a stored message is escaped | Security / permissions |
| TC-21 | password is stored hashed | Valid input |
| TC-22 | normal user cannot open admin | Security / permissions |
| TC-23 | normal user cannot open admin reports | Security / permissions |
| TC-24 | guest cannot use admin API | Security / permissions |
| TC-25 | user cannot change a booking status (API) | Security / permissions |
| TC-26 | admin can open admin | Valid input |
| TC-27 | admin can change booking status | Valid input |
| TC-28 | invalid status value is rejected | Invalid input |
| TC-29 | user cannot open someone else's booking | Security / permissions |
| TC-30 | add to cart | Valid input |
| TC-31 | quantity above 10 is rejected | Boundary / invalid |
| TC-32 | unknown deal is rejected | Invalid input |
| TC-33 | cart API refuses GET | Security / permissions |
| TC-34 | booking in the past is rejected | Invalid input |
| TC-35 | 0 people is rejected (boundary) | Boundary / invalid |
| TC-36 | missing phone is rejected | Missing data |
| TC-37 | valid booking redirects to the order | Valid input |
| TC-38 | cart is empty after booking | Missing data |
| TC-39 | unknown deal page gives 404 | Invalid input |
| TC-40 | deal page without id gives 404 | Missing data |
| TC-41 | email check API: taken email | Valid input |
| TC-42 | email check API: bad email | Invalid input |
| TC-43 | after logout profile is protected | Security / permissions |

## Errors and edge cases explained

1. **Double submit / race on registration.** Two people can register the same email at the same moment, after both passed the "email is free" check. The `UNIQUE` constraint on `users.email` stops the second insert, `register.php` catches the PostgreSQL error `23505` and shows "This email is already registered" instead of a crash.
2. **Checkout fails halfway.** The booking, its items, the coupon codes and the emptied cart are saved in one transaction in `checkout.php`. If anything throws, `rollBack()` runs, so there is never a booking without coupons or a cart that was emptied without a booking.
3. **A deal expires while it is in the cart.** `cart.php` marks it and hides the checkout button, and `checkout.php` checks again on the server, because the browser could be outdated. A visit date later than the deal's `valid_until` is also refused.
4. **Page number or sort value that does not exist.** `search.php` clamps the page number to the real range and only uses sort names from a fixed list, so `?page=999` or `?sort=price;DROP TABLE users` cannot break the query.
5. **Database is down / query error.** `includes/bootstrap.php` sets an exception handler: the real error goes to the server log, the visitor sees a plain "Something went wrong" page (or a JSON error for `/api/` calls).
