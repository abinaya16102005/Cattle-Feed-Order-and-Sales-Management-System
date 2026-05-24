<?php
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ✅ Name always saved with capital first letter
    $cname = ucwords(strtolower(trim($_POST['cname'])));
    $ph    = trim($_POST['ph']);
    $email = strtolower(trim($_POST['email'])); // email lowercase
    $addr  = trim($_POST['addr']);
    $pwd   = password_hash($_POST['pwd'], PASSWORD_DEFAULT);

    $check = $conn->prepare("SELECT cus_id FROM customers WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        $check->close();
        header("Location: customer_signup.php?error=Email already exists");
        exit();
    }
    $check->close();

    $sql  = "INSERT INTO customers (cname, ph, email, address, pwd, stat)
             VALUES (?, ?, ?, ?, ?, 'Active')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssss", $cname, $ph, $email, $addr, $pwd);

    if ($stmt->execute()) {
        header("Location: customer_login.php?success=registered");
    } else {
        header("Location: customer_signup.php?error=Registration failed");
    }
    $stmt->close();
    $conn->close();

} else {
    header("Location: customer_signup.php");
}
?>