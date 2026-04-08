<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['package_name']);
    $destination = trim($_POST['destination']);
    $duration = (int)$_POST['duration'];
    $price = (float)$_POST['price'];
    $description = trim($_POST['description']);
    $image_url = trim($_POST['image_url']) ?: 'assets/img/package-placeholder.jpg';
    $includes = trim($_POST['includes']);
    $excludes = trim($_POST['excludes']);
    $itinerary = trim($_POST['itinerary']);

    // Validate required fields
    if (empty($name) || empty($destination) || empty($duration) || empty($price) || empty($description)) {
        $error = "Please fill in all required fields.";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO tour_packages (package_name, destination, duration, price, description, image_url, includes, excludes, itinerary, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        mysqli_stmt_bind_param($stmt, "sssdsssss", $name, $destination, $duration, $price, $description, $image_url, $includes, $excludes, $itinerary);

        if (mysqli_stmt_execute($stmt)) {
            $success = "Package added successfully!";
            // Clear form data
            $_POST = array();
        } else {
            $error = "Error adding package: " . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Package - TourComparison</title>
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
                <li><a href="index.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="view-bookings.php" class="nav-link"><i class="fas fa-calendar-check"></i> Bookings</a></li>
                <li><a href="view-packages.php" class="nav-link"><i class="fas fa-suitcase"></i> Packages</a></li>
                <li><a href="add-package.php" class="nav-link active"><i class="fas fa-plus"></i> Add Package</a></li>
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
                <h1 class="page-title">Add New Package</h1>
            </div>
            <div class="topbar-right">
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?></span>
                    <a href="view-packages.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Packages
                    </a>
                </div>
            </div>
        </header>

        <!-- Add Package Form -->
        <main class="dashboard">
            <div class="data-card">
                <div class="card-header">
                    <h3>Package Information</h3>
                </div>
                <div class="card-body">
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            <?php echo $success; ?>
                        </div>
                        <div class="form-actions">
                            <a href="add-package.php" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Add Another Package
                            </a>
                            <a href="view-packages.php" class="btn btn-secondary">
                                <i class="fas fa-list"></i> View All Packages
                            </a>
                        </div>
                    <?php else: ?>
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i>
                                <?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" class="package-form">
                            <div class="form-section">
                                <h4>Basic Information</h4>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="package_name">Package Name *</label>
                                        <input type="text" id="package_name" name="package_name" class="form-control"
                                               placeholder="e.g., Paris Romantic Getaway" required
                                               value="<?php echo htmlspecialchars($_POST['package_name'] ?? ''); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label for="destination">Destination *</label>
                                        <input type="text" id="destination" name="destination" class="form-control"
                                               placeholder="e.g., Paris, France" required
                                               value="<?php echo htmlspecialchars($_POST['destination'] ?? ''); ?>">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="duration">Duration (Days) *</label>
                                        <input type="number" id="duration" name="duration" class="form-control"
                                               placeholder="5" min="1" required
                                               value="<?php echo htmlspecialchars($_POST['duration'] ?? ''); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label for="price">Price (USD) *</label>
                                        <input type="number" id="price" name="price" class="form-control"
                                               placeholder="999.00" step="0.01" min="0" required
                                               value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>">
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="description">Description *</label>
                                    <textarea id="description" name="description" class="form-control" rows="4"
                                              placeholder="Describe the tour package, highlights, and what makes it special..." required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                                </div>

                                <div class="form-group">
                                    <label for="image_url">Image URL</label>
                                    <input type="url" id="image_url" name="image_url" class="form-control"
                                           placeholder="https://example.com/package-image.jpg"
                                           value="<?php echo htmlspecialchars($_POST['image_url'] ?? ''); ?>">
                                    <small class="form-help">Leave empty to use default placeholder image</small>
                                </div>
                            </div>

                            <div class="form-section">
                                <h4>Tour Details</h4>
                                <div class="form-group">
                                    <label for="includes">What's Included</label>
                                    <textarea id="includes" name="includes" class="form-control" rows="3"
                                              placeholder="• Accommodation&#10;• Meals&#10;• Transportation&#10;• Guide services"><?php echo htmlspecialchars($_POST['includes'] ?? ''); ?></textarea>
                                </div>

                                <div class="form-group">
                                    <label for="excludes">What's Excluded</label>
                                    <textarea id="excludes" name="excludes" class="form-control" rows="3"
                                              placeholder="• International flights&#10;• Travel insurance&#10;• Personal expenses&#10;• Visa fees"><?php echo htmlspecialchars($_POST['excludes'] ?? ''); ?></textarea>
                                </div>

                                <div class="form-group">
                                    <label for="itinerary">Itinerary</label>
                                    <textarea id="itinerary" name="itinerary" class="form-control" rows="6"
                                              placeholder="Day 1: Arrival and hotel check-in&#10;Day 2: City tour and sightseeing&#10;Day 3: Cultural experiences"><?php echo htmlspecialchars($_POST['itinerary'] ?? ''); ?></textarea>
                                </div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Add Package
                                </button>
                                <a href="view-packages.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script src="js/admin.js"></script>
    <script>
        // Auto-format price input
        document.getElementById('price').addEventListener('blur', function() {
            const value = parseFloat(this.value);
            if (!isNaN(value)) {
                this.value = value.toFixed(2);
            }
        });

        // Form validation
        document.querySelector('.package-form').addEventListener('submit', function(e) {
            const requiredFields = this.querySelectorAll('[required]');
            let isValid = true;

            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('error');
                    isValid = false;
                } else {
                    field.classList.remove('error');
                }
            });

            if (!isValid) {
                e.preventDefault();
                showNotification('Please fill in all required fields', 'error');
            }
        });

        // Remove error class on input
        document.querySelectorAll('input[required], textarea[required]').forEach(field => {
            field.addEventListener('input', function() {
                if (this.value.trim()) {
                    this.classList.remove('error');
                }
            });
        });
    </script>
</body>
</html>
