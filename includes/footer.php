</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div><h4>Company</h4><ul><li><a href="<?= BASE ?>/about.php">About Choco</a></li><li><a href="<?= BASE ?>/about.php">How it works</a></li><li><a href="<?= BASE ?>/contact.php">Contacts</a></li></ul></div>
    <div><h4>For customers</h4><ul><li><a href="<?= BASE ?>/deals.php">All deals</a></li><li><a href="<?= BASE ?>/contact.php">Feedback</a></li><li><a href="<?= BASE ?>/terms.php">Terms of use</a></li><li><a href="<?= BASE ?>/privacy.php">Privacy policy</a></li></ul></div>
    <div><h4>For partners</h4><ul><li><a href="<?= BASE ?>/contact.php?topic=partner">Place your offer on Choco</a></li></ul></div>
    <div><h4>We are on social media</h4>
      <div class="socials"><a href="https://instagram.com" target="_blank" rel="noopener" aria-label="Instagram">IG</a><a href="https://t.me" target="_blank" rel="noopener" aria-label="Telegram">TG</a><a href="https://tiktok.com" target="_blank" rel="noopener" aria-label="TikTok">TT</a><a href="https://youtube.com" target="_blank" rel="noopener" aria-label="YouTube">YT</a></div>
    </div>
  </div>
  <div class="footer-bottom"><div class="container footer-bottom-inner">
    <a class="logo logo-light" href="<?= BASE ?>/index.php"><img src="<?= BASE ?>/images/logo.svg" alt="" width="26" height="26"><span>Choco</span></a>
    <span>© 2026 Choco · Student Project by Yerassyl Kaiyrzhan</span>
  </div></div>
</footer>
<div id="toasts" aria-live="polite"></div>
<script src="<?= BASE ?>/js/main.js"></script>
<script src="<?= BASE ?>/js/validate.js"></script>
<?php foreach ($scripts ?? [] as $s): ?><script src="<?= BASE ?>/js/<?= e($s) ?>.js"></script>
<?php endforeach; ?>
</body>
</html>
