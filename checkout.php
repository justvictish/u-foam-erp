<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$customerId = currentCustomerId();
$cartItems  = getCartItems($pdo, $customerId);

if (empty($cartItems)) {
    setFlash('warning', 'Your cart is empty. Add some products before checking out.');
    redirect('/products.php');
}

$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$customerId]);
$customer = $stmt->fetch();

if (!$customer) {
    // Session points to an account that no longer exists — force a clean re-login
    // rather than letting null values cascade into the order insert below.
    $_SESSION = [];
    session_destroy();
    redirect('/auth/login.php');
}

$states = $pdo->query("SELECT state, delivery_fee FROM delivery_locations WHERE is_active = 1 ORDER BY state")->fetchAll();

$errors  = [];
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validateCSRF($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form submission. Please refresh and try again.';
    } else {
        $billingName    = sanitize($_POST['billing_name'] ?? '');
        $billingPhone   = sanitize($_POST['billing_phone'] ?? '');
        $deliveryAddr   = sanitize($_POST['delivery_address'] ?? '');
        $deliveryCity   = sanitize($_POST['delivery_city'] ?? '');
        $deliveryState  = sanitize($_POST['delivery_state'] ?? '');
        $orderNotes     = sanitize($_POST['order_notes'] ?? '');
        $paymentMethod  = $_POST['payment_method'] ?? 'cash_on_delivery';

        if ($billingName === '') $errors[] = 'Full name is required.';
        if ($billingPhone === '') $errors[] = 'Phone number is required.';
        if ($deliveryAddr === '') $errors[] = 'Delivery address is required.';
        if ($deliveryState === '') $errors[] = 'Please select a delivery state.';
        if (!in_array($paymentMethod, ['cash_on_delivery', 'bank_transfer'])) {
            $errors[] = 'Invalid payment method.';
        }

        // Re-check stock right before committing (it may have changed since the cart page loaded)
        if (empty($errors)) {
            foreach ($cartItems as $item) {
                $check = $pdo->prepare("SELECT stock_quantity FROM products WHERE id = ?");
                $check->execute([$item['product_id']]);
                $available = (int) $check->fetchColumn();
                if ($available < $item['quantity']) {
                    $errors[] = "Insufficient stock for \"{$item['name']}\". Only {$available} left.";
                }
            }
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                $subtotal    = getCartSubtotal($cartItems);
                $deliveryFee = getDeliveryFee($pdo, $deliveryState);
                $taxAmount   = round($subtotal * TAX_RATE, 2);
                $total       = $subtotal + $deliveryFee + $taxAmount;
                $orderId     = generateOrderID($pdo);
                $pointsEarned = (int) floor($total);

                $stmt = $pdo->prepare("
                    INSERT INTO orders
                        (order_id, customer_id, billing_name, billing_email, billing_phone,
                         delivery_address, delivery_city, delivery_state,
                         subtotal, delivery_fee, tax_amount, total,
                         payment_method, status, order_notes, estimated_delivery, loyalty_points_earned)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?)
                ");
                $stmt->execute([
                    $orderId, $customerId, $billingName, $customer['email'], $billingPhone,
                    $deliveryAddr, $deliveryCity, $deliveryState,
                    $subtotal, $deliveryFee, $taxAmount, $total,
                    $paymentMethod, $orderNotes,
                    date('Y-m-d', strtotime('+5 days')), $pointsEarned
                ]);
                $dbOrderId = (int) $pdo->lastInsertId();

                foreach ($cartItems as $item) {
                    $pdo->prepare("
                        INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, subtotal)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ")->execute([
                        $dbOrderId, $item['product_id'], $item['name'],
                        $item['price'], $item['quantity'], $item['price'] * $item['quantity']
                    ]);

                    // Reduce stock + log inventory change
                    $pdo->prepare("
                        UPDATE products SET stock_quantity = stock_quantity - ?, sold_count = sold_count + ?
                        WHERE id = ?
                    ")->execute([$item['quantity'], $item['quantity'], $item['product_id']]);

                    $newQty = $pdo->prepare("SELECT stock_quantity FROM products WHERE id = ?");
                    $newQty->execute([$item['product_id']]);
                    $qtyAfter = (int) $newQty->fetchColumn();

                    $pdo->prepare("
                        INSERT INTO inventory (product_id, change_type, quantity_change, quantity_after, reference_id, notes)
                        VALUES (?, 'sale', ?, ?, ?, ?)
                    ")->execute([$item['product_id'], -$item['quantity'], $qtyAfter, $dbOrderId, "Order {$orderId}"]);
                }

                $pdo->prepare("
                    INSERT INTO order_status_history (order_id, status, note)
                    VALUES (?, 'pending', 'Order placed by customer.')
                ")->execute([$dbOrderId]);

                $pdo->prepare("
                    UPDATE customers SET total_spent = total_spent + ?, order_count = order_count + 1
                    WHERE id = ?
                ")->execute([$total, $customerId]);

                updateCustomerTier($pdo, $customerId);

                $pdo->prepare("DELETE FROM cart WHERE customer_id = ?")->execute([$customerId]);

                $pdo->commit();

                redirect('/order-success.php?order_id=' . urlencode($orderId));

            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = 'Something went wrong placing your order. Please try again.';
            }
        }
    }
}

