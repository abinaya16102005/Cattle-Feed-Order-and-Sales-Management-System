<?php
// FILE: feedms/backup_database.php
session_start();
require_once 'db_connect.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

// Create backups directory if it doesn't exist
$backup_dir = 'backups/';
if (!file_exists($backup_dir)) {
    mkdir($backup_dir, 0777, true);
}

// Generate backup filename
$backup_file = $backup_dir . 'feeddb_backup_' . date('Y-m-d_His') . '.sql';

// Get all tables
$tables = [];
$result = $conn->query("SHOW TABLES");
while ($row = $result->fetch_array()) {
    $tables[] = $row[0];
}

// Start building SQL dump
$sql_dump = "-- SENGAM FEEDS Database Backup\n";
$sql_dump .= "-- Date: " . date('Y-m-d H:i:s') . "\n";
$sql_dump .= "-- Database: feeddb\n\n";
$sql_dump .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

foreach ($tables as $table) {
    // Get table structure
    $result = $conn->query("SHOW CREATE TABLE `$table`");
    $row = $result->fetch_row();
    
    $sql_dump .= "-- Table structure for `$table`\n";
    $sql_dump .= "DROP TABLE IF EXISTS `$table`;\n";
    $sql_dump .= $row[1] . ";\n\n";
    
    // Get table data
    $result = $conn->query("SELECT * FROM `$table`");
    
    if ($result->num_rows > 0) {
        $sql_dump .= "-- Data for table `$table`\n";
        
        while ($row = $result->fetch_assoc()) {
            $sql_dump .= "INSERT INTO `$table` VALUES (";
            
            $values = [];
            foreach ($row as $value) {
                if ($value === null) {
                    $values[] = "NULL";
                } else {
                    $values[] = "'" . $conn->real_escape_string($value) . "'";
                }
            }
            
            $sql_dump .= implode(', ', $values);
            $sql_dump .= ");\n";
        }
        $sql_dump .= "\n";
    }
}

$sql_dump .= "SET FOREIGN_KEY_CHECKS=1;\n";

// Save backup file
if (file_put_contents($backup_file, $sql_dump)) {
    $conn->close();
    
    // Download the backup file
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="' . basename($backup_file) . '"');
    header('Content-Length: ' . filesize($backup_file));
    readfile($backup_file);
    
    exit();
} else {
    $conn->close();
    header("Location: settings.php?error=backup_failed");
    exit();
}
?>