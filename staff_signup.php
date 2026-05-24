<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Manager') {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Create Staff</title>
</head>
<body>

<h2>Create Staff Account</h2>

<?php
if (isset($_GET['success'])) {
    echo "<p style='color:green'>Staff created successfully</p>";
}

if (isset($_GET['error'])) {
    if ($_GET['error'] == 'password') {
        echo "<p style='color:red'>Password mismatch</p>";
    } elseif ($_GET['error'] == 'email_exists') {
        echo "<p style='color:red'>Email already exists</p>";
    } else {
        echo "<p style='color:red'>Something went wrong</p>";
    }
}
?>

<form method="POST" action="staff_signup_process.php">
    <input type="email" name="email" placeholder="Staff Email" required><br><br>
    <input type="text" name="phone" placeholder="Phone Number" required><br><br>
    <input type="password" name="password" placeholder="Password" required><br><br>
    <input type="password" name="confirm_password" placeholder="Confirm Password" required><br><br>

    <button type="submit">Create Staff</button>
</form>

</body>
</html>
