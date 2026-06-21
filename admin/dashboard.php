<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin-auth.php';

$admin = requireAdmin(); // any logged-in admin can view the dashboard

// ---- Stats ----
$totalOrders   = (int) $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalRevenue  = (float) $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
$totalCustomers = (int) $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$totalProducts = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1")->fetchColumn();
$pendingOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$lowStockCount = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock_quantity <= low_stock_threshold")->fetchColumn();

// ---- Recent orders ----
$recentOrders = $pdo->query("
    SELECT o.order_id, o.total, o.status, o.created_at, c.first_name, c.last_name
    FROM orders o JOIN customers c ON o.customer_id = c.id
    ORDER BY o.created_at DESC LIMIT 8
")->fetchAll();

// ---- Low stock products ----
$lowStockProducts = $pdo->query("
    SELECT name, sku, stock_quantity, low_stock_threshold
    FROM products WHERE is_active = 1 AND stock_quantity <= low_stock_threshold
    ORDER BY stock_quantity ASC LIMIT 6
")->fetchAll();

$statusColors = [
    'pending' => 'secondary', 'confirmed' => 'info', 'processing' => 'primary',
    'dispatched' => 'warning', 'out_for_delivery' => 'warning', 'delivered' => 'success', 'cancelled' => 'danger',
];

$pageTitle = 'Dashboard';
include __DIR__ . '/includes/admin-header.php';
?>

<div class="row g-3 mb-4">
  <div class="col-md-3 col-6">
    <div class="stat-card">
      <div class="stat-icon bg-ember"><i class="fas fa-receipt"></i></div>
      <div><div class="stat-value"><?= number_format($totalOrders) ?></div><div class="stat-label">Total Orders</div></div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="stat-card">
      <div class="stat-icon bg-mint"><i class="fas fa-coins"></i></div>
      <div><div class="stat-value mono" style="font-size:1.15rem;"><?= formatNaira($totalRevenue) ?></div><div class="stat-label">Total Revenue</div></div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="stat-card">
      <div class="stat-icon bg-navy"><i class="fas fa-users"></i></div>
      <div><div class="stat-value"><?= number_format($totalCustomers) ?></div><div class="stat-label">Customers</div></div>
    </div>
  </div>
  <div class="col-md-3 col-6">
    <div class="stat-card">
      <div class="stat-icon bg-amber"><i class="fas fa-box"></i></div>
      <div><div class="stat-value"><?= number_format($totalProducts) ?></div><div class="stat-label">Active Products</div></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-6">
    <div class="stat-card" style="border-left: 4px solid var(--ember);">
      <div class="stat-icon bg-ember"><i class="fas fa-clock"></i></div>
      <div><div class="stat-value"><?= $pendingOrders ?></div><div class="stat-label">Orders awaiting confirmation</div></div>
      <a href="<?= BASE_URL ?>/admin/orders.php?status=pending" class="btn btn-sm btn-outline-dark ms-auto">Review</a>
    </div>
  </div>
  <div class="col-md-6">
    <div class="stat-card" style="border-left: 4px solid var(--coral);">
      <div class="stat-icon bg-amber"><i class="fas fa-triangle-exclamation"></i></div>
      <div><div class="stat-value"><?= $lowStockCount ?></div><div class="stat-label">Products low on stock</div></div>
      <a href="<?= BASE_URL ?>/admin/inventory.php" class="btn btn-sm btn-outline-dark ms-auto">View</a>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="admin-panel">
      <h5><i class="fas fa-receipt"></i> Recent Orders</h5>
      <?php if (empty($recentOrders)): ?>
        <p class="text-muted small mb-0">No orders yet.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="admin-table">
            <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach ($recentOrders as $o): ?>
                <tr>
                  <td class="mono"><a href="<?= BASE_URL ?>/admin/order-detail.php?order_id=<?= urlencode($o['order_id']) ?>"><?= sanitize($o['order_id']) ?></a></td>
                  <td><?= sanitize($o['first_name'] . ' ' . $o['last_name']) ?></td>
                  <td class="mono"><?= formatNaira($o['total']) ?></td>
                  <td><span class="badge bg-<?= $statusColors[$o['status']] ?? 'secondary' ?>"><?= ucwords(str_replace('_',' ',$o['status'])) ?></span></td>
                  <td class="text-muted small"><?= date('d M', strtotime($o['created_at'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="admin-panel">
      <h5><i class="fas fa-triangle-exclamation" style="color:var(--amber);"></i> Low Stock Alerts</h5>
      <?php if (empty($lowStockProducts)): ?>
        <p class="text-muted small mb-0">All products are well stocked.</p>
      <?php else: ?>
        <?php foreach ($lowStockProducts as $p): ?>
          <div class="d-flex justify-content-between align-items-center py-2" style="border-bottom:1px solid rgba(91,94,114,0.08);">
            <div>
              <div class="small fw-semibold"><?= sanitize($p['name']) ?></div>
              <div class="text-muted small mono"><?= sanitize($p['sku']) ?></div>
            </div>
            <span class="badge bg-warning text-dark"><?= $p['stock_quantity'] ?> left</span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
