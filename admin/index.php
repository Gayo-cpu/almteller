<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$total_bookings = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM bookings"))[0];
$total_packages = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM tour_packages"))[0];
$total_messages = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM messages"))[0];
$pending_bookings = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM bookings WHERE status = 'pending'"))[0];
$confirmed_bookings = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'"))[0];

$recent_bookings = mysqli_query($conn, "SELECT name, email, package_name, total_travelers, status, created_at FROM bookings ORDER BY created_at DESC LIMIT 5");

// Get monthly booking data for chart
$monthly_data = [];
$monthly_labels = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $month_name = date('M Y', strtotime("-$i months"));
    $count = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM bookings WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month'"))[0];
    $monthly_labels[] = $month_name;
    $monthly_data[] = (int)$count;
}

// Get revenue data
$revenue_data = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $revenue = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(total_price), 0) FROM bookings WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month'"))[0];
    $revenue_data[] = (float)$revenue;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - TourComparison</title>
    <link rel="icon" type="image/x-icon" href="../assets/favicon.ico">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="css/admin.css" rel="stylesheet">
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
                <li><a href="index.php" class="nav-link active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="view-bookings.php" class="nav-link"><i class="fas fa-calendar-check"></i> Bookings</a></li>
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
                <h1 class="page-title">Dashboard</h1>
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

        <!-- Dashboard Content -->
        <main class="dashboard">
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-content">
                            <div class="stat-value"><span id="totalBookings"><?php echo number_format($total_bookings); ?></span></div>
                        <div class="stat-label">Total Bookings</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-suitcase"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><span id="totalPackages"><?php echo number_format($total_packages); ?></span></div>
                        <div class="stat-label">Tour Packages</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><span id="pendingBookings"><?php echo number_format($pending_bookings); ?></span></div>
                        <div class="stat-label">Pending Bookings</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><span id="totalMessages"><?php echo number_format($total_messages); ?></span></div>
                        <div class="stat-label">Messages</div>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="charts-row">
                <div class="chart-card">
                    <div class="card-header">
                        <h3>Monthly Bookings</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="bookingsChart"></canvas>
                    </div>
                </div>
                <div class="chart-card">
                    <div class="card-header">
                        <h3>Revenue Trend</h3>
                    </div>
                    <div class="card-body">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Recent Bookings -->
            <div class="data-card">
                <div class="card-header">
                    <h3>Recent Bookings</h3>
                    <a href="view-bookings.php" class="btn btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($recent_bookings) > 0): ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Package</th>
                                        <th>Travelers</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = mysqli_fetch_assoc($recent_bookings)): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                                            <td><?php echo htmlspecialchars($row['package_name']); ?></td>
                                            <td><?php echo $row['total_travelers']; ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $row['status']; ?>">
                                                    <?php echo ucfirst($row['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <p>No bookings yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="data-card">
                <div class="card-header">
                    <h3>Quick Actions</h3>
                </div>
                <div class="card-body">
                    <div class="action-buttons">
                        <a href="add-package.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Add Package
                        </a>
                        <a href="view-bookings.php" class="btn btn-secondary">
                            <i class="fas fa-calendar-check"></i> Manage Bookings
                        </a>
                        <a href="view-messages.php" class="btn btn-secondary">
                            <i class="fas fa-envelope"></i> View Messages
                        </a>
                        <a href="view-packages.php" class="btn btn-secondary">
                            <i class="fas fa-edit"></i> Edit Packages
                        </a>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="js/admin.js"></script>
    <script>
        // Poll dashboard stats and update every 15 seconds
        (function() {
            const ids = ['totalBookings','totalPackages','pendingBookings','totalMessages'];
            function refresh() {
                fetch('/api/getStats.php').then(r => r.json()).then(d => {
                    if (!d.success) return;
                    const s = d.data;
                    document.getElementById('totalBookings').textContent = s.total_bookings.toLocaleString();
                    document.getElementById('totalPackages').textContent = s.total_packages.toLocaleString();
                    document.getElementById('pendingBookings').textContent = s.pending_bookings.toLocaleString();
                    document.getElementById('totalMessages').textContent = s.total_messages.toLocaleString();
                }).catch(err => console.warn('Stats refresh failed', err));
            }
            refresh();
            setInterval(refresh, 15000);
        })();
    </script>
    <script>
        // Bookings Chart
        const bookingsCtx = document.getElementById('bookingsChart');
        if (bookingsCtx) {
            new Chart(bookingsCtx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($monthly_labels); ?>,
                    datasets: [{
                        label: 'Bookings',
                        data: <?php echo json_encode($monthly_data); ?>,
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 }
                        }
                    }
                }
            });
        }

        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart');
        if (revenueCtx) {
            new Chart(revenueCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($monthly_labels); ?>,
                    datasets: [{
                        label: 'Revenue',
                        data: <?php echo json_encode($revenue_data); ?>,
                        backgroundColor: '#28a745',
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '$' + value.toLocaleString();
                                }
                            }
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>
