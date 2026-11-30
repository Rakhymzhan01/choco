</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div><a class="logo logo-light" href="<?= BASE ?>/index.php"><img src="<?= BASE ?>/images/logo.svg" alt="" width="30" height="30"><span>Choco</span></a>
      <p class="footer-text">Coupons and discounts at the best places in Almaty. A web programming student project.</p></div>
    <div><h4>Company</h4><ul><li><a href="<?= BASE ?>/about.php">About</a></li><li><a href="<?= BASE ?>/contact.php">Contact</a></li><li><a href="<?= BASE ?>/privacy.php">Privacy</a></li><li><a href="<?= BASE ?>/terms.php">Terms</a></li></ul></div>
    <div><h4>Customers</h4><ul><li><a href="<?= BASE ?>/deals.php">All deals</a></li><li><a href="<?= BASE ?>/profile.php">My account</a></li><li><a href="<?= BASE ?>/cart.php">Cart</a></li></ul></div>
    <div><h4>Follow us</h4><ul><li><a href="https://instagram.com" target="_blank" rel="noopener">Instagram</a></li><li><a href="https://t.me" target="_blank" rel="noopener">Telegram</a></li></ul></div>
  </div>
  <div class="footer-bottom"><div class="container">© 2026 Choco · Student Project by Yerassyl Kaiyrzhan</div></div>
</footer>
<div id="toasts" aria-live="polite"></div>
<script src="<?= BASE ?>/js/main.js"></script>
<script src="<?= BASE ?>/js/validate.js"></script>
<?php foreach ($scripts ?? [] as $s): ?><script src="<?= BASE ?>/js/<?= e($s) ?>.js"></script>
<?php endforeach; ?>
</body>
</html>
