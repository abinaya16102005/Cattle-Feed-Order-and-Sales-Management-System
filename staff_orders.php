<?php
session_start();
require_once 'db_connect.php';

if ($_SESSION['role']!='Staff') { header("Location:index.php"); exit(); }

$sql="SELECT o.ord_id,o.status,o.tamt,o.odat,c.cname,f.fname
FROM salesorders o
JOIN customers c ON o.cus_id=c.cus_id
JOIN feedinventory f ON o.fid=f.fid
ORDER BY o.odat DESC";

$res=$conn->query($sql);
?>
<!DOCTYPE html>
<html>
<head>
<title>Staff Orders</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
<h4>📦 Orders</h4>

<table class="table table-bordered">
<tr>
<th>ID</th><th>Customer</th><th>Product</th>
<th>Amount</th><th>Status</th><th>Action</th>
</tr>

<?php while($r=$res->fetch_assoc()): ?>
<tr>
<td>#<?= $r['ord_id'] ?></td>
<td><?= $r['cname'] ?></td>
<td><?= $r['fname'] ?></td>
<td>₹<?= $r['tamt'] ?></td>
<td><?= $r['status'] ?></td>
<td>
<a href="staff_update_order.php?id=<?= $r['ord_id'] ?>" class="btn btn-sm btn-primary">Update</a>
</td>
</tr>
<?php endwhile; ?>
</table>
</div>
</body>
</html>
