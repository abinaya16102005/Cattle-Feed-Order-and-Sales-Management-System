<?php
// FILE: staff_update_order.php
session_start();
require_once 'db_connect.php';

// Allow only Staff / Manager
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['Staff', 'Manager'])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: staff_orders.php");
    exit();
}

$order_id = intval($_POST['order_id']);
$new_status = trim($_POST['status']);

// Allowed statuses (safety)
$allowed_status = ['Pending', 'Confirmed', 'Packed', 'Dispatched', 'Delivered', 'Cancelled'];

if (!in_array($new_status, $allowed_status)) {
    header("Location: staff_orders.php?error=invalid_status");
    exit();
}

/* ------------------------------
   1️⃣ Get customer id for order
--------------------------------*/
$get = $conn->prepare("SELECT cus_id FROM orders WHERE ord_id = ?");
$get->bind_param("i", $order_id);
$get->execute();
$res = $get->get_result();

if ($res->num_rows === 0) {
    header("Location: staff_orders.php?error=order_not_found");
    exit();
}

$order = $res->fetch_assoc();
$cus_id = $order['cus_id'];

/* ------------------------------
   2️⃣ Update order status
--------------------------------*/
$upd = $conn->prepare("UPDATE orders SET status = ? WHERE ord_id = ?");
$upd->bind_param("si", $new_status, $order_id);

if (!$upd->execute()) {
    header("Location: staff_orders.php?error=db");
    exit();
}

/* ------------------------------
   3️⃣ Insert notification to customer
--------------------------------*/
$title = "Order Update";
$message = "Your order #$order_id status changed to $new_status";

$notif = $conn->prepare(
    "INSERT INTO notifications (user_id, user_type, title, message, type)
     VALUES (?, 'customer', ?, ?, 'order')"
);
$notif->bind_param("iss", $cus_id, $title, $message);
$notif->execute();

/* ------------------------------
   4️⃣ Optional: Notify Admin panel
--------------------------------*/
$admin_title = "Order Status Updated";
$admin_msg = "Order #$order_id updated to $new_status";

$admin_notif = $conn->prepare(
    "INSERT INTO notifications (user_id, user_type, title, message, type)
     VALUES (NULL, 'admin', ?, ?, 'order')"
);
$admin_notif->bind_param("ss", $admin_title, $admin_msg);
$admin_notif->execute();

/* ------------------------------
   5️⃣ Redirect success
--------------------------------*/
header("Location: staff_orders.php?success=updated");
exit();
