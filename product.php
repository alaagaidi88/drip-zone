<?php
require_once 'config.php';
$db = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

$stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) { header('Location: index.php'); exit; }

$sizes = json_decode($product['sizes'], true) ?? [];

// PHP fallback handler (also used when JS is disabled)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $size = trim($_POST['size'] ?? '');
    $qty  = max(1, min(10, (int)($_POST['quantity'] ?? 1)));

    if (!$size || !in_array($size, $sizes)) {
        $error = 'Please select a valid size.';
    } else {
        $cart = getCart();
        $key  = $product['id'] . '_' . $size;
        if (isset($cart[$key])) {
            $cart[$key]['quantity'] = min(10, $cart[$key]['quantity'] + $qty);
        } else {
            $cart[$key] = [
                'id'       => $product['id'],
                'name'     => $product['name'],
                'price'    => $product['price'],
                'image'    => $product['image_url'],
                'size'     => $size,
                'quantity' => $qty,
                'category' => $product['category'],
            ];
        }
        $_SESSION['cart'] = $cart;
        $_SESSION['toast'] = '🛒 Added to cart — ' . htmlspecialchars($product['name']) . ' (' . $size . ')';
        header('Location: product.php?id=' . $product['id']);
        exit;
    }
}

$pageTitle    = $product['name'];
$toastMessage = $_SESSION['toast'] ?? '';
$toastType    = 'success';
unset($_SESSION['toast']);
?>
<?php include 'includes/header.php'; ?>

<div class="page-header">
  <div class="page-header-inner">
    <div class="breadcrumb">
      <a href="index.php">Shop</a> /
      <a href="index.php?category=<?= $product['category'] ?>"><?= ucfirst($product['category']) ?></a> /
      <?= htmlspecialchars($product['name']) ?>
    </div>
  </div>
</div>

<main class="container">
  <div class="product-detail">

    <div class="product-gallery">
      <div class="main-image">
        <?php if ($product['badge']): ?>
        <span class="product-badge badge-<?= htmlspecialchars($product['badge']) ?>" style="position:absolute;top:16px;left:16px;z-index:2;">
          <?= htmlspecialchars($product['badge']) ?>
        </span>
        <?php endif; ?>
        <img src="<?= htmlspecialchars($product['image_url']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
      </div>
    </div>

    <div class="product-detail-info">
      <div class="detail-category"><?= strtoupper($product['category']) ?> T-SHIRT</div>
      <h1 class="detail-name"><?= htmlspecialchars($product['name']) ?></h1>
      <div class="detail-price"><?= formatPrice($product['price']) ?></div>
      <div class="delivery-note">
        🚚 Free delivery from <span><?= formatPrice(FREE_DELIVERY_THRESHOLD) ?></span>
        &nbsp;&nbsp;|&nbsp;&nbsp; ✅ Cash on delivery
      </div>
      <p class="detail-desc"><?= htmlspecialchars($product['description']) ?></p>

      <?php if (!empty($error)): ?>
      <div class="error-msg">⚠️ <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" id="addToCartForm"><input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
        <input type="hidden" name="add_to_cart" value="1">
        <input type="hidden" name="product_id"  value="<?= $product['id'] ?>">
        <input type="hidden" name="size"         id="selectedSize" value="">
        <input type="hidden" name="quantity"     id="selectedQty"  value="1">

        <div class="option-label">SELECT SIZE</div>
        <div class="size-selector">
          <?php foreach ($sizes as $size): ?>
          <button type="button" class="size-btn" data-size="<?= htmlspecialchars($size) ?>"><?= htmlspecialchars($size) ?></button>
          <?php endforeach; ?>
        </div>

        <div class="option-label">QUANTITY</div>
        <div class="qty-selector" style="margin-bottom:2rem;">
          <button type="button" class="qty-btn" id="qtyMinus">−</button>
          <input type="text" class="qty-display" id="qtyDisplay" value="1" readonly>
          <button type="button" class="qty-btn" id="qtyPlus">+</button>
        </div>

        <button type="submit" class="add-to-cart-btn" <?= $product['stock'] < 1 ? 'disabled' : '' ?>><?= $product['stock'] < 1 ? 'SOLD OUT' : '🛒 ADD TO CART' ?></button>
      </form>

      <div class="cod-badge" style="margin-top:1rem;">
        <div><strong>💵 Cash on Delivery</strong> — Pay when your order arrives. No card needed!</div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;margin-top:1.5rem;">
        <?php foreach ([['🧵','100% Cotton','Premium quality'],['📦','Fast Shipping','3-5 business days'],['🔄','Easy Returns','14-day policy'],['📏','True to Size','See size guide']] as [$icon,$title,$sub]): ?>
        <div style="background:var(--bg3);border:1px solid var(--border);border-radius:8px;padding:12px;display:flex;align-items:center;gap:10px;">
          <span style="font-size:1.3rem;"><?= $icon ?></span>
          <div><div style="font-size:0.8rem;font-weight:700;"><?= $title ?></div><div style="font-size:0.7rem;color:var(--muted);"><?= $sub ?></div></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <?php
  $related = $db->prepare("SELECT * FROM products WHERE category = ? AND id != ? LIMIT 3");
  $related->execute([$product['category'], $product['id']]);
  $relatedProducts = $related->fetchAll();
  if (!empty($relatedProducts)):
  ?>
  <div class="section" style="padding-top:3rem;">
    <h2 class="section-title">YOU MIGHT LIKE</h2>
    <p class="section-sub">// More from <?= strtoupper($product['category']) ?></p>
    <div class="product-grid">
      <?php foreach ($relatedProducts as $rp): ?>
      <a href="product.php?id=<?= $rp['id'] ?>" class="product-card">
        <div class="product-img-wrap">
          <?php if ($rp['badge']): ?><span class="product-badge badge-<?= htmlspecialchars($rp['badge']) ?>"><?= htmlspecialchars($rp['badge']) ?></span><?php endif; ?>
          <img src="<?= htmlspecialchars($rp['image_url']) ?>" alt="<?= htmlspecialchars($rp['name']) ?>" loading="lazy">
          <div class="product-overlay"><span class="quick-view">VIEW PRODUCT</span></div>
        </div>
        <div class="product-info">
          <div class="product-category"><?= strtoupper($rp['category']) ?></div>
          <div class="product-name"><?= htmlspecialchars($rp['name']) ?></div>
          <div class="product-footer"><span class="product-price"><?= formatPrice($rp['price']) ?></span></div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>
