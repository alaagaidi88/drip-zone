<?php // includes/footer.php ?>
<footer class="footer">
  <div class="footer-logo">DRIP<span>ZONE</span></div>
  <p class="footer-text">© <?= date('Y') ?> DRIP ZONE — All rights reserved &nbsp;|&nbsp; 💚 Cash on Delivery &nbsp;|&nbsp; 📦 Fast Shipping</p>
</footer>

<div class="toast" id="globalToast"></div>

<script src="js/app.js"></script>
<?php if (!empty($toastMessage)): ?>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    showToast("<?= htmlspecialchars($toastMessage) ?>", "<?= $toastType ?? 'success' ?>");
  });
</script>
<?php endif; ?>
</body>
</html>
