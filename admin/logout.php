<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin-auth.php';

if (isAdminLoggedIn()) {
    logAdminActivity(currentAdminId(), 'logout', 'Logged out of admin panel');
}

unset($_SESSION['admin_id'], $_SESSION['admin_name']);

header('Location: ' . BASE_URL . '/admin/login.php');
exit;
