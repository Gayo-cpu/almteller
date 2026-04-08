<?php
/**
 * Tourism System - Enhanced Functions & Utilities
 */

// ===== Authentication Functions =====

/**
 * Hash password securely
 * @param string $password
 * @return string
 */
function hashPassword($password) {
    return password_hash($password, HASH_ALGO, ['cost' => HASH_COST]);
}

/**
 * Verify password
 * @param string $password
 * @param string $hash
 * @return bool
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Regenerate session ID securely
 */
function regenerateSessionId() {
    if (function_exists('session_create_id')) {
        $sessionId = session_create_id();
        session_id($sessionId);
    }
    session_regenerate_id(true);
}

// ===== Database Functions =====

/**
 * Execute prepared statement safely
 * @param string $query
 * @param array $params
 * @param string $types
 * @return mysqli_result|bool
 */
function executeQuery($query, $params = [], $types = '') {
    global $conn;
    
    try {
        $stmt = $conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        
        if (!empty($params) && !empty($types)) {
            $stmt->bind_param($types, ...$params);
        }
        
        if (!$stmt->execute()) {
            throw new Exception('Execute failed: ' . $stmt->error);
        }
        
        return $stmt->get_result();
    } catch (Exception $e) {
        logMessage('Query Error: ' . $e->getMessage(), 'ERROR');
        return false;
    }
}

/**
 * Get all results from query
 * @param string $query
 * @param array $params
 * @param string $types
 * @return array
 */
function getAllRecords($query, $params = [], $types = '') {
    $result = executeQuery($query, $params, $types);
    if (!$result) return [];
    
    $records = [];
    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
    }
    return $records;
}

/**
 * Get single record
 * @param string $query
 * @param array $params
 * @param string $types
 * @return array|null
 */
function getRecord($query, $params = [], $types = '') {
    $result = executeQuery($query, $params, $types);
    return $result ? $result->fetch_assoc() : null;
}

/**
 * Count records
 * @param string $query
 * @param array $params
 * @param string $types
 * @return int
 */
function countRecords($query, $params = [], $types = '') {
    $result = executeQuery($query, $params, $types);
    return $result ? $result->num_rows : 0;
}

// ===== Validation Functions =====

/**
 * Validate email
 * @param string $email
 * @return bool
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate URL
 * @param string $url
 * @return bool
 */
function isValidURL($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * Validate number range
 * @param int|float $value
 * @param int|float $min
 * @param int|float $max
 * @return bool
 */
function isInRange($value, $min, $max) {
    return $value >= $min && $value <= $max;
}

/**
 * Validate string length
 * @param string $str
 * @param int $minLen
 * @param int $maxLen
 * @return bool
 */
function isValidLength($str, $minLen, $maxLen) {
    $len = strlen($str);
    return $len >= $minLen && $len <= $maxLen;
}

// ===== Utility Functions =====

/**
 * Generate random token
 * @param int $length
 * @return string
 */
function generateToken($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Truncate string
 * @param string $str
 * @param int $length
 * @param string $suffix
 * @return string
 */
function truncate($str, $length = 100, $suffix = '...') {
    if (strlen($str) <= $length) {
        return $str;
    }
    return substr($str, 0, $length) . $suffix;
}

/**
 * Format file size
 * @param int $bytes
 * @return string
 */
function formatFileSize($bytes) {
    $sizes = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    
    while ($bytes >= 1024 && $i < count($sizes) - 1) {
        $bytes /= 1024;
        $i++;
    }
    
    return round($bytes, 2) . ' ' . $sizes[$i];
}

/**
 * Get human readable time
 * @param string $datetime
 * @return string
 */
function getTimeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $ago = $now - $time;
    
    $units = [
        'year' => 31536000,
        'month' => 2592000,
        'week' => 604800,
        'day' => 86400,
        'hour' => 3600,
        'minute' => 60,
        'second' => 1
    ];
    
    foreach ($units as $unit => $seconds) {
        $count = floor($ago / $seconds);
        if ($count > 0) {
            return $count . ' ' . $unit . ($count > 1 ? 's' : '') . ' ago';
        }
    }
    
    return 'just now';
}

// ===== Response Functions =====

/**
 * Return JSON response
 * @param bool $success
 * @param string|array $data
 * @param int $code
 */
function jsonResponse($success = true, $data = '', $code = 200) {
    header('Content-Type: application/json');
    http_response_code($code);
    
    echo json_encode([
        'success' => $success,
        'data' => $data,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit;
}

/**
 * Redirect with flash message
 * @param string $url
 * @param string $message
 * @param string $type
 */
function redirectWithMessage($url, $message, $type = 'info') {
    $_SESSION['flash'] = [
        'message' => $message,
        'type' => $type
    ];
    redirect($url);
}

/**
 * Get flash message
 * @return array|null
 */
function getFlashMessage() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// ===== Permission Functions =====

/**
 * Check if admin has permission
 * @param string $permission
 * @return bool
 */
function hasPermission($permission) {
    // TODO: Implement role-based access control
    return isAdminLoggedIn();
}

/**
 * Require permission and redirect if denied
 * @param string $permission
 */
function requirePermission($permission) {
    if (!hasPermission($permission)) {
        http_response_code(403);
        die('Access denied');
    }
}

