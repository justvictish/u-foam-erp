<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

$categoryId = isset($_GET['category']) ? (int) $_GET['category'] : 0;
$search     = isset($_GET['q']) ? trim($_GET['q']) : '';

$categories = $pdo->query("SELECT * FROM categories WHERE is_active = 1")->fetchAll();

$sql    = "SELECT * FROM products WHERE is_active = 1";
$params = [];

if ($categoryId > 0) {
    $sql .= " AND category_id = ?";
    $params[] = $categoryId;
}

if ($search !== '') {
    $sql .= " AND (name LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY is_featured DESC, created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = 'Products';
include __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
  <!-- Page Header -->
  <div class="mb-5">
    <span class="eyebrow"><?= $search ? 'Search' : ($categoryId ? 'Category' : 'Catalog') ?></span>
    <h1 class="section-heading">
      <?php if ($search): ?>
        Search Results
      <?php elseif ($categoryId): ?>
        <?php 
          $catName = '';
          foreach ($categories as $c) {
            if ($c['id'] == $categoryId) {
              $catName = $c['name'];
              break;
            }
          }
          echo sanitize($catName);
        ?>
      <?php else: ?>
        All Products
      <?php endif; ?>
    </h1>
    <p class="section-sub">
      <?php if ($search): ?>
        Found <?= count($products) ?> result<?= count($products) !== 1 ? 's' : '' ?> for "<?= sanitize($search) ?>"
      <?php else: ?>
        Browse our complete collection of premium foam products
      <?php endif; ?>
    </p>
  </div>

  <!-- Category Filter -->
  <div class="mb-5">
    <div class="d-flex gap-2 flex-wrap align-items-center">
      <span class="eyebrow mb-0">Filter</span>
      <a href="<?= BASE_URL ?>/products.php" 
         class="category-chip <?= $categoryId === 0 ? 'active' : '' ?>">
        <i class="fas fa-th"></i> All
      </a>
      <?php foreach ($categories as $cat): ?>
        <a href="<?= BASE_URL ?>/products.php?category=<?= $cat['id'] ?>"
           class="category-chip <?= $categoryId === (int) $cat['id'] ? 'active' : '' ?>">
          <?= sanitize($cat['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Products Grid -->
  <?php if (empty($products)): ?>
    <div class="text-center py-5">
      <div style="font-size: 3rem; color: var(--ink-faint); margin-bottom: 1rem; opacity: 0.6;">
        <i class="fas fa-inbox"></i>
      </div>
      <h5 style="color: var(--navy);">No Products Found</h5>
      <p>Try adjusting your search or category filter.</p>
      <a href="<?= BASE_URL ?>/products.php" class="btn btn-accent mt-3">
        View All Products
      </a>
    </div>
  <?php else: ?>
    <div class="row g-4">
      <?php foreach ($products as $i => $product): ?>
        <div class="col-lg-4 col-md-6 reveal" style="transition-delay: <?= min($i * 0.06, 0.36) ?>s;">
          <div class="product-card">
            <div style="position: relative; overflow: hidden;">
              <a href="<?= BASE_URL ?>/product-detail.php?slug=<?= urlencode($product['slug']) ?>">
                <img src="<?= sanitize($product['image_url']) ?>" alt="<?= sanitize($product['name']) ?>" loading="lazy">
              </a>
              <?php if ($product['is_featured']): ?>
                <span class="badge badge-success" style="position: absolute; top: 12px; right: 12px; z-index: 10;">
                  <i class="fas fa-star"></i> Featured
                </span>
              <?php endif; ?>
            </div>
            
            <div class="card-body">
              <span class="badge-density">
                <i class="fas fa-layer-group"></i> <?= sanitize($product['foam_density']) ?>
              </span>

              <h6 class="mb-2">
                <a href="<?= BASE_URL ?>/product-detail.php?slug=<?= urlencode($product['slug']) ?>">
                  <?= sanitize($product['name']) ?>
                </a>
              </h6>

              <p class="text-muted small mb-3" style="min-height: 40px;">
                <?= sanitize(substr($product['description'] ?? '', 0, 85)) ?>...
              </p>

              <div class="mb-3">
                <p class="price-tag mb-2"><?= formatNaira($product['price']) ?></p>

                <?php if ($product['stock_quantity'] <= 0): ?>
                  <p class="stock-status stock-out">
                    <i class="fas fa-circle-xmark"></i> Out of stock
                  </p>
                <?php elseif ($product['stock_quantity'] <= $product['low_stock_threshold']): ?>
                  <p class="stock-status stock-low">
                    <i class="fas fa-triangle-exclamation"></i> <?= $product['stock_quantity'] ?> left
                  </p>
                <?php else: ?>
                  <p class="stock-status stock-in">
                    <i class="fas fa-circle-check"></i> In stock
                  </p>
                <?php endif; ?>
              </div>

              <button class="btn btn-accent w-100 add-to-cart-btn"
                      data-product-id="<?= $product['id'] ?>"
                      <?= $product['stock_quantity'] <= 0 ? 'disabled' : '' ?>>
                <i class="fas fa-cart-shopping"></i> Add to Cart
              </button>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
