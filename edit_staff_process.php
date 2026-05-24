<?php
// FILE: feedms/edit_staff_process.php
session_start();
require_once 'db_connect.php';

// Auth check — Manager only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin' || $_SESSION['admin_role'] != 'Manager') {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: manage_staff.php");
    exit();
}

$staff_id     = intval($_POST['staff_id'] ?? 0);
$email        = trim($_POST['email'] ?? '');
$role         = trim($_POST['role'] ?? '');
$phone        = trim($_POST['phone'] ?? '');
$new_password = trim($_POST['new_password'] ?? '');

// ✅ Validation
if ($staff_id <= 0 || empty($email) || empty($role)) {
    header("Location: edit_staff.php?id=$staff_id&error=empty_fields");
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: edit_staff.php?id=$staff_id&error=invalid_email");
    exit();
}

if (!in_array($role, ['Staff', 'Manager'])) {
    header("Location: edit_staff.php?id=$staff_id&error=invalid_role");
    exit();
}

// Check email not already used by another admin
$check = $conn->prepare("SELECT ad_id FROM admin WHERE email = ? AND ad_id != ?");
$check->bind_param("si", $email, $staff_id);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    $check->close();
    header("Location: edit_staff.php?id=$staff_id&error=email_exists");
    exit();
}
$check->close();

// ✅ Update — with or without password change
if (!empty($new_password)) {
    if (strlen($new_password) < 6) {
        header("Location: edit_staff.php?id=$staff_id&error=weak_password");
        exit();
    }
    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE admin SET email = ?, role = ?, ph = ?, pwd = ? WHERE ad_id = ?");
    $stmt->bind_param("ssssi", $email, $role, $phone, $hashed, $staff_id);
} else {
    $stmt = $conn->prepare("UPDATE admin SET email = ?, role = ?, ph = ? WHERE ad_id = ?");
    $stmt->bind_param("sssi", $email, $role, $phone, $staff_id);
}

if ($stmt->execute()) {
    $_SESSION['success_msg'] = "Staff member #$staff_id updated successfully!";
    $stmt->close();
    $conn->close();
    // ✅ FIX: Redirect to manage_staff.php (not view_staff.php which may not exist)
    header("Location: manage_staff.php");
    exit();
} else {
    $stmt->close();
    $conn->close();
    header("Location: edit_staff.php?id=$staff_id&error=db_error");
    exit();
}
?>