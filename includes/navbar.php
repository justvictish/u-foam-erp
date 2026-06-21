<?php
$navCartCount = 0;
if (isLoggedIn()) {
    $navCartCount = getCartCount($pdo, currentCustomerId());
}
?>
<nav class="navbar navbar-expand-lg navbar-light" id="mainNavbar">
  <div class="container">
    <a class="navbar-brand" href="<?= BASE_URL ?>/index.php">
      <i class="fa-solid fa-layer-group"></i> Umeson<span class="brand-accent">Foam</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/products.php">Products</a></li>
      </ul>
      <form class="d-flex me-3 position-relative" id="navSearchForm" action="<?= BASE_URL ?>/products.php" method="GET">
        <input class="form-control form-control-sm" type="search" name="q" id="navSearchInput"
               placeholder="Search foam products..." autocomplete="off"
               value="<?= isset($_GET['q']) ? sanitize($_GET['q']) : '' ?>">
        <div id="searchSuggestions" class="list-group position-absolute w-100" style="top: 100%; z-index: 1050;"></div>
      </form>
      <ul class="navbar-nav align-items-lg-center">
        <li class="nav-item">
          <a class="nav-link position-relative" href="<?= BASE_URL ?>/cart.php" id="cartTriggerLink">
            <i class="fa-solid fa-cart-shopping"></i> Cart
            <?php if ($navCartCount > 0): ?>
              <span class="badge rounded-pill bg-danger cart-badge"><?= $navCartCount ?></span>
            <?php endif; ?>
          </a>
        </li>
        <?php if (isLoggedIn()): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
              <i class="fa-solid fa-circle-user"></i> <?= sanitize($_SESSION['customer_name'] ?? 'Account') ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/my-orders.php">My Orders</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/auth/logout.php">Logout</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/auth/login.php">Login</a></li>
          <li class="nav-item">
            <a class="btn btn-sm btn-accent ms-2" href="<?= BASE_URL ?>/auth/register.php">Register</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
