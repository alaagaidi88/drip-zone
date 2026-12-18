<?php
require_once 'config.php';

// Redirect if cart is empty
$cart = getCart();
if (empty($cart)) {
    header('Location: cart.php');
    exit;
}

$subtotal = getCartTotal();
$deliveryFee = $subtotal >= FREE_DELIVERY_THRESHOLD ? 0 : DELIVERY_FEE;
$total = $subtotal + $deliveryFee;

$errors = [];
$formData = [
    'name'    => '',
    'phone'   => '',
    'address' => '',
    'city'    => '',
    'notes'   => '',
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $formData['name']    = trim($_POST['customer_name'] ?? '');
    $formData['phone']   = trim($_POST['customer_phone'] ?? '');
    $formData['address'] = trim($_POST['customer_address'] ?? '');
    $formData['city']    = trim($_POST['customer_city'] ?? '');
    $formData['notes']   = trim($_POST['notes'] ?? '');

    // Validate
    if (strlen($formData['name']) < 3) $errors[] = 'Full name must be at least 3 characters.';
    if (!preg_match('/^[0-9+\s\-()]{8,15}$/', $formData['phone'])) $errors[] = 'Please enter a valid phone number.';
    if (strlen($formData['address']) < 5) $errors[] = 'Please enter your full delivery address.';
    if (strlen($formData['city']) < 2) $errors[] = 'Please enter your city.';

    if (strlen($formData['name']) > 100 || strlen($formData['city']) > 50 ||
        strlen($formData['address']) > 500 || strlen($formData['notes']) > 1000) {
        $errors[] = 'Please shorten the delivery information.';
    }
    if (!preg_match('/^(?:216)?[0-9]{8}$/', preg_replace('/\D/', '', $formData['phone']))) {
        $errors[] = 'Use an eight-digit Tunisian number, optionally with +216.';
    }

    if (empty($errors)) {
        $db = getDB();
        try {
            $db->beginTransaction();
            $orderNumber = 'DZ-' . strtoupper(bin2hex(random_bytes(8)));
            // Lock in a consistent order. A failed line rolls back the whole basket.
            ksort($cart);
            $reserve = $db->prepare('UPDATE products SET stock = stock - ?
                WHERE id = ? AND stock >= ? AND price = ?');
            foreach ($cart as $item) {
                $reserve->execute([$item['quantity'], $item['id'], $item['quantity'], $item['price']]);
                if ($reserve->rowCount() !== 1) {
                    throw new DomainException('Stock or price changed for ' . $item['name'] . '. Please review your cart.');
                }
            }

            // Insert order
            $stmt = $db->prepare("
                INSERT INTO orders (user_id, order_number, customer_name, customer_phone, customer_address, customer_city, total_amount, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_SESSION['user_id'] ?? null,
                $orderNumber,
                $formData['name'],
                $formData['phone'],
                $formData['address'],
                $formData['city'],
                $total,
                $formData['notes'],
            ]);
            $orderId = $db->lastInsertId();

            // Insert order items
            $itemStmt = $db->prepare("
                INSERT INTO order_items (order_id, product_id, product_name, size, quantity, unit_price, subtotal)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($cart as $item) {
                $itemStmt->execute([
                    $orderId,
                    $item['id'],
                    $item['name'],
                    $item['size'],
                    $item['quantity'],
                    $item['price'],
                    $item['price'] * $item['quantity'],
                ]);
            }
            $db->commit();
            $_SESSION['cart'] = [];
            $_SESSION['last_order'] = $orderNumber;
            header('Location: order_success.php');
            exit;
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            $errors[] = $e instanceof DomainException ? $e->getMessage() : 'Order not saved. Please try again.';
        }
    }
}

$pageTitle = 'Checkout';
?>
<?php include 'includes/header.php'; ?>

<div class="page-header">
  <div class="page-header-inner">
    <div class="breadcrumb"><a href="index.php">Shop</a> / <a href="cart.php">Cart</a> / Checkout</div>
    <h1 class="page-title">CHECKOUT</h1>
  </div>
</div>

<main class="container">
  <div class="checkout-layout">

    <!-- Checkout Form -->
    <div>
      <?php if (!empty($errors)): ?>
      <div class="error-msg" style="margin-bottom:1.5rem;">
        <?php foreach ($errors as $err): ?>
        <div>⚠️ <?= htmlspecialchars($err) ?></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <form method="POST" id="checkoutForm"><input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
        <input type="hidden" name="place_order" value="1">

        <!-- Delivery Info -->
        <div class="checkout-form">
          <h3 class="form-title">📍 DELIVERY INFO</h3>

          <div class="form-group">
            <label>Full Name *</label>
            <input type="text" name="customer_name" id="customer_name"
              value="<?= htmlspecialchars($formData['name']) ?>"
              placeholder="Your full name" required>
          </div>

          <div class="form-group">
            <label>Phone Number *</label>
            <input type="tel" name="customer_phone" id="customer_phone"
              value="<?= htmlspecialchars($formData['phone']) ?>"
              placeholder="e.g. 22 123 456" required>
          </div>

          <div class="form-group">
            <label>Delivery Address *</label>
            <textarea name="customer_address" placeholder="Street, building, apartment number..."
              required><?= htmlspecialchars($formData['address']) ?></textarea>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>City *</label>
              <input type="text" name="customer_city"
                value="<?= htmlspecialchars($formData['city']) ?>"
                placeholder="City" required>
            </div>
            <div class="form-group">
              <label>Order Notes (optional)</label>
              <input type="text" name="notes"
                value="<?= htmlspecialchars($formData['notes']) ?>"
                placeholder="Special instructions...">
            </div>
          </div>
        </div>

        <!-- Payment Method -->
        <div class="checkout-form" style="margin-top:1.5rem;">
          <h3 class="form-title">💳 PAYMENT METHOD</h3>
          <div class="payment-method">
            <span class="payment-icon">💵</span>
            <div class="payment-info">
              <h4>Cash on Delivery (COD)</h4>
              <p>Pay in cash when your order is delivered to your door. Simple, safe, no card needed.</p>
            </div>
            <div style="margin-left:auto;">
              <span style="background:var(--accent);color:var(--bg);font-size:0.65rem;font-weight:800;padding:4px 10px;border-radius:100px;">✓ SELECTED</span>
            </div>
          </div>
        </div>

        <button type="submit" class="submit-order-btn" style="margin-top:1.5rem;">
          🚀 PLACE ORDER — <?= formatPrice($total) ?>
        </button>
        <p style="font-size:0.75rem;color:var(--muted);margin-top:0.75rem;text-align:center;">
          By placing your order, you agree to our terms. We'll contact you to confirm.
        </p>
      </form>
    </div>

    <!-- Order Summary -->
    <div class="cart-summary">
      <div class="summary-title">YOUR ORDER</div>

      <!-- Items list -->
      <?php foreach ($cart as $item): ?>
      <div style="display:flex;gap:12px;align-items:center;margin-bottom:1rem;padding-bottom:1rem;border-bottom:1px solid var(--border);">
        <img src="<?= htmlspecialchars($item['image']) ?>" alt=""
          style="width:60px;height:70px;object-fit:cover;border-radius:6px;background:var(--bg3);">
        <div style="flex:1;min-width:0;">
          <div style="font-size:0.85rem;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($item['name']) ?></div>
          <div style="font-size:0.7rem;color:var(--muted);font-family:var(--font-mono);">
            <?= htmlspecialchars($item['size']) ?> × <?= $item['quantity'] ?>
          </div>
        </div>
        <div style="font-family:var(--font-display);font-size:1.1rem;color:var(--accent);white-space:nowrap;">
          <?= formatPrice($item['price'] * $item['quantity']) ?>
        </div>
      </div>
      <?php endforeach; ?>

      <div class="summary-row">
        <span>Subtotal</span><span><?= formatPrice($subtotal) ?></span>
      </div>
      <div class="summary-row">
        <span>Delivery</span>
        <span style="color:<?= $deliveryFee == 0 ? 'var(--accent)' : 'inherit' ?>">
          <?= $deliveryFee == 0 ? '✅ FREE' : formatPrice($deliveryFee) ?>
        </span>
      </div>
      <div class="summary-row total">
        <span>TOTAL</span>
        <span class="val"><?= formatPrice($total) ?></span>
      </div>

      <div style="margin-top:1.5rem;display:flex;flex-direction:column;gap:8px;">
        <?php foreach (['💵 Pay on delivery', '📦 3-5 day shipping', '🔄 14-day returns', '📱 Confirmation call'] as $point): ?>
        <div style="font-size:0.78rem;color:var(--muted);display:flex;align-items:center;gap:6px;"><?= $point ?></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</main>

<?php include 'includes/footer.php'; ?>
