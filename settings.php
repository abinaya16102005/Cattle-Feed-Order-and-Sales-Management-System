<?php
// FILE: feedms/settings.php
session_start();
require_once 'db_connect.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

$admin_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Handle success/error from redirects
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'database_cleared':
            $count = isset($_GET['count']) ? intval($_GET['count']) : 0;
            $success_message = "Database cleared successfully! $count tables emptied.";
            break;
        case 'system_reset':
            $success_message = "System reset to default settings successfully!";
            break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'clear_failed':
            $error_message = "Failed to clear database. Please try again.";
            break;
    }
}

// Get current admin details
$admin_sql = "SELECT * FROM admin WHERE ad_id = ?";
$stmt = $conn->prepare($admin_sql);
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    if (isset($_POST['update_profile'])) {
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        
        if (empty($email)) {
            $error_message = "Email is required.";
        } else {
            $update_sql = "UPDATE admin SET email = ?, ph = ? WHERE ad_id = ?";
            $stmt = $conn->prepare($update_sql);
            $stmt->bind_param("ssi", $email, $phone, $admin_id);
            if ($stmt->execute()) {
                $success_message = "Profile updated successfully!";
                $_SESSION['email'] = $email;
            } else {
                $error_message = "Failed to update profile.";
            }
            $stmt->close();
        }
    }
    
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password     = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error_message = "All password fields are required.";
        } elseif ($new_password !== $confirm_password) {
            $error_message = "New passwords do not match.";
        } elseif (strlen($new_password) < 6) {
            $error_message = "Password must be at least 6 characters.";
        } else {
            if (password_verify($current_password, $admin['pwd']) || $current_password === $admin['pwd']) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_sql = "UPDATE admin SET pwd = ? WHERE ad_id = ?";
                $stmt = $conn->prepare($update_sql);
                $stmt->bind_param("si", $hashed_password, $admin_id);
                if ($stmt->execute()) {
                    $success_message = "Password changed successfully!";
                } else {
                    $error_message = "Failed to change password.";
                }
                $stmt->close();
            } else {
                $error_message = "Current password is incorrect.";
            }
        }
    }
    
    if (isset($_POST['update_settings'])) {
        $company_name    = trim($_POST['company_name']);
        $company_email   = trim($_POST['company_email']);
        $company_phone   = trim($_POST['company_phone']);
        $company_address = trim($_POST['company_address']);
        
        $settings = [
            'company_name'    => $company_name,
            'company_email'   => $company_email,
            'company_phone'   => $company_phone,
            'company_address' => $company_address
        ];
        
        if (file_put_contents('config/settings.json', json_encode($settings, JSON_PRETTY_PRINT))) {
            $success_message = "System settings updated successfully!";
        } else {
            $error_message = "Failed to update system settings.";
        }
    }
}

// Load system settings
$system_settings = [
    'company_name'    => 'SENGAM FEEDS',
    'company_email'   => 'sengamfeeds@gmail.com',
    'company_phone'   => '+91 93449 20420',
    'company_address' => '192, Maruthur Village, Dharapuram, Tamil Nadu 642206'
];

if (file_exists('config/settings.json')) {
    $loaded_settings = json_decode(file_get_contents('config/settings.json'), true);
    if ($loaded_settings) {
        $system_settings = array_merge($system_settings, $loaded_settings);
    }
}

