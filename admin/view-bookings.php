<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Handle status updates
if (isset($_POST['update_status']) && isset($_POST['booking_id']) && isset($_POST['status'])) {
    $booking_id = (int)$_POST['booking_id'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);

    if (in_array($status, ['pending', 'confirmed', 'cancelled'])) {
        mysqli_query($conn, "UPDATE bookings SET status = '$status' WHERE id = $booking_id");
        header('Location: view-bookings.php?updated=1');
        exit();
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Build query
$query = "SELECT * FROM bookings WHERE 1=1";
if ($status_filter && in_array($status_filter, ['pending', 'confirmed', 'cancelled'])) {
    $query .= " AND status = '$status_filter'";
}
if ($search) {
    $query .= " AND (name LIKE '%$search%' OR email LIKE '%$search%' OR package_name LIKE '%$search%')";
}
$query .= " ORDER BY created_at DESC";

$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings Management - TourComparison</title>
    <link rel="icon" type="image/x-icon" href="../assets/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="css/admin.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.min.css" rel="stylesheet">
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="adminSidebar">
        <div class="sidebar-header">
            <div class="sidebar-brand">
                <i class="fas fa-compass"></i>
                <span>TourComparison</span>
            </div>
            <button class="sidebar-close" id="sidebarToggler">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="index.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="view-bookings.php" class="nav-link active"><i class="fas fa-calendar-check"></i> Bookings</a></li>
                <li><a href="view-packages.php" class="nav-link"><i class="fas fa-suitcase"></i> Packages</a></li>
                <li><a href="add-package.php" class="nav-link"><i class="fas fa-plus"></i> Add Package</a></li>
                <li><a href="view-messages.php" class="nav-link"><i class="fas fa-envelope"></i> Messages</a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="logout.php" class="nav-link logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </nav>
    </aside>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Topbar -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="sidebar-toggle" id="sidebarToggler">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title">Bookings Management</h1>
            </div>
            <div class="topbar-right">
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?></span>
                    <a href="../index.php" class="btn btn-outline" target="_blank">
                        <i class="fas fa-external-link-alt"></i> View Site
                    </a>
                </div>
            </div>
        </header>

        <!-- Bookings Content -->
        <main class="dashboard">
            <!-- Filters -->
            <div class="data-card">
                <div class="card-header">
                    <h3>Filter Bookings</h3>
                </div>
                <div class="card-body">
                    <form method="GET" class="filters-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="status">Status</label>
                                <select name="status" id="status" class="form-control">
                                    <option value="">All Status</option>
                                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="search">Search</label>
                                <input type="text" name="search" id="search" class="form-control" placeholder="Name, email, or package..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div class="button-group">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Filter
                                    </button>
                                    <a href="view-bookings.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Clear
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Bookings Table -->
            <div class="data-card">
                <div class="card-header">
                    <h3>All Bookings</h3>
                    <div class="card-actions">
                        <span class="result-count"><?php echo mysqli_num_rows($result); ?> bookings found</span>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($result) > 0): ?>
                        <div class="table-responsive">
                            <table class="data-table" id="bookingsTable">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Customer</th>
                                        <th>Package</th>
                                        <th>Travelers</th>
                                        <th>Total Price</th>
                                        <th>Status</th>
                                        <th>Booking Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                        <tr>
                                            <td><?php echo $row['id']; ?></td>
                                            <td>
                                                <div class="customer-info">
                                                    <div class="customer-name"><?php echo htmlspecialchars($row['name']); ?></div>
                                                    <div class="customer-email"><?php echo htmlspecialchars($row['email']); ?></div>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['package_name']); ?></td>
                                            <td><?php echo $row['total_travelers']; ?> travelers</td>
                                            <td>$<?php echo number_format($row['total_price'], 2); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $row['status']; ?>">
                                                    <?php echo ucfirst($row['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y H:i', strtotime($row['created_at'])); ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="btn btn-sm btn-info" onclick="viewBooking(<?php echo $row['id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <div class="dropdown">
                                                        <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" data-toggle="dropdown">
                                                            <i class="fas fa-cog"></i>
                                                        </button>
                                                        <div class="dropdown-menu">
                                                            <form method="POST" class="dropdown-item-form">
                                                                <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                                                                <input type="hidden" name="status" value="confirmed">
                                                                <button type="submit" name="update_status" class="dropdown-item">
                                                                    <i class="fas fa-check text-success"></i> Confirm
                                                                </button>
                                                            </form>
                                                            <form method="POST" class="dropdown-item-form">
                                                                <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                                                                <input type="hidden" name="status" value="cancelled">
                                                                <button type="submit" name="update_status" class="dropdown-item">
                                                                    <i class="fas fa-times text-danger"></i> Cancel
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <p>No bookings found matching your criteria</p>
                            <a href="view-bookings.php" class="btn btn-primary">Clear Filters</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Booking Details Modal -->
    <div class="modal" id="bookingModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Booking Details</h3>
                <button class="modal-close" onclick="closeModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="bookingDetails">
                <!-- Booking details will be loaded here -->
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="js/admin.js"></script>
    <script>
        $(document).ready(function() {
            $('#bookingsTable').DataTable({
                "pageLength": 25,
                "responsive": true,
                "ordering": true,
                "order": [[0, 'desc']],
                "language": {
                    "search": "Search bookings:",
                    "lengthMenu": "Show _MENU_ bookings per page",
                    "info": "Showing _START_ to _END_ of _TOTAL_ bookings",
                    "paginate": {
                        "previous": "Previous",
                        "next": "Next"
                    }
                }
            });
        });

        function viewBooking(bookingId) {
            // Load booking details via AJAX
            fetch(`booking-details.php?id=${bookingId}`)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('bookingDetails').innerHTML = data;
                    document.getElementById('bookingModal').style.display = 'block';
                })
                .catch(error => {
                    console.error('Error loading booking details:', error);
                    alert('Error loading booking details');
                });
        }

        function closeModal() {
            document.getElementById('bookingModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('bookingModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        // Show success message if updated
        <?php if (isset($_GET['updated'])): ?>
            showNotification('Booking status updated successfully!', 'success');
        <?php endif; ?>
    </script>
</body>
</html>
