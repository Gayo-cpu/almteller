<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Handle mark as read/unread
if (isset($_POST['mark_read']) && isset($_POST['message_id'])) {
    $message_id = (int)$_POST['message_id'];
    mysqli_query($conn, "UPDATE messages SET is_read = 1 WHERE id = $message_id");
    header('Location: view-messages.php?updated=1');
    exit();
}

if (isset($_POST['mark_unread']) && isset($_POST['message_id'])) {
    $message_id = (int)$_POST['message_id'];
    mysqli_query($conn, "UPDATE messages SET is_read = 0 WHERE id = $message_id");
    header('Location: view-messages.php?updated=1');
    exit();
}

// Handle delete
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $message_id = (int)$_GET['id'];
    mysqli_query($conn, "DELETE FROM messages WHERE id = $message_id");
    header('Location: view-messages.php?deleted=1');
    exit();
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Build query
$query = "SELECT * FROM messages WHERE 1=1";
if ($status_filter === 'read') {
    $query .= " AND is_read = 1";
} elseif ($status_filter === 'unread') {
    $query .= " AND is_read = 0";
}
if ($search) {
    $query .= " AND (name LIKE '%$search%' OR email LIKE '%$search%' OR subject LIKE '%$search%' OR message LIKE '%$search%')";
}
$query .= " ORDER BY created_at DESC";

$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - TourComparison</title>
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
                <li><a href="view-packages.php" class="nav-link"><i class="fas fa-suitcase"></i> Packages</a></li>
                <li><a href="add-package.php" class="nav-link"><i class="fas fa-plus"></i> Add Package</a></li>
                <li><a href="view-messages.php" class="nav-link active"><i class="fas fa-envelope"></i> Messages</a></li>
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
                <h1 class="page-title">Contact Messages</h1>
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

        <!-- Messages Content -->
        <main class="dashboard">
            <!-- Filters -->
            <div class="data-card">
                <div class="card-header">
                    <h3>Filter Messages</h3>
                </div>
                <div class="card-body">
                    <form method="GET" class="filters-form">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="status">Status</label>
                                <select name="status" id="status" class="form-control">
                                    <option value="">All Messages</option>
                                    <option value="unread" <?php echo $status_filter === 'unread' ? 'selected' : ''; ?>>Unread</option>
                                    <option value="read" <?php echo $status_filter === 'read' ? 'selected' : ''; ?>>Read</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="search">Search</label>
                                <input type="text" name="search" id="search" class="form-control" placeholder="Name, email, subject, or message..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div class="button-group">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Filter
                                    </button>
                                    <a href="view-messages.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Clear
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Messages Table -->
            <div class="data-card">
                <div class="card-header">
                    <h3>All Messages</h3>
                    <div class="card-actions">
                        <span class="result-count"><?php echo mysqli_num_rows($result); ?> messages found</span>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (mysqli_num_rows($result) > 0): ?>
                        <div class="table-responsive">
                            <table class="data-table" id="messagesTable">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Sender</th>
                                        <th>Subject</th>
                                        <th>Message</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                        <tr class="<?php echo !$row['is_read'] ? 'unread-message' : ''; ?>">
                                            <td><?php echo $row['id']; ?></td>
                                            <td>
                                                <div class="sender-info">
                                                    <div class="sender-name"><?php echo htmlspecialchars($row['name']); ?></div>
                                                    <div class="sender-email"><?php echo htmlspecialchars($row['email']); ?></div>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['subject']); ?></td>
                                            <td>
                                                <div class="message-preview">
                                                    <?php echo htmlspecialchars(substr($row['message'], 0, 100)) . (strlen($row['message']) > 100 ? '...' : ''); ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="status-badge status-<?php echo $row['is_read'] ? 'read' : 'unread'; ?>">
                                                    <?php echo $row['is_read'] ? 'Read' : 'Unread'; ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y H:i', strtotime($row['created_at'])); ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="btn btn-sm btn-info" onclick="viewMessage(<?php echo $row['id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <?php if (!$row['is_read']): ?>
                                                        <form method="POST" class="inline-form">
                                                            <input type="hidden" name="message_id" value="<?php echo $row['id']; ?>">
                                                            <button type="submit" name="mark_read" class="btn btn-sm btn-success" title="Mark as Read">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <form method="POST" class="inline-form">
                                                            <input type="hidden" name="message_id" value="<?php echo $row['id']; ?>">
                                                            <button type="submit" name="mark_unread" class="btn btn-sm btn-warning" title="Mark as Unread">
                                                                <i class="fas fa-envelope"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <button class="btn btn-sm btn-danger" onclick="deleteMessage(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars(addslashes($row['subject'])); ?>')" title="Delete">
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
                            <i class="fas fa-envelope-open"></i>
                            <p>No messages found matching your criteria</p>
                            <a href="view-messages.php" class="btn btn-primary">Clear Filters</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Message Details Modal -->
    <div class="modal" id="messageModal">
        <div class="modal-content large-modal">
            <div class="modal-header">
                <h3>Message Details</h3>
                <button class="modal-close" onclick="closeModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="messageDetails">
                <!-- Message details will be loaded here -->
            </div>
        </div>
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
                <p>Are you sure you want to delete the message "<span id="deleteSubject"></span>"?</p>
                <p class="text-warning">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
                <a href="#" id="confirmDeleteBtn" class="btn btn-danger">Delete Message</a>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="js/admin.js"></script>
    <script>
        $(document).ready(function() {
            $('#messagesTable').DataTable({
                "pageLength": 25,
                "responsive": true,
                "ordering": true,
                "order": [[0, 'desc']],
                "language": {
                    "search": "Search messages:",
                    "lengthMenu": "Show _MENU_ messages per page",
                    "info": "Showing _START_ to _END_ of _TOTAL_ messages",
                    "paginate": {
                        "previous": "Previous",
                        "next": "Next"
                    }
                }
            });
        });

        function viewMessage(messageId) {
            // Load message details via AJAX
            fetch(`message-details.php?id=${messageId}`)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('messageDetails').innerHTML = data;
                    document.getElementById('messageModal').style.display = 'block';
                })
                .catch(error => {
                    console.error('Error loading message details:', error);
                    alert('Error loading message details');
                });
        }

        function closeModal() {
            document.getElementById('messageModal').style.display = 'none';
        }

        function deleteMessage(messageId, subject) {
            document.getElementById('deleteSubject').textContent = subject;
            document.getElementById('confirmDeleteBtn').href = `view-messages.php?delete=1&id=${messageId}`;
            document.getElementById('deleteModal').style.display = 'block';
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            const messageModal = document.getElementById('messageModal');
            const deleteModal = document.getElementById('deleteModal');
            if (event.target == messageModal) {
                messageModal.style.display = 'none';
            }
            if (event.target == deleteModal) {
                deleteModal.style.display = 'none';
            }
        }

        // Show success messages
        <?php if (isset($_GET['updated'])): ?>
            showNotification('Message status updated successfully!', 'success');
        <?php elseif (isset($_GET['deleted'])): ?>
            showNotification('Message deleted successfully!', 'success');
        <?php endif; ?>
    </script>
</body>
</html>
