<?php
// ============================================
// config.php — Database Connection
// ============================================
define('DB_HOST', getenv('DZ_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', (int)(getenv('DZ_DB_PORT') ?: 3306));
define('DB_NAME', getenv('DZ_DB_NAME') ?: 'drip_zone');
define('DB_USER', getenv('DZ_DB_USER') ?: 'root');
define('DB_PASS', getenv('DZ_DB_PASS') ?: '');

define('SITE_NAME', 'DRIP ZONE');
define('CURRENCY', 'TND');
define('DELIVERY_FEE', 30.00);
define('FREE_DELIVERY_THRESHOLD', 300.00);

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        } catch (PDOException $e) {
            http_response_code(503);
            exit('Store unavailable. Check the database settings and import database.sql.');
        }
    }
    return $pdo;
}

// Session start
if (session_status() === PHP_SESSION_NONE) {
    session_name('dripzone');
    session_start(['cookie_httponly'=>true, 'cookie_samesite'=>'Lax', 'use_strict_mode'=>true,
        'cookie_secure'=> !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
}
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(403);
        exit('Session expired. Refresh the page.');
    }
    if (isset($_POST['logout'])) {
        $_SESSION = [];
        session_destroy();
        header('Location: index.php');
        exit;
    }
}

// Cart helpers
function getCart() {
    return $_SESSION['cart'] ?? [];
}

function getCartCount() {
    $total = 0;
    foreach (getCart() as $item) $total += $item['quantity'];
    return $total;
}

function getCartTotal() {
    $total = 0;
    foreach (getCart() as $item) $total += $item['price'] * $item['quantity'];
    return round($total, 2);
}

function formatPrice($amount) {
    return number_format($amount, 2) . ' ' . CURRENCY;
}
