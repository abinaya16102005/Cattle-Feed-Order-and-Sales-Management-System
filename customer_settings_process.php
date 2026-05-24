<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: customer_login.php");
    exit();
}

$cus_id = $_SESSION['user_id'];

$name  = trim($_POST['name']);
$email = trim($_POST['email']);
$phone = trim($_POST['phone']); // form name is phone (OK)

// ✅ FIXED: phone → ph
$stmt = $conn->prepare(
    "UPDATE customers SET cname=?, email=?, ph=? WHERE cus_id=?"
);
$stmt->bind_param("sssi", $name, $email, $phone, $cus_id);

if ($stmt->execute()) {
    header("Location: customer_settings.php?success=1");
} else {
    header("Location: customer_settings.php?error=1");
}
exit();
