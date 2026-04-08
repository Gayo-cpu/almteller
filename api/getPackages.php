<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/class-database.php';

header('Content-Type: application/json; charset=utf-8');

$db = new Database($conn);

try {
    $query = "SELECT * FROM tour_packages ORDER BY created_at DESC";
    $db->prepare($query);
    $db->execute();
    $packages = $db->results();

    echo json_encode(['success' => true, 'data' => $packages]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
}

?>
