<?php
// FILE: feedms/remove_from_cart.php
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['product_id'])) {
    $product_id = intval($_POST['product_id']);
    
    if (isset($_SESSION['cart'][$product_id])) {
        $product_name = $_SESSION['cart'][$product_id]['name'];
        unset($_SESSION['cart'][$product_id]);
        $_SESSION['success_msg'] = "$product_name removed from cart!";
    }
}

header("Location: cart.php");
exit();
?>
---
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