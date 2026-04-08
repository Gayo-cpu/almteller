<?php
require_once 'includes/config.php';

$tour_packages = [];
$selected_package = null;
$success = '';
$error = '';

// Get URL parameters
$package_id = isset($_GET['package_id']) ? (int)$_GET['package_id'] : 0;
$adults = isset($_GET['adults']) ? (int)$_GET['adults'] : 2;
$children = isset($_GET['children']) ? (int)$_GET['children'] : 0;
$start_date = isset($_GET['start_date']) ? trim($_GET['start_date']) : '';

// Load selected package details if package_id is provided
if ($package_id) {
    $stmt = mysqli_prepare($conn, "SELECT tp.*, d.name as destination_name FROM tour_packages tp JOIN destinations d ON tp.destination_id = d.id WHERE tp.id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $package_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $selected_package = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
    }
}

// Load all tour packages for dropdown
$stmt = mysqli_prepare($conn, "SELECT tp.id, tp.package_name, d.name as destination_name FROM tour_packages tp JOIN destinations d ON tp.destination_id = d.id ORDER BY d.name, tp.price_per_person ASC");
if ($stmt) {
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $tour_packages[] = $row;
    }
    mysqli_stmt_close($stmt);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $adults = (int)($_POST['adults'] ?? 1);
        $children = (int)($_POST['children'] ?? 0);
        $start_date = trim($_POST['start_date'] ?? '');
        $package_id = (int)($_POST['package_id'] ?? 0);
        $special_requests = trim($_POST['special_requests'] ?? '');

        // Validation
        if (!$name || !$email || !$package_id || !$adults || !$start_date) {
            $error = 'Please fill in all required fields (name, email, package, adults, start date).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif ($adults < 1 || $adults > 10) {
            $error = 'Number of adults must be between 1 and 10.';
        } elseif ($children < 0 || $children > 10) {
            $error = 'Number of children must be between 0 and 10.';
        } else {
            // Validate start date
            $startDateTime = strtotime($start_date);
            $today = strtotime(date('Y-m-d'));
            if ($startDateTime < $today) {
                $error = 'Start date cannot be in the past.';
            } elseif ($startDateTime > strtotime('+2 years')) {
                $error = 'Start date cannot be more than 2 years in the future.';
            } else {
                // Get package details
                $package_details = null;
                $stmt = mysqli_prepare($conn, "SELECT tp.*, d.name as destination_name FROM tour_packages tp JOIN destinations d ON tp.destination_id = d.id WHERE tp.id = ?");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "i", $package_id);
                    mysqli_stmt_execute($stmt);
                    $result = mysqli_stmt_get_result($stmt);
                    $package_details = mysqli_fetch_assoc($result);
                    mysqli_stmt_close($stmt);
                }

                if (!$package_details) {
                    $error = 'Selected package not available. Please refresh and try again.';
                } else {
                    // Calculate total price (adults pay full price, children pay 50% or as specified)
                    $adult_price = $package_details['price_per_person'];
                    $child_price = $adult_price * 0.5; // 50% discount for children
                    $total_price = ($adults * $adult_price) + ($children * $child_price);

                    // Insert booking
                    $stmt = mysqli_prepare($conn, "INSERT INTO bookings (tour_package_id, package_name, destination_name, tour_operator, name, email, phone, adults, children, total_travelers, start_date, total_price, currency, special_requests, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
                    if ($stmt) {
                        $total_travelers = $adults + $children;
                        mysqli_stmt_bind_param($stmt, 'issssssiisidss',
                            $package_id,
                            $package_details['package_name'],
                            $package_details['destination_name'],
                            $package_details['tour_operator'],
                            $name,
                            $email,
                            $phone,
                            $adults,
                            $children,
                            $total_travelers,
                            $start_date,
                            $total_price,
                            $package_details['currency'],
                            $special_requests
                        );

                        if (mysqli_stmt_execute($stmt)) {
                            $booking_id = mysqli_insert_id($conn);
                            if ($booking_id > 0) {
                                header('Location: receipt.php?id=' . $booking_id);
                                exit();
                            } else {
                                $error = 'Booking saved but could not retrieve booking ID.';
                            }
                        } else {
                            $error = 'Booking failed: ' . mysqli_error($conn);
                        }
                        mysqli_stmt_close($stmt);
                    } else {
                        $error = 'Unable to prepare booking query: ' . mysqli_error($conn);
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="Book your tour with almtours. Secure reservation system with instant confirmation and flexible travel planning." />
    <title>Book Your Tour - almtours</title>
    <link rel="icon" type="image/x-icon" href="assets/favicon.ico" />
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@300;400;700&family=Merriweather+Sans:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="assets/css/styles.css" rel="stylesheet" />
    <style>
        .booking-form {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .booking-header {
            background: linear-gradient(135deg, #d32f2f, #b71c1c);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .booking-body {
            padding: 40px;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }
        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }
        .form-control:focus {
            outline: none;
            border-color: #d32f2f;
        }
        .package-summary {
            background: #ffffff;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            border-left: 4px solid #d32f2f;
            box-shadow: 0 10px 30px rgba(0,0,0,0.07);
        }
        .price-breakdown {
            background: #fff0f0;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
        }
        .price-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .price-total {
            border-top: 2px solid #d32f2f;
            padding-top: 10px;
            font-size: 1.2rem;
            font-weight: 700;
            color: #d32f2f;
        }
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #e9f7ef;
            color: #1a7e34;
            border: 1px solid #28a745;
        }
        .alert-danger {
            background: #f8d7da;
            color: #842029;
            border: 1px solid #dc3545;
        }
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            .booking-body {
                padding: 20px;
            }
        }
    </style>
</head>
<body id="page-top">
    <!-- Navigation -->
    <nav class="navbar" id="mainNav">
        <div class="nav-container">
            <a class="navbar-brand" href="index.html">almtours</a>
            <button class="navbar-toggler" id="navbarToggler" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
                <span class="navbar-toggler-icon"></span>
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="navbar-collapse" id="navbarResponsive">
                <ul class="navbar-nav">
                    <li class="nav-item"><a class="nav-link" href="index.html">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.html#packages">All Tours</a></li>
                    <li class="nav-item"><a class="nav-link active" href="booking.php">Book Now</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.html#contact">Contact</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Booking Section -->
    <section class="page-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="booking-form">
                        <div class="booking-header">
            <h1>Book Your Adventure with almtours</h1>
            <p>Secure your tour with instant confirmation. No payment required upfront.</p>

                        <div class="booking-body">
                            <?php if ($error): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($selected_package): ?>
                                <div class="package-summary">
                                    <h3><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($selected_package['package_name']); ?></h3>
                                    <p class="mb-2"><strong><?php echo htmlspecialchars($selected_package['destination_name']); ?></strong> • <?php echo htmlspecialchars($selected_package['tour_operator']); ?> • <?php echo $selected_package['duration_days']; ?> days</p>
                                    <p><?php echo htmlspecialchars(substr($selected_package['description'], 0, 150)) . '...'; ?></p>
                                    <div style="margin-top: 15px;">
                                        <span class="badge" style="background: <?php echo $selected_package['comfort_level'] == 'Luxury' ? '#d32f2f' : '#d32f2f'; ?>; color: white; padding: 5px 10px; border-radius: 15px;">
                                            <?php echo $selected_package['comfort_level']; ?>
                                        </span>
                                        <strong style="float: right; font-size: 18px; color: #d32f2f;">
                                            <?php echo formatPrice($selected_package['price_per_person'], $selected_package['currency']); ?> per person
                                        </strong>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <form method="POST" id="bookingForm">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                                <!-- Personal Information -->
                                <h4 style="margin-bottom: 20px; color: #333;"><i class="fas fa-user"></i> Personal Information</h4>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Full Name *</label>
                                        <input type="text" name="name" class="form-control" placeholder="Your full name" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Email Address *</label>
                                        <input type="email" name="email" class="form-control" placeholder="your@email.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Phone Number</label>
                                        <input type="tel" name="phone" class="form-control" placeholder="Optional phone number" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Start Date *</label>
                                        <input type="date" name="start_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" value="<?php echo isset($_POST['start_date']) ? htmlspecialchars($_POST['start_date']) : $start_date; ?>" required>
                                    </div>
                                </div>

                                <!-- Travelers -->
                                <h4 style="margin: 30px 0 20px; color: #333;"><i class="fas fa-users"></i> Travelers</h4>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label>Number of Adults *</label>
                                        <input type="number" name="adults" class="form-control" min="1" max="10" value="<?php echo isset($_POST['adults']) ? (int)$_POST['adults'] : $adults; ?>" required>
                                        <small class="text-muted">Ages 12+</small>
                                    </div>
                                    <div class="form-group">
                                        <label>Number of Children</label>
                                        <input type="number" name="children" class="form-control" min="0" max="10" value="<?php echo isset($_POST['children']) ? (int)$_POST['children'] : $children; ?>">
                                        <small class="text-muted">Ages 2-11 (50% discount)</small>
                                    </div>
                                </div>

                                <!-- Package Selection -->
                                <h4 style="margin: 30px 0 20px; color: #333;"><i class="fas fa-suitcase"></i> Select Tour Package *</h4>

                                <div class="form-group">
                                    <select name="package_id" class="form-control" required>
                                        <option value="">Choose your safari tour</option>
                                        <?php
                                        $current_destination = '';
                                        foreach ($tour_packages as $package):
                                            if ($current_destination !== $package['destination_name']):
                                                if ($current_destination !== '') echo '</optgroup>';
                                                echo '<optgroup label="' . htmlspecialchars($package['destination_name']) . '">';
                                                $current_destination = $package['destination_name'];
                                            endif;
                                        ?>
                                            <option value="<?php echo $package['id']; ?>" <?php echo ($selected_package && $selected_package['id'] == $package['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($package['package_name']); ?> - From $<?php
                                                // Get price for this package
                                                $price_stmt = mysqli_prepare($conn, "SELECT price_per_person FROM tour_packages WHERE id = ?");
                                                if ($price_stmt) {
                                                    mysqli_stmt_bind_param($price_stmt, "i", $package['id']);
                                                    mysqli_stmt_execute($price_stmt);
                                                    $price_result = mysqli_stmt_get_result($price_stmt);
                                                    if ($price_row = mysqli_fetch_assoc($price_result)) {
                                                        echo number_format($price_row['price_per_person'], 0);
                                                    }
                                                    mysqli_stmt_close($price_stmt);
                                                }
                                                ?>
                                            </option>
                                        <?php endforeach; ?>
                                        <?php if ($current_destination !== '') echo '</optgroup>'; ?>
                                    </select>
                                </div>

                                <!-- Special Requests -->
                                <div class="form-group" style="margin-top: 30px;">
                                    <label>Special Requests or Dietary Requirements</label>
                                    <textarea name="special_requests" class="form-control" rows="4" placeholder="Any special requirements, dietary restrictions, or additional notes..."><?php echo isset($_POST['special_requests']) ? htmlspecialchars($_POST['special_requests']) : ''; ?></textarea>
                                </div>

                                <!-- Price Breakdown -->
                                <div class="price-breakdown" id="priceBreakdown" style="display: none;">
                                    <h5>Price Breakdown</h5>
                                    <div class="price-row">
                                        <span>Adults (x<span id="adults-count">0</span>):</span>
                                        <span id="adults-total">$0</span>
                                    </div>
                                    <div class="price-row">
                                        <span>Children (x<span id="children-count">0</span>):</span>
                                        <span id="children-total">$0</span>
                                    </div>
                                    <div class="price-row price-total">
                                        <span>Total Price:</span>
                                        <span id="total-price">$0</span>
                                    </div>
                                    <small class="text-muted">* Final price may vary based on availability and exchange rates</small>
                                </div>

                                <!-- Submit Button -->
                                <div class="text-center" style="margin-top: 40px;">
                                    <button type="submit" class="btn btn-primary btn-xl" style="padding: 15px 50px;">
                                        <i class="fas fa-calendar-check"></i> Confirm Booking Request
                                    </button>
                                    <p class="text-muted mt-3">
                                        <i class="fas fa-shield-alt"></i> Secure booking • Instant confirmation • No upfront payment required
                                    </p>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark py-5" style="color: white;">
        <div class="container px-4 px-lg-5 text-center">
            <div class="social-links mb-3">
                <a class="social-btn" href="#" target="_blank" rel="noopener"><i class="fab fa-instagram"></i></a>
                <a class="social-btn" href="#" target="_blank" rel="noopener"><i class="fab fa-facebook-f"></i></a>
                <a class="social-btn" href="#" target="_blank" rel="noopener"><i class="fab fa-twitter"></i></a>
                <a class="social-btn" href="#" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i></a>
            </div>
            <div class="small mb-3">Trusted by travelers looking for authentic almtours experiences.</div>
            <div class="small">© <?php echo date('Y'); ?> almtours. Book. Explore. Enjoy.</div>
        </div>
    </footer>

    <script src="assets/js/scripts.js"></script>
    <script>
        // Price calculation functionality
        document.addEventListener('DOMContentLoaded', function() {
            const bookingForm = document.getElementById('bookingForm');
            const packageSelect = document.querySelector('select[name="package_id"]');
            const adultsInput = document.querySelector('input[name="adults"]');
            const childrenInput = document.querySelector('input[name="children"]');
            const priceBreakdown = document.getElementById('priceBreakdown');

            let currentPackagePrice = 0;

            // Package prices (would be better to load via AJAX, but for simplicity using data attributes)
            const packagePrices = {};
            <?php foreach ($tour_packages as $pkg): ?>
                packagePrices[<?php echo $pkg['id']; ?>] = <?php
                    $stmt = mysqli_prepare($conn, "SELECT price_per_person FROM tour_packages WHERE id = ?");
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, "i", $pkg['id']);
                        mysqli_stmt_execute($stmt);
                        $result = mysqli_stmt_get_result($stmt);
                        if ($row = mysqli_fetch_assoc($result)) {
                            echo $row['price_per_person'];
                        }
                        mysqli_stmt_close($stmt);
                    }
                ?>;
            <?php endforeach; ?>

            function updatePriceBreakdown() {
                const selectedPackageId = packageSelect.value;
                const adults = parseInt(adultsInput.value) || 0;
                const children = parseInt(childrenInput.value) || 0;

                if (selectedPackageId && packagePrices[selectedPackageId]) {
                    currentPackagePrice = packagePrices[selectedPackageId];
                    const adultTotal = adults * currentPackagePrice;
                    const childTotal = children * (currentPackagePrice * 0.5); // 50% discount for children
                    const total = adultTotal + childTotal;

                    document.getElementById('adults-count').textContent = adults;
                    document.getElementById('children-count').textContent = children;
                    document.getElementById('adults-total').textContent = '$' + adultTotal.toLocaleString();
                    document.getElementById('children-total').textContent = '$' + childTotal.toLocaleString();
                    document.getElementById('total-price').textContent = '$' + total.toLocaleString();

                    priceBreakdown.style.display = 'block';
                } else {
                    priceBreakdown.style.display = 'none';
                }
            }

            packageSelect.addEventListener('change', updatePriceBreakdown);
            adultsInput.addEventListener('input', updatePriceBreakdown);
            childrenInput.addEventListener('input', updatePriceBreakdown);

            // Initialize if package is pre-selected
            if (packageSelect.value) {
                updatePriceBreakdown();
            }
        });
        
        // AJAX submit booking form (keeps server-side fallback)
        (function() {
            const form = document.getElementById('bookingForm');
            if (!form) return;

            form.addEventListener('submit', function(e) {
                // If the browser invoked submit programmatically or file upload present, let it proceed
                if (window.fetch === undefined) return;
                e.preventDefault();

                const formData = new FormData(form);
                const payload = {};
                formData.forEach((v, k) => payload[k] = v);

                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Processing...';
                }

                fetch('/api/addBooking.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                }).then(r => r.json()).then(data => {
                    if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Confirm Booking Request'; }
                    if (data && data.success && data.id) {
                        window.location.href = 'receipt.php?id=' + data.id;
                    } else {
                        const msg = (data && data.error) ? data.error : 'Booking failed. Please try again.';
                        alert(msg);
                    }
                }).catch(err => {
                    if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Confirm Booking Request'; }
                    console.error(err);
                    alert('Request failed. Falling back to normal submit.');
                    form.submit();
                });
            });
        })();
    </script>
</body>
</html>
