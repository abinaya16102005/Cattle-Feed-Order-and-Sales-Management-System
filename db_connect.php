<?php
// FILE: feedms/db_connect.php  ← FINAL VERSION

$host = "localhost";
$user = "root";
$pass = "";
$db   = "feeddb";

// ── 1. Create connection ──────────────────────────────────────────────────────
$conn = new mysqli($host, $user, $pass, $db, 3306);
if ($conn->connect_error) {
    die("❌ Connection Failed: " . $conn->connect_error);
}

// ── 2. Force collation BEFORE any query is run ───────────────────────────────
// This is the ONLY reliable fix when table collations are mixed.
// It tells MySQL: "treat ALL strings from PHP as utf8mb4_unicode_ci"
$conn->set_charset("utf8mb4");

// These 3 lines are the critical fix for the collation error:
$conn->query("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'");
$conn->query("SET SESSION collation_server    = utf8mb4_unicode_ci");
$conn->query("SET SESSION collation_database  = utf8mb4_unicode_ci");
$conn->query("SET SESSION collation_connection = utf8mb4_unicode_ci");

// ── 3. ALSO fix any remaining mixed tables automatically ──────────────────────
// Runs silently on every page load — safe to keep permanently
$tables = $conn->query("
    SELECT TABLE_NAME 
    FROM information_schema.TABLES 
    WHERE TABLE_SCHEMA = '$db' 
      AND TABLE_COLLATION != 'utf8mb4_unicode_ci'
      AND TABLE_TYPE = 'BASE TABLE'
");
if ($tables && $tables->num_rows > 0) {
    while ($t = $tables->fetch_assoc()) {
        $tname = $t['TABLE_NAME'];
        $conn->query("ALTER TABLE `$tname` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
}
// ─────────────────────────────────────────────────────────────────────────────