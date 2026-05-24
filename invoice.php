<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: customer_login.php");
    exit();
}

if (!isset($_GET['ord_id'])) {
    die("Invalid Order");
}

$ord_id = intval($_GET['ord_id']);
$cus_id = $_SESSION['user_id'];

/* Order details */
$order_sql = "SELECT o.ord_id, o.order_date, o.total_amount,
              c.cname, c.email, c.phone
              FROM orders o
              JOIN customers c ON o.cus_id = c.cus_id
              WHERE o.ord_id=? AND o.cus_id=?";
$stmt = $conn->prepare($order_sql);
$stmt->bind_param("ii", $ord_id, $cus_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

/* Order items */
$item_sql = "SELECT p.pname, oi.qty, oi.price
             FROM order_items oi
             JOIN products p ON oi.pid = p.pid
             WHERE oi.ord_id=?";
$item_stmt = $conn->prepare($item_sql);
$item_stmt->bind_param("i", $ord_id);
$item_stmt->execute();
$items = $item_stmt->get_result();
?>
<!DOCTYPE html>
<html>
<head>
<title>Invoice</title>
<style>
body{
    font-family: Arial;
    background:#f2f2f2;
}
.invoice{
    width:80%;
    margin:30px auto;
    background:#fff;
    padding:30px;
}
h2{
    text-align:center;
    color:#2c7a2c;
}
table{
    width:100%;
    border-collapse:collapse;
    margin-top:20px;
}
table, th, td{
    border:1px solid #333;
}
th, td{
    padding:10px;
    text-align:center;
}
.print{
    margin-top:20px;
    text-align:center;
}
</style>
</head>

<body>

<div class="invoice">
    <h2>SENGAM FEEDS</h2>
    <p><b>Invoice No:</b> <?php echo $order['ord_id']; ?></p>
    <p><b>Date:</b> <?php echo date("d M Y", strtotime($order['order_date'])); ?></p>

    <hr>

    <p>
        <b>Customer:</b> <?php echo $order['cname']; ?><br>
        <b>Email:</b> <?php echo $order['email']; ?><br>
        <b>Phone:</b> <?php echo $order['phone']; ?>
    </p>

    <table>
        <tr>
            <th>S.No</th>
            <th>Product</th>
            <th>Qty</th>
            <th>Price</th>
            <th>Total</th>
        </tr>
        <?php
        $i=1;
        while($row=$items->fetch_assoc()):
        ?>
        <tr>
            <td><?php echo $i++; ?></td>
            <td><?php echo $row['pname']; ?></td>
            <td><?php echo $row['qty']; ?></td>
            <td>₹<?php echo $row['price']; ?></td>
            <td>₹<?php echo $row['qty'] * $row['price']; ?></td>
        </tr>
        <?php endwhile; ?>
        <tr>
            <th colspan="4">Grand Total</th>
            <th>₹<?php echo $order['total_amount']; ?></th>
        </tr>
    </table>

    <div class="print">
        <button onclick="window.print()">🖨 Print Invoice</button>
    </div>
</div>

</body>
</html>

<?php $conn->close(); ?>
