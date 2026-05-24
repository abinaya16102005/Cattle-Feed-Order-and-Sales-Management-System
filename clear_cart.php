<?php
// FILE: feedms/clear_cart.php
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $_SESSION['cart'] = array();
    $_SESSION['success_msg'] = "Cart cleared successfully!";
}

header("Location: cart.php");
exit();
?>