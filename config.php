<?php
/***************************************************
 * CONFIG FILE - SENGAM FEEDS
 * Enhanced Version with Name Formatting & Organization Info
 * Used by: Admin | Staff | Manager | Customer
 ***************************************************/

/* ---------- ERROR REPORTING (DEV MODE) ---------- */
// Comment these 2 lines in LIVE SERVER
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/* ---------- DATABASE CONFIG ---------- */
define("DB_HOST", "localhost");
define("DB_USER", "root");
define("DB_PASS", "");
define("DB_NAME", "feeddb");

/* ---------- ORGANIZATION INFORMATION ---------- */
define('ORG_NAME', 'SENGAM FEEDS');
define('ORG_TAGLINE', 'Quality Animal Nutrition');
define('ORG_LOCATION', 'Dharapuram, Tamil Nadu');
define('ORG_FULL_ADDRESS', '192, Maruthur Village, Dharapuram, Tamil Nadu 642206');
define('ORG_STATE', 'Tamil Nadu');
define('ORG_COUNTRY', 'India');
define('ORG_PHONE', '+91 93449 20420');
define('ORG_EMAIL', 'sengamfeeds@gmail.com');
define('ORG_WEBSITE', 'www.sengamfeeds.com');

/* ---------- DB CONNECTION ---------- */
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

/* ---------- SESSION SAFE START ---------- */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------- BASE URL ---------- */
define("BASE_URL", "http://localhost/feedms/");

/* ---------- TIMEZONE ---------- */
date_default_timezone_set('Asia/Kolkata');

/* ========================================
 * NAME FORMATTING FUNCTIONS
 * ========================================*/

/**
 * Format name with first letter capitalized
 * Examples: 
 *   "abinaya" → "Abinaya"
 *   "john doe" → "John Doe"
 *   "RAVI KUMAR" → "Ravi Kumar"
 */
function format_name($name) {
    if (empty($name)) {
        return 'User';
    }
    
    // Trim whitespace
    $name = trim($name);
    
    // If name has multiple words, capitalize first letter of each word
    if (strpos($name, ' ') !== false) {
        return ucwords(strtolower($name));
    }
    
    // If single word, capitalize first letter only
    return ucfirst(strtolower($name));
}

/**
 * Get user's first name from full name
 * Example: "Abinaya Valli" → "Abinaya"
 */
function get_first_name($full_name) {
    $parts = explode(' ', trim($full_name));
    return $parts[0];
}

/**
 * Get user initials for avatar
 * Examples:
 *   "Abinaya" → "A"
 *   "John Doe" → "JD"
 */
function get_initials($name) {
    $name = trim($name);
    $words = explode(' ', $name);
    
    if (count($words) >= 2) {
        return strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
    }
    
    return strtoupper(substr($name, 0, 1));
}

/**
 * Get greeting based on time of day
 */
function get_greeting() {
    $hour = date('H');
    
    if ($hour < 12) {
        return 'Good Morning';
    } elseif ($hour < 17) {
        return 'Good Afternoon';
    } else {
        return 'Good Evening';
    }
}

/**
 * Get formatted user info for display
 * Returns array with formatted name, initials, greeting, etc.
 */
function get_user_display_info() {
    if (!isLoggedIn()) {
        return [
            'full_name' => 'Guest',
            'first_name' => 'Guest',
            'initials' => 'G',
            'role' => 'guest',
            'greeting' => get_greeting()
        ];
    }
    
    $full_name = isset($_SESSION['username']) ? format_name($_SESSION['username']) : 'User';
    
    return [
        'full_name' => $full_name,
        'first_name' => get_first_name($full_name),
        'initials' => get_initials($full_name),
        'role' => $_SESSION['role'] ?? 'user',
        'greeting' => get_greeting()
    ];
}

/* ========================================
 * AUTH CHECK FUNCTIONS
 * ========================================*/

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
}

function isStaff() {
    return (isset($_SESSION['role']) && $_SESSION['role'] === 'staff');
}

function isManager() {
    return (isset($_SESSION['role']) && $_SESSION['role'] === 'admin' && 
            isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'Manager');
}

function isCustomer() {
    return (isset($_SESSION['role']) && $_SESSION['role'] === 'customer');
}

