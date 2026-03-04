<?php
require_once 'config.php';

// Determine if request is AJAX
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// Get request data (support both JSON and form data)
$inputData = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Try to get JSON input first
    $rawInput = file_get_contents('php://input');
    if (!empty($rawInput)) {
        $jsonData = json_decode($rawInput, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $inputData = $jsonData;
        }
    }
    // Merge with form data (form data takes precedence)
    $inputData = array_merge($inputData, $_POST);
}

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        jsonResponse(['success' => false, 'message' => 'Invalid request method.'], 405);
    }
    redirect('index.php');
}

$action = $inputData['action'] ?? '';

// Route the request
switch ($action) {
    case 'login':
        handleLogin($inputData, $isAjax);
        break;
    case 'register':
        handleRegister($inputData, $isAjax);
        break;
    case 'logout':
        handleLogout($isAjax);
        break;
    case 'admin_login':
        handleAdminLogin($inputData, $isAjax);
        break;
    case 'admin_logout':
        handleAdminLogout($isAjax);
        break;
    default:
        if ($isAjax) {
            jsonResponse(['success' => false, 'message' => 'Unknown action.'], 400);
        }
        redirect('index.php');
}

/**
 * Handle user login
 */
function handleLogin($data, $isAjax) {
    global $pdo;
    
    // Validate CSRF token
    $csrfToken = $data['csrf_token'] ?? $_POST['csrf_token'] ?? '';
    if (!csrfValidateToken($csrfToken)) {
        $message = 'Security validation failed. Please refresh the page and try again.';
        if ($isAjax) {
            jsonResponse(['success' => false, 'message' => $message], 403);
        }
        $_SESSION['error'] = $message;
        redirect('index.php');
    }
    
    // Get input
    $emailOrUsername = sanitize($data['email'] ?? $data['emailOrUsername'] ?? '');
    $password = $data['password'] ?? '';
    
    // Validate input
    $errors = [];
    if (empty($emailOrUsername)) {
        $errors[] = 'Email or username is required.';
    }
    if (empty($password)) {
        $errors[] = 'Password is required.';
    }
    
    if (!empty($errors)) {
        $message = implode(' ', $errors);
        if ($isAjax) {
            jsonResponse(['success' => false, 'message' => $message], 400);
        }
        $_SESSION['error'] = $message;
        redirect('index.php');
    }
    
    // Check rate limiting
    $identifier = 'login_' . $emailOrUsername;
    $attempts = checkLoginAttempts($identifier);
    
    if ($attempts['count'] >= MAX_LOGIN_ATTEMPTS) {
        $remainingTime = LOGIN_TIMEOUT - (time() - $attempts['first_attempt']);
        $message = "Too many login attempts. Please try again in " . ceil($remainingTime / 60) . " minutes.";
        
        logSecurityEvent('login_rate_limited', ['email' => $emailOrUsername]);
        
        if ($isAjax) {
            jsonResponse(['success' => false, 'message' => $message], 429);
        }
        $_SESSION['error'] = $message;
        redirect('index.php');
    }
    
    // Query database
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$emailOrUsername, $emailOrUsername]);
    $user = $stmt->fetch();
    
    // Verify password
    $passwordValid = false;
    $needsMigration = false;
    
    if ($user) {
        $passwordValid = verifyPasswordCompat($password, $user['password'], $needsMigration);
        
        // If password was plain text and matched, migrate to hashed
        if ($needsMigration) {
            $newHash = hashPassword($password);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$newHash, $user['id']]);
            logSecurityEvent('password_migrated', ['user_id' => $user['id']]);
        }
    }
    
    if (!$user || !$passwordValid) {
        incrementLoginAttempts($identifier);
        
        logSecurityEvent('login_failed', ['email' => $emailOrUsername, 'user_exists' => !!$user]);
        
        $message = 'Invalid email/username or password.';
        if ($isAjax) {
            jsonResponse(['success' => false, 'message' => $message], 401);
        }
        $_SESSION['error'] = $message;
        redirect('index.php');
    }
    
    // Reset rate limiting on successful login
    resetLoginAttempts($identifier);
    
    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
    $_SESSION['login_time'] = time();
    
    // Add welcome notification to database
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, created_at) VALUES (?, ?, NOW())");
        $stmt->execute([$user['id'], "Welcome back, {$user['username']}!"]);
    } catch (Exception $e) {
        // Continue even if notification fails
    }
    
    logSecurityEvent('login_success', ['user_id' => $user['id'], 'email' => $user['email']]);
    
    if ($isAjax) {
        jsonResponse([
            'success' => true, 
            'message' => 'Login successful!',
            'redirect' => 'dashboard.php',
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email']
            ]
        ]);
    }
    redirect('dashboard.php');
}

