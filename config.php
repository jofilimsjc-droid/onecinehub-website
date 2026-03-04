<?php
// config.php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'onecinehub');

// Application settings
define('SITE_URL', 'http://localhost/onecinehub');
define('SESSION_TIMEOUT', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT', 900); // 15 minutes
define('CSRF_TOKEN_LENGTH', 32);

// Start session
session_start();

// Database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Database connection failed. Please try again later.");
}

// Helper functions
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) && preg_match('/^[a-zA-Z0-9._%+-]+@gmail\.com$/i', $email);
}

function validatePassword($password) {
    return strlen($password) >= 8 && 
           preg_match('/[A-Z]/', $password) && 
           preg_match('/[a-z]/', $password) && 
           preg_match('/[0-9]/', $password);
}

function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * CSRF Token Functions
 */
function csrfGenerateToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
    }
    return $_SESSION['csrf_token'];
}

function csrfValidateToken($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrfGetToken() {
    return csrfGenerateToken();
}

/**
 * Password Hashing Functions (using bcrypt)
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function passwordNeedsRehash($hash) {
    return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Check if password is hashed (to handle migration from plain text)
 */
function isPasswordHashed($password) {
    return strlen($password) === 60 && preg_match('/^\$2[ayb]\$.{56}$/', $password);
}

/**
 * Migration helper - verify password with either hashed or plain text
 */
function verifyPasswordCompat($password, $storedPassword, &$needsMigration = false) {
    // If already hashed, use bcrypt
    if (isPasswordHashed($storedPassword)) {
        $needsMigration = false;
        return verifyPassword($password, $storedPassword);
    }
    
    // Legacy plain text comparison
    $needsMigration = ($password === $storedPassword);
    return $needsMigration;
}

/**
 * Session security functions
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_agent']) && 
           $_SESSION['user_agent'] === $_SERVER['HTTP_USER_AGENT'];
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_agent']) && 
           $_SESSION['admin_agent'] === $_SERVER['HTTP_USER_AGENT'];
}

function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['error'] = 'Please log in to access this page.';
        redirect('index.php');
    }
}

function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        $_SESSION['admin_error'] = 'Please log in to access the admin panel.';
        redirect('admin.php');
    }
}

/**
 * JSON Response helper
 */
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

/**
 * Redirect helper
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Rate limiting functions
 */
function checkLoginAttempts($identifier) {
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    
    $attempts = $_SESSION['login_attempts'][$identifier] ?? ['count' => 0, 'first_attempt' => time()];
    
    // Reset if timeout has passed
    if (time() - $attempts['first_attempt'] > LOGIN_TIMEOUT) {
        $attempts = ['count' => 0, 'first_attempt' => time()];
    }
    
    return $attempts;
}

function incrementLoginAttempts($identifier) {
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    
    $attempts = $_SESSION['login_attempts'][$identifier] ?? ['count' => 0, 'first_attempt' => time()];
    $attempts['count']++;
    
    $_SESSION['login_attempts'][$identifier] = $attempts;
    return $attempts;
}

function resetLoginAttempts($identifier) {
    unset($_SESSION['login_attempts'][$identifier]);
}

/**
 * Log security events
 */
function logSecurityEvent($event, $details = []) {
    $logData = [
        'timestamp' => date('Y-m-d H:i:s'),
        'event' => $event,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'details' => $details
    ];
    
    error_log(json_encode($logData));
}
?>
