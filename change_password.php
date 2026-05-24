<?php
session_start();
include "config.php";

if ($_SERVER['REQUEST_METHOD']=='POST') {
    $new = password_hash($_POST['newpass'], PASSWORD_DEFAULT);
    $id  = $_SESSION['user_id'];

    $conn->query("UPDATE users SET password='$new' WHERE user_id=$id");
    echo "Password Updated";
}
?>

<form method="post">
    New Password
    <input type="password" name="newpass" required>
    <button>Update</button>
</form>
