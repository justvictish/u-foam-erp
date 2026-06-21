<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin-auth.php';

$admin = requireAdmin(['orders']);

$orderIdParam = $_GET['order_id'] ?? '';
$validStatuses = ['pending','confirmed','processing','dispatched','out_for_delivery','delivered','cancelled'];

$stmt = $pdo->prepare("
    SELECT o.*, c.first_name, c.last_name, c.email AS customer_email, c.phone AS customer_phone
    FROM orders o JOIN customers c ON o.customer_id = c.id
    WHERE o.order_id = ?
");
$stmt->execute([$orderIdParam]);
$order = $stmt->fetch();

if (!$order) {
    setFlash('danger', 'Order not found.');
    redirect('/admin/orders.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Invalid form submission.');
    } else {
        $newStatus = $_POST['status'] ?? '';
        $note = sanitize($_POST['note'] ?? '');

        if (!in_array($newStatus, $validStatuses, true)) {
            setFlash('danger', 'Invalid status selected.');
        } else {
            $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$newStatus, $order['id']]);
            $pdo->prepare("
                INSERT INTO order_status_history (order_id, status, note)
                VALUES (?, ?, ?)
            ")->execute([$order['id'], $newStatus, $note ?: "Status updated by {$admin['first_name']}"]);

            logAdminActivity($admin['id'], 'order_status_update', "{$order['order_id']} -> {$newStatus}");
            setFlash('success', "Order {$order['order_id']} marked as " . ucwords(str_replace('_',' ',$newStatus)) . '.');
        }
    }
    redirect('/admin/order-detail.php?order_id=' . urlencode($orderIdParam));
}

$itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemsStmt->execute([$order['id']]);
$items = $itemsStmt->fetchAll();

$historyStmt = $pdo->prepare("SELECT * FROM order_status_history WHERE order_id = ? ORDER BY created_at DESC");
$historyStmt->execute([$order['id']]);
$history = $historyStmt->fetchAll();

$statusColors = [
    'pending' => 'secondary', 'confirmed' => 'info', 'processing' => 'primary',
    'dispatched' => 'warning', 'out_for_delivery' => 'warning', 'delivered' => 'success', 'cancelled' => 'danger',
];

$pageTitle = 'Order ' . $order['order_id'];
include __DIR__ . '/includes/admin-header.php';
?>

<a href="<?= BASE_URL ?>/admin/orders.php" class="small d-inline-block mb-3"><i class="fas fa-arrow-left"></i> Back to Orders</a>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="admin-panel">
      <h5>Items</h5>
      <table class="admin-table">
        <thead><tr><th>Product</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr></thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <tr>
              <td><?= sanitize($item['product_name']) ?></td>
              <td><?= $item['quantity'] ?></td>
              <td class="mono"><?= formatNaira($item['unit_price']) ?></td>
              <td class="mono"><?= formatNaira($item['subtotal']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="admin-panel">
      <h5>Customer &amp; Delivery</h5>
      <p class="mb-1"><strong><?= sanitize($order['first_name'] . ' ' . $order['last_name']) ?></strong></p>
      <p class="mb-1 text-muted small"><?= sanitize($order['customer_email']) ?> &middot; <?= sanitize($order['billing_phone']) ?></p>
      <p class="mb-0"><?= sanitize($order['delivery_address']) ?>, <?= sanitize($order['delivery_city']) ?>, <?= sanitize($order['delivery_state']) ?></p>
      <?php if ($order['order_notes']): ?>
        <p class="text-muted small mt-2 mb-0">Note: <?= sanitize($order['order_notes']) ?></p>
      <?php endif; ?>
    </div>

    <div class="admin-panel">
      <h5>Status History</h5>
      <?php foreach ($history as $h): ?>
        <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid rgba(91,94,114,0.08);">
          <div>
            <span class="badge bg-<?= $statusColors[$h['status']] ?? 'secondary' ?>"><?= ucwords(str_replace('_',' ',$h['status'])) ?></span>
            <span class="small text-muted ms-2"><?= sanitize($h['note']) ?></span>
          </div>
          <span class="small text-muted"><?= date('d M Y, H:i', strtotime($h['created_at'])) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="admin-panel">
      <h5>Order Summary</h5>
      <div class="summary-row"><span class="label">Order ID</span><span class="value mono"><?= sanitize($order['order_id']) ?></span></div>
      <div class="summary-row"><span class="label">Subtotal</span><span class="value"><?= formatNaira($order['subtotal']) ?></span></div>
      <div class="summary-row"><span class="label">Delivery Fee</span><span class="value"><?= formatNaira($order['delivery_fee']) ?></span></div>
      <div class="summary-row"><span class="label">Tax</span><span class="value"><?= formatNaira($order['tax_amount']) ?></span></div>
      <div class="summary-row total-row"><span class="label">Total</span><span class="value"><?= formatNaira($order['total']) ?></span></div>
    </div>

    <div class="admin-panel">
      <h5>Update Status</h5>
      <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
        <div class="mb-3">
          <label class="form-label">New Status</label>
          <select name="status" class="form-select">
            <?php foreach ($validStatuses as $s): ?>
              <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Note (optional)</label>
          <textarea name="note" class="form-control" rows="2" placeholder="e.g. Dispatched via GIG Logistics"></textarea>
        </div>
        <button type="submit" class="btn btn-accent w-100">Update Status</button>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
