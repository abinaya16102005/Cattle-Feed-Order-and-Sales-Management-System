<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['Staff','Manager'])) {
    header("Location: index.php");
    exit();
}

// Fetch staff/admin notifications
$sql = "SELECT notif_id, title, message, type, is_read, cdate
        FROM notifications
        WHERE user_type IN ('admin')
        ORDER BY cdate DESC";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Staff Notifications</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-4">
    <h4 class="mb-3">🔔 Notifications</h4>

    <?php if ($result->num_rows == 0): ?>
        <div class="alert alert-info">No notifications</div>
    <?php endif; ?>

    <?php while ($row = $result->fetch_assoc()): ?>
        <div class="card mb-2 <?= $row['is_read'] ? '' : 'border-primary' ?>">
            <div class="card-body">
                <h6 class="mb-1"><?= htmlspecialchars($row['title']) ?></h6>
                <p class="mb-1"><?= htmlspecialchars($row['message']) ?></p>
                <small class="text-muted">
                    <?= date("d M Y, h:i A", strtotime($row['cdate'])) ?>
                </small>
            </div>
        </div>
    <?php endwhile; ?>
</div>

</body>
</html>
