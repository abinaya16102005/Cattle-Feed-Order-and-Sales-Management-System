<?php
// FILE: feedms/add_staff_process.php
// Process New Staff Member Addition (Manager Only)

session_start();
require_once 'db_connect.php';

// Check if user is logged in as Manager
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin' || $_SESSION['admin_role'] != 'Manager') {
    header("Location: admin_home.php?error=unauthorized");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get and sanitize form data
    $email = trim($_POST['email']);
    $role = trim($_POST['role']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($email) || empty($role) || empty($password)) {
        header("Location: add_staff.php?error=empty_fields");
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: add_staff.php?error=invalid_email");
        exit();
    }

    if ($password !== $confirm_password) {
        header("Location: add_staff.php?error=password_mismatch");
        exit();
    }

    if (strlen($password) < 6) {
        header("Location: add_staff.php?error=weak_password");
        exit();
    }

    // Validate role
    if (!in_array($role, ['Staff', 'Manager'])) {
        header("Location: add_staff.php?error=invalid_role");
        exit();
    }

    // Check if email already exists
    $check_email = $conn->prepare("SELECT ad_id FROM Admin WHERE email = ?");
    $check_email->bind_param("s", $email);
    $check_email->execute();
    $result = $check_email->get_result();
    
    if ($result->num_rows > 0) {
        $check_email->close();
        header("Location: add_staff.php?error=email_exists");
        exit();
    }
    $check_email->close();

    // Hash the password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert new staff member
    $sql = "INSERT INTO Admin (email, pwd, role, ph, cdate) VALUES (?, ?, ?, ?, NOW())";
    
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        header("Location: add_staff.php?error=db_error");
        exit();
    }

    $stmt->bind_param("ssss", $email, $hashed_password, $role, $phone);
    
    if ($stmt->execute()) {
        $new_staff_id = $conn->insert_id;
        $stmt->close();
        $conn->close();
        
        // Success - redirect to admin home with success message
        header("Location: admin_home.php?staff_added=success&staff_id=" . $new_staff_id);
        exit();
    } else {
        error_log("Execute failed: " . $stmt->error);
        $stmt->close();
        $conn->close();
        header("Location: add_staff.php?error=db_error");
        exit();
    }
} else {
    header("Location: add_staff.php");
    exit();
}
?>