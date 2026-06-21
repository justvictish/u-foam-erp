<?php
// Expects $pageTitle to optionally be set before include.
$pageTitle = $pageTitle ?? SITE_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= sanitize($pageTitle) ?> | <?= SITE_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400..800&family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="mesh-bg" aria-hidden="true"></div>

<div id="cartDrawerBackdrop"></div>
<aside id="cartDrawer" aria-label="Shopping cart">
  <div class="drawer-header">
    <h5><i class="fas fa-cart-shopping"></i> Your Cart</h5>
    <button class="drawer-close" aria-label="Close cart"><i class="fas fa-xmark"></i></button>
  </div>
  <div class="drawer-body"></div>
  <div class="drawer-footer"></div>
</aside>

<?php include __DIR__ . '/navbar.php'; ?>
<?php $flash = getFlash(); if ($flash): ?>
  <div class="container mt-3">
    <div class="alert alert-<?= sanitize($flash['type']) ?> alert-dismissible fade show" role="alert">
      <?= sanitize($flash['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  </div>
<?php endif; ?>
