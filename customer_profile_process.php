<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header("Location: customer_login.php");
    exit();
}

$cus_id = $_SESSION['user_id'];
$name = trim($_POST['name']);
$phone = trim($_POST['phone']);

$sql = "UPDATE customers SET cname = ?, ph = ? WHERE cus_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssi", $name, $phone, $cus_id);

if ($stmt->execute()) {
    $_SESSION['username'] = $name;
    header("Location: customer_profile.php?success=1");
} else {
    echo "Update Failed";
}
