<?php
require_once 'config.php';
$db = getDB();

// Category filter
$category = $_GET['category'] ?? '';
$validCategories = ['oversized', 'basic', 'graphic'];

if ($category && in_array($category, $validCategories)) {
    $stmt = $db->prepare("SELECT * FROM products WHERE category = ? ORDER BY id ASC");
    $stmt->execute([$category]);
} else {
    $category = '';
    $stmt = $db->query("SELECT * FROM products ORDER BY id ASC");
}
$products = $stmt->fetchAll();

$pageTitle = $category ? ucfirst($category) . ' T-Shirts' : 'Shop All';

// Cart toast message
$toastMessage = $_SESSION['toast'] ?? '';
$toastType = $_SESSION['toast_type'] ?? 'success';
unset($_SESSION['toast'], $_SESSION['toast_type']);
?>
<?php include 'includes/header.php'; ?>

<!-- HERO (only on main page) -->
<?php if (!$category): ?>
<section class="hero">
  <div class="hero-noise"></div>
  <div class="drop-layout">
  <div class="hero-content">
    <span class="hero-tag">✦ STREETWEAR / DROP 01</span>
    <h1>DRESS<br><span class="highlight">DIFFERENT.</span></h1>
    <p>Oversized fits, bold graphics and everyday basics. Pick your size and pay on delivery.</p>
    <a href="#shop" class="hero-cta">SHOP NOW →</a>
    <div class="hero-stats">
      <div class="stat-item">
        <span class="stat-num"><?= count($products) ?></span>
        <span class="stat-label">Products</span>
      </div>
      <div class="stat-item">
        <span class="stat-num">3</span>
        <span class="stat-label">Categories</span>
      </div>
      <div class="stat-item">
        <span class="stat-num">COD</span>
        <span class="stat-label">Payment</span>
      </div>
    </div>
  </div>
  <div class="drop-art">
    <?php foreach (array_slice($products, 0, 2) as $position => $look): ?>
      <a class="look" href="product.php?id=<?= (int)$look['id'] ?>">
        <img src="<?= htmlspecialchars($look['image_url']) ?>" alt="<?= htmlspecialchars($look['name']) ?>">
        <span>0<?= $position+1 ?> / <?= htmlspecialchars($look['name']) ?> ↗</span>
      </a>
    <?php endforeach; ?>
  </div>
  </div>
</section>
<?php else: ?>
<div class="page-header">
  <div class="page-header-inner">
    <div class="breadcrumb"><a href="index.php">Shop</a> / <?= ucfirst($category) ?></div>
    <h1 class="page-title"><?= strtoupper($category) ?> T-SHIRTS</h1>
  </div>
</div>
<?php endif; ?>

<!-- SHOP SECTION -->
<main class="container section" id="shop">
  <?php if (!$category): ?>
  <h2 class="section-title">ALL DROPS</h2>
  <p class="section-sub">// <?= count($products) ?> pieces available</p>
  <?php endif; ?>

  <!-- Category Filters -->
  <div class="category-filters">
    <span style="font-size:0.75rem;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:var(--muted);align-self:center;margin-right:0.5rem;">FILTER:</span>
    <a href="index.php" class="filter-btn <?= !$category ? 'active' : '' ?>">ALL (<?= $db->query("SELECT COUNT(*) FROM products")->fetchColumn() ?>)</a>
    <?php
    $catCounts = $db->query("SELECT category, COUNT(*) as cnt FROM products GROUP BY category")->fetchAll(PDO::FETCH_KEY_PAIR);
    $catEmojis = ['oversized' => '🪡', 'basic' => '🤍', 'graphic' => '🎨'];
    foreach ($validCategories as $cat):
      $count = $catCounts[$cat] ?? 0;
    ?>
    <a href="index.php?category=<?= $cat ?>" class="filter-btn <?= $category === $cat ? 'active' : '' ?>">
      <?= $catEmojis[$cat] ?> <?= strtoupper($cat) ?> (<?= $count ?>)
    </a>
    <?php endforeach; ?>
  </div>

  <!-- Products Grid -->
  <?php if (empty($products)): ?>
  <div class="empty-state">
    <div class="icon">👕</div>
    <h3>No products found</h3>
    <p>Try a different category or <a href="index.php" style="color:var(--accent)">view all</a></p>
  </div>
  <?php else: ?>
  <div class="product-grid">
    <?php foreach ($products as $product):
      $sizes = json_decode($product['sizes'], true) ?? [];
      $badge = $product['badge'];
    ?>
    <a href="product.php?id=<?= $product['id'] ?>" class="product-card">
      <div class="product-img-wrap">
        <?php if ($badge): ?>
        <span class="product-badge badge-<?= htmlspecialchars($badge) ?>"><?= htmlspecialchars($badge) ?></span>
        <?php endif; ?>
        <img
          src="<?= htmlspecialchars($product['image_url']) ?>"
          alt="<?= htmlspecialchars($product['name']) ?>"
          loading="lazy"
        >
        <div class="product-overlay">
          <span class="quick-view">VIEW PRODUCT</span>
        </div>
      </div>
      <div class="product-info">
        <div class="product-category"><?= strtoupper($product['category']) ?></div>
        <div class="product-name"><?= htmlspecialchars($product['name']) ?></div>
        <div class="product-desc"><?= htmlspecialchars($product['description']) ?></div>
        <div class="product-footer">
          <span class="product-price"><?= formatPrice($product['price']) ?></span>
          <div class="product-sizes">
            <?php foreach (array_slice($sizes, 0, 4) as $size): ?>
            <span class="size-dot"><?= htmlspecialchars($size) ?></span>
            <?php endforeach;
            if (count($sizes) > 4): ?>
            <span class="size-dot" title="More sizes available">+<?= count($sizes) - 4 ?></span>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>
