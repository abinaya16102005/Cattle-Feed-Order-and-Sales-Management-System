<?php
// FILE: feedms/admin_login_process.php
session_start();
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $remember = isset($_POST['remember']);

    if (empty($username) || empty($password)) {
        header("Location: admin_login.php?error=invalid_credentials");
        exit();
    }

    // Query admin table using email
    $sql = "SELECT ad_id, email, pwd, role FROM Admin WHERE email = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        error_log("DB Error: " . $conn->error);
        header("Location: admin_login.php?error=invalid_credentials");
        exit();
    }

    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $admin = $result->fetch_assoc();
        
        // Verify password (supports both hashed and plain text)
        $is_valid = false;
        if (password_verify($password, $admin['pwd'])) {
            $is_valid = true;
        } elseif ($password === $admin['pwd']) {
            $is_valid = true;
        }

        if ($is_valid) {
            // Set session variables
            $_SESSION['user_id'] = $admin['ad_id'];
            $_SESSION['email'] = $admin['email'];
            $_SESSION['username'] = $admin['email']; // Or use a name field if available
            $_SESSION['role'] = 'admin';
            $_SESSION['admin_role'] = $admin['role'];

            // Handle "Remember Me"
            if ($remember) {
                setcookie('admin_remember', $admin['ad_id'], time() + (30 * 24 * 60 * 60), '/');
            }

            // Redirect to admin dashboard
            header("Location: admin_home.php");
            exit();
        }
    }

    // Invalid credentials
    $stmt->close();
    $conn->close();
    header("Location: admin_login.php?error=invalid_credentials");
    exit();
} else {
    header("Location: admin_login.php");
    exit();
}
?>