<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Unauthorized Access</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .box {
            background: white;
            padding: 30px;
            width: 400px;
            text-align: center;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h2 {
            color: #dc3545;
        }
        p {
            margin: 15px 0;
        }
        a {
            text-decoration: none;
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            display: inline-block;
        }
        a:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>

<div class="box">
    <h2>🚫 Unauthorized Access</h2>
    <p>You do not have permission to access this page.</p>

    <?php if (isset($_SESSION['role'])): ?>
        <p><strong>Your Role:</strong> <?= $_SESSION['role']; ?></p>
    <?php endif; ?>

    <a href="dashboard.php">Go Back to Dashboard</a>
</div>

</body>
</html>
