<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header("Location: customer_login.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Contact Support</title>
</head>
<body>

<h2>Contact Support</h2>

<?php
if (isset($_GET['success'])) {
    echo "<p style='color:green'>Your message has been sent</p>";
}
?>

<form method="post" action="contact_support_process.php">
    <label>Subject</label><br>
    <input type="text" name="subject" required><br><br>

    <label>Message</label><br>
    <textarea name="message" rows="5" required></textarea><br><br>

    <button type="submit">Send</button>
</form>

<br>
<a href="customer_home.php">⬅ Back</a>

</body>
</html>
