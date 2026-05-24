<?php
session_start();
require_once 'db_connect.php';

if (
    !isset($_SESSION['role']) ||
    !in_array($_SESSION['role'], ['Staff', 'Manager'])
) {
    header("Location: index.php");
    exit();
}

$ord_id = intval($_POST['ord_id']);
$order_status = $_POST['order_status'];
$payment_status = $_POST['payment_status'];
$tracking_status = $_POST['tracking_status'];

$stmt = $conn->prepare("
    UPDATE orders
    SET order_status=?, payment_status=?, tracking_status=?, updated_at=NOW()
    WHERE ord_id=?
");
$stmt->bind_param("sssi", $order_status, $payment_status, $tracking_status, $ord_id);

if ($stmt->execute()) {
    header("Location: staff_update_order.php?ord_id=$ord_id&success=1");
} else {
    echo "Error updating order";
}
exit();
