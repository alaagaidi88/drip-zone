<?php
// cart_action.php — AJAX cart handler
require_once 'config.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

function summaryPayload() {
    $subtotal    = getCartTotal();
    $deliveryFee = ($subtotal >= FREE_DELIVERY_THRESHOLD || empty(getCart())) ? 0 : DELIVERY_FEE;
    $total       = $subtotal + $deliveryFee;
    return [
        'remaining' => $deliveryFee ? 'Add ' . formatPrice(FREE_DELIVERY_THRESHOLD - $subtotal) . ' more for free delivery' : '',
        'subtotal_fmt'     => formatPrice($subtotal),
        'delivery_fee'     => $deliveryFee,
        'delivery_fee_fmt' => formatPrice($deliveryFee),
        'total_fmt'        => formatPrice($total),
        'cart_count'       => getCartCount(),
    ];
}

switch ($action) {

    // ── ADD ────────────────────────────────────────────
    case 'add':
        $productId = (int)($_POST['product_id'] ?? 0);
        $size      = trim($_POST['size'] ?? '');
        $qty       = max(1, min(10, (int)($_POST['quantity'] ?? 1)));

        if (!$productId || !$size) {
            echo json_encode(['success' => false, 'message' => 'Invalid product or size']);
            exit;
        }

        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();

        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            exit;
        }

        $sizes = json_decode($product['sizes'], true) ?? [];
        if (!in_array($size, $sizes)) {
            echo json_encode(['success' => false, 'message' => 'Invalid size']);
            exit;
        }

        $cart = getCart();
        $key  = $productId . '_' . $size;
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
        echo json_encode(array_merge(['success' => true, 'message' => 'Added to cart!'], summaryPayload()));
        break;

    // ── REMOVE ────────────────────────────────────────
    case 'remove':
        $key  = $_POST['item_key'] ?? '';
        $cart = getCart();

        if (!isset($cart[$key])) {
            echo json_encode(['success' => false, 'message' => 'Item not found']);
            exit;
        }

        unset($cart[$key]);
        $_SESSION['cart'] = $cart;
        echo json_encode(array_merge(['success' => true], summaryPayload()));
        break;

    // ── UPDATE QTY ────────────────────────────────────
    case 'update_qty':
        $key  = $_POST['item_key'] ?? '';
        $qty  = max(1, min(10, (int)($_POST['quantity'] ?? 1)));
        $cart = getCart();

        if (!isset($cart[$key])) {
            echo json_encode(['success' => false, 'message' => 'Item not found']);
            exit;
        }

        $cart[$key]['quantity'] = $qty;
        $_SESSION['cart'] = $cart;

        $itemPrice = $cart[$key]['price'] * $qty;
        echo json_encode(array_merge(
            ['success' => true, 'item_price' => formatPrice($itemPrice)],
            summaryPayload()
        ));
        break;

    // ── COUNT ──────────────────────────────────────────
    case 'count':
        echo json_encode(['count' => getCartCount()]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action']);
}
