<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['admin_id'])) {
  header('Location: login.php');
  exit();
}

$action = $_GET['action'] ?? '';
$id = (int)($_GET['id'] ?? 0);

if ($action === 'delete' && $id > 0) {
  $stmt = mysqli_prepare($conn, "DELETE FROM tour_packages WHERE id = ?");
  mysqli_stmt_bind_param($stmt, 'i', $id);
  if (mysqli_stmt_execute($stmt)) {
    $message = 'Package deleted successfully!';
  } else {
    $message = 'Delete failed: ' . mysqli_error($conn);
  }
  mysqli_stmt_close($stmt);
} else {
  $message = 'Invalid action.';
}

$_SESSION['message'] = $message;
header('Location: view-packages.php');
exit();
?>
