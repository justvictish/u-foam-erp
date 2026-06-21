<?php
/**
 * Shared helper functions used across the whole site.
 * Include order: session.php -> db.php -> constants.php -> functions.php
 */

function sanitize(?string $value): string {
    return htmlspecialchars(trim((string) $value), ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void {
    header("Location: " . BASE_URL . $path);
    exit;
}

/* ---------------- CSRF protection ---------------- */

function generateCSRF(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRF(?string $token): bool {
    return $token !== null
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/* ---------------- Flash messages ---------------- */

function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/* ---------------- Auth helpers ---------------- */

function isLoggedIn(): bool {
    return isset($_SESSION['customer_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        setFlash('warning', 'Please log in to continue.');
        redirect('/auth/login.php');
    }
}

function currentCustomerId(): ?int {
    return $_SESSION['customer_id'] ?? null;
}

/* ---------------- Formatting ---------------- */

function formatNaira(float $amount): string {
    return NAIRA_SYMBOL . number_format($amount, 2);
}

/* ---------------- Order ID generation ---------------- */

function generateOrderID(PDO $pdo): string {
    $year   = date('Y');
    $prefix = "UMS-ORD-{$year}-";

    $stmt = $pdo->prepare(
        "SELECT order_id FROM orders WHERE order_id LIKE ? ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();

    $next = $last ? ((int) substr($last, -4)) + 1 : 1;

    return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
}

/* ---------------- Cart helpers ---------------- */

function getCartItems(PDO $pdo, int $customerId): array {
    $stmt = $pdo->prepare("
        SELECT c.id AS cart_id, c.quantity, p.id AS product_id, p.name,
               p.price, p.stock_quantity, p.image_url, p.slug
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.customer_id = ?
        ORDER BY c.added_at DESC
    ");
    $stmt->execute([$customerId]);
    return $stmt->fetchAll();
}

function getCartCount(PDO $pdo, int $customerId): int {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE customer_id = ?");
    $stmt->execute([$customerId]);
    return (int) $stmt->fetchColumn();
}

function getCartSubtotal(array $cartItems): float {
    $subtotal = 0.0;
    foreach ($cartItems as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
    return $subtotal;
}

/* ---------------- Settings ---------------- */

function getSetting(PDO $pdo, string $key, string $default = ''): string {
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();
    return $value !== false ? $value : $default;
}

/* ---------------- Delivery fee ---------------- */

function getDeliveryFee(PDO $pdo, string $state): float {
    $stmt = $pdo->prepare("SELECT delivery_fee FROM delivery_locations WHERE state = ? AND is_active = 1");
    $stmt->execute([$state]);
    $fee = $stmt->fetchColumn();
    return $fee !== false ? (float) $fee : 5000.00; // fallback flat fee for unlisted states
}

/* ---------------- Tier auto-update ---------------- */

function updateCustomerTier(PDO $pdo, int $customerId): void {
    $stmt = $pdo->prepare("SELECT total_spent, order_count FROM customers WHERE id = ?");
    $stmt->execute([$customerId]);
    $customer = $stmt->fetch();
    if (!$customer) return;

    $tierStmt = $pdo->prepare("
        SELECT name FROM customer_tiers
        WHERE min_spend <= ? AND min_orders <= ?
        ORDER BY min_spend DESC LIMIT 1
    ");
    $tierStmt->execute([$customer['total_spent'], $customer['order_count']]);
    $tier = $tierStmt->fetchColumn() ?: 'Bronze';

    $pdo->prepare("UPDATE customers SET tier = ? WHERE id = ?")->execute([$tier, $customerId]);
}
