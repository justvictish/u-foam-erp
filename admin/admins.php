<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin-auth.php';

$admin = requireAdmin(['all']); // super_admin only — 'all' permission gate

$roles = $pdo->query("SELECT * FROM roles ORDER BY id")->fetchAll();
$errors = [];

// ---- Create new admin ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_admin'])) {
    if (!validateCSRF($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid form submission.';
    } else {
        $firstName = sanitize($_POST['first_name'] ?? '');
        $lastName  = sanitize($_POST['last_name'] ?? '');
        $email     = strtolower(trim($_POST['email'] ?? ''));
        $roleId    = (int) ($_POST['role_id'] ?? 0);
        $password  = $_POST['password'] ?? '';

        if ($firstName === '' || $lastName === '') $errors[] = 'First and last name are required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($roleId <= 0) $errors[] = 'Please select a role.';

        if (empty($errors)) {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("
                    INSERT INTO admins (role_id, first_name, last_name, email, password_hash)
                    VALUES (?, ?, ?, ?, ?)
                ")->execute([$roleId, $firstName, $lastName, $email, $hash]);
                logAdminActivity($admin['id'], 'admin_create', "$firstName $lastName ($email)");
                setFlash('success', "Admin account created for $firstName $lastName.");
                redirect('/admin/admins.php');
            } catch (PDOException $e) {
                $errors[] = 'An admin with that email already exists.';
            }
        }
    }
}

// ---- Toggle active/inactive ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id'])) {
    if (!validateCSRF($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Invalid form submission.');
    } else {
        $toggleId = (int) $_POST['toggle_id'];

        if ($toggleId === (int) $admin['id']) {
            setFlash('danger', "You can't deactivate your own account.");
        } else {
            $stmt = $pdo->prepare("SELECT first_name, last_name, is_active FROM admins WHERE id = ?");
            $stmt->execute([$toggleId]);
            $target = $stmt->fetch();

            if ($target) {
                $newStatus = $target['is_active'] ? 0 : 1;
                $pdo->prepare("UPDATE admins SET is_active = ? WHERE id = ?")->execute([$newStatus, $toggleId]);
                $name = $target['first_name'] . ' ' . $target['last_name'];
                logAdminActivity($admin['id'], $newStatus ? 'admin_activate' : 'admin_deactivate', $name);
                setFlash('success', ($newStatus ? 'Activated' : 'Deactivated') . " $name.");
            }
        }
    }
    redirect('/admin/admins.php');
}

$admins = $pdo->query("
    SELECT a.*, r.label AS role_label FROM admins a
    JOIN roles r ON a.role_id = r.id
    ORDER BY a.created_at DESC
")->fetchAll();

$pageTitle = 'Admin Accounts';
include __DIR__ . '/includes/admin-header.php';
?>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger"><?= sanitize($error) ?></div>
<?php endforeach; ?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="admin-panel">
      <h5><i class="fas fa-user-shield"></i> Admin Accounts</h5>
      <div class="table-responsive">
        <table class="admin-table">
          <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Last Login</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($admins as $a): ?>
              <tr>
                <td><?= sanitize($a['first_name'] . ' ' . $a['last_name']) ?> <?php if ((int)$a['id'] === (int)$admin['id']): ?><span class="text-muted small">(you)</span><?php endif; ?></td>
                <td><?= sanitize($a['email']) ?></td>
                <td><span class="role-pill"><?= sanitize($a['role_label']) ?></span></td>
                <td class="text-muted small"><?= $a['last_login'] ? date('d M Y, H:i', strtotime($a['last_login'])) : 'Never' ?></td>
                <td><span class="badge <?= $a['is_active'] ? 'badge-success' : 'bg-secondary' ?>"><?= $a['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                <td>
                  <?php if ((int) $a['id'] !== (int) $admin['id']): ?>
                    <form method="POST" data-confirm="<?= $a['is_active'] ? 'Deactivate' : 'Activate' ?> this admin account?">
                      <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
                      <input type="hidden" name="toggle_id" value="<?= $a['id'] ?>">
                      <button class="icon-btn <?= $a['is_active'] ? 'danger' : '' ?>" title="<?= $a['is_active'] ? 'Deactivate' : 'Activate' ?>">
                        <i class="fas fa-<?= $a['is_active'] ? 'ban' : 'check' ?>"></i>
                      </button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="admin-panel">
      <h5><i class="fas fa-user-plus"></i> Add Admin</h5>
      <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= generateCSRF() ?>">
        <input type="hidden" name="create_admin" value="1">
        <div class="row">
          <div class="col-6 mb-3">
            <label class="form-label">First Name</label>
            <input type="text" name="first_name" class="form-control" required>
          </div>
          <div class="col-6 mb-3">
            <label class="form-label">Last Name</label>
            <input type="text" name="last_name" class="form-control" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Role</label>
          <select name="role_id" class="form-select" required>
            <option value="">Select role</option>
            <?php foreach ($roles as $r): ?>
              <option value="<?= $r['id'] ?>"><?= sanitize($r['label']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Temporary Password</label>
          <input type="password" name="password" class="form-control" minlength="6" required>
        </div>
        <button type="submit" class="btn btn-accent w-100">Create Admin</button>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
