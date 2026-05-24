<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Staff') {
    header("Location: index.php");
    exit();
}

// Counts
$newOrders = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS total FROM orders WHERE order_status='New'"))['total'];

$pendingOrders = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS total FROM orders WHERE order_status='Pending'"))['total'];

$deliveredOrders = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS total FROM orders WHERE order_status='Delivered'"))['total'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Staff Dashboard</title>
    <style>
        body { font-family: Arial; background:#f4f6f8; }
        .cards { display:flex; gap:20px; }
        .card {
            background:#fff; padding:20px; width:200px;
            border-radius:10px; box-shadow:0 0 10px #ccc;
            text-align:center;
        }
        a { text-decoration:none; }
    </style>
</head>
<body>

<h2>👨‍💼 Staff Dashboard</h2>

<div class="cards">
    <div class="card">
        <h3>🆕 New Orders</h3>
        <h1><?= $newOrders ?></h1>
    </div>

    <div class="card">
        <h3>⏳ Pending</h3>
        <h1><?= $pendingOrders ?></h1>
    </div>

    <div class="card">
        <h3>✅ Delivered</h3>
        <h1><?= $deliveredOrders ?></h1>
    </div>
</div>

<br>

<a href="staff_orders.php">
    <button>📦 View Orders</button>
</a>

<a href="logout.php">
    <button>🚪 Logout</button>
</a>

</body>
</html>
