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

            // Account for quantity already sitting in this customer's cart —
            // otherwise repeated "Add to Cart" clicks can push the total past actual stock.
            $existingStmt = $pdo->prepare("SELECT quantity FROM cart WHERE customer_id = ? AND product_id = ?");
            $existingStmt->execute([$customerId, $productId]);
            $existingQty = (int) ($existingStmt->fetchColumn() ?: 0);

            if ($existingQty + $quantity > $product['stock_quantity']) {
                $available = max(0, (int) $product['stock_quantity'] - $existingQty);
                $message = $available > 0
                    ? "Only {$available} more available — you already have {$existingQty} in your cart."
                    : 'You already have the maximum available stock of this item in your cart.';
                echo json_encode(['success' => false, 'error' => $message]);
                exit;
            }

            $pdo->prepare("
                INSERT INTO cart (customer_id, product_id, quantity)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE quantity = quantity + ?
            ")->execute([$customerId, $productId, $quantity, $quantity]);

            echo json_encode(['success' => true, 'cart_count' => getCartCount($pdo, $customerId)]);
            break;

        case 'list':
            $items = getCartItems($pdo, $customerId);
            $out = array_map(function ($item) {
                return [
                    'cart_id'   => (int) $item['cart_id'],
                    'name'      => $item['name'],
                    'price'     => (float) $item['price'],
                    'quantity'  => (int) $item['quantity'],
                    'image_url' => $item['image_url'],
                    'slug'      => $item['slug'],
                    'stock'     => (int) $item['stock_quantity'],
                    'line_total_formatted' => formatNaira($item['price'] * $item['quantity']),
                    'price_formatted'      => formatNaira($item['price']),
                ];
            }, $items);

            echo json_encode([
                'success' => true,
                'items' => $out,
                'subtotal_formatted' => formatNaira(getCartSubtotal($items)),
                'cart_count' => getCartCount($pdo, $customerId),
            ]);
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
            if ((int) $row['stock_quantity'] < 1) {
                echo json_encode(['success' => false, 'error' => 'This item just sold out. Please remove it from your cart.']);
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
