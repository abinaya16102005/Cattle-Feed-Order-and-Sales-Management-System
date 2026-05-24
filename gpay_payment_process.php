<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: customer_login.php");
    exit();
}

$ord_id = intval($_POST['ord_id']);
$cus_id = $_SESSION['user_id'];

/* Update payment status */
$update = $conn->prepare(
    "UPDATE orders SET payment_status='Paid', order_status='Confirmed' 
     WHERE ord_id=? AND cus_id=?"
);
$update->bind_param("ii", $ord_id, $cus_id);
$update->execute();

/* Notify Admin */
$note = "New GPay payment received for Order ID: $ord_id";
$notify = $conn->prepare(
    "INSERT INTO notifications (message, role, created_at)
     VALUES (?, 'Admin', NOW())"
);
$notify->bind_param("s", $note);
$notify->execute();

header("Location: order_success.php?ord_id=$ord_id");
exit();
