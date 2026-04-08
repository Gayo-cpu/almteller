<?php
/**
 * Enhanced Configuration with Security
 * Database, session, and application settings
 */

// Error Reporting
if (php_sapi_name() === 'cli' || getenv('APP_ENV') === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/../logs/error.log');
}

// ===== Database Configuration =====
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'tourcomparison_db');
define('DB_PORT', getenv('DB_PORT') ?: 3306);

// ===== Application Configuration =====
define('APP_NAME', 'Tourism Admin System');
define('APP_ENV', getenv('APP_ENV') ?: 'development');
define('APP_DEBUG', getenv('APP_DEBUG') ?: (APP_ENV === 'development'));

// ===== Security Configuration =====
define('HASH_ALGO', PASSWORD_BCRYPT);
define('HASH_COST', 12);
define('SESSION_TIMEOUT', 1800); // 30 minutes
define('SESSION_COOKIE_LIFETIME', 0); // Until browser closes
define('SESSION_COOKIE_SECURE', !APP_DEBUG); // HTTPS only in production
define('SESSION_COOKIE_HTTPONLY', true);
define('SESSION_COOKIE_SAMESITE', 'Lax');

// ===== File Upload Configuration =====
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');

// ===== Paths =====
define('BASE_PATH', dirname(__DIR__));
define('PUBLIC_PATH', BASE_PATH . '/');
define('LOG_PATH', BASE_PATH . '/logs/');

// Ensure log directory exists
if (!is_dir(LOG_PATH)) {
    @mkdir(LOG_PATH, 0755, true);
}

// ===== Initialize Database Connection =====
try {
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    
    if (!$conn) {
        throw new Exception('Database connection failed: ' . mysqli_connect_error());
    }
    
    // Set charset to UTF-8
    if (!mysqli_set_charset($conn, 'utf8mb4')) {
        throw new Exception('Error setting charset: ' . mysqli_error($conn));
    }
    
    // Set timezone
    $conn->query("SET time_zone = '+00:00'");
    
} catch (Exception $e) {
    http_response_code(500);
    error_log('[CRITICAL] ' . $e->getMessage());
    die('System error. Please contact administrator.');
}

// ===== Session Configuration =====
ini_set('session.name', 'ADMIN_SESSION');
ini_set('session.cookie_lifetime', SESSION_COOKIE_LIFETIME);
ini_set('session.cookie_secure', SESSION_COOKIE_SECURE ? '1' : '0');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', SESSION_COOKIE_SAMESITE);
ini_set('session.use_only_cookies', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.gc_maxlifetime', SESSION_TIMEOUT);

// ===== Start Session =====
if (session_status() === PHP_SESSION_NONE) {
    session_start();
    
    // Check session timeout
    if (isset($_SESSION['last_activity'])) {
        if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
            session_destroy();
            $_SESSION = [];
            header('Location: /admin/login.php?timeout=1');
            exit;
        }
    }
    $_SESSION['last_activity'] = time();
}

// ===== Helper Functions =====

/**
 * Generate CSRF Token
 * @return string
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF Token
 * @param string $token
 * @return bool
 */
function validateCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get CSRF Token HTML Input
 * @return string
 */
function csrfInput() {
    return sprintf(
        '<input type="hidden" name="csrf_token" value="%s">',
        htmlspecialchars(generateCSRFToken())
    );
}

/**
 * Safe string output (XSS protection)
 * @param mixed $data
 * @return string
 */
function esc($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitize user input
 * @param string $input
 * @return string
 */
function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return trim(stripslashes($input));
}

/**
 * Check if admin is logged in
 * @return bool
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_username']);
}

/**
 * Get current admin
 * @return array|null
 */
function getCurrentAdmin() {
    if (isAdminLoggedIn()) {
        return [
            'id' => $_SESSION['admin_id'],
            'username' => $_SESSION['admin_username'],
            'email' => $_SESSION['admin_email'] ?? null
        ];
    }
    return null;
}

/**
 * Redirect with optional message
 * @param string $url
 * @param array $params
 */
function redirect($url, $params = []) {
    if (!empty($params)) {
        $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($params);
    }
    header("Location: $url");
    exit;
}

/**
 * Check admin login and redirect if not authenticated
 */
function requireLogin() {
    if (!isAdminLoggedIn()) {
        $redirect = urlencode($_SERVER['REQUEST_URI']);
        redirect('/admin/login.php?redirect=' . $redirect);
    }
}

/**
 * Format currency
 * @param float $amount
 * @param string $currency
 * @return string
 */
function formatCurrency($amount, $currency = 'USD') {
    return sprintf('%s %.2f', $currency, $amount);
}

/**
 * Format date for display
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate($date, $format = 'M d, Y') {
    try {
        return date($format, strtotime($date));
    } catch (Exception $e) {
        return $date;
    }
}

/**
 * Log message
 * @param string $message
 * @param string $level
 */
function logMessage($message, $level = 'INFO') {
    $timestamp = date('Y-m-d H:i:s');
    $logFile = LOG_PATH . date('Y-m-d') . '.log';
    $logEntry = "[$timestamp] [$level] $message\n";
    @file_put_contents($logFile, $logEntry, FILE_APPEND);
}

?>