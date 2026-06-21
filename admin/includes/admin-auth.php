<?php
/**
 * Admin authentication + role-permission guard.
 * Include this at the top of every admin/*.php page (after the standard
 * config requires), then call requireAdmin() with the permission key(s)
 * that page needs.
 *
 * Usage:
 *   $admin = requireAdmin(['products']);   // page needs the "products" permission
 *   $admin = requireAdmin();               // page just needs ANY logged-in admin
 */

function isAdminLoggedIn(): bool {
    return isset($_SESSION['admin_id']);
}

function currentAdminId(): ?int {
    return $_SESSION['admin_id'] ?? null;
}

/**
 * @param string[] $requiredPermissions Permission keys the current page needs.
 *                                      Empty array = any logged-in admin may view it.
 * @return array The admin row (with role_name, role_label, permissions added).
 */
function requireAdmin(array $requiredPermissions = []): array {
    global $pdo;

    if (!isAdminLoggedIn()) {
        setFlash('warning', 'Please log in to access the admin panel.');
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT a.*, r.name AS role_name, r.label AS role_label, r.permissions
        FROM admins a
        JOIN roles r ON a.role_id = r.id
        WHERE a.id = ? AND a.is_active = 1
    ");
    $stmt->execute([currentAdminId()]);
    $admin = $stmt->fetch();

    if (!$admin) {
        // Account was deactivated or deleted since login — force a clean re-login.
        $_SESSION = [];
        session_destroy();
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }

    $permissions = json_decode($admin['permissions'], true) ?: [];
    $hasAccess = in_array('all', $permissions, true);

    if (!$hasAccess && !empty($requiredPermissions)) {
        $hasAccess = (bool) array_intersect($requiredPermissions, $permissions);
    } elseif (!$hasAccess && empty($requiredPermissions)) {
        $hasAccess = true; // page only requires being logged in, any role passes
    }

    if (!$hasAccess) {
        http_response_code(403);
        adminDenyAccess($admin);
    }

    return $admin;
}

function adminDenyAccess(array $admin): void {
    ?>
    <!DOCTYPE html>
    <html><head><title>Access Denied</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head><body class="d-flex align-items-center justify-content-center" style="height:100vh;background:#f8fafc;">
    <div class="text-center">
        <h1 class="display-1 text-danger">403</h1>
        <h4>Access Denied</h4>
        <p class="text-muted">Your role (<?= htmlspecialchars($admin['role_label']) ?>) doesn't have permission to view this page.</p>
        <a href="<?= BASE_URL ?>/admin/dashboard.php" class="btn btn-dark mt-2">Back to Dashboard</a>
    </div>
    </body></html>
    <?php
    exit;
}

/**
 * Check (without redirecting) whether the currently-logged-in admin has a permission.
 * Useful for conditionally showing/hiding sidebar links and buttons.
 */
function adminCan(array $admin, string $permission): bool {
    $permissions = json_decode($admin['permissions'], true) ?: [];
    return in_array('all', $permissions, true) || in_array($permission, $permissions, true);
}

function logAdminActivity(int $adminId, string $action, string $description = ''): void {
    global $pdo;
    try {
        $pdo->prepare("
            INSERT INTO admin_logs (admin_id, action, description, ip_address)
            VALUES (?, ?, ?, ?)
        ")->execute([$adminId, $action, $description, $_SERVER['REMOTE_ADDR'] ?? '']);
    } catch (PDOException $e) {
        // Logging failures should never break the actual admin action being performed.
    }
}
