<?php
// FILE: feedms/reset_system.php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

// Delete settings file
$settings_file = 'config/settings.json';
if (file_exists($settings_file)) {
    unlink($settings_file);
}

// Create default settings
$default_settings = [
    'company_name' => 'SENGAM FEEDS',
    'company_email' => 'sengamfeeds@gmail.com',
    'company_phone' => '+91 93449 20420',
    'company_address' => '192, Maruthur Village, Dharapuram, Tamil Nadu 642206'
];

// Create config directory if it doesn't exist
if (!file_exists('config')) {
    mkdir('config', 0777, true);
}

// Save default settings
file_put_contents($settings_file, json_encode($default_settings, JSON_PRETTY_PRINT));

header("Location: settings.php?success=system_reset");
exit();
?>