// System statistics
$total_customers = $conn->query("SELECT COUNT(*) as count FROM customers")->fetch_assoc()['count'];
$total_products  = $conn->query("SELECT COUNT(*) as count FROM feedinventory")->fetch_assoc()['count'];
$total_orders    = $conn->query("SELECT COUNT(*) as count FROM salesorders")->fetch_assoc()['count'];
$total_revenue   = $conn->query("SELECT IFNULL(SUM(tamt), 0) as total FROM salesorders")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green:  #155724;
            --primary-light:  #27ae60;
            --secondary-gold: #FFD700;
            --pastel-start:   #c8e6c9;
            --pastel-mid:     #a5d6a7;
            --pastel-end:     #b2dfdb;
        }

        /* ✅ Pastel Green background */
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, var(--pastel-start) 0%, var(--pastel-mid) 50%, var(--pastel-end) 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .settings-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* ✅ Page header uses primary green */
        .page-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, #0c3e1b 100%);
            color: white;
            padding: 40px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(21, 87, 36, 0.3);
        }

        .settings-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(21, 87, 36, 0.1);
            margin-bottom: 30px;
        }

        /* ✅ Card title underline uses primary green */
        .settings-card h5 {
            font-weight: 800;
            color: var(--primary-green);
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--primary-green);
        }

        .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #c8e6c9;
            padding: 12px 16px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 0.2rem rgba(21, 87, 36, 0.15);
        }

        /* ✅ Primary buttons use project green */
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-light) 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 700;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(21, 87, 36, 0.35);
            background: linear-gradient(135deg, #0c3e1b 0%, var(--primary-green) 100%);
        }

        .btn-back {
            background: var(--primary-green);
            color: white;
            padding: 10px 20px;
            border-radius: 10px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .btn-back:hover {
            background: #0c3e1b;
            color: white;
            transform: translateX(-5px);
        }

        /* ✅ Nav tabs use green active state */
        .nav-tabs {
            border-bottom: 3px solid #c8e6c9;
            margin-bottom: 30px;
        }

        .nav-tabs .nav-link {
            border: none;
            color: #6c757d;
            font-weight: 600;
            padding: 12px 24px;
            border-radius: 10px 10px 0 0;
            transition: all 0.3s ease;
        }

        .nav-tabs .nav-link:hover {
            background: #f1f8e9;
            color: var(--primary-green);
        }

        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-light) 100%);
            color: white;
            border-bottom: 3px solid var(--primary-green);
        }

        .alert {
            border-radius: 12px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 20px;
        }

        /* ✅ Stat boxes use green accent */
        .stat-box {
            background: linear-gradient(135deg, #f1f8e9 0%, #dcedc8 100%);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            text-align: center;
        }

        .stat-box h3 {
            font-size: 2rem;
            font-weight: 900;
            color: var(--primary-green);
            margin-bottom: 5px;
        }

        .stat-box p {
            color: #6c757d;
            margin: 0;
            font-weight: 600;
        }

        /* ✅ Info items use green icon background */
        .info-item {
            background: #f1f8e9;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .info-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-light) 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        .info-content h6 {
            margin: 0 0 5px 0;
            font-weight: 700;
            color: #212529;
        }

        .info-content p {
            margin: 0;
            color: #6c757d;
            font-size: 0.9rem;
        }

        .danger-zone {
            border: 2px solid #dc3545;
            border-radius: 15px;
            padding: 25px;
            background: #ffe6e6;
        }

        .danger-zone h5 {
            color: #dc3545 !important;
            border-bottom-color: #dc3545 !important;
        }

        .btn-danger {
            background: #dc3545;
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 700;
        }
    </style>
</head>
<body>

<div class="settings-container">
    <div class="mb-4">
        <a href="admin_home.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <div class="page-header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="display-5 fw-bold mb-2">
                    <i class="fas fa-cog me-3"></i>Settings
                </h1>
                <p class="lead mb-0 opacity-75">Manage your account and system preferences</p>
            </div>
        </div>
    </div>

    <?php if ($success_message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i> <?php echo $success_message; ?>
        </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error_message; ?>
        </div>
    <?php endif; ?>

    <!-- Navigation Tabs -->
    <ul class="nav nav-tabs" id="settingsTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button">
                <i class="fas fa-user me-2"></i>Profile
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button">
                <i class="fas fa-lock me-2"></i>Password
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="system-tab" data-bs-toggle="tab" data-bs-target="#system" type="button">
                <i class="fas fa-cogs me-2"></i>System
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button">
                <i class="fas fa-info-circle me-2"></i>System Info
            </button>
        </li>
    </ul>

    <!-- Tab Content -->
    <div class="tab-content" id="settingsTabContent">

        <!-- Profile Tab -->
        <div class="tab-pane fade show active" id="profile" role="tabpanel">
            <div class="settings-card">
                <h5><i class="fas fa-user-circle me-2"></i> Profile Information</h5>
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" name="email"
                                   value="<?php echo htmlspecialchars($admin['email']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" name="phone"
                                   value="<?php echo htmlspecialchars($admin['ph'] ?? ''); ?>"
                                   placeholder="Enter phone number">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Role</label>
                            <input type="text" class="form-control"
                                   value="<?php echo htmlspecialchars($admin['role']); ?>" readonly>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Account Created</label>
                            <input type="text" class="form-control"
                                   value="<?php echo date('d M Y', strtotime($admin['cdate'])); ?>" readonly>
                        </div>
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Update Profile
                    </button>
                </form>
            </div>
        </div>

        <!-- Password Tab -->
        <div class="tab-pane fade" id="password" role="tabpanel">
            <div class="settings-card">
                <h5><i class="fas fa-key me-2"></i> Change Password</h5>
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Current Password</label>
                            <input type="password" class="form-control" name="current_password"
                                   placeholder="Enter current password" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">New Password</label>
                            <input type="password" class="form-control" name="new_password"
                                   placeholder="Enter new password" minlength="6" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" name="confirm_password"
                                   placeholder="Confirm new password" minlength="6" required>
                        </div>
                    </div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Password must be at least 6 characters long.
                    </div>
                    <button type="submit" name="change_password" class="btn btn-primary">
                        <i class="fas fa-lock me-2"></i>Change Password
                    </button>
                </form>
            </div>
        </div>

        <!-- System Tab -->
        <div class="tab-pane fade" id="system" role="tabpanel">
            <div class="settings-card">
                <h5><i class="fas fa-building me-2"></i> Company Information</h5>
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Company Name</label>
                            <input type="text" class="form-control" name="company_name"
                                   value="<?php echo htmlspecialchars($system_settings['company_name']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Company Email</label>
                            <input type="email" class="form-control" name="company_email"
                                   value="<?php echo htmlspecialchars($system_settings['company_email']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Company Phone</label>
                            <input type="tel" class="form-control" name="company_phone"
                                   value="<?php echo htmlspecialchars($system_settings['company_phone']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Company Address</label>
                            <textarea class="form-control" name="company_address" rows="3"><?php echo htmlspecialchars($system_settings['company_address']); ?></textarea>
                        </div>
                    </div>
                    <button type="submit" name="update_settings" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Update Settings
                    </button>
                </form>
            </div>

            <!-- Danger Zone -->
            <div class="danger-zone">
                <h5><i class="fas fa-exclamation-triangle me-2"></i> Danger Zone</h5>
                <p class="text-muted mb-3">These actions are irreversible. Please be careful.</p>
                <button class="btn btn-danger me-2" onclick="clearDatabase()">
                    <i class="fas fa-trash me-2"></i>Clear All Data
                </button>
                <button class="btn btn-danger" onclick="resetSystem()">
                    <i class="fas fa-redo me-2"></i>Reset System
                </button>
            </div>
        </div>

        <!-- System Info Tab -->
        <div class="tab-pane fade" id="info" role="tabpanel">
            <div class="row">
                <div class="col-md-3">
                    <div class="stat-box">
                        <h3><?php echo $total_customers; ?></h3>
                        <p>Total Customers</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box">
                        <h3><?php echo $total_products; ?></h3>
                        <p>Total Products</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box">
                        <h3><?php echo $total_orders; ?></h3>
                        <p>Total Orders</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box">
                        <h3>₹<?php echo number_format($total_revenue); ?></h3>
                        <p>Total Revenue</p>
                    </div>
                </div>
            </div>

            <div class="settings-card">
                <h5><i class="fas fa-server me-2"></i> System Information</h5>

                <div class="info-item">
                    <div class="info-icon"><i class="fab fa-php"></i></div>
                    <div class="info-content">
                        <h6>PHP Version</h6>
                        <p><?php echo phpversion(); ?></p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon"><i class="fas fa-database"></i></div>
                    <div class="info-content">
                        <h6>Database</h6>
                        <p>MySQL <?php echo $conn->server_info; ?></p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon"><i class="fas fa-server"></i></div>
                    <div class="info-content">
                        <h6>Server Software</h6>
                        <p><?php echo $_SERVER['SERVER_SOFTWARE']; ?></p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon"><i class="fas fa-code-branch"></i></div>
                    <div class="info-content">
                        <h6>System Version</h6>
                        <p>SENGAM FEEDS v1.0.0</p>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon"><i class="fas fa-folder"></i></div>
                    <div class="info-content">
                        <h6>Upload Directory</h6>
                        <p><?php echo is_writable('uploads/products') ? 'Writable ✓' : 'Not Writable ✗'; ?></p>
                    </div>
                </div>

                <div class="mt-4">
                    <a href="backup_database.php" class="btn btn-primary">
                        <i class="fas fa-download me-2"></i>Download Database Backup
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function clearDatabase() {
    if (confirm('⚠️ WARNING: This will delete ALL data including customers, orders, and products.\n\nAre you absolutely sure?')) {
        if (confirm('This action CANNOT be undone. Type YES in the next prompt to confirm.')) {
            const confirmation = prompt('Type YES to confirm:');
            if (confirmation === 'YES') {
                window.location.href = 'clear_database.php';
            } else {
                alert('Action cancelled.');
            }
        }
    }
}

function resetSystem() {
    if (confirm('⚠️ WARNING: This will reset all settings to default.\n\nContinue?')) {
        window.location.href = 'reset_system.php';
    }
}
</script>
</body>
</html>
<?php $conn->close(); ?>