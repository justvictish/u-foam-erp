<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();

$customerId = currentCustomerId();
$cartItems  = getCartItems($pdo, $customerId);
$subtotal   = getCartSubtotal($cartItems);

$pageTitle = 'Your Cart';
include __DIR__ . '/includes/header.php';
?>

<div class="container my-4">
  <h3 class="mb-4"><i class="fa-solid fa-cart-shopping"></i> Your Cart</h3>

  <?php if (empty($cartItems)): ?>
    <div class="text-center py-5">
      <i class="fa-solid fa-cart-shopping fa-3x text-muted mb-3"></i>
      <p class="text-muted">Your cart is empty.</p>
      <a href="<?= BASE_URL ?>/products.php" class="btn btn-accent">Browse Products</a>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <div class="col-md-8">
        <?php foreach ($cartItems as $item): ?>
          <div class="d-flex align-items-center gap-3 border-bottom py-3 cart-item-row" id="cart-row-<?= $item['cart_id'] ?>">
            <img src="<?= sanitize($item['image_url']) ?>" alt="<?= sanitize($item['name']) ?>">
            <div class="flex-grow-1">
              <a href="<?= BASE_URL ?>/product-detail.php?slug=<?= urlencode($item['slug']) ?>" class="text-decoration-none text-dark">
                <h6 class="mb-1"><?= sanitize($item['name']) ?></h6>
              </a>
              <p class="text-muted small mb-0"><?= formatNaira($item['price']) ?> each</p>
            </div>
            <input type="number" class="form-control cart-qty-input" style="width:80px;"
                   value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock_quantity'] ?>"
                   data-cart-id="<?= $item['cart_id'] ?>" data-unit-price="<?= $item['price'] ?>"
                   data-last-good-qty="<?= $item['quantity'] ?>">
            <div class="text-end" style="width:120px;">
              <strong id="line-total-<?= $item['cart_id'] ?>"><?= formatNaira($item['price'] * $item['quantity']) ?></strong>
            </div>
            <button class="btn btn-sm btn-outline-danger cart-remove-btn" data-cart-id="<?= $item['cart_id'] ?>">
              <i class="fa-solid fa-trash"></i>
            </button>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="col-md-4">
        <div class="summary-box">
          <h5 class="mb-3">Order Summary</h5>
          <div class="d-flex justify-content-between mb-2">
            <span>Subtotal</span>
            <span id="cartSubtotal"><?= formatNaira($subtotal) ?></span>
          </div>
          <p class="text-muted small">Delivery fee &amp; tax are calculated at checkout.</p>
          <hr>
          <a href="<?= BASE_URL ?>/checkout.php" class="btn btn-accent w-100">
            Proceed to Checkout <i class="fa-solid fa-arrow-right"></i>
          </a>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
