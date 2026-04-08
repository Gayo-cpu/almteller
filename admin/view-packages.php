<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Get search/filter parameters
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$destination_filter = isset($_GET['destination']) ? mysqli_real_escape_string($conn, $_GET['destination']) : '';

// Build query
$query = "SELECT * FROM tour_packages WHERE 1=1";
if ($search) {
    $query .= " AND (package_name LIKE '%$search%' OR destination LIKE '%$search%' OR description LIKE '%$search%')";
}
if ($destination_filter) {
    $query .= " AND destination = '$destination_filter'";
}
$query .= " ORDER BY created_at DESC";

$result = mysqli_query($conn, $query);

// Get unique destinations for filter
$destinations_result = mysqli_query($conn, "SELECT DISTINCT destination FROM tour_packages ORDER BY destination");
$destinations = [];
while ($row = mysqli_fetch_assoc($destinations_result)) {
    $destinations[] = $row['destination'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Packages Management - TourComparison</title>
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
                <li><a href="view-bookings.php" class="nav-link"><i class="fas fa-calendar-check"></i> Bookings</a></li>
                <li><a href="view-packages.php" class="nav-link active"><i class="fas fa-suitcase"></i> Packages</a></li>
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
                <h1 class="page-title">Packages Management</h1>
            </div>
            <div class="topbar-right">
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?></span>
                    <a href="add-package.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Package
                    </a>
                </div>
            </div>
        </header>

        <!-- Packages Content -->
        <main class="dashboard">
            <!-- Filters -->
            <div class="data-card">
                <div class="card-header">
                    <h3>Filter Packages</h3>
                </div>
                <div class="card-body">
                    <form method="GET" class="filters-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="search">Search</label>
                                <input type="text" name="search" id="search" class="form-control" placeholder="Package name, destination, or description..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="form-group">
                                <label for="destination">Destination</label>
                                <select name="destination" id="destination" class="form-control">
                                    <option value="">All Destinations</option>
                                    <?php foreach ($destinations as $dest): ?>
                                        <option value="<?php echo htmlspecialchars($dest); ?>" <?php echo $destination_filter === $dest ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($dest); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div class="button-group">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Filter
                                    </button>
                                    <a href="view-packages.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Clear
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Packages Table -->
            <div class="data-card">
                <div class="card-header">
                    <h3>All Packages</h3>
                    <div class="card-actions">
                        <span class="result-count"><?php echo mysqli_num_rows($result); ?> packages found</span>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($result) > 0): ?>
                        <div class="table-responsive">
                            <table class="data-table" id="packagesTable">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Image</th>
                                        <th>Package Details</th>
                                        <th>Destination</th>
                                        <th>Duration</th>
                                        <th>Price</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                        <tr>
                                            <td><?php echo $row['id']; ?></td>
                                            <td>
                                                <img src="../<?php echo htmlspecialchars($row['image_url']); ?>" alt="<?php echo htmlspecialchars($row['package_name']); ?>" class="package-thumbnail">
                                            </td>
                                            <td>
                                                <div class="package-info">
                                                    <div class="package-name"><?php echo htmlspecialchars($row['package_name']); ?></div>
                                                    <div class="package-description"><?php echo htmlspecialchars(substr($row['description'], 0, 100)) . (strlen($row['description']) > 100 ? '...' : ''); ?></div>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['destination']); ?></td>
                                            <td><?php echo $row['duration']; ?> days</td>
                                            <td class="price-cell">$<?php echo number_format($row['price'], 2); ?></td>
                                            <td>
                                                <span class="status-badge status-active">Active</span>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="edit-package.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button class="btn btn-sm btn-danger" onclick="deletePackage(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars(addslashes($row['package_name'])); ?>')" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-suitcase"></i>
                            <p>No packages found matching your criteria</p>
                            <a href="add-package.php" class="btn btn-primary">Add Your First Package</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal" id="deleteModal">
        <div class="modal-content small-modal">
            <div class="modal-header">
                <h3>Confirm Delete</h3>
                <button class="modal-close" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the package "<span id="deletePackageName"></span>"?</p>
                <p class="text-warning">This action cannot be undone.</p>
            </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
                    <button id="confirmDeleteBtn" class="btn btn-danger">Delete Package</button>
                </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="js/admin.js"></script>
    <script>
        $(document).ready(function() {
            $('#packagesTable').DataTable({
                "pageLength": 25,
                "responsive": true,
                "ordering": true,
                "order": [[0, 'desc']],
                "language": {
                    "search": "Search packages:",
                    "lengthMenu": "Show _MENU_ packages per page",
                    "info": "Showing _START_ to _END_ of _TOTAL_ packages",
                    "paginate": {
                        "previous": "Previous",
                        "next": "Next"
                    }
                }
            });
        });

        let pendingDeleteId = null;

        function deletePackage(packageId, packageName) {
            pendingDeleteId = packageId;
            document.getElementById('deletePackageName').textContent = packageName;
            document.getElementById('deleteModal').style.display = 'block';
        }

        function closeDeleteModal() {
            pendingDeleteId = null;
            document.getElementById('deleteModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        // Wire confirm button to API
        document.getElementById('confirmDeleteBtn').addEventListener('click', function (e) {
            if (!pendingDeleteId) return;
            const btn = this;
            btn.disabled = true;
            btn.textContent = 'Deleting...';

            fetch('/api/deletePackage.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ id: pendingDeleteId, csrf_token: '<?php echo generateCSRFToken(); ?>' })
            }).then(res => res.json()).then(data => {
                if (data.success) {
                    window.location.href = 'view-packages.php?deleted=1';
                } else {
                    alert(data.error || 'Unable to delete package');
                    btn.disabled = false;
                    btn.textContent = 'Delete Package';
                }
            }).catch(err => {
                console.error(err);
                alert('Request failed');
                btn.disabled = false;
                btn.textContent = 'Delete Package';
            });
        });

        // Show success messages
        <?php if (isset($_GET['deleted'])): ?>
            showNotification('Package deleted successfully!', 'success');
        <?php endif; ?>
    </script>
</body>
</html>
