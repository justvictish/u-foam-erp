<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    redirect('/index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM customers WHERE email = ?");
        $stmt->execute([$email]);
        $customer = $stmt->fetch();

        if (!$customer || !password_verify($password, $customer['password_hash'])) {
            $errors[] = 'Incorrect email or password.';
        } elseif ((int) $customer['is_blocked'] === 1) {
            $errors[] = 'This account has been suspended. Please contact support.';
        } else {
            session_regenerate_id(true);
            $_SESSION['customer_id']   = (int) $customer['id'];
            $_SESSION['customer_name'] = $customer['first_name'];

            setFlash('success', 'Welcome back, ' . $customer['first_name'] . '!');
            redirect('/index.php');
        }
    }
}

$pageTitle = 'Login';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
  <div class="auth-card">
    <h3 class="mb-4 text-center">Log in to your account</h3>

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

    <p class="text-center mt-3 mb-0 small">
      Don't have an account? <a href="<?= BASE_URL ?>/auth/register.php">Create one</a>
    </p>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
