<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin-auth.php';

$admin = requireAdmin(['orders']);

$validStatuses = ['pending','confirmed','processing','dispatched','out_for_delivery','delivered','cancelled'];
$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');

$sql = "
    SELECT o.*, c.first_name, c.last_name, c.email,
           COALESCE(SUM(oi.quantity), 0) AS item_count
    FROM orders o
    JOIN customers c ON o.customer_id = c.id
    LEFT JOIN order_items oi ON oi.order_id = o.id
    WHERE 1=1
";
$params = [];

if (in_array($statusFilter, $validStatuses, true)) {
    $sql .= " AND o.status = ?";
    $params[] = $statusFilter;
}
if ($search !== '') {
    $sql .= " AND (o.order_id LIKE ? OR c.first_name LIKE ? OR c.last_name LIKE ? OR c.email LIKE ?)";
    $params = array_merge($params, ["%$search%","%$search%","%$search%","%$search%"]);
}
$sql .= " GROUP BY o.id ORDER BY o.created_at DESC LIMIT 200";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$statusColors = [
    'pending' => 'secondary', 'confirmed' => 'info', 'processing' => 'primary',
    'dispatched' => 'warning', 'out_for_delivery' => 'warning', 'delivered' => 'success', 'cancelled' => 'danger',
];

$pageTitle = 'Orders';
include __DIR__ . '/includes/admin-header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <form class="d-flex gap-2 flex-wrap" method="GET">
    <input type="search" name="q" class="form-control" placeholder="Search order ID, name, or email..." value="<?= sanitize($search) ?>" style="width:260px;">
    <select name="status" class="form-select" style="width:180px;">
      <option value="">All statuses</option>
      <?php foreach ($validStatuses as $s): ?>
        <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-outline-dark" type="submit"><i class="fas fa-magnifying-glass"></i></button>
  </form>
</div>

<div class="admin-panel">
  <div class="table-responsive">
    <table class="admin-table">
      <thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td class="mono"><?= sanitize($o['order_id']) ?></td>
            <td><?= sanitize($o['first_name'] . ' ' . $o['last_name']) ?><br><span class="text-muted small"><?= sanitize($o['email']) ?></span></td>
            <td><?= (int) $o['item_count'] ?></td>
            <td class="mono"><?= formatNaira($o['total']) ?></td>
            <td><span class="badge <?= $o['payment_status'] === 'paid' ? 'badge-success' : 'bg-secondary' ?>"><?= ucfirst($o['payment_status']) ?></span></td>
            <td><span class="badge bg-<?= $statusColors[$o['status']] ?? 'secondary' ?>"><?= ucwords(str_replace('_',' ',$o['status'])) ?></span></td>
            <td class="text-muted small"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
            <td><a href="<?= BASE_URL ?>/admin/order-detail.php?order_id=<?= urlencode($o['order_id']) ?>" class="icon-btn"><i class="fas fa-eye"></i></a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($orders)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">No orders found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
