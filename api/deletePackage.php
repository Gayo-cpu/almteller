<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/class-database.php';

header('Content-Type: application/json; charset=utf-8');

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

$id = isset($data['id']) ? (int)$data['id'] : 0;
$csrf = isset($data['csrf_token']) ? $data['csrf_token'] : '';

if (!$id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid package id']);
    exit;
}

if (!validateCSRFToken($csrf)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

if (!isAdminLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$db = new Database($conn);

// Use prepared statement to delete
$db->prepare("DELETE FROM tour_packages WHERE id = ?");
$db->bind('i', $id);

if ($db->execute()) {
    echo json_encode(['success' => true]);
    exit;
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Delete failed']);
    exit;
}

?>
