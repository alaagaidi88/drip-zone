<?php
require_once 'config.php';

$orderNumber = $_SESSION['last_order'] ?? '';
if (!$orderNumber) {
    header('Location: index.php');
    exit;
}

// Fetch order details
$db = getDB();
$stmt = $db->prepare("SELECT o.*, (SELECT COALESCE(SUM(quantity),0) FROM order_items WHERE order_id = o.id) as item_count FROM orders o WHERE order_number = ?");
$stmt->execute([$orderNumber]);
$order = $stmt->fetch();

$pageTitle = 'Order Confirmed!';
if (!$order) { header('Location: index.php'); exit; }
?>
<?php include 'includes/header.php'; ?>

<main class="container">
  <div class="success-container">
    <div class="success-icon">🎉</div>
    <h1 class="success-title">ORDER PLACED!</h1>
    <p class="success-msg">Your fire fit is on its way 🔥</p>
    <p class="success-msg">We'll call you to confirm your order and delivery time.</p>

    <div class="order-number">
      ORDER: <?= htmlspecialchars($orderNumber) ?>
    </div>

    <?php if ($order): ?>
    <div style="background:var(--card);border:1px solid var(--border);border-radius:var(--radius);padding:1.5rem;text-align:left;margin-bottom:2rem;">
      <h3 style="font-family:var(--font-display);letter-spacing:2px;font-size:1.2rem;margin-bottom:1.25rem;">ORDER DETAILS</h3>

      <div style="display:flex;flex-direction:column;gap:8px;">
        <?php
        $rows = [
          ['👤 Name',     $order['customer_name']],
          ['📱 Phone',    $order['customer_phone']],
          ['📍 Address',  $order['customer_address'] . ', ' . $order['customer_city']],
          ['📦 Items',    $order['item_count'] . ' item(s)'],
          ['💵 Total',    formatPrice($order['total_amount'])],
          ['💳 Payment',  'Cash on Delivery'],
          ['📊 Status',   '⏳ Pending Confirmation'],
        ];
        foreach ($rows as [$label, $val]):
        ?>
        <div style="display:flex;gap:16px;padding:8px 0;border-bottom:1px solid var(--border);">
          <span style="font-size:0.75rem;font-weight:700;color:var(--muted);min-width:120px;text-transform:uppercase;letter-spacing:1px;"><?= $label ?></span>
          <span style="font-size:0.9rem;"><?= htmlspecialchars($val) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- What's next -->
    <div style="background:var(--card);border:1px solid rgba(0,255,136,0.2);border-radius:var(--radius);padding:1.5rem;text-align:left;margin-bottom:2rem;">
      <h3 style="font-family:var(--font-display);letter-spacing:2px;font-size:1.1rem;margin-bottom:1rem;color:var(--accent);">WHAT HAPPENS NEXT?</h3>
      <?php
      $steps = [
        ['📞', 'We call you', 'We\'ll call to confirm your order within a few hours'],
        ['📦', 'We pack it', 'Your order is carefully packed and dispatched'],
        ['🚚', 'We ship it', 'Delivery takes 3-5 business days'],
        ['💵', 'You pay', 'Pay cash when the package arrives at your door'],
      ];
      foreach ($steps as $i => [$icon, $title, $desc]):
      ?>
      <div style="display:flex;gap:12px;align-items:flex-start;margin-bottom:1rem;">
        <div style="background:var(--bg3);border:1px solid var(--border);border-radius:50%;width:36px;height:36px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1rem;"><?= $icon ?></div>
        <div>
          <div style="font-weight:700;font-size:0.9rem;margin-bottom:2px;"><?= $title ?></div>
          <div style="font-size:0.78rem;color:var(--muted);"><?= $desc ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <a href="index.php" class="cart-btn" style="display:inline-flex;font-size:1rem;padding:14px 32px;border-radius:100px;">
      🛍️ KEEP SHOPPING
    </a>
  </div>
</main>

<?php include 'includes/footer.php'; ?>
