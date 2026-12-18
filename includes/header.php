<?php
// includes/header.php
require_once __DIR__ . '/../config.php';

$cartCount   = getCartCount();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$loggedIn    = isset($_SESSION['user_id']);
$username    = $_SESSION['username'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta name="csrf" content="<?= $_SESSION['csrf'] ?>">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle ?? 'DRIP ZONE') ?> — <?= SITE_NAME ?></title>
  <link rel="stylesheet" href="css/style.css">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>👕</text></svg>">
</head>
<body>

<header class="header">
  <div class="header-inner">
    <a href="index.php" class="logo">DRIP<span>ZONE</span></a>
    <nav>
      <ul class="nav-links">
        <li><a href="index.php" class="<?= $currentPage === 'index' && empty($_GET['category']) ? 'active' : '' ?>">SHOP</a></li>
        <li><a href="index.php?category=oversized" class="<?= ($_GET['category'] ?? '') === 'oversized' ? 'active' : '' ?>">OVERSIZED</a></li>
        <li><a href="index.php?category=basic" class="<?= ($_GET['category'] ?? '') === 'basic' ? 'active' : '' ?>">BASIC</a></li>
        <li><a href="index.php?category=graphic" class="<?= ($_GET['category'] ?? '') === 'graphic' ? 'active' : '' ?>">GRAPHIC</a></li>
      </ul>
    </nav>
    <div class="header-actions">
      <?php if ($loggedIn): ?>
        <span style="font-size:0.75rem;color:var(--muted);font-family:var(--font-mono);">👤 <?= htmlspecialchars($username) ?></span>
        <form method="POST"><input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>"><button type="submit" name="logout" style="cursor:pointer;background:none;font-size:0.75rem;color:var(--muted);text-decoration:none;border:1px solid var(--border);padding:5px 10px;border-radius:100px;transition:all 0.2s;" onmouseover="this.style.color='var(--accent2)'" onmouseout="this.style.color='var(--muted)'">LOGOUT</button></form>
      <?php else: ?>
        <a href="auth.php" style="font-size:0.75rem;font-weight:700;color:var(--muted);text-decoration:none;border:1px solid var(--border);padding:6px 14px;border-radius:100px;transition:all 0.2s;" onmouseover="this.style.color='var(--accent)';this.style.borderColor='var(--accent)'" onmouseout="this.style.color='var(--muted)';this.style.borderColor='var(--border)'">SIGN IN</a>
      <?php endif; ?>
      <a href="cart.php" class="cart-btn">
        🛒 Cart <span class="cart-count"><?= $cartCount ?></span>
      </a>
    </div>
  </div>
</header>