/**
 * Handle user registration
 */
function handleRegister($data, $isAjax) {
    global $pdo;
    
    // Validate CSRF token
    $csrfToken = $data['csrf_token'] ?? $_POST['csrf_token'] ?? '';
    if (!csrfValidateToken($csrfToken)) {
        $message = 'Security validation failed. Please refresh the page and try again.';
        if ($isAjax) {
            jsonResponse(['success' => false, 'message' => $message], 403);
        }
        $_SESSION['error'] = $message;
        redirect('index.php');
    }
    
    // Get input
    $username = sanitize($data['username'] ?? '');
    $email = sanitize($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $confirmPassword = $data['confirm_password'] ?? $data['confirmPassword'] ?? '';
    
    // Validate input
    $errors = [];
    
    if (empty($username)) {
        $errors[] = 'Username is required.';
    } elseif (strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'Username can only contain letters, numbers, and underscores.';
    }
    
    if (empty($email)) {
        $errors[] = 'Email is required.';
    } elseif (!validateEmail($email)) {
        $errors[] = 'Please enter a valid Gmail address.';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required.';
    } elseif (!validatePassword($password)) {
        $errors[] = 'Password must be at least 8 characters with uppercase, lowercase, and number.';
    }
    
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }
    
    if (!empty($errors)) {
        $message = implode(' ', $errors);
        if ($isAjax) {
            jsonResponse(['success' => false, 'message' => $message], 400);
        }
        $_SESSION['error'] = $message;
        redirect('index.php');
    }
    
    // Check if user already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$email, $username]);
    
    if ($stmt->fetch()) {
        $message = 'An account with this email or username already exists.';
        
        logSecurityEvent('registration_failed_user_exists', ['email' => $email, 'username' => $username]);
        
        if ($isAjax) {
            jsonResponse(['success' => false, 'message' => $message], 409);
        }
        $_SESSION['error'] = $message;
        redirect('index.php');
    }
    
    // Hash password
    $hashedPassword = hashPassword($password);
    
    // Create new user
    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, registration_date) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$username, $email, $hashedPassword]);
        
        $userId = $pdo->lastInsertId();
        
        logSecurityEvent('registration_success', ['user_id' => $userId, 'email' => $email]);
        
        $message = 'Registration successful! Please log in.';
        
        if ($isAjax) {
            jsonResponse([
                'success' => true, 
                'message' => $message,
                'redirect' => 'index.php'
            ]);
        }
        $_SESSION['success'] = $message;
        redirect('index.php');
        
    } catch (PDOException $e) {
        logSecurityEvent('registration_error', ['error' => $e->getMessage(), 'email' => $email]);
        
        $message = 'Registration failed. Please try again later.';
        if ($isAjax) {
            jsonResponse(['success' => false, 'message' => $message], 500);
        }
        $_SESSION['error'] = $message;
        redirect('index.php');
    }
}

/**
 * Handle user logout
 */
function handleLogout($isAjax) {
    $userId = $_SESSION['user_id'] ?? null;
    
    logSecurityEvent('logout', ['user_id' => $userId]);
    
    // Clear session
    session_unset();
    session_destroy();
    
    if ($isAjax) {
        jsonResponse([
            'success' => true, 
            'message' => 'Logged out successfully.',
            'redirect' => 'index.php'
        ]);
    }
    redirect('index.php');
}

