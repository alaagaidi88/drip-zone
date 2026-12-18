<?php
require_once 'config.php';

$cart        = getCart();
$subtotal    = getCartTotal();
$deliveryFee = ($subtotal >= FREE_DELIVERY_THRESHOLD || empty($cart)) ? 0 : DELIVERY_FEE;
$total       = $subtotal + $deliveryFee;

$pageTitle    = 'My Cart';
$toastMessage = $_SESSION['toast'] ?? '';
$toastType    = 'success';
unset($_SESSION['toast']);
?>
<?php include 'includes/header.php'; ?>

<div class="page-header">
  <div class="page-header-inner">
    <div class="breadcrumb"><a href="index.php">Shop</a> / Cart</div>
    <h1 class="page-title">MY CART</h1>
  </div>
</div>

<main class="container">
  <?php if (empty($cart)): ?>
  <div class="empty-state" style="padding:8rem 2rem;">
    <div class="icon">🛒</div>
    <h3>Your cart is empty</h3>
    <p style="margin-bottom:2rem;">Add some fire fits to get started!</p>
    <a href="index.php" class="cart-btn" style="display:inline-flex;">SHOP NOW →</a>
  </div>

  <?php else: ?>
  <div class="cart-layout">
    <div class="cart-items">
      <?php foreach ($cart as $key => $item): ?>
      <div class="cart-item">
        <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="cart-item-img">
        <div>
          <div class="cart-item-name"><?= htmlspecialchars($item['name']) ?></div>
          <div class="cart-item-variant">
            SIZE: <?= htmlspecialchars($item['size']) ?> &nbsp;|&nbsp; UNIT: <?= formatPrice($item['price']) ?>
          </div>

          <!-- Qty form: key + current qty stored as data attributes -->
          <form class="qty-ajax-form" data-key="<?= htmlspecialchars($key) ?>" style="display:flex;align-items:center;gap:8px;">
            <div class="qty-selector" style="margin:0;">
              <button type="button" class="qty-btn" data-qty="<?= max(1, $item['quantity'] - 1) ?>">−</button>
              <input type="text" class="qty-display" value="<?= $item['quantity'] ?>" readonly style="font-size:0.85rem;">
              <button type="button" class="qty-btn" data-qty="<?= min(10, $item['quantity'] + 1) ?>">+</button>
            </div>
          </form>

          <div class="cart-item-price" style="margin-top:10px;"><?= formatPrice($item['price'] * $item['quantity']) ?></div>
        </div>

        <!-- Remove button: key stored directly on button as data-key -->
        <button type="button" class="remove-btn" data-key="<?= htmlspecialchars($key) ?>" title="Remove item">✕</button>
      </div>
      <?php endforeach; ?>

      <a href="index.php" class="btn-secondary" style="width:fit-content;">← Continue Shopping</a>
    </div>

    <div class="cart-summary">
      <div class="summary-title">ORDER SUMMARY</div>

      <div class="summary-row">
        <span>Subtotal (<?= getCartCount() ?> items)</span>
        <span data-summary="subtotal"><?= formatPrice($subtotal) ?></span>
      </div>
      <div class="summary-row">
        <span>Delivery</span>
        <span data-summary="delivery" style="color:<?= $deliveryFee == 0 ? 'var(--accent)' : 'inherit' ?>">
          <?= $deliveryFee == 0 ? '✅ FREE' : formatPrice($deliveryFee) ?>
        </span>
      </div>
      <div data-summary="remaining" style="font-size:0.8rem;color:var(--muted);margin-bottom:12px">
        <?= $deliveryFee ? 'Add ' . formatPrice(FREE_DELIVERY_THRESHOLD - $subtotal) . ' more for free delivery' : '' ?>
      </div>

      <div class="summary-row total">
        <span>TOTAL</span>
        <span class="val" data-summary="total"><?= formatPrice($total) ?></span>
      </div>

      <div style="background:var(--bg3);border:1px solid var(--border);border-radius:8px;padding:12px;margin-top:1rem;display:flex;align-items:center;gap:10px;">
        <span style="font-size:1.5rem;">💵</span>
        <div>
          <div style="font-size:0.8rem;font-weight:700;">Cash on Delivery</div>
          <div style="font-size:0.7rem;color:var(--muted);">Pay when your order arrives</div>
        </div>
      </div>

      <a href="checkout.php" class="checkout-btn">CHECKOUT →</a>

      <div style="display:flex;justify-content:center;gap:1.5rem;margin-top:1.25rem;">
        <?php foreach (['🔒 Secure', '📦 Fast', '🔄 Returns'] as $badge): ?>
        <span style="font-size:0.65rem;color:var(--muted);text-align:center;"><?= $badge ?></span>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>
