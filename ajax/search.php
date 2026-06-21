<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');

if (strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, name, slug, price, image_url
    FROM products
    WHERE is_active = 1 AND name LIKE ?
    ORDER BY sold_count DESC
    LIMIT 6
");
$stmt->execute(["%$q%"]);
$results = $stmt->fetchAll();

foreach ($results as &$r) {
    $r['price_formatted'] = formatNaira($r['price']);
}

echo json_encode($results);
