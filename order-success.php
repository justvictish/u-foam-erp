<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$orderId = $_GET['order_id'] ?? '';

$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ? AND customer_id = ?");
$stmt->execute([$orderId, currentCustomerId()]);
$order = $stmt->fetch();

if (!$order) {
    redirect('/index.php');
}

$itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemsStmt->execute([$order['id']]);
$items = $itemsStmt->fetchAll();

$pageTitle = 'Order Confirmed';
include __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
  <div class="text-center mb-4">
    <i class="fa-solid fa-circle-check fa-4x text-success mb-3"></i>
    <h2>Order Confirmed!</h2>
    <p class="text-muted">Your order has been placed successfully and is now <strong>pending</strong>.</p>
  </div>

  <div class="summary-box mx-auto" style="max-width: 600px;">
    <div class="d-flex justify-content-between mb-3">
      <span class="text-muted">Order ID</span>
      <strong class="mono"><?= sanitize($order['order_id']) ?></strong>
    </div>
    <div class="d-flex justify-content-between mb-3">
      <span class="text-muted">Estimated Delivery</span>
      <strong><?= date('d M Y', strtotime($order['estimated_delivery'])) ?></strong>
    </div>
    <hr>
    <?php foreach ($items as $item): ?>
      <div class="d-flex justify-content-between small mb-2">
        <span><?= sanitize($item['product_name']) ?> × <?= $item['quantity'] ?></span>
        <span><?= formatNaira($item['subtotal']) ?></span>
      </div>
    <?php endforeach; ?>
    <hr>
    <div class="d-flex justify-content-between mb-1"><span>Subtotal</span><span><?= formatNaira($order['subtotal']) ?></span></div>
    <div class="d-flex justify-content-between mb-1"><span>Delivery Fee</span><span><?= formatNaira($order['delivery_fee']) ?></span></div>
    <div class="d-flex justify-content-between mb-1"><span>Tax</span><span><?= formatNaira($order['tax_amount']) ?></span></div>
    <div class="d-flex justify-content-between total-row mt-2"><span>Total</span><span><?= formatNaira($order['total']) ?></span></div>

    <p class="text-center text-muted small mt-3">
      <i class="fa-solid fa-star"></i> You earned <?= $order['loyalty_points_earned'] ?> loyalty points on this order!
    </p>

    <div class="d-flex gap-2 mt-3">
      <a href="<?= BASE_URL ?>/my-orders.php" class="btn btn-outline-dark w-50">My Orders</a>
      <a href="<?= BASE_URL ?>/products.php" class="btn btn-accent w-50">Continue Shopping</a>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
