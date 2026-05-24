<?php
include 'db_connect.php';

if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $cname = trim($_POST['cname']);
    $ph    = trim($_POST['ph']);
    $email = trim($_POST['email']);
    $addr  = trim($_POST['addr']);
    $pwd   = password_hash($_POST['pwd'], PASSWORD_DEFAULT);

    // Email already exist check
    $check = $conn->prepare("SELECT cus_id FROM customers WHERE email=?");
    $check->bind_param("s",$email);
    $check->execute();
    $check->store_result();

    if($check->num_rows > 0){
        header("Location: signup.php?role=customer&error=Email already exists");
        exit();
    }

    // Insert customer
    $sql = "INSERT INTO customers (cname, ph, email, addr, pwd, rdate, stat)
            VALUES (?, ?, ?, ?, ?, NOW(), 'Active')";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssss", $cname, $ph, $email, $addr, $pwd);

    if($stmt->execute()){
        header("Location: customer_login.php?success=registered");
    }else{
        header("Location: signup.php?role=customer&error=Registration failed");
    }
}
