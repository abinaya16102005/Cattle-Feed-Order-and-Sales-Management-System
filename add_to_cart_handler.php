<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    $_SESSION['error_msg'] = "Please login to add items.";
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_to_cart'])) {
    $customer_id = $_SESSION['user_id'];
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    
    // Check product and stock
    $check = $conn->query("SELECT stock FROM feedinventory WHERE fid = $product_id");
    if ($check->num_rows > 0 && $check->fetch_assoc()['stock'] >= $quantity) {
        
        // Check if already in cart
        $existing = $conn->query("SELECT cart_id, quantity FROM cart WHERE cus_id = $customer_id AND fid = $product_id");
        
        if ($existing->num_rows > 0) {
            $row = $existing->fetch_assoc();
            $new_qty = $row['quantity'] + $quantity;
            $conn->query("UPDATE cart SET quantity = $new_qty WHERE cart_id = {$row['cart_id']}");
        } else {
            $conn->query("INSERT INTO cart (cus_id, fid, quantity) VALUES ($customer_id, $product_id, $quantity)");
        }
        
        $_SESSION['success_msg'] = "Product added to cart!";
    } else {
        $_SESSION['error_msg'] = "Insufficient stock!";
    }
}

header("Location: cart.php");
exit();
?>