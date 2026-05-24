<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: customer_login.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Order Success</title>
<style>
body{
    font-family: Arial;
    background:#e8f5e9;
    text-align:center;
}
.box{
    background:#fff;
    width:400px;
    margin:60px auto;
    padding:30px;
    border-radius:10px;
}
</style>
</head>

<body>

<div class="box">
    <h2>✅ Payment Successful</h2>
    <p>Your order has been confirmed.</p>

    <a href="my_orders.php">View My Orders</a><br><br>
    <a href="order_tracking.php">Track Order</a>
</div>

</body>
</html>
