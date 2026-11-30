<?php
require __DIR__ . '/includes/bootstrap.php';
$title = 'About';
$page = 'about';
include __DIR__ . '/includes/header.php';
?>
<section class="page-head"><div class="container"><h1>About Choco</h1><p>Your local marketplace for coupons and discounts</p></div></section>
<div class="container page-body">
  <h2>How it works</h2>
  <ol class="steps"><li><h3>Find a deal</h3><p>Search by category, district or price and open the offer you like.</p></li><li><h3>Book and pay</h3><p>Add coupons to the cart, choose the visit date and confirm the booking.</p></li><li><h3>Enjoy</h3><p>Show your coupon code at the venue and pay only the discounted price.</p></li></ol>
  <div class="prose">
    <h2>Our mission</h2>
    <p>Choco helps people in Almaty discover great places and helps local businesses reach new customers. Pools, spas, restaurants, clinics and beauty studios are all in one simple website.</p>
    <h2>Frequently asked questions</h2>
    <details><summary>How do I get my coupon?</summary><p>After you confirm a booking, the coupon codes appear on the confirmation page and later under "My bookings".</p></details>
    <details><summary>Can I cancel a booking?</summary><p>Yes. Bookings that are Pending or Confirmed can be cancelled from "My bookings".</p></details>
    <details><summary>Is this a real shop?</summary><p>No. Choco is a student web programming project, no real payments are processed.</p></details>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
