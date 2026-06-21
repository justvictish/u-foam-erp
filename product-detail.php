<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

$slug = $_GET['slug'] ?? '';

$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name, c.id AS category_id
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.slug = ? AND p.is_active = 1
");
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product Not Found';
    include __DIR__ . '/includes/header.php';
    echo '<div class="container my-5 text-center"><h3>Product not found</h3><a href="' . BASE_URL . '/products.php" class="btn btn-accent mt-3">Back to Products</a></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

// Related products from same category
$relatedStmt = $pdo->prepare("
    SELECT * FROM products
    WHERE category_id = ? AND id != ? AND is_active = 1
    LIMIT 4
");
$relatedStmt->execute([$product['category_id'], $product['id']]);
$related = $relatedStmt->fetchAll();

$pageTitle = $product['name'];
include __DIR__ . '/includes/header.php';
?>

<div class="container my-4">
  <nav style="--bs-breadcrumb-divider: '›';" aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/products.php?category=<?= $product['category_id'] ?>"><?= sanitize($product['category_name']) ?></a></li>
      <li class="breadcrumb-item active"><?= sanitize($product['name']) ?></li>
    </ol>
  </nav>

  <div class="row g-4">
    <div class="col-md-5">
      <img src="<?= sanitize($product['image_url']) ?>" class="img-fluid rounded-3 shadow-sm" alt="<?= sanitize($product['name']) ?>">
    </div>
    <div class="col-md-7">
      <span class="badge-density mb-2"><i class="fas fa-layer-group"></i> <?= sanitize($product['foam_density']) ?> Density</span>
      <h2><?= sanitize($product['name']) ?></h2>
      <p class="text-muted mono">SKU: <?= sanitize($product['sku']) ?></p>
      <h3 class="price-tag"><?= formatNaira($product['price']) ?></h3>

      <?php if ($product['stock_quantity'] <= 0): ?>
        <p class="stock-out fw-bold"><i class="fa-solid fa-circle-xmark"></i> Out of stock</p>
      <?php elseif ($product['stock_quantity'] <= $product['low_stock_threshold']): ?>
        <p class="stock-low fw-bold"><i class="fa-solid fa-triangle-exclamation"></i> Only <?= $product['stock_quantity'] ?> left in stock</p>
      <?php else: ?>
        <p class="text-success fw-bold"><i class="fa-solid fa-circle-check"></i> In stock</p>
      <?php endif; ?>

      <p class="mt-3"><?= nl2br(sanitize($product['description'])) ?></p>

      <?php if ($product['stock_quantity'] > 0): ?>
        <div class="d-flex align-items-center gap-3 mt-4">
          <div class="input-group" style="width: 140px;">
            <button class="btn btn-outline-secondary" type="button" id="qtyMinus">−</button>
            <input type="number" id="productQty" class="form-control text-center" value="1" min="1" max="<?= $product['stock_quantity'] ?>">
            <button class="btn btn-outline-secondary" type="button" id="qtyPlus">+</button>
          </div>
          <button class="btn btn-accent btn-lg add-to-cart-btn" data-product-id="<?= $product['id'] ?>" data-use-qty-input="1">
            <i class="fa-solid fa-cart-plus"></i> Add to Cart
          </button>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!empty($related)): ?>
    <h4 class="mt-5 mb-3">You may also like</h4>
    <div class="row g-4">
      <?php foreach ($related as $r): ?>
        <div class="col-md-3 col-6">
          <div class="card product-card">
            <a href="<?= BASE_URL ?>/product-detail.php?slug=<?= urlencode($r['slug']) ?>">
              <img src="<?= sanitize($r['image_url']) ?>" alt="<?= sanitize($r['name']) ?>">
            </a>
            <div class="card-body">
              <h6><a href="<?= BASE_URL ?>/product-detail.php?slug=<?= urlencode($r['slug']) ?>" class="text-decoration-none text-dark"><?= sanitize($r['name']) ?></a></h6>
              <p class="price-tag"><?= formatNaira($r['price']) ?></p>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script>
document.getElementById('qtyPlus')?.addEventListener('click', () => {
  const input = document.getElementById('productQty');
  if (parseInt(input.value) < parseInt(input.max)) input.value = parseInt(input.value) + 1;
});
document.getElementById('qtyMinus')?.addEventListener('click', () => {
  const input = document.getElementById('productQty');
  if (parseInt(input.value) > 1) input.value = parseInt(input.value) - 1;
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
