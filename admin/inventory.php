<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin-auth.php';

$admin = requireAdmin(['inventory']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['restock_id'])) {
    if (!validateCSRF($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Invalid form submission.');
    } else {
        $restockId = (int) $_POST['restock_id'];
        $addQty = (int) ($_POST['restock_qty'] ?? 0);

        if ($addQty <= 0) {
            setFlash('danger', 'Enter a restock quantity greater than zero.');
        } else {
            $stmt = $pdo->prepare("SELECT name, stock_quantity FROM products WHERE id = ?");
            $stmt->execute([$restockId]);
            $target = $stmt->fetch();

            if ($target) {
                $newQty = (int) $target['stock_quantity'] + $addQty;
                $pdo->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?")->execute([$newQty, $restockId]);
                $pdo->prepare("
                    INSERT INTO inventory (product_id, change_type, quantity_change, quantity_after, notes)
                    VALUES (?, 'restock', ?, ?, ?)
                ")->execute([$restockId, $addQty, $newQty, "Restocked by {$admin['first_name']} {$admin['last_name']}"]);

                logAdminActivity($admin['id'], 'restock', "{$target['name']} +{$addQty} (now {$newQty})");
                setFlash('success', "Restocked \"{$target['name']}\" — added {$addQty}, now {$newQty} in stock.");
            }
        }
    }
    redirect('/admin/inventory.php');
}

$products = $pdo->query("
    SELECT p.*, c.name AS category_name FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.is_active = 1
    ORDER BY (p.stock_quantity <= p.low_stock_threshold) DESC, p.stock_quantity ASC
")->fetchAll();

$recentLogs = $pdo->query("
    SELECT i.*, p.name AS product_name FROM inventory i
    JOIN products p ON i.product_id = p.id
    ORDER BY i.created_at DESC LIMIT 15
")->fetchAll();

$pageTitle = 'Inventory';
include __DIR__ . '/includes/admin-header.php';
?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="admin-panel">
      <h5><i class="fas fa-warehouse"></i> Stock Levels</h5>
      <div class="table-responsive">
        <table class="admin-table">
          <thead><tr><th>Product</th><th>Category</th><th>Stock</th><th>Threshold</th><th>Restock</th></tr></thead>
          <tbody>
            <?php foreach ($products as $p): ?>
              <tr>
                <td><?= sanitize($p['name']) ?><br><span class="mono small text-muted"><?= sanitize($p['sku']) ?></span></td>
                <td><?= sanitize($p['category_name']) ?></td>
                <td>
                  <?php if ($p['stock_quantity'] <= $p['low_stock_threshold']): ?>
                    <span class="badge bg-warning text-dark"><?= $p['stock_quantity'] ?> &mdash; Low</span>
                  <?php else: ?>
                    <span class="mono"><?= $p['stock_quantity'] ?></span>
                  <?php endif; ?>
                </td>
                <td class="text-muted small"><?= $p['low_stock_threshold'] ?></td>
                <td>
                  <form method="POST" class="d-flex gap-2">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
                    <input type="hidden" name="restock_id" value="<?= $p['id'] ?>">
                    <input type="number" name="restock_qty" min="1" class="form-control form-control-sm" style="width:80px;" placeholder="+Qty">
                    <button class="btn btn-sm btn-outline-dark">Add</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="admin-panel">
      <h5><i class="fas fa-clock"></i> Recent Inventory Activity</h5>
      <?php foreach ($recentLogs as $log): ?>
        <div class="d-flex justify-content-between py-2" style="border-bottom:1px solid rgba(91,94,114,0.08); font-size:0.85rem;">
          <div>
            <div class="fw-semibold"><?= sanitize($log['product_name']) ?></div>
            <div class="text-muted"><?= sanitize($log['notes']) ?></div>
          </div>
          <span class="mono <?= $log['quantity_change'] > 0 ? 'text-success' : 'text-danger' ?>">
            <?= $log['quantity_change'] > 0 ? '+' : '' ?><?= $log['quantity_change'] ?>
          </span>
        </div>
      <?php endforeach; ?>
      <?php if (empty($recentLogs)): ?>
        <p class="text-muted small mb-0">No inventory activity yet.</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
