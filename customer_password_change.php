<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: customer_login.php");
    exit();
}

$cus_id = $_SESSION['user_id'];

$current = $_POST['current_password'];
$new     = $_POST['new_password'];
$confirm = $_POST['confirm_password'];

if ($new !== $confirm) {
    header("Location: customer_settings.php?error=1");
    exit();
}

$stmt = $conn->prepare("SELECT pwd FROM customers WHERE cus_id=?");
$stmt->bind_param("i", $cus_id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();

if (!password_verify($current, $row['pwd'])) {
    header("Location: customer_settings.php?error=1");
    exit();
}

$hashed = password_hash($new, PASSWORD_DEFAULT);

$up = $conn->prepare("UPDATE customers SET pwd=? WHERE cus_id=?");
$up->bind_param("si", $hashed, $cus_id);
$up->execute();

header("Location: customer_settings.php?success=1");
exit();