/**
 * Handle admin login
 */
function handleAdminLogin($data, $isAjax) {
    global $pdo;
    
    // Validate CSRF token
    $csrfToken = $data['csrf_token'] ?? $_POST['csrf_token'] ?? '';
    if (!csrfValidateToken($csrfToken)) {
        $message = 'Security validation failed. Please refresh the page and try again.';
        if ($isAjax) {
            jsonResponse(['success' => false, 'message' => $message], 403);
        }
        $_SESSION['admin_error'] = $message;
        redirect('admin.php');
    }
    
    // Get input
    $email = sanitize($data['email'] ?? '');
    $password = $data['password'] ?? '';
    
    // Validate input
    $errors = [];
    if (empty($email)) {
        $errors[] = 'Email is required.';
    }
    if (empty($password)) {
        $errors[] = 'Password is required.';
    }
    
    if (!empty($errors)) {
        $message = implode(' ', $errors);
        if ($isAjax) {
            jsonResponse(['success' => false, 'message' => $message], 400);
        }
        $_SESSION['admin_error'] = $message;
        redirect('admin.php');
    }
    
    // Check rate limiting
    $identifier = 'admin_login_' . $email;
    $attempts = checkLoginAttempts($identifier);
    
    if ($attempts['count'] >= MAX_LOGIN_ATTEMPTS) {
        $remainingTime = LOGIN_TIMEOUT - (time() - $attempts['first_attempt']);
        $message = "Too many login attempts. Please try again in " . ceil($remainingTime / 60) . " minutes.";
        
        logSecurityEvent('admin_login_rate_limited', ['email' => $email]);
        
        if ($isAjax) {
            jsonResponse(['success' => false, 'message' => $message], 429);
        }
        $_SESSION['admin_error'] = $message;
        redirect('admin.php');
    }
    
    // Query database
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();
    
    // Verify password
    $passwordValid = false;
    $needsMigration = false;
    
    if ($admin) {
        $passwordValid = verifyPasswordCompat($password, $admin['password'], $needsMigration);
        
        // If password was plain text and matched, migrate to hashed
        if ($needsMigration) {
            $newHash = hashPassword($password);
            $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
            $stmt->execute([$newHash, $admin['id']]);
            logSecurityEvent('admin_password_migrated', ['admin_id' => $admin['id']]);
        }
    }
    
    if (!$admin || !$passwordValid) {
        incrementLoginAttempts($identifier);
        
        logSecurityEvent('admin_login_failed', ['email' => $email, 'admin_exists' => !!$admin]);
        
        $message = 'Invalid credentials.';
        if ($isAjax) {
            jsonResponse(['success' => false, 'message' => $message], 401);
        }
        $_SESSION['admin_error'] = $message;
        redirect('admin.php');
    }
    
    // Reset rate limiting
    resetLoginAttempts($identifier);
    
    // Set session
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_email'] = $admin['email'];
    $_SESSION['admin_agent'] = $_SERVER['HTTP_USER_AGENT'];
    $_SESSION['admin_login_time'] = time();
    
    logSecurityEvent('admin_login_success', ['admin_id' => $admin['id'], 'email' => $admin['email']]);
    
    if ($isAjax) {
        jsonResponse([
            'success' => true, 
            'message' => 'Login successful!',
            'redirect' => 'admin_dashboard.php'
        ]);
    }
    redirect('admin_dashboard.php');
}

/**
 * Handle admin logout
 */
function handleAdminLogout($isAjax) {
    $adminId = $_SESSION['admin_id'] ?? null;
    
    logSecurityEvent('admin_logout', ['admin_id' => $adminId]);
    
    unset($_SESSION['admin_id']);
    unset($_SESSION['admin_email']);
    unset($_SESSION['admin_agent']);
    unset($_SESSION['admin_login_time']);
    
    if ($isAjax) {
        jsonResponse([
            'success' => true, 
            'message' => 'Logged out successfully.',
            'redirect' => 'admin.php'
        ]);
    }
    redirect('admin.php');
}
?>
