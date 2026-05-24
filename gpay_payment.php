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
?>
<!DOCTYPE html>
<html>
<head>
<title>GPay Payment</title>
<style>
body{
    font-family: Arial;
    background:#eef2f3;
}
.container{
    width:400px;
    margin:40px auto;
    background:#fff;
    padding:25px;
    border-radius:10px;
    text-align:center;
}
.qr{
    width:220px;
    margin:20px auto;
}
button{
    padding:10px 20px;
    background:#0f9d58;
    color:white;
    border:none;
    border-radius:6px;
    font-size:16px;
    cursor:pointer;
}
.note{
    font-size:14px;
    color:#555;
}
</style>
</head>

<body>

<div class="container">
    <h2>Pay Using GPay</h2>

    <p><b>Order ID:</b> <?php echo $ord_id; ?></p>
    <p>Scan & pay to <b>Sengam Feeds</b></p>

    <!-- FAKE QR (Demo Purpose) -->
    <img src="https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=upi://pay?pa=sengamfeeds@upi&pn=SengamFeeds"
         class="qr">

    <p class="note">
        After successful payment, click the button below.
    </p>

    <form method="POST" action="gpay_payment_process.php">
        <input type="hidden" name="ord_id" value="<?php echo $ord_id; ?>">
        <button type="submit">I Have Paid</button>
    </form>
</div>

</body>
</html>
