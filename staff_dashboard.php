<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role']!='Staff') {
    header("Location:index.php"); exit();
}

$pending = $conn->query("SELECT COUNT(*) c FROM salesorders WHERE status='Pending'")->fetch_assoc()['c'];
$today   = $conn->query("SELECT COUNT(*) c FROM salesorders WHERE DATE(odat)=CURDATE()")->fetch_assoc()['c'];
$done    = $conn->query("SELECT COUNT(*) c FROM salesorders WHERE status='Delivered'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html>
<head>
<title>Staff Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
<h4>👨‍💼 Staff Dashboard</h4>
<div class="row mt-3">

<div class="col-md-4">
<div class="card text-bg-warning">
<div class="card-body">
<h5>Pending Orders</h5>
<h2><?= $pending ?></h2>
</div></div></div>

<div class="col-md-4">
<div class="card text-bg-primary">
<div class="card-body">
<h5>Today Orders</h5>
<h2><?= $today ?></h2>
</div></div></div>

<div class="col-md-4">
<div class="card text-bg-success">
<div class="card-body">
<h5>Delivered</h5>
<h2><?= $done ?></h2>
</div></div></div>

</div>
</div>
</body>
</html>
