<?php
// FILE: feedms/login_process.php
// Universal login processing with name formatting for Customer and Admin

session_start();
require_once 'config.php'; // This includes format_name() function

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Retrieve and sanitize POST data
    $username_input = trim($_POST['username']); // Email input from login form
    $password = trim($_POST['password']);
    $role_attempt = trim($_POST['role_attempt']); 

    // Validate required fields
    if (empty($username_input) || empty($password)) {
        header("Location: role_selection.php?error=missing_fields");
        exit();
    }

    // Select table and column mapping based on user role
    if ($role_attempt === "admin") {
        $table = "admin";       
        $id_col = "ad_id";      
        $name_col = "email";    // Admins use email as their identifier
        $login_page = "admin_login.php";
    } else {
        $table = "customers";   
        $id_col = "cus_id";     
        $name_col = "cname";    // Customers have actual names
        $login_page = "customer_login.php";
    }

    // SQL Query: Search by email, fetch display name
    $sql = "SELECT 
                $id_col AS id, 
                email AS user_email, 
                pwd AS password, 
                $name_col AS full_name,
                " . (($role_attempt === "admin") ? "role" : "NULL") . " AS role_db 
            FROM $table 
            WHERE email = ? LIMIT 1";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("DB Error: " . $conn->error);
        header("Location: $login_page?error=db_error");
        exit();
    }

    $stmt->bind_param("s", $username_input);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        
        /* PASSWORD VERIFICATION LOGIC:
           1. Check if it's a secure hash (password_verify).
           2. Fallback check for plain text (if user was added manually/old system).
        */
        $is_valid = false;
        if (password_verify($password, $row['password'])) {
            $is_valid = true;
        } elseif ($password === $row['password']) {
            $is_valid = true;
            // Note: In production, hash this password and update the database
        }

        if ($is_valid) {
            // ============================================
            // SUCCESSFUL LOGIN - SET SESSION VARIABLES
            // ============================================
            
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_email'] = $row['user_email'];
            $_SESSION['role'] = $role_attempt; 
            
            // ============================================
            // FORMAT USERNAME WITH FIRST LETTER CAPS
            // ============================================
            
            if ($role_attempt === "admin") {
                // For admin, extract username from email and format
                $email_parts = explode('@', $row['user_email']);
                $username_raw = $email_parts[0];
                
                // Format: "abinaya" → "Abinaya"
                $_SESSION['username'] = format_name($username_raw);
                $_SESSION['admin_role'] = $row['role_db']; // Staff or Manager
                
            } else {
                // For customer, use their actual name (cname) and format
                // Format: "abinaya valli" → "Abinaya Valli"
                $_SESSION['username'] = format_name($row['full_name']);
            }
            
            // ============================================
            // LOG SUCCESS (Optional - for debugging)
            // ============================================
            error_log("Login Success: " . $_SESSION['username'] . " (" . $role_attempt . ")");
            
            // ============================================
            // REDIRECT TO APPROPRIATE DASHBOARD
            // ============================================
            
            if ($role_attempt === "admin") {
                header("Location: admin_home.php"); 
            } else {
                header("Location: customer_home.php");
            }
            exit();
        }
    }

    // ============================================
    // INVALID CREDENTIALS - REDIRECT BACK
    // ============================================
    $stmt->close();
    header("Location: $login_page?error=invalid_credentials");
    exit();
}

// ============================================
// INVALID REQUEST METHOD
// ============================================
header("Location: role_selection.php");
exit();
?>