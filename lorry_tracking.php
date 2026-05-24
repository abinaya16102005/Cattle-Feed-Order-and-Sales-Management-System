<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: customer_login.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Lorry Live Tracking</title>
<style>
body{
    font-family: Arial;
    background:#eef2f3;
}
.container{
    width:80%;
    margin:30px auto;
    background:#fff;
    padding:20px;
    border-radius:10px;
}
.road{
    position:relative;
    width:100%;
    height:120px;
    background:#444;
    border-radius:10px;
    margin-top:40px;
}
.road:before{
    content:'';
    position:absolute;
    top:55px;
    left:0;
    width:100%;
    height:6px;
    background:repeating-linear-gradient(
        to right,
        white 0px,
        white 30px,
        transparent 30px,
        transparent 60px
    );
}
.lorry{
    position:absolute;
    top:20px;
    left:0;
    width:120px;
    animation: move 12s linear infinite;
}
@keyframes move{
    from{ left:0%; }
    to{ left:85%; }
}
.status{
    margin-top:20px;
    background:#e8f5e9;
    padding:15px;
    border-radius:8px;
}
</style>
</head>

<body>

<div class="container">
    <h2>🚚 Live Lorry Tracking</h2>
    <p>Your feed order is on the way to your location.</p>

    <div class="road">
        <img src="https://cdn-icons-png.flaticon.com/512/1995/1995470.png"
             class="lorry" alt="Lorry">
    </div>

    <div class="status">
        <b>Status:</b> Shipped <br>
        <b>Current Location:</b> Near Warehouse → Destination
    </div>
</div>

</body>
</html>
