<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/class-database.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!$data) { $data = $_POST; }

$name = trim($data['name'] ?? '');
$email = trim($data['email'] ?? '');
$message = trim($data['message'] ?? '');
$subject = trim($data['subject'] ?? 'Website Contact');

if (!$name || !$email || !$message) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Please provide name, email, and message.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid email address.']);
    exit;
}

// Store message in DB
$db = new Database($conn);
$db->prepare("INSERT INTO messages (name, email, subject, message, is_read, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
$db->bind('ssss', $name, $email, $subject, $message);
$ok = $db->execute();

if (!$ok) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to save message.']);
    exit;
}

$message_id = $db->lastId();

// Send email to admin and to the owner email provided (almlatifu@gmail.com)
$adminRecipient = 'almlatifu@gmail.com';
$siteName = defined('APP_NAME') ? APP_NAME : 'Website';

$emailSubject = "[Contact] " . $subject;
$emailBody = "You have received a new message from the website contact form:\n\n";
$emailBody .= "Name: $name\n";
$emailBody .= "Email: $email\n";
$emailBody .= "Subject: $subject\n\n";
$emailBody .= "Message:\n$message\n\n";
$emailBody .= "Message ID: $message_id\n";

$headers = [];
$headers[] = 'From: ' . $siteName . ' <no-reply@' . ($_SERVER['SERVER_NAME'] ?? 'localhost') . '>';
$headers[] = 'Reply-To: ' . $name . ' <' . $email . '>';
$headers[] = 'MIME-Version: 1.0';
$headers[] = 'Content-type: text/plain; charset=utf-8';

// Send to admin
@mail($adminRecipient, $emailSubject, $emailBody, implode("\r\n", $headers));

// Also send a simple confirmation to the submitter
$confirmSubject = "Thanks for contacting " . $siteName;
$confirmBody = "Hi $name,\n\nThanks for reaching out. We received your message and will get back to you shortly.\n\nSummary of your message:\nSubject: $subject\n$message\n\nBest regards,\n$siteName Team";
@mail($email, $confirmSubject, $confirmBody, implode("\r\n", ['From: ' . $siteName . ' <' . $adminRecipient . '>', 'MIME-Version: 1.0', 'Content-type: text/plain; charset=utf-8']));

echo json_encode(['success' => true, 'id' => $message_id]);
exit;

?>
