<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin-auth.php';

$admin = requireAdmin(['products']);

// Toggle active/inactive (soft delete / restore)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id'])) {
    if (!validateCSRF($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Invalid form submission.');
    } else {
        $toggleId = (int) $_POST['toggle_id'];
        $stmt = $pdo->prepare("SELECT name, is_active FROM products WHERE id = ?");
        $stmt->execute([$toggleId]);
        $target = $stmt->fetch();

        if ($target) {
            $newStatus = $target['is_active'] ? 0 : 1;
            $pdo->prepare("UPDATE products SET is_active = ? WHERE id = ?")->execute([$newStatus, $toggleId]);
            logAdminActivity($admin['id'], $newStatus ? 'product_activate' : 'product_deactivate', $target['name']);
            setFlash('success', ($newStatus ? 'Activated' : 'Deactivated') . ' "' . $target['name'] . '".');
        }
    }
    redirect('/admin/products.php');
}

$search = trim($_GET['q'] ?? '');
$sql = "SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id";
$params = [];
if ($search !== '') {
    $sql .= " WHERE p.name LIKE ? OR p.sku LIKE ?";
    $params = ["%$search%", "%$search%"];
}
$sql .= " ORDER BY p.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = 'Products';
include __DIR__ . '/includes/admin-header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <form class="d-flex gap-2" method="GET">
    <input type="search" name="q" class="form-control" placeholder="Search by name or SKU..." value="<?= sanitize($search) ?>" style="width:260px;">
    <button class="btn btn-outline-dark" type="submit"><i class="fas fa-magnifying-glass"></i></button>
  </form>
  <a href="<?= BASE_URL ?>/admin/product-form.php" class="btn btn-accent"><i class="fas fa-plus"></i> Add Product</a>
</div>

<div class="admin-panel">
  <div class="table-responsive">
    <table class="admin-table">
      <thead>
        <tr><th></th><th>Name</th><th>SKU</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <tr>
            <td><img src="<?= sanitize($p['image_url']) ?>" class="thumb" alt=""></td>
            <td><?= sanitize($p['name']) ?><?php if ($p['is_featured']): ?> <span class="badge badge-success">Featured</span><?php endif; ?></td>
            <td class="mono small"><?= sanitize($p['sku']) ?></td>
            <td><?= sanitize($p['category_name']) ?></td>
            <td class="mono"><?= formatNaira($p['price']) ?></td>
            <td>
              <?php if ($p['stock_quantity'] <= $p['low_stock_threshold']): ?>
                <span class="badge bg-warning text-dark"><?= $p['stock_quantity'] ?></span>
              <?php else: ?>
                <?= $p['stock_quantity'] ?>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge <?= $p['is_active'] ? 'badge-success' : 'bg-secondary' ?>">
                <?= $p['is_active'] ? 'Active' : 'Inactive' ?>
              </span>
            </td>
            <td>
              <div class="d-flex gap-1">
                <a href="<?= BASE_URL ?>/admin/product-form.php?id=<?= $p['id'] ?>" class="icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                <form method="POST" class="d-inline" data-confirm="<?= $p['is_active'] ? 'Deactivate' : 'Activate' ?> this product?">
                  <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
                  <input type="hidden" name="toggle_id" value="<?= $p['id'] ?>">
                  <button class="icon-btn <?= $p['is_active'] ? 'danger' : '' ?>" title="<?= $p['is_active'] ? 'Deactivate' : 'Activate' ?>">
                    <i class="fas fa-<?= $p['is_active'] ? 'ban' : 'check' ?>"></i>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($products)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">No products found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
