<?php
session_start();
require_once 'config.php';

/* ===== AUTH CHECK ===== */
if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

/* ===== COUNTS ===== */
$totalProducts   = $conn->query("SELECT COUNT(*) c FROM products")->fetch_assoc()['c'];
$totalCustomers  = $conn->query("SELECT COUNT(*) c FROM customers")->fetch_assoc()['c'];
$pendingOrders   = $conn->query("SELECT COUNT(*) c FROM orders WHERE status='Pending'")->fetch_assoc()['c'];
$todayOrders     = $conn->query("SELECT COUNT(*) c FROM orders WHERE DATE(created_at)=CURDATE()")->fetch_assoc()['c'];

/* ===== LOW STOCK ===== */
$lowStock = $conn->query("SELECT product_name, stock FROM products WHERE stock <= 10");

/* ===== RECENT ORDERS ===== */
$recentOrders = $conn->query("
    SELECT o.order_id, c.name AS customer, o.total_amount, o.status
    FROM orders o
    JOIN customers c ON o.customer_id = c.customer_id
    ORDER BY o.order_id DESC
    LIMIT 5
");

/* ===== NOTIFICATIONS ===== */
$notifCount = $conn->query("
    SELECT COUNT(*) c FROM notifications 
    WHERE is_read=0 AND user_type='staff'
")->fetch_assoc()['c'];
?>

<!DOCTYPE html>
<html>
<head>
<title>Dashboard</title>
<style>
body{font-family:Arial;background:#eef2f7;padding:20px}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px}
.card{background:white;padding:20px;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,0.1)}
.card h2{margin:0;font-size:32px}
.card p{color:#666}
.green{border-left:6px solid #28a745}
.blue{border-left:6px solid #007bff}
.orange{border-left:6px solid #fd7e14}
.red{border-left:6px solid #dc3545}
.section{background:white;margin-top:30px;padding:20px;border-radius:10px}
table{width:100%;border-collapse:collapse}
th,td{padding:10px;border-bottom:1px solid #ddd}
th{background:#007bff;color:white}
.badge{padding:4px 10px;border-radius:12px;font-size:13px}
.badge-pending{background:#ffc107}
.badge-completed{background:#28a745;color:white}
.badge-cancelled{background:#dc3545;color:white}
.alert{color:red;font-weight:bold}
</style>
</head>

<body>

<h1>📊 Dashboard</h1>

<div class="cards">
    <div class="card blue">
        <h2><?= $totalCustomers ?></h2>
        <p>Customers</p>
    </div>

    <div class="card green">
        <h2><?= $totalProducts ?></h2>
        <p>Products</p>
    </div>

    <div class="card orange">
        <h2><?= $pendingOrders ?></h2>
        <p>Pending Orders</p>
    </div>

    <div class="card red">
        <h2><?= $todayOrders ?></h2>
        <p>Today's Orders</p>
    </div>
</div>

<div class="section">
    <h2>🛒 Recent Orders</h2>
    <table>
        <tr>
            <th>Order ID</th>
            <th>Customer</th>
            <th>Amount</th>
            <th>Status</th>
        </tr>
        <?php if($recentOrders->num_rows>0){ 
            while($o=$recentOrders->fetch_assoc()){ ?>
        <tr>
            <td>#<?= $o['order_id'] ?></td>
            <td><?= $o['customer'] ?></td>
            <td>₹<?= $o['total_amount'] ?></td>
            <td>
                <span class="badge badge-<?= strtolower($o['status']) ?>">
                    <?= $o['status'] ?>
                </span>
            </td>
        </tr>
        <?php }} else { ?>
        <tr><td colspan="4">No recent orders</td></tr>
        <?php } ?>
    </table>
</div>

<div class="section">
    <h2>⚠ Low Stock Alert</h2>
    <?php if($lowStock->num_rows>0){ ?>
        <ul>
        <?php while($l=$lowStock->fetch_assoc()){ ?>
            <li class="alert">
                <?= $l['product_name'] ?> — Stock: <?= $l['stock'] ?>
            </li>
        <?php } ?>
        </ul>
    <?php } else { ?>
        <p>All products well stocked ✔</p>
    <?php } ?>
</div>

<div class="section">
    <h2>🔔 Notifications</h2>
    <p>You have <strong><?= $notifCount ?></strong> unread notifications</p>
    <a href="staff_notifications.php">View Notifications</a>
</div>

</body>
</html>
