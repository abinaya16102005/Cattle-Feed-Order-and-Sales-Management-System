<?php
// FILE: feedms/clear_database.php
session_start();
require_once 'db_connect.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

// Clear all tables except admin
$tables_to_clear = [
    'feedback',
    'payment',
    'salesorders',
    'production',
    'rawmaterialpurchase',
    'customers',
    'feedinventory',
    'supplier'
];

$success = true;
$cleared_count = 0;

// Disable foreign key checks temporarily
$conn->query("SET FOREIGN_KEY_CHECKS = 0");

foreach ($tables_to_clear as $table) {
    if ($conn->query("TRUNCATE TABLE $table")) {
        $cleared_count++;
    } else {
        $success = false;
    }
}

// Re-enable foreign key checks
$conn->query("SET FOREIGN_KEY_CHECKS = 1");

$conn->close();

if ($success) {
    header("Location: settings.php?success=database_cleared&count=$cleared_count");
} else {
    header("Location: settings.php?error=clear_failed");
}
exit();
?>