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
    setFlash('danger', 'Order not found.');
    redirect('/my-orders.php');
}

$itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemsStmt->execute([$order['id']]);
$items = $itemsStmt->fetchAll();

$historyStmt = $pdo->prepare("SELECT * FROM order_status_history WHERE order_id = ? ORDER BY created_at ASC");
$historyStmt->execute([$order['id']]);
$history = $historyStmt->fetchAll();

$allStatuses = ['pending', 'confirmed', 'processing', 'dispatched', 'out_for_delivery', 'delivered'];
$currentIndex = array_search($order['status'], $allStatuses);

$pageTitle = 'Order ' . $order['order_id'];
include __DIR__ . '/includes/header.php';
?>

<div class="container my-4">
  <a href="<?= BASE_URL ?>/my-orders.php" class="small"><i class="fa-solid fa-arrow-left"></i> Back to My Orders</a>
  <h3 class="mt-2 mb-4">Order <span class="mono"><?= sanitize($order['order_id']) ?></span></h3>

  <?php if ($order['status'] === 'cancelled'): ?>
    <div class="alert alert-danger">This order was cancelled.</div>
  <?php else: ?>
    <div class="d-flex justify-content-between mb-5 px-2">
      <?php foreach ($allStatuses as $i => $status): ?>
        <div class="status-step <?= $i < $currentIndex ? 'done' : ($i === $currentIndex ? 'active' : '') ?>">
          <div class="dot"><?= $i < $currentIndex ? '<i class="fas fa-check"></i>' : $i + 1 ?></div>
          <small><?= ucwords(str_replace('_', ' ', $status)) ?></small>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="row g-4">
    <div class="col-md-7">
      <div class="summary-box mb-4">
        <h5 class="mb-3">Items</h5>
        <?php foreach ($items as $item): ?>
          <div class="d-flex justify-content-between small mb-2">
            <span><?= sanitize($item['product_name']) ?> × <?= $item['quantity'] ?></span>
            <span><?= formatNaira($item['subtotal']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="summary-box">
        <h5 class="mb-3">Delivery Details</h5>
        <p class="mb-1"><strong><?= sanitize($order['billing_name']) ?></strong></p>
        <p class="mb-1"><?= sanitize($order['billing_phone']) ?></p>
        <p class="mb-1"><?= sanitize($order['delivery_address']) ?>, <?= sanitize($order['delivery_city']) ?>, <?= sanitize($order['delivery_state']) ?></p>
        <?php if ($order['order_notes']): ?>
          <p class="text-muted small mb-0">Note: <?= sanitize($order['order_notes']) ?></p>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-md-5">
      <div class="summary-box">
        <h5 class="mb-3">Payment Summary</h5>
        <div class="d-flex justify-content-between mb-1"><span>Subtotal</span><span><?= formatNaira($order['subtotal']) ?></span></div>
        <div class="d-flex justify-content-between mb-1"><span>Delivery Fee</span><span><?= formatNaira($order['delivery_fee']) ?></span></div>
        <div class="d-flex justify-content-between mb-1"><span>Tax</span><span><?= formatNaira($order['tax_amount']) ?></span></div>
        <hr>
        <div class="d-flex justify-content-between total-row"><span>Total</span><span><?= formatNaira($order['total']) ?></span></div>
        <p class="text-muted small mt-3 mb-0">Payment method: <?= ucwords(str_replace('_', ' ', $order['payment_method'])) ?></p>
        <p class="text-muted small">Payment status:
          <span class="badge bg-<?= $order['payment_status'] === 'paid' ? 'success' : 'secondary' ?>">
            <?= ucfirst($order['payment_status']) ?>
          </span>
        </p>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
