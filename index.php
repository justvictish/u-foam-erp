<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

$featured = $pdo->query("
    SELECT * FROM products WHERE is_featured = 1 AND is_active = 1 LIMIT 6
")->fetchAll();

$categories = $pdo->query("SELECT * FROM categories WHERE is_active = 1")->fetchAll();

$pageTitle = 'Home';
include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-lg-6">
        <span class="eyebrow">Nigeria's Comfort Engineers</span>
        <h1>Comfort,<br>engineered in layers.</h1>
        <p class="lead-text">Every Umeson mattress and cushion is built from tested foam densities — a cover, a comfort layer, and a support core — so you get the same feel, every time.</p>
        <div class="d-flex gap-3 flex-wrap">
          <a href="<?= BASE_URL ?>/products.php" class="btn btn-accent btn-lg">
            Shop the Collection
          </a>
          <a href="#featured" class="btn btn-outline-dark btn-lg">
            See What's Inside
          </a>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="comfort-stack" aria-hidden="true">
          <div class="stack-slab slab-cover">
            <span class="slab-label">Cool-Touch Cover<span class="slab-spec">Breathable knit fabric</span></span>
          </div>
          <div class="stack-slab slab-comfort">
            <span class="slab-label">Comfort Layer<span class="slab-spec">30D pressure-relief foam</span></span>
          </div>
          <div class="stack-slab slab-core">
            <span class="slab-label">Support Core<span class="slab-spec">45D high-density base</span></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Categories Section -->
<div class="container my-5">
  <div class="text-center mb-4">
    <span class="eyebrow d-flex justify-content-center">Shop by Category</span>
    <div class="category-chips justify-content-center reveal">
      <a href="<?= BASE_URL ?>/products.php" class="category-chip active">
        <i class="fas fa-th"></i> All Products
      </a>
      <?php foreach ($categories as $cat): ?>
        <a href="<?= BASE_URL ?>/products.php?category=<?= $cat['id'] ?>" class="category-chip">
          <?= sanitize($cat['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Featured Products -->
<div class="container mb-5" id="featured">
  <div class="text-center mb-4">
    <span class="eyebrow d-flex justify-content-center">Best Sellers</span>
    <h2 class="section-heading">Featured Products</h2>
    <p class="section-sub mx-auto">Handpicked premium foam products loved by our customers</p>
  </div>

  <div class="row g-4">
    <?php foreach ($featured as $i => $product): ?>
      <div class="col-lg-4 col-md-6 col-sm-6 reveal" style="transition-delay: <?= min($i * 0.08, 0.4) ?>s;">
        <div class="product-card">
          <div style="position: relative;">
            <a href="<?= BASE_URL ?>/product-detail.php?slug=<?= urlencode($product['slug']) ?>">
              <img src="<?= sanitize($product['image_url']) ?>" alt="<?= sanitize($product['name']) ?>" loading="lazy">
            </a>
            <?php if ($product['is_featured']): ?>
              <span class="badge badge-success" style="position: absolute; top: 12px; right: 12px;">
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
            <p class="text-muted small mb-2" style="min-height: 40px;">
              <?= sanitize(substr($product['description'] ?? '', 0, 80)) ?>...
            </p>

            <div class="mb-2">
              <p class="price-tag mb-1"><?= formatNaira($product['price']) ?></p>
              <?php if ($product['stock_quantity'] <= 0): ?>
                <p class="stock-status stock-out">
                  <i class="fas fa-circle-xmark"></i> Out of stock
                </p>
              <?php elseif ($product['stock_quantity'] <= $product['low_stock_threshold']): ?>
                <p class="stock-status stock-low">
                  <i class="fas fa-triangle-exclamation"></i> Only <?= $product['stock_quantity'] ?> left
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

  <div class="text-center mt-5">
    <a href="<?= BASE_URL ?>/products.php" class="btn btn-outline-dark btn-lg">
      View All Products <i class="fas fa-arrow-right ms-2"></i>
    </a>
  </div>
</div>

<!-- Real Spec Tiles (not decorative icons — actual numbers from how we operate) -->
<section class="container mb-5">
  <div class="text-center mb-4">
    <span class="eyebrow d-flex justify-content-center">By the Numbers</span>
    <h2 class="section-heading">Built on Real Specs</h2>
  </div>
  <div class="row g-4">
    <div class="col-md-4">
      <div class="spec-tile reveal">
        <span class="spec-value">25D&ndash;50D</span>
        <span class="spec-label">Foam density range across our catalog</span>
      </div>
    </div>
    <div class="col-md-4">
      <div class="spec-tile reveal">
        <span class="spec-value">2&ndash;5 days</span>
        <span class="spec-label">Average delivery window, nationwide</span>
      </div>
    </div>
    <div class="col-md-4">
      <div class="spec-tile reveal">
        <span class="spec-value">4 tiers</span>
        <span class="spec-label">Bronze to Platinum loyalty rewards</span>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
