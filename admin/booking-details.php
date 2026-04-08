<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['admin_id']) || !isset($_GET['id'])) {
    exit('Unauthorized');
}

$booking_id = (int)$_GET['id'];
$result = mysqli_query($conn, "SELECT * FROM bookings WHERE id = $booking_id");

if ($row = mysqli_fetch_assoc($result)) {
    ?>
    <div class="booking-details">
        <div class="detail-section">
            <h4>Customer Information</h4>
            <div class="detail-grid">
                <div class="detail-item">
                    <label>Name:</label>
                    <span><?php echo htmlspecialchars($row['name']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Email:</label>
                    <span><?php echo htmlspecialchars($row['email']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Phone:</label>
                    <span><?php echo htmlspecialchars($row['phone'] ?? 'Not provided'); ?></span>
                </div>
                <div class="detail-item">
                    <label>Address:</label>
                    <span><?php echo htmlspecialchars($row['address'] ?? 'Not provided'); ?></span>
                </div>
            </div>
        </div>

        <div class="detail-section">
            <h4>Booking Information</h4>
            <div class="detail-grid">
                <div class="detail-item">
                    <label>Package:</label>
                    <span><?php echo htmlspecialchars($row['package_name']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Travelers:</label>
                    <span><?php echo $row['total_travelers']; ?> persons</span>
                </div>
                <div class="detail-item">
                    <label>Adults:</label>
                    <span><?php echo $row['adults'] ?? 'N/A'; ?></span>
                </div>
                <div class="detail-item">
                    <label>Children:</label>
                    <span><?php echo $row['children'] ?? 'N/A'; ?></span>
                </div>
                <div class="detail-item">
                    <label>Infants:</label>
                    <span><?php echo $row['infants'] ?? 'N/A'; ?></span>
                </div>
                <div class="detail-item">
                    <label>Travel Date:</label>
                    <span><?php echo $row['travel_date'] ? date('M d, Y', strtotime($row['travel_date'])) : 'Not specified'; ?></span>
                </div>
                <div class="detail-item">
                    <label>Status:</label>
                    <span class="status-badge status-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Booking Date:</label>
                    <span><?php echo date('M d, Y H:i', strtotime($row['created_at'])); ?></span>
                </div>
            </div>
        </div>

        <div class="detail-section">
            <h4>Payment Information</h4>
            <div class="detail-grid">
                <div class="detail-item">
                    <label>Total Price:</label>
                    <span class="price">$<?php echo number_format($row['total_price'], 2); ?></span>
                </div>
                <div class="detail-item">
                    <label>Payment Method:</label>
                    <span><?php echo htmlspecialchars($row['payment_method'] ?? 'Not specified'); ?></span>
                </div>
            </div>
        </div>

        <?php if ($row['special_requests']): ?>
        <div class="detail-section">
            <h4>Special Requests</h4>
            <p><?php echo nl2br(htmlspecialchars($row['special_requests'])); ?></p>
        </div>
        <?php endif; ?>

        <div class="modal-actions">
            <button class="btn btn-secondary" onclick="closeModal()">Close</button>
            <?php if ($row['status'] === 'pending'): ?>
                <form method="POST" action="view-bookings.php" style="display: inline;">
                    <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                    <input type="hidden" name="status" value="confirmed">
                    <button type="submit" name="update_status" class="btn btn-success">
                        <i class="fas fa-check"></i> Confirm Booking
                    </button>
                </form>
                <form method="POST" action="view-bookings.php" style="display: inline;">
                    <input type="hidden" name="booking_id" value="<?php echo $row['id']; ?>">
                    <input type="hidden" name="status" value="cancelled">
                    <button type="submit" name="update_status" class="btn btn-danger">
                        <i class="fas fa-times"></i> Cancel Booking
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <style>
    .booking-details {
        max-width: 600px;
    }

    .detail-section {
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #e9ecef;
    }

    .detail-section:last-child {
        border-bottom: none;
    }

    .detail-section h4 {
        color: #28a745;
        margin-bottom: 1rem;
        font-size: 1.1rem;
        font-weight: 600;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }

    .detail-item {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }

    .detail-item label {
        font-weight: 500;
        color: #6c757d;
        font-size: 0.9rem;
    }

    .detail-item span {
        font-weight: 500;
        color: #495057;
    }

    .price {
        font-size: 1.2rem;
        font-weight: 700;
        color: #28a745;
    }

    .modal-actions {
        display: flex;
        gap: 0.5rem;
        justify-content: flex-end;
        margin-top: 2rem;
        padding-top: 1rem;
        border-top: 1px solid #e9ecef;
    }

    .btn {
        padding: 0.5rem 1rem;
        border: none;
        border-radius: 0.375rem;
        font-weight: 500;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        cursor: pointer;
        transition: all 0.2s;
    }

    .btn-secondary {
        background-color: #6c757d;
        color: white;
    }

    .btn-secondary:hover {
        background-color: #5a6268;
    }

    .btn-success {
        background-color: #28a745;
        color: white;
    }

    .btn-success:hover {
        background-color: #218838;
    }

    .btn-danger {
        background-color: #dc3545;
        color: white;
    }

    .btn-danger:hover {
        background-color: #c82333;
    }

    @media (max-width: 768px) {
        .detail-grid {
            grid-template-columns: 1fr;
        }

        .modal-actions {
            flex-direction: column;
        }

        .btn {
            justify-content: center;
        }
    }
    </style>
    <?php
} else {
    echo '<p>Booking not found.</p>';
}
?>