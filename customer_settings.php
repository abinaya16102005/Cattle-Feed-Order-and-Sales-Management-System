<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: customer_login.php");
    exit();
}

$cus_id = $_SESSION['user_id'];

// Fetch customer details (FIXED: phone → ph)
$stmt = $conn->prepare("SELECT cname, email, ph FROM customers WHERE cus_id = ?");
$stmt->bind_param("i", $cus_id);
$stmt->execute();
$result = $stmt->get_result();
$customer = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customer Settings</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #d5ebd6;
        }
        .settings-card {
            max-width: 700px;
            margin: 40px auto;
            border-radius: 14px;
        }
        .settings-title {
            font-weight: 600;
        }
        label {
            font-weight: 500;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="card settings-card shadow-sm">
        <div class="card-body p-4">

            <h4 class="settings-title mb-4">⚙️ Account Settings</h4>

            <!-- Alerts -->
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">Profile updated successfully</div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger">Something went wrong</div>
            <?php endif; ?>

            <!-- PROFILE UPDATE -->
            <h6 class="mb-3">👤 Personal Information</h6>
            <form method="POST" action="customer_settings_process.php">

                <div class="mb-3">
                    <label>Full Name</label>
                    <input type="text" name="name" class="form-control"
                           value="<?= htmlspecialchars($customer['cname']) ?>" required>
                </div>

                <div class="mb-3">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control"
                           value="<?= htmlspecialchars($customer['email']) ?>" required>
                </div>

                <div class="mb-3">
                    <label>Phone</label>
                    <input type="text" name="phone" class="form-control"
                           value="<?= htmlspecialchars($customer['ph']) ?>" required>
                </div>

                <button class="btn btn-primary w-100">
                    Update Profile
                </button>
            </form>

            <hr class="my-4">

            <!-- PASSWORD CHANGE -->
            <h6 class="mb-3">🔒 Change Password</h6>
            <form method="POST" action="customer_password_change.php">

                <div class="mb-3">
                    <input type="password" name="current_password"
                           class="form-control" placeholder="Current Password" required>
                </div>

                <div class="mb-3">
                    <input type="password" name="new_password"
                           class="form-control" placeholder="New Password" required>
                </div>

                <div class="mb-3">
                    <input type="password" name="confirm_password"
                           class="form-control" placeholder="Confirm New Password" required>
                </div>

                <button class="btn btn-outline-dark w-100">
                    Change Password
                </button>
            </form>

        </div>
    </div>
</div>

</body>
</html>