/* ========================================
 * ROLE PROTECTION
 * ========================================*/

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php?error=login_required");
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header("Location: unauthorized.php");
        exit();
    }
}

function requireStaff() {
    requireLogin();
    if (!isStaff()) {
        header("Location: unauthorized.php");
        exit();
    }
}

function requireManager() {
    requireLogin();
    if (!isManager()) {
        header("Location: unauthorized.php");
        exit();
    }
}

function requireCustomer() {
    requireLogin();
    if (!isCustomer()) {
        header("Location: unauthorized.php");
        exit();
    }
}

/* ========================================
 * SECURITY HELPERS
 * ========================================*/

function clean($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function sanitize_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return mysqli_real_escape_string($conn, $data);
}

/* ========================================
 * DISPLAY FUNCTIONS
 * ========================================*/

/**
 * Display success/error messages
 */
function display_message() {
    if (isset($_SESSION['success_msg'])) {
        echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
        echo '<i class="fas fa-check-circle me-2"></i>' . $_SESSION['success_msg'];
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
        unset($_SESSION['success_msg']);
    }
    
    if (isset($_SESSION['error_msg'])) {
        echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
        echo '<i class="fas fa-exclamation-circle me-2"></i>' . $_SESSION['error_msg'];
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
        unset($_SESSION['error_msg']);
    }
}

/**
 * Display organization header
 */
function display_org_header($include_location = true) {
    $html = '<div class="org-info">';
    $html .= '<span class="org-name">' . ORG_NAME . '</span>';
    
    if ($include_location) {
        $html .= '<span class="org-location">';
        $html .= '<i class="fas fa-map-marker-alt me-1"></i>' . ORG_LOCATION;
        $html .= '</span>';
    }
    
    $html .= '</div>';
    return $html;
}

/* ========================================
 * FORMATTING FUNCTIONS
 * ========================================*/

/**
 * Format currency
 */
function format_currency($amount) {
    return '₹' . number_format($amount, 2);
}

/**
 * Format date
 */
function format_date($date) {
    return date('d-M-Y', strtotime($date));
}

/**
 * Format datetime
 */
function format_datetime($datetime) {
    return date('d-M-Y h:i A', strtotime($datetime));
}

/* ========================================
 * NOTIFICATION FUNCTION
 * ========================================*/

function addNotification($user_id, $user_type, $title, $message, $type = 'general') {
    global $conn;

    $stmt = $conn->prepare(
        "INSERT INTO notifications (user_id, user_type, title, message, type)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("issss", $user_id, $user_type, $title, $message, $type);
    $stmt->execute();
    $stmt->close();
}

/* ========================================
 * ACTIVITY LOG
 * ========================================*/

function logActivity($user_id, $role, $action) {
    global $conn;
    $stmt = $conn->prepare(
        "INSERT INTO activity_log (user_id, role, action)
         VALUES (?, ?, ?)"
    );
    $stmt->bind_param("iss", $user_id, $role, $action);
    $stmt->execute();
    $stmt->close();
}

/* ========================================
 * DATE HELPERS
 * ========================================*/

function today() {
    return date("Y-m-d");
}

function now() {
    return date("Y-m-d H:i:s");
}

function current_date() {
    return date('Y-m-d');
}

function current_datetime() {
    return date('Y-m-d H:i:s');
}

/* ========================================
 * USAGE EXAMPLES (Remove in production)
 * ========================================*/

/*
// Display formatted user name:
$user = get_user_display_info();
echo $user['full_name'];     // "Abinaya Valli"
echo $user['first_name'];    // "Abinaya"
echo $user['initials'];      // "AV"
echo $user['greeting'];      // "Good Morning"

// Display organization info:
echo ORG_NAME;               // "SENGAM FEEDS"
echo ORG_LOCATION;           // "Dharapuram, Tamil Nadu"
echo ORG_PHONE;              // "+91 93449 20420"
echo ORG_EMAIL;              // "sengamfeeds@gmail.com"

// Format names:
echo format_name("abinaya");              // "Abinaya"
echo format_name("john doe");             // "John Doe"
echo get_first_name("Abinaya Valli");     // "Abinaya"
echo get_initials("John Doe");            // "JD"
*/

?>