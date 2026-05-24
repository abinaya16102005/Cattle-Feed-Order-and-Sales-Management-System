<?php
// FILE: feedms/profile.php
// User Profile Page - View and Edit Profile Information

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?error=unauthorized");
    exit();
}

// Include database connection
require_once 'db_connect.php';

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$success_message = "";
$error_message = "";

// Fetch user data based on role
if ($role === 'customer') {
    $sql = "SELECT cus_id, cname, ph, email, add, rdate, stat FROM Customers WHERE cus_id = ?";
} else if ($role === 'admin') {
    $sql = "SELECT ad_id, email, role, ph, cdate FROM Admin WHERE ad_id = ?";
} else {
    header("Location: logout.php");
    exit();
}

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
} else {
    $error_message = "User not found.";
}

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    
    if ($role === 'customer') {
        $cname = trim($_POST['cname']);
        $ph = trim($_POST['ph']);
        $email = trim($_POST['email']);
        $address = trim($_POST['address']);
        
        // Validate inputs
        if (empty($cname) || empty($ph) || empty($email)) {
            $error_message = "Name, phone, and email are required.";
        } else {
            // Update customer profile
            $update_sql = "UPDATE Customers SET cname = ?, ph = ?, email = ?, add = ? WHERE cus_id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("ssssi", $cname, $ph, $email, $address, $user_id);
            
            if ($update_stmt->execute()) {
                $success_message = "Profile updated successfully!";
                // Refresh user data
                $user['cname'] = $cname;
                $user['ph'] = $ph;
                $user['email'] = $email;
                $user['add'] = $address;
                $_SESSION['username'] = $cname;
            } else {
                $error_message = "Error updating profile: " . $conn->error;
            }
        }
    } else if ($role === 'admin') {
        $email = trim($_POST['email']);
        $ph = trim($_POST['ph']);
        
        if (empty($email) || empty($ph)) {
            $error_message = "Email and phone are required.";
        } else {
            $update_sql = "UPDATE Admin SET email = ?, ph = ? WHERE ad_id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("ssi", $email, $ph, $user_id);
            
            if ($update_stmt->execute()) {
                $success_message = "Profile updated successfully!";
                $user['email'] = $email;
                $user['ph'] = $ph;
            } else {
                $error_message = "Error updating profile: " . $conn->error;
            }
        }
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error_message = "All password fields are required.";
    } else if ($new_password !== $confirm_password) {
        $error_message = "New passwords do not match.";
    } else if (strlen($new_password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } else {
        // Verify current password
        if ($role === 'customer') {
            $pwd_sql = "SELECT pwd FROM Customers WHERE cus_id = ?";
        } else {
            $pwd_sql = "SELECT pwd FROM Admin WHERE ad_id = ?";
        }
        
        $pwd_stmt = $conn->prepare($pwd_sql);
        $pwd_stmt->bind_param("i", $user_id);
        $pwd_stmt->execute();
        $pwd_result = $pwd_stmt->get_result();
        $pwd_row = $pwd_result->fetch_assoc();
        
        if (password_verify($current_password, $pwd_row['pwd'])) {
            // Hash new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            if ($role === 'customer') {
                $update_pwd_sql = "UPDATE Customers SET pwd = ? WHERE cus_id = ?";
            } else {
                $update_pwd_sql = "UPDATE Admin SET pwd = ? WHERE ad_id = ?";
            }
            
            $update_pwd_stmt = $conn->prepare($update_pwd_sql);
            $update_pwd_stmt->bind_param("si", $hashed_password, $user_id);
            
            if ($update_pwd_stmt->execute()) {
                $success_message = "Password changed successfully!";
            } else {
                $error_message = "Error changing password.";
            }
        } else {
            $error_message = "Current password is incorrect.";
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SENGAM FEEDS - My Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --secondary-gold: #FFD700;
        }
        body {
            background-color: #f8f9fa;
            font-family: 'Inter', sans-serif;
        }
        .profile-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, #0c3e1b 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .profile-card {
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            border: none;
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            background-color: var(--secondary-gold);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: var(--primary-green);
            margin: 0 auto;
        }
        .btn-primary-custom {
            background-color: var(--primary-green);
            border-color: var(--primary-green);
            color: white;
        }
        .btn-primary-custom:hover {
            background-color: #0c3e1b;
            border-color: #0c3e1b;
        }
        .nav-pills .nav-link.active {
            background-color: var(--primary-green);
        }
    </style>
