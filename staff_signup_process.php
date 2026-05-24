<?php
session_start();
require_once 'config.php';

/* Manager access only */
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Manager') {
    header("Location: index.php");
    exit();
}

/* Validate request */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: staff_signup.php");
    exit();
}

$email    = trim($_POST['email']);
$phone    = trim($_POST['phone']);
$password = $_POST['password'];
$confirm  = $_POST['confirm_password'];

/* Password check */
if ($password !== $confirm) {
    header("Location: staff_signup.php?error=password");
    exit();
}

/* Hash password */
$hashed = password_hash($password, PASSWORD_DEFAULT);

/* Check email exists */
$check = $conn->prepare("SELECT ad_id FROM admin WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
$res = $check->get_result();

if ($res->num_rows > 0) {
    header("Location: staff_signup.php?error=email_exists");
    exit();
}

/* Insert Staff */
$sql = "INSERT INTO admin (email, pwd, role, ph, cdate, status)
        VALUES (?, ?, 'Staff', ?, NOW(), 'Active')";

$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $email, $hashed, $phone);

if ($stmt->execute()) {
    header("Location: staff_signup.php?success=1");
    exit();
}

/* DB error fallback */
header("Location: staff_signup.php?error=db");
exit();
