<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'login_required']);
    exit;
}

$customerId = currentCustomerId();
$input      = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$action     = $input['action'] ?? '';

try {
    switch ($action) {

        case 'add':
            $productId = (int) ($input['product_id'] ?? 0);
            $quantity  = max(1, (int) ($input['quantity'] ?? 1));

            $stmt = $pdo->prepare("SELECT stock_quantity FROM products WHERE id = ? AND is_active = 1");
            $stmt->execute([$productId]);
            $product = $stmt->fetch();

            if (!$product) {
                echo json_encode(['success' => false, 'error' => 'Product not found.']);
                exit;
            }
            if ($product['stock_quantity'] < $quantity) {
                echo json_encode(['success' => false, 'error' => 'Not enough stock available.']);
                exit;
            }

            $pdo->prepare("
                INSERT INTO cart (customer_id, product_id, quantity)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE quantity = quantity + ?
            ")->execute([$customerId, $productId, $quantity, $quantity]);

            echo json_encode(['success' => true, 'cart_count' => getCartCount($pdo, $customerId)]);
            break;

        case 'update':
            $cartId   = (int) ($input['cart_id'] ?? 0);
            $quantity = max(1, (int) ($input['quantity'] ?? 1));

            // Make sure this cart row belongs to the logged-in customer
            $check = $pdo->prepare("
                SELECT c.id, p.stock_quantity FROM cart c
                JOIN products p ON c.product_id = p.id
                WHERE c.id = ? AND c.customer_id = ?
            ");
            $check->execute([$cartId, $customerId]);
            $row = $check->fetch();

            if (!$row) {
                echo json_encode(['success' => false, 'error' => 'Cart item not found.']);
                exit;
            }
            if ($quantity > $row['stock_quantity']) {
                $quantity = (int) $row['stock_quantity'];
            }

            $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?")->execute([$quantity, $cartId]);
            echo json_encode(['success' => true, 'quantity' => $quantity, 'cart_count' => getCartCount($pdo, $customerId)]);
            break;

        case 'remove':
            $cartId = (int) ($input['cart_id'] ?? 0);
            $pdo->prepare("DELETE FROM cart WHERE id = ? AND customer_id = ?")->execute([$cartId, $customerId]);
            echo json_encode(['success' => true, 'cart_count' => getCartCount($pdo, $customerId)]);
            break;

        default:
            echo json_encode(['success' => false, 'error' => 'Unknown action.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Server error. Please try again.']);
}
