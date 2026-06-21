<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin-auth.php';

$admin = requireAdmin(['all']); // super_admin only

$logs = $pdo->query("
    SELECT l.*, a.first_name, a.last_name FROM admin_logs l
    JOIN admins a ON l.admin_id = a.id
    ORDER BY l.created_at DESC LIMIT 150
")->fetchAll();

$actionIcons = [
    'login' => 'right-to-bracket', 'logout' => 'right-from-bracket',
    'product_create' => 'plus', 'product_update' => 'pen', 'product_activate' => 'check', 'product_deactivate' => 'ban',
    'order_status_update' => 'truck-fast', 'customer_block' => 'ban', 'customer_unblock' => 'unlock',
    'restock' => 'warehouse', 'admin_create' => 'user-plus', 'admin_activate' => 'check', 'admin_deactivate' => 'ban',
];

$pageTitle = 'Activity Logs';
include __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-panel">
  <h5><i class="fas fa-clipboard-list"></i> Recent Activity (last 150 actions)</h5>
  <div class="table-responsive">
    <table class="admin-table">
      <thead><tr><th>Admin</th><th>Action</th><th>Details</th><th>IP</th><th>Date</th></tr></thead>
      <tbody>
        <?php foreach ($logs as $log): ?>
          <tr>
            <td><?= sanitize($log['first_name'] . ' ' . $log['last_name']) ?></td>
            <td>
              <i class="fas fa-<?= $actionIcons[$log['action']] ?? 'circle-info' ?>" style="color:var(--ember); width:16px;"></i>
              <?= sanitize(ucwords(str_replace('_', ' ', $log['action']))) ?>
            </td>
            <td class="text-muted small"><?= sanitize($log['description']) ?></td>
            <td class="mono small text-muted"><?= sanitize($log['ip_address']) ?></td>
            <td class="text-muted small"><?= date('d M Y, H:i', strtotime($log['created_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($logs)): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">No activity logged yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
