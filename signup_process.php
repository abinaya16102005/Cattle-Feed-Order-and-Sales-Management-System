<?php
// FILE: feedms/signup_process.php
require_once 'config.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit();
}

$role     = trim($_POST['role']     ?? '');
$email    = strtolower(trim($_POST['email']    ?? ''));
$phone    = trim($_POST['phone']    ?? '');
$password = $_POST['password']      ?? '';
$confirm  = $_POST['confirm_password'] ?? '';

// ── Basic validation ────────────────────────────────────────────────────────
if (empty($role) || empty($email) || empty($password)) {
    header("Location: login.php?error=All fields are required");
    exit();
}

if ($password !== $confirm) {
    header("Location: login.php?error=Passwords do not match");
    exit();
}

if (strlen($password) < 6) {
    header("Location: login.php?error=Password must be at least 6 characters");
    exit();
}

$hashed = password_hash($password, PASSWORD_DEFAULT);

// ── Staff / Manager signup ──────────────────────────────────────────────────
if ($role === 'staff' || $role === 'manager') {

    $role_name = ($role === 'manager') ? 'Manager' : 'Staff';

    // Check duplicate email in admin table
    $check = $conn->prepare("SELECT 1 FROM admin WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        $check->close();
        header("Location: login.php?error=Email already registered");
        exit();
    }
    $check->close();

    $sql  = "INSERT INTO admin (email, pwd, role, ph, cdate, status)
             VALUES (?, ?, ?, ?, NOW(), 'Active')";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        error_log("Prepare error (admin): " . $conn->error);
        header("Location: login.php?error=Server error. Please try again.");
        exit();
    }

    $stmt->bind_param("ssss", $email, $hashed, $role_name, $phone);

    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        header("Location: login.php?success=Account created. Please log in.");
        exit();
    } else {
        error_log("Execute error (admin): " . $stmt->error);
        $stmt->close();
        $conn->close();
        header("Location: login.php?error=Registration failed. Please try again.");
        exit();
    }
}

// ── Customer signup ─────────────────────────────────────────────────────────
if ($role === 'customer') {

    $name = ucwords(strtolower(trim($_POST['fullname'] ?? '')));
    $addr = trim($_POST['address'] ?? '');

    if (empty($name)) {
        header("Location: login.php?error=Full name is required");
        exit();
    }

    // Check duplicate email in customers table
    $check = $conn->prepare("SELECT 1 FROM customers WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        $check->close();
        header("Location: login.php?error=Email already registered");
        exit();
    }
    $check->close();

    $sql  = "INSERT INTO customers (cname, ph, email, address, pwd, rdate, stat)
             VALUES (?, ?, ?, ?, ?, NOW(), 'Active')";
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        error_log("Prepare error (customer): " . $conn->error);
        header("Location: login.php?error=Server error. Please try again.");
        exit();
    }

    $stmt->bind_param("sssss", $name, $phone, $email, $addr, $hashed);

    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        header("Location: login.php?success=Account created. Please log in.");
        exit();
    } else {
        error_log("Execute error (customer): " . $stmt->error);
        $stmt->close();
        $conn->close();
        header("Location: login.php?error=Registration failed. Please try again.");
        exit();
    }
}

// ── Unknown role ─────────────────────────────────────────────────────────────
header("Location: login.php?error=Invalid role selected");
exit();
?>