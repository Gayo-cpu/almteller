<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/class-database.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

// Support form-encoded fallback
if (!$data) {
    $data = $_POST;
}

$csrf = $data['csrf_token'] ?? '';
if (!validateCSRFToken($csrf)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

$name = trim($data['name'] ?? '');
$email = trim($data['email'] ?? '');
$phone = trim($data['phone'] ?? '');
$adults = (int)($data['adults'] ?? 1);
$children = (int)($data['children'] ?? 0);
$start_date = trim($data['start_date'] ?? '');
$package_id = (int)($data['package_id'] ?? 0);
$special_requests = trim($data['special_requests'] ?? '');

// Basic validation
if (!$name || !$email || !$package_id || !$adults || !$start_date) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid email']);
    exit;
}

// Fetch package details
$db = new Database($conn);
$db->prepare("SELECT tp.*, d.name as destination_name FROM tour_packages tp JOIN destinations d ON tp.destination_id = d.id WHERE tp.id = ?");
$db->bind('i', $package_id);
$db->execute();
$package = $db->single();

if (!$package) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Package not found']);
    exit;
}

$adult_price = (float)$package['price_per_person'];
$child_price = $adult_price * 0.5;
$total_price = ($adults * $adult_price) + ($children * $child_price);
$total_travelers = $adults + $children;

// Insert booking
$insert_sql = "INSERT INTO bookings (tour_package_id, package_name, destination_name, tour_operator, name, email, phone, adults, children, total_travelers, start_date, total_price, currency, special_requests, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
$db->prepare($insert_sql);

// bind parameters
$package_name = $package['package_name'];
$destination_name = $package['destination_name'];
$tour_operator = $package['tour_operator'] ?? '';
$currency = $package['currency'] ?? 'USD';

$db->bind('issssssiisidss', $package_id, $package_name, $destination_name, $tour_operator, $name, $email, $phone, $adults, $children, $total_travelers, $start_date, $total_price, $currency, $special_requests);

if ($db->execute()) {
    $booking_id = $db->lastId();
    echo json_encode(['success' => true, 'id' => $booking_id]);
    exit;
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to save booking']);
    exit;
}

?>
