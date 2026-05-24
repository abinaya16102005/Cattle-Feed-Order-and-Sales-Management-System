<?php
// FILE: feedms/customer_login_process.php

// ✅ STEP 1: Start session so we can destroy it cleanly
session_start();

// ✅ STEP 2: Wipe any previous session data (fixes wrong name bug)
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// ✅ STEP 3: Start a brand-new clean session
session_start();
session_regenerate_id(true);

require_once 'db_connect.php';

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: customer_login.php");
    exit();
}

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');
$remember = isset($_POST['remember']);

if ($username === '' || $password === '') {
    header("Location: customer_login.php?error=invalid_credentials");
    exit();
}

// ✅ STEP 4: Fetch customer by email OR name, must be Active
$sql = "SELECT cus_id, cname, email, pwd, stat
        FROM customers
        WHERE (email = ? OR cname = ?)
          AND stat = 'Active'
        LIMIT 1";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    error_log("DB Prepare Error: " . $conn->error);
    header("Location: customer_login.php?error=server");
    exit();
}

$stmt->bind_param("ss", $username, $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows === 1) {

    $customer = $result->fetch_assoc();
    $password_ok = false;

    if (password_verify($password, $customer['pwd'])) {
        // Hashed password match
        $password_ok = true;

    } elseif ($customer['pwd'] === $password) {
        // Plain text match (legacy) — auto-upgrade to bcrypt
        $new_hash = password_hash($password, PASSWORD_DEFAULT);
        $upd = $conn->prepare("UPDATE customers SET pwd = ? WHERE cus_id = ?");
        if ($upd) {
            $upd->bind_param("si", $new_hash, $customer['cus_id']);
            $upd->execute();
            $upd->close();
        }
        $password_ok = true;
    }

    if ($password_ok) {

        // ✅ STEP 5: Set session with correct customer data
        $_SESSION['user_id']  = (int) $customer['cus_id'];
        $_SESSION['username'] = $customer['cname'];   // real name from DB
        $_SESSION['email']    = $customer['email'];
        $_SESSION['role']     = 'customer';

        // Remember Me — 30-day cookie
        if ($remember) {
            setcookie(
                'customer_remember',
                (string) $customer['cus_id'],
                time() + (30 * 24 * 60 * 60),
                '/',
                '',
                false,  // set true on HTTPS/production
                true
            );
        }

        $stmt->close();
        $conn->close();

        header("Location: customer_home.php");
        exit();
    }
}

// Login failed
$stmt->close();
$conn->close();
header("Location: customer_login.php?error=invalid_credentials");
exit();
?>