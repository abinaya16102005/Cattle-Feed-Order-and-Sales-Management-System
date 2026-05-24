<?php
// FILE: feedms/update_cart.php
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['product_id']) && isset($_POST['action'])) {
    $product_id = intval($_POST['product_id']);
    $action = $_POST['action'];
    
    if (isset($_SESSION['cart'][$product_id])) {
        if ($action == 'increase') {
            // Check stock limit
            if ($_SESSION['cart'][$product_id]['quantity'] < $_SESSION['cart'][$product_id]['max_stock']) {
                $_SESSION['cart'][$product_id]['quantity']++;
                $_SESSION['success_msg'] = "Quantity increased!";
            } else {
                $_SESSION['error_msg'] = "Maximum stock limit reached!";
            }
        } elseif ($action == 'decrease') {
            if ($_SESSION['cart'][$product_id]['quantity'] > 1) {
                $_SESSION['cart'][$product_id]['quantity']--;
                $_SESSION['success_msg'] = "Quantity decreased!";
            } else {
                // If quantity becomes 0, remove from cart
                unset($_SESSION['cart'][$product_id]);
                $_SESSION['success_msg'] = "Item removed from cart!";
            }
        }
    }
}

header("Location: cart.php");
exit();
?>