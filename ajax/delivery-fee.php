<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

$state = trim($_GET['state'] ?? '');

if ($state === '') {
    echo json_encode(['fee' => 0]);
    exit;
}

$stmt = $pdo->prepare("SELECT delivery_fee, estimated_days FROM delivery_locations WHERE state = ? AND is_active = 1");
$stmt->execute([$state]);
$row = $stmt->fetch();

if ($row) {
    echo json_encode(['fee' => (float) $row['delivery_fee'], 'days' => (int) $row['estimated_days']]);
} else {
    echo json_encode(['fee' => 5000.00, 'days' => 7]); // fallback for unlisted states
}