</head>
<body>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background-color: var(--primary-green);">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-leaf me-2"></i> SENGAM FEEDS
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo $role === 'admin' ? 'admin_home.php' : 'customer_home.php'; ?>">
                            <i class="fas fa-home me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="profile.php">
                            <i class="fas fa-user me-1"></i> Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Profile Header -->
    <div class="profile-header">
        <div class="container text-center">
            <div class="profile-avatar mb-3">
                <i class="fas fa-user"></i>
            </div>
            <h2 class="fw-bold">
                <?php 
                    if ($role === 'customer') {
                        echo htmlspecialchars($user['cname']);
                    } else {
                        echo htmlspecialchars($user['email']);
                    }
                ?>
            </h2>
            <p class="mb-0">
                <span class="badge bg-warning text-dark px-3 py-2">
                    <?php echo ucfirst($role); ?>
                </span>
            </p>
        </div>
    </div>

    <!-- Profile Content -->
    <div class="container mb-5">
        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-3 mb-4">
                <div class="card profile-card">
                    <div class="card-body">
                        <ul class="nav nav-pills flex-column" id="profileTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active w-100 text-start" id="info-tab" data-bs-toggle="pill" data-bs-target="#info" type="button">
                                    <i class="fas fa-user me-2"></i> Profile Info
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link w-100 text-start" id="password-tab" data-bs-toggle="pill" data-bs-target="#password" type="button">
                                    <i class="fas fa-lock me-2"></i> Change Password
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-md-9">
                <div class="card profile-card">
                    <div class="card-body p-4">
                        <div class="tab-content" id="profileTabContent">
                            
                            <!-- Profile Information Tab -->
                            <div class="tab-pane fade show active" id="info" role="tabpanel">
                                <h4 class="fw-bold mb-4">
                                    <i class="fas fa-user-edit me-2 text-success"></i> Edit Profile Information
                                </h4>
                                
                                <form method="POST" action="">
                                    <?php if ($role === 'customer'): ?>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Full Name</label>
                                            <input type="text" class="form-control" name="cname" value="<?php echo htmlspecialchars($user['cname']); ?>" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Phone Number</label>
                                            <input type="text" class="form-control" name="ph" value="<?php echo htmlspecialchars($user['ph']); ?>" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Email Address</label>
                                            <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Address</label>
                                            <textarea class="form-control" name="address" rows="3"><?php echo htmlspecialchars($user['add']); ?></textarea>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Account Status</label>
                                            <input type="text" class="form-control" value="<?php echo $user['stat']; ?>" readonly>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Member Since</label>
                                            <input type="text" class="form-control" value="<?php echo date('F j, Y', strtotime($user['rdate'])); ?>" readonly>
                                        </div>
                                        
                                    <?php else: ?>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Email Address</label>
                                            <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Phone Number</label>
                                            <input type="text" class="form-control" name="ph" value="<?php echo htmlspecialchars($user['ph']); ?>" required>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Role</label>
                                            <input type="text" class="form-control" value="<?php echo ucfirst($user['role']); ?>" readonly>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Account Created</label>
                                            <input type="text" class="form-control" value="<?php echo date('F j, Y', strtotime($user['cdate'])); ?>" readonly>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <button type="submit" name="update_profile" class="btn btn-primary-custom btn-lg">
                                        <i class="fas fa-save me-2"></i> Update Profile
                                    </button>
                                </form>
                            </div>

                            <!-- Change Password Tab -->
                            <div class="tab-pane fade" id="password" role="tabpanel">
                                <h4 class="fw-bold mb-4">
                                    <i class="fas fa-key me-2 text-warning"></i> Change Password
                                </h4>
                                
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Current Password</label>
                                        <input type="password" class="form-control" name="current_password" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">New Password</label>
                                        <input type="password" class="form-control" name="new_password" minlength="6" required>
                                        <small class="text-muted">Must be at least 6 characters</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Confirm New Password</label>
                                        <input type="password" class="form-control" name="confirm_password" required>
                                    </div>
                                    
                                    <button type="submit" name="change_password" class="btn btn-warning btn-lg">
                                        <i class="fas fa-shield-alt me-2"></i> Change Password
                                    </button>
                                </form>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>