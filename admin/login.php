<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin-auth.php';

if (isAdminLoggedIn()) {
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("
            SELECT a.*, r.name AS role_name, r.label AS role_label
            FROM admins a JOIN roles r ON a.role_id = r.id
            WHERE a.email = ?
        ");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($password, $admin['password_hash'])) {
            $errors[] = 'Incorrect email or password.';
        } elseif ((int) $admin['is_active'] === 0) {
            $errors[] = 'This admin account has been deactivated.';
        } else {
            session_regenerate_id(true);
            $_SESSION['admin_id']   = (int) $admin['id'];
            $_SESSION['admin_name'] = $admin['first_name'];

            $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?")->execute([$admin['id']]);
            logAdminActivity((int) $admin['id'], 'login', 'Logged in to admin panel');

            header('Location: ' . BASE_URL . '/admin/dashboard.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login | Umeson Foam</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400..800&family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="mesh-bg" aria-hidden="true"></div>
<div class="container">
  <div class="auth-card">
    <div class="text-center mb-3">
      <i class="fa-solid fa-layer-group" style="font-size:1.8rem;color:var(--ember);"></i>
    </div>
    <h3 class="mb-1 text-center">Admin Panel</h3>
    <p class="text-center text-muted small mb-4">Umeson Foam staff access only</p>

    <?php foreach ($errors as $error): ?>
      <div class="alert alert-danger"><?= sanitize($error) ?></div>
    <?php endforeach; ?>

    <form method="POST" action="">
      <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
      <div class="mb-3">
        <label class="form-label">Email address</label>
        <input type="email" name="email" class="form-control" required autofocus
               value="<?= isset($_POST['email']) ? sanitize($_POST['email']) : '' ?>">
      </div>
      <div class="mb-4">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-accent w-100">Log In</button>
    </form>

    <p class="text-center mt-4 mb-0 small">
      <a href="<?= BASE_URL ?>/index.php"><i class="fas fa-arrow-left"></i> Back to storefront</a>
    </p>
  </div>
</div>
</body>
</html>
