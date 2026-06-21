<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$stmt = $pdo->prepare("SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC");
$stmt->execute([currentCustomerId()]);
$orders = $stmt->fetchAll();

$statusColors = [
    'pending'          => 'secondary',
    'confirmed'        => 'info',
    'processing'       => 'primary',
    'dispatched'       => 'warning',
    'out_for_delivery' => 'warning',
    'delivered'        => 'success',
    'cancelled'        => 'danger',
];

$pageTitle = 'My Orders';
include __DIR__ . '/includes/header.php';
?>

<div class="container my-4">
  <h3 class="mb-4">My Orders</h3>

  <?php if (empty($orders)): ?>
    <div class="text-center py-5">
      <p class="text-muted">You haven't placed any orders yet.</p>
      <a href="<?= BASE_URL ?>/products.php" class="btn btn-accent">Browse Products</a>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th>Order ID</th>
            <th>Date</th>
            <th>Total</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $order): ?>
            <tr>
              <td><strong class="mono"><?= sanitize($order['order_id']) ?></strong></td>
              <td><?= date('d M Y', strtotime($order['created_at'])) ?></td>
              <td><?= formatNaira($order['total']) ?></td>
              <td>
                <span class="badge bg-<?= $statusColors[$order['status']] ?? 'secondary' ?>">
                  <?= ucwords(str_replace('_', ' ', $order['status'])) ?>
                </span>
              </td>
              <td>
                <a href="<?= BASE_URL ?>/order-detail.php?order_id=<?= urlencode($order['order_id']) ?>" class="btn btn-sm btn-outline-dark">
                  View
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
