<?php
// FILE: feedms/delete_staff.php
session_start();
require_once 'db_connect.php';

// Auth check — Manager only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin' || $_SESSION['admin_role'] != 'Manager') {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

// Validate staff ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_msg'] = "Invalid staff ID.";
    header("Location: manage_staff.php");
    exit();
}

$staff_id = intval($_GET['id']);

// ✅ FIX: Prevent deleting yourself
if ($staff_id == $_SESSION['user_id']) {
    $_SESSION['error_msg'] = "You cannot delete your own account.";
    header("Location: manage_staff.php");
    exit();
}

// Check staff exists and is a Staff role (not Manager)
$stmt = $conn->prepare("SELECT ad_id, role FROM admin WHERE ad_id = ?");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $stmt->close();
    $_SESSION['error_msg'] = "Staff member not found.";
    header("Location: manage_staff.php");
    exit();
}

$staff = $result->fetch_assoc();
$stmt->close();

// ✅ FIX: Only allow deleting Staff role, not Manager
if ($staff['role'] == 'Manager') {
    $_SESSION['error_msg'] = "You cannot delete a Manager account.";
    header("Location: manage_staff.php");
    exit();
}

// ✅ FIX: Delete the staff member — redirect back to manage_staff.php (not admin_home.php)
$stmt = $conn->prepare("DELETE FROM admin WHERE ad_id = ? AND role = 'Staff'");
$stmt->bind_param("i", $staff_id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    $_SESSION['success_msg'] = "Staff member #$staff_id deleted successfully!";
} else {
    $_SESSION['error_msg'] = "Failed to delete staff member. Error: " . $conn->error;
}

$stmt->close();
$conn->close();

// ✅ FIX: Always redirect back to manage_staff.php
header("Location: manage_staff.php");
exit();
?>