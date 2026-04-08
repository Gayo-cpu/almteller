<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/class-database.php';

header('Content-Type: application/json; charset=utf-8');

$db = new Database($conn);

$stats = [
    'total_bookings' => 0,
    'total_packages' => 0,
    'total_messages' => 0,
    'pending_bookings' => 0,
    'confirmed_bookings' => 0
];

$res = $conn->query("SELECT COUNT(*) as c FROM bookings");
if ($res) { $stats['total_bookings'] = (int)$res->fetch_assoc()['c']; }
$res = $conn->query("SELECT COUNT(*) as c FROM tour_packages");
if ($res) { $stats['total_packages'] = (int)$res->fetch_assoc()['c']; }
$res = $conn->query("SELECT COUNT(*) as c FROM messages");
if ($res) { $stats['total_messages'] = (int)$res->fetch_assoc()['c']; }
$res = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE status = 'pending'");
if ($res) { $stats['pending_bookings'] = (int)$res->fetch_assoc()['c']; }
$res = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE status = 'confirmed'");
if ($res) { $stats['confirmed_bookings'] = (int)$res->fetch_assoc()['c']; }

echo json_encode(['success' => true, 'data' => $stats]);

?>
