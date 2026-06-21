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
        $firstName = sanitize($_POST['first_name'] ?? '');
        $lastName  = sanitize($_POST['last_name'] ?? '');
        $email     = strtolower(trim($_POST['email'] ?? ''));
        $phone     = sanitize($_POST['phone'] ?? '');
        $password  = $_POST['password'] ?? '';
        $confirm   = $_POST['confirm_password'] ?? '';

        if ($firstName === '' || $lastName === '') $errors[] = 'First and last name are required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';

        if (empty($errors)) {
            $check = $pdo->prepare("SELECT id FROM customers WHERE email = ?");
            $check->execute([$email]);
            if ($check->fetch()) {
                $errors[] = 'An account with that email already exists.';
            }
        }

        if (empty($errors)) {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    INSERT INTO customers (first_name, last_name, email, password_hash, phone)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$firstName, $lastName, $email, $hash, $phone]);

                session_regenerate_id(true);
                $_SESSION['customer_id']   = (int) $pdo->lastInsertId();
                $_SESSION['customer_name'] = $firstName;

                setFlash('success', 'Welcome to Umeson Foam, ' . $firstName . '!');
                redirect('/index.php');
            } catch (PDOException $e) {
                // Most likely cause: the email was registered by someone else
                // in the split second between our check above and this insert.
                $errors[] = 'An account with that email already exists.';
            }
        }
    }
}

$pageTitle = 'Create Account';
include __DIR__ . '/../includes/header.php';
?>

<div class="container">
  <div class="auth-card">
    <h3 class="mb-4 text-center">Create your account</h3>

    <?php foreach ($errors as $error): ?>
      <div class="alert alert-danger"><?= sanitize($error) ?></div>
    <?php endforeach; ?>

    <form method="POST" action="">
      <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">

      <div class="row">
        <div class="col-6 mb-3">
          <label class="form-label">First name</label>
          <input type="text" name="first_name" class="form-control" required
                 value="<?= isset($_POST['first_name']) ? sanitize($_POST['first_name']) : '' ?>">
        </div>
        <div class="col-6 mb-3">
          <label class="form-label">Last name</label>
          <input type="text" name="last_name" class="form-control" required
                 value="<?= isset($_POST['last_name']) ? sanitize($_POST['last_name']) : '' ?>">
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label">Email address</label>
        <input type="email" name="email" class="form-control" required
               value="<?= isset($_POST['email']) ? sanitize($_POST['email']) : '' ?>">
      </div>

      <div class="mb-3">
        <label class="form-label">Phone number</label>
        <input type="text" name="phone" class="form-control"
               value="<?= isset($_POST['phone']) ? sanitize($_POST['phone']) : '' ?>">
      </div>

      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required minlength="6">
      </div>

      <div class="mb-4">
        <label class="form-label">Confirm password</label>
        <input type="password" name="confirm_password" class="form-control" required minlength="6">
      </div>

      <button type="submit" class="btn btn-accent w-100">Create Account</button>
    </form>

    <p class="text-center mt-3 mb-0 small">
      Already have an account? <a href="<?= BASE_URL ?>/auth/login.php">Log in</a>
    </p>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
