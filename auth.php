<?php
/**
 * Authentication and Authorization Helper Functions
 */

/**
 * Check if user is logged in
 */
function requireLogin() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        header('Location: login.php');
        exit;
    }
    
    // Check session timeout (30 minutes)
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
        session_unset();
        session_destroy();
        header('Location: login.php?timeout=1');
        exit;
    }
    
    $_SESSION['last_activity'] = time();
}

/**
 * Check if user has required role
 * @param array $allowed_roles Array of allowed role names
 */
function requireRole($allowed_roles = []) {
    if (!isset($_SESSION['role'])) {
        header('Location: login.php');
        exit;
    }
    
    if (!empty($allowed_roles) && !in_array($_SESSION['role'], $allowed_roles)) {
        header('Location: unauthorized.php');
        exit;
    }
}

/**
 * Check if user has specific permission
 * @param string $permission Permission name
 * @return bool
 */
function hasPermission($permission) {
    if (!isset($_SESSION['permissions'])) {
        return false;
    }
    
    return in_array($permission, $_SESSION['permissions']);
}

/**
 * Get current user ID
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user role
 * @return string|null
 */
function getCurrentUserRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Get current user info
 * @return array|null
 */
function getCurrentUser() {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    return [
        'user_id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'email' => $_SESSION['email'] ?? null,
        'role' => $_SESSION['role'] ?? null,
        'first_name' => $_SESSION['first_name'] ?? null,
        'last_name' => $_SESSION['last_name'] ?? null
    ];
}

/**
 * Check if user is admin
 * @return bool
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Check if user is manager
 * @return bool
 */
function isManager() {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'manager']);
}

/**
 * Login user
 * @param array $user User data from database
 */
function loginUser($user) {
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['first_name'] = $user['first_name'] ?? '';
    $_SESSION['last_name'] = $user['last_name'] ?? '';
    $_SESSION['logged_in'] = true;
    $_SESSION['last_activity'] = time();
    
    // Regenerate session ID for security
    session_regenerate_id(true);
}

/**
 * Logout user
 */
function logoutUser() {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

/**
 * Remember user login
 * @param int $user_id
 * @param PDO $pdo
 */
function rememberUser($user_id, $pdo) {
    $token = bin2hex(random_bytes(32));
    $expires = time() + (30 * 24 * 60 * 60); // 30 days
    
    // Store token in database
    $stmt = $pdo->prepare("
        INSERT INTO remember_tokens (user_id, token, expires_at)
        VALUES (?, ?, FROM_UNIXTIME(?))
    ");
    $stmt->execute([$user_id, hash('sha256', $token), $expires]);
    
    // Set cookie
    setcookie('remember_token', $token, $expires, '/', '', true, true);
}

/**
 * Check remember me token
 * @param PDO $pdo
 * @return array|null User data if valid token
 */
function checkRememberToken($pdo) {
    if (!isset($_COOKIE['remember_token'])) {
        return null;
    }
    
    $token = $_COOKIE['remember_token'];
    $hashed_token = hash('sha256', $token);
    
    $stmt = $pdo->prepare("
        SELECT u.* 
        FROM users u
        INNER JOIN remember_tokens rt ON u.user_id = rt.user_id
        WHERE rt.token = ? AND rt.expires_at > NOW()
    ");
    $stmt->execute([$hashed_token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        // Delete old token
        $stmt = $pdo->prepare("DELETE FROM remember_tokens WHERE token = ?");
        $stmt->execute([$hashed_token]);
        
        return $user;
    }
    
    return null;
}

/**
 * Clear remember me token
 */
function clearRememberToken() {
    if (isset($_COOKIE['remember_token'])) {
        setcookie('remember_token', '', time() - 3600, '/', '', true, true);
    }
}