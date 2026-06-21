<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin-auth.php';

$admin = requireAdmin(['customers']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id'])) {
    if (!validateCSRF($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Invalid form submission.');
    } else {
        $toggleId = (int) $_POST['toggle_id'];
        $stmt = $pdo->prepare("SELECT first_name, last_name, is_blocked FROM customers WHERE id = ?");
        $stmt->execute([$toggleId]);
        $target = $stmt->fetch();

        if ($target) {
            $newStatus = $target['is_blocked'] ? 0 : 1;
            $pdo->prepare("UPDATE customers SET is_blocked = ? WHERE id = ?")->execute([$newStatus, $toggleId]);
            $name = $target['first_name'] . ' ' . $target['last_name'];
            logAdminActivity($admin['id'], $newStatus ? 'customer_block' : 'customer_unblock', $name);
            setFlash('success', ($newStatus ? 'Blocked' : 'Unblocked') . " {$name}.");
        }
    }
    redirect('/admin/customers.php');
}

$search = trim($_GET['q'] ?? '');
$sql = "SELECT * FROM customers";
$params = [];
if ($search !== '') {
    $sql .= " WHERE first_name LIKE ? OR last_name LIKE ? OR email LIKE ?";
    $params = ["%$search%", "%$search%", "%$search%"];
}
$sql .= " ORDER BY created_at DESC LIMIT 200";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$tierColors = ['Bronze' => '#cd7f32', 'Silver' => '#9ca3af', 'Gold' => '#d8a13a', 'Platinum' => '#6b7280'];

$pageTitle = 'Customers';
include __DIR__ . '/includes/admin-header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <form class="d-flex gap-2" method="GET">
    <input type="search" name="q" class="form-control" placeholder="Search name or email..." value="<?= sanitize($search) ?>" style="width:260px;">
    <button class="btn btn-outline-dark" type="submit"><i class="fas fa-magnifying-glass"></i></button>
  </form>
</div>

<div class="admin-panel">
  <div class="table-responsive">
    <table class="admin-table">
      <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Tier</th><th>Orders</th><th>Total Spent</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($customers as $c): ?>
          <tr>
            <td><?= sanitize($c['first_name'] . ' ' . $c['last_name']) ?></td>
            <td><?= sanitize($c['email']) ?></td>
            <td><?= sanitize($c['phone'] ?: '—') ?></td>
            <td><span class="role-pill" style="background:<?= $tierColors[$c['tier']] ?? '#e5e7eb' ?>22; color:<?= $tierColors[$c['tier']] ?? '#374151' ?>;"><?= sanitize($c['tier']) ?></span></td>
            <td><?= (int) $c['order_count'] ?></td>
            <td class="mono"><?= formatNaira($c['total_spent']) ?></td>
            <td>
              <span class="badge <?= $c['is_blocked'] ? 'badge-danger' : 'badge-success' ?>">
                <?= $c['is_blocked'] ? 'Blocked' : 'Active' ?>
              </span>
            </td>
            <td>
              <form method="POST" data-confirm="<?= $c['is_blocked'] ? 'Unblock' : 'Block' ?> <?= sanitize($c['first_name']) ?>?">
                <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
                <input type="hidden" name="toggle_id" value="<?= $c['id'] ?>">
                <button class="icon-btn <?= $c['is_blocked'] ? '' : 'danger' ?>" title="<?= $c['is_blocked'] ? 'Unblock' : 'Block' ?>">
                  <i class="fas fa-<?= $c['is_blocked'] ? 'unlock' : 'ban' ?>"></i>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($customers)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">No customers found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
