<?php
$currentPage = basename($_SERVER['SCRIPT_NAME']);
function navActive(string $page, string $current): string {
    return $page === $current ? 'active' : '';
}
?>
<aside class="admin-sidebar" id="adminSidebar">
  <div class="brand">
    <i class="fa-solid fa-layer-group"></i> Umeson<span style="color:var(--ember);">Admin</span>
  </div>

  <div class="admin-nav-section">Overview</div>
  <a href="<?= BASE_URL ?>/admin/dashboard.php" class="admin-nav-link <?= navActive('dashboard.php', $currentPage) ?>">
    <i class="fas fa-gauge-high"></i> Dashboard
  </a>

  <?php if (adminCan($admin, 'products')): ?>
    <div class="admin-nav-section">Catalog</div>
    <a href="<?= BASE_URL ?>/admin/products.php" class="admin-nav-link <?= navActive('products.php', $currentPage) ?>">
      <i class="fas fa-box"></i> Products
    </a>
  <?php endif; ?>

  <?php if (adminCan($admin, 'inventory')): ?>
    <a href="<?= BASE_URL ?>/admin/inventory.php" class="admin-nav-link <?= navActive('inventory.php', $currentPage) ?>">
      <i class="fas fa-warehouse"></i> Inventory
    </a>
  <?php endif; ?>

  <?php if (adminCan($admin, 'orders') || adminCan($admin, 'customers')): ?>
    <div class="admin-nav-section">Sales</div>
  <?php endif; ?>
  <?php if (adminCan($admin, 'orders')): ?>
    <a href="<?= BASE_URL ?>/admin/orders.php" class="admin-nav-link <?= navActive('orders.php', $currentPage) ?>">
      <i class="fas fa-receipt"></i> Orders
    </a>
  <?php endif; ?>
  <?php if (adminCan($admin, 'customers')): ?>
    <a href="<?= BASE_URL ?>/admin/customers.php" class="admin-nav-link <?= navActive('customers.php', $currentPage) ?>">
      <i class="fas fa-users"></i> Customers
    </a>
  <?php endif; ?>

  <?php if (adminCan($admin, 'all')): ?>
    <div class="admin-nav-section">System</div>
    <a href="<?= BASE_URL ?>/admin/admins.php" class="admin-nav-link <?= navActive('admins.php', $currentPage) ?>">
      <i class="fas fa-user-shield"></i> Admin Accounts
    </a>
    <a href="<?= BASE_URL ?>/admin/activity-logs.php" class="admin-nav-link <?= navActive('activity-logs.php', $currentPage) ?>">
      <i class="fas fa-clipboard-list"></i> Activity Logs
    </a>
  <?php endif; ?>
</aside>