$subtotal    = getCartSubtotal($cartItems);
$taxAmount   = round($subtotal * TAX_RATE, 2);

$pageTitle = 'Checkout';
include __DIR__ . '/includes/header.php';
?>

<div class="container my-4">
  <h3 class="mb-4">Checkout</h3>

  <?php foreach ($errors as $error): ?>
    <div class="alert alert-danger"><?= sanitize($error) ?></div>
  <?php endforeach; ?>

  <form method="POST" action="">
    <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">

    <div class="row g-4">
      <div class="col-md-7">
        <div class="summary-box mb-4">
          <h5 class="mb-3">Billing Details</h5>
          <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="billing_name" class="form-control" required
                   value="<?= sanitize(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? '')) ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Phone Number</label>
            <input type="text" name="billing_phone" class="form-control" required
                   value="<?= sanitize($customer['phone'] ?? '') ?>">
          </div>
        </div>

        <div class="summary-box mb-4">
          <h5 class="mb-3">Delivery Address</h5>
          <div class="mb-3">
            <label class="form-label">Address</label>
            <textarea name="delivery_address" class="form-control" rows="2" required></textarea>
          </div>
          <div class="row">
            <div class="col-6 mb-3">
              <label class="form-label">City</label>
              <input type="text" name="delivery_city" class="form-control">
            </div>
            <div class="col-6 mb-3">
              <label class="form-label">State</label>
              <select name="delivery_state" id="deliveryState" class="form-select" required>
                <option value="">Select state</option>
                <?php foreach ($states as $s): ?>
                  <option value="<?= sanitize($s['state']) ?>"><?= sanitize($s['state']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="mb-0">
            <label class="form-label">Order Notes (optional)</label>
            <textarea name="order_notes" class="form-control" rows="2" placeholder="e.g. landmark, preferred delivery time"></textarea>
          </div>
        </div>

        <div class="summary-box">
          <h5 class="mb-3">Payment Method</h5>
          <div class="form-check mb-2">
            <input class="form-check-input" type="radio" name="payment_method" value="cash_on_delivery" id="payCod" checked>
            <label class="form-check-label" for="payCod">Cash on Delivery</label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="radio" name="payment_method" value="bank_transfer" id="payBank">
            <label class="form-check-label" for="payBank">Bank Transfer</label>
          </div>
        </div>
      </div>

      <div class="col-md-5">
        <div class="summary-box">
          <h5 class="mb-3">Order Summary</h5>
          <?php foreach ($cartItems as $item): ?>
            <div class="d-flex justify-content-between small mb-2">
              <span><?= sanitize($item['name']) ?> × <?= $item['quantity'] ?></span>
              <span><?= formatNaira($item['price'] * $item['quantity']) ?></span>
            </div>
          <?php endforeach; ?>
          <hr>
          <div class="d-flex justify-content-between mb-2">
            <span>Subtotal</span><span><?= formatNaira($subtotal) ?></span>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span>Delivery Fee</span><span id="deliveryFeeDisplay">Select a state</span>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span>Tax (<?= TAX_RATE * 100 ?>%)</span><span><?= formatNaira($taxAmount) ?></span>
          </div>
          <hr>
          <div class="d-flex justify-content-between total-row">
            <span>Total</span><span id="orderTotalDisplay"><?= formatNaira($subtotal + $taxAmount) ?></span>
          </div>
          <button type="submit" class="btn btn-accent w-100 mt-4">
            <i class="fa-solid fa-lock"></i> Place Order
          </button>
        </div>
      </div>
    </div>
  </form>
</div>

<script>
const subtotal = <?= json_encode($subtotal) ?>;
const taxAmount = <?= json_encode($taxAmount) ?>;

document.getElementById('deliveryState').addEventListener('change', async (e) => {
  const state = e.target.value;
  const feeDisplay = document.getElementById('deliveryFeeDisplay');
  const totalDisplay = document.getElementById('orderTotalDisplay');

  if (!state) {
    feeDisplay.textContent = 'Select a state';
    return;
  }

  feeDisplay.textContent = 'Calculating...';
  const res = await fetch(BASE_URL + '/ajax/delivery-fee.php?state=' + encodeURIComponent(state));
  const data = await res.json();

  feeDisplay.textContent = '₦' + data.fee.toLocaleString('en-NG', {minimumFractionDigits: 2});
  const total = subtotal + taxAmount + data.fee;
  totalDisplay.textContent = '₦' + total.toLocaleString('en-NG', {minimumFractionDigits: 2});
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
