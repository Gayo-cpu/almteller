<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['admin_id']) || !isset($_GET['id'])) {
    exit('Unauthorized');
}

$message_id = (int)$_GET['id'];
$result = mysqli_query($conn, "SELECT * FROM messages WHERE id = $message_id");

if ($row = mysqli_fetch_assoc($result)) {
    // Mark as read if not already
    if (!$row['is_read']) {
        mysqli_query($conn, "UPDATE messages SET is_read = 1 WHERE id = $message_id");
    }
    ?>
    <div class="message-details">
        <div class="detail-section">
            <h4>Sender Information</h4>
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
                    <label>Subject:</label>
                    <span><?php echo htmlspecialchars($row['subject']); ?></span>
                </div>
                <div class="detail-item">
                    <label>Status:</label>
                    <span class="status-badge status-<?php echo $row['is_read'] ? 'read' : 'unread'; ?>">
                        <?php echo $row['is_read'] ? 'Read' : 'Unread'; ?>
                    </span>
                </div>
                <div class="detail-item">
                    <label>Received:</label>
                    <span><?php echo date('M d, Y \a\t H:i', strtotime($row['created_at'])); ?></span>
                </div>
            </div>
        </div>

        <div class="detail-section">
            <h4>Message Content</h4>
            <div class="message-content">
                <?php echo nl2br(htmlspecialchars($row['message'])); ?>
            </div>
        </div>

        <div class="modal-actions">
            <button class="btn btn-secondary" onclick="closeModal()">Close</button>
            <a href="mailto:<?php echo htmlspecialchars($row['email']); ?>?subject=Re: <?php echo htmlspecialchars($row['subject']); ?>" class="btn btn-primary" target="_blank">
                <i class="fas fa-reply"></i> Reply via Email
            </a>
            <form method="POST" action="view-messages.php" style="display: inline;">
                <input type="hidden" name="message_id" value="<?php echo $row['id']; ?>">
                <input type="hidden" name="mark_unread" value="1">
                <button type="submit" class="btn btn-warning">
                    <i class="fas fa-envelope"></i> Mark as Unread
                </button>
            </form>
        </div>
    </div>

    <style>
    .message-details {
        max-width: 700px;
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

    .message-content {
        background-color: #f8f9fa;
        padding: 1.5rem;
        border-radius: 0.375rem;
        border-left: 4px solid #28a745;
        white-space: pre-wrap;
        line-height: 1.6;
        color: #495057;
        font-size: 0.95rem;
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

    .btn-primary {
        background-color: #28a745;
        color: white;
    }

    .btn-primary:hover {
        background-color: #218838;
    }

    .btn-warning {
        background-color: #ffc107;
        color: #212529;
    }

    .btn-warning:hover {
        background-color: #e0a800;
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
    echo '<p>Message not found.</p>';
}
?>