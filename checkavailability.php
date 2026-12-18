<?php
// check_availability.php — AJAX endpoint
// Checks if a username or email is already taken in real time.
require_once 'config.php';

header('Content-Type: application/json');

$type  = $_POST['type']  ?? '';   // 'username' or 'email'
$value = trim($_POST['value'] ?? '');

if (!$value || !in_array($type, ['username', 'email'])) {
    echo json_encode(['available' => false, 'error' => 'Invalid request']);
    exit;
}

$db = getDB();

if ($type === 'username') {
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
} else {
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
}

$stmt->execute([$value]);
$exists = $stmt->fetch();

echo json_encode(['available' => !$exists]);