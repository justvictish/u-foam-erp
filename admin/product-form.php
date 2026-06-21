<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin-auth.php';

$admin = requireAdmin(['products']);

$productId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$isEdit = $productId > 0;
$product = [
    'category_id' => '', 'sku' => '', 'name' => '', 'slug' => '', 'description' => '',
    'price' => '', 'stock_quantity' => 0, 'low_stock_threshold' => 10, 'foam_density' => '',
    'is_featured' => 0, 'is_active' => 1, 'image_url' => '',
];

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $existing = $stmt->fetch();
    if (!$existing) {
        setFlash('danger', 'Product not found.');
        redirect('/admin/products.php');
    }
    $product = $existing;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$errors = [];

function slugify(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $categoryId  = (int) ($_POST['category_id'] ?? 0);
        $sku         = sanitize($_POST['sku'] ?? '');
        $name        = sanitize($_POST['name'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $price       = (float) ($_POST['price'] ?? 0);
        $stock       = (int) ($_POST['stock_quantity'] ?? 0);
        $lowStock    = (int) ($_POST['low_stock_threshold'] ?? 10);
        $density     = sanitize($_POST['foam_density'] ?? '');
        $imageUrl    = sanitize($_POST['image_url'] ?? '');
        $isFeatured  = isset($_POST['is_featured']) ? 1 : 0;
        $isActive    = isset($_POST['is_active']) ? 1 : 0;
        $slug        = slugify($name);

        if ($categoryId <= 0) $errors[] = 'Please select a category.';
        if ($sku === '') $errors[] = 'SKU is required.';
        if ($name === '') $errors[] = 'Product name is required.';
        if ($price <= 0) $errors[] = 'Price must be greater than zero.';
        if ($stock < 0) $errors[] = 'Stock quantity cannot be negative.';
        if ($slug === '') $errors[] = 'Product name must contain at least one letter or number.';

        // SKU and slug must stay unique
        if (empty($errors)) {
            $checkSql = "SELECT id FROM products WHERE (sku = ? OR slug = ?)";
            $checkParams = [$sku, $slug];
            if ($isEdit) {
                $checkSql .= " AND id != ?";
                $checkParams[] = $productId;
            }
            $check = $pdo->prepare($checkSql);
            $check->execute($checkParams);
            if ($check->fetch()) {
                $errors[] = 'Another product already uses that SKU or a very similar name (slug conflict).';
            }
        }

        if (empty($errors)) {
            try {
                if ($isEdit) {
                    $pdo->prepare("
                        UPDATE products SET category_id=?, sku=?, name=?, slug=?, description=?, price=?,
                            stock_quantity=?, low_stock_threshold=?, foam_density=?, image_url=?, is_featured=?, is_active=?
                        WHERE id=?
                    ")->execute([$categoryId, $sku, $name, $slug, $description, $price, $stock, $lowStock, $density, $imageUrl, $isFeatured, $isActive, $productId]);
                    logAdminActivity($admin['id'], 'product_update', $name);
                    setFlash('success', "\"$name\" updated.");
                } else {
                    $pdo->prepare("
                        INSERT INTO products (category_id, sku, name, slug, description, price, stock_quantity, low_stock_threshold, foam_density, image_url, is_featured, is_active)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
                    ")->execute([$categoryId, $sku, $name, $slug, $description, $price, $stock, $lowStock, $density, $imageUrl ?: 'https://placehold.co/500x500?text=' . urlencode($name), $isFeatured, $isActive]);
                    logAdminActivity($admin['id'], 'product_create', $name);
                    setFlash('success', "\"$name\" created.");
                }
                redirect('/admin/products.php');
            } catch (PDOException $e) {
                $errors[] = 'Could not save product. Please check your inputs and try again.';
            }
        }

        // Re-populate $product with submitted values so the form keeps what was typed
        $product = array_merge($product, [
            'category_id' => $categoryId, 'sku' => $sku, 'name' => $name, 'description' => $description,
            'price' => $price, 'stock_quantity' => $stock, 'low_stock_threshold' => $lowStock,
            'foam_density' => $density, 'image_url' => $imageUrl, 'is_featured' => $isFeatured, 'is_active' => $isActive,
        ]);
    }
}

$pageTitle = $isEdit ? 'Edit Product' : 'Add Product';
include __DIR__ . '/includes/admin-header.php';
?>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?= sanitize($error) ?></div>
<?php endforeach; ?>

<form method="POST" action="">
  <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="admin-panel">
        <h5>Product Details</h5>
        <div class="mb-3">
          <label class="form-label">Product Name</label>
          <input type="text" name="name" class="form-control" required value="<?= sanitize($product['name']) ?>">
        </div>
        <div class="row">
          <div class="col-6 mb-3">
            <label class="form-label">SKU</label>
            <input type="text" name="sku" class="form-control mono" required value="<?= sanitize($product['sku']) ?>">
          </div>
          <div class="col-6 mb-3">
            <label class="form-label">Foam Density</label>
            <input type="text" name="foam_density" class="form-control" placeholder="e.g. 40D" value="<?= sanitize($product['foam_density']) ?>">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="4"><?= sanitize($product['description']) ?></textarea>
        </div>
        <div class="mb-0">
          <label class="form-label">Image URL</label>
          <input type="text" name="image_url" class="form-control" placeholder="https://..." value="<?= sanitize($product['image_url']) ?>">
          <small class="text-muted">No file upload yet — paste a direct image URL. Leave blank to auto-generate a placeholder.</small>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="admin-panel">
        <h5>Pricing &amp; Stock</h5>
        <div class="mb-3">
          <label class="form-label">Category</label>
          <select name="category_id" class="form-select" required>
            <option value="">Select category</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>" <?= (int) $product['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                <?= sanitize($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Price (₦)</label>
          <input type="number" step="0.01" min="0.01" name="price" class="form-control mono" required value="<?= sanitize((string) $product['price']) ?>">
        </div>
        <div class="row">
          <div class="col-6 mb-3">
            <label class="form-label">Stock Qty</label>
            <input type="number" min="0" name="stock_quantity" class="form-control" required value="<?= (int) $product['stock_quantity'] ?>">
          </div>
          <div class="col-6 mb-3">
            <label class="form-label">Low Stock At</label>
            <input type="number" min="0" name="low_stock_threshold" class="form-control" value="<?= (int) $product['low_stock_threshold'] ?>">
          </div>
        </div>
        <div class="form-check mb-2">
          <input type="checkbox" class="form-check-input" name="is_featured" id="isFeatured" <?= $product['is_featured'] ? 'checked' : '' ?>>
          <label class="form-check-label" for="isFeatured">Featured on homepage</label>
        </div>
        <div class="form-check mb-3">
          <input type="checkbox" class="form-check-input" name="is_active" id="isActive" <?= $product['is_active'] ? 'checked' : '' ?>>
          <label class="form-check-label" for="isActive">Active (visible in store)</label>
        </div>
        <button type="submit" class="btn btn-accent w-100"><?= $isEdit ? 'Save Changes' : 'Create Product' ?></button>
        <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-outline-dark w-100 mt-2">Cancel</a>
      </div>
    </div>
  </div>
</form>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
