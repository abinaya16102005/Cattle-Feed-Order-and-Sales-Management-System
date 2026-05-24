<?php
// FILE: feedms/edit_staff.php
session_start();
require_once 'db_connect.php';

// Auth check — Manager only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin' || $_SESSION['admin_role'] != 'Manager') {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

// ✅ FIX: Redirect to manage_staff.php not admin_home.php
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_msg'] = "Invalid staff ID.";
    header("Location: manage_staff.php");
    exit();
}

$staff_id   = intval($_GET['id']);
$admin_name = $_SESSION['username'];

$stmt = $conn->prepare("SELECT ad_id, email, role, ph FROM admin WHERE ad_id = ?");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $stmt->close();
    $_SESSION['error_msg'] = "Staff member not found.";
    header("Location: manage_staff.php");
    exit();
}

$staff = $result->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Staff - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --primary-light: #27ae60;
            --secondary-gold: #FFD700;
        }

        body {
            font-family: 'Poppins', sans-serif;
            /* ✅ Pastel green background */
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 40%, #e8f5e9 70%, #d5ebd6 100%);
            background-attachment: fixed;
            min-height: 100vh;
            padding: 2rem;
        }

        .form-container {
            max-width: 700px;
            margin: 0 auto;
            animation: slideUp 0.8s ease-out;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(50px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ✅ White card with green shadow */
        .form-card {
            background: white;
            border-radius: 25px;
            padding: 3rem;
            box-shadow: 0 20px 60px rgba(39, 174, 96, 0.15);
            position: relative; overflow: hidden;
        }

        /* ✅ Green top stripe */
        .form-card::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0; height: 5px;
            background: linear-gradient(90deg, var(--primary-green), var(--primary-light));
        }

        .form-header { text-align: center; margin-bottom: 2.5rem; }

        .form-icon {
            width: 90px; height: 90px;
            margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border-radius: 20px;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 10px 30px rgba(21, 87, 36, 0.35);
        }

        .form-icon i { font-size: 2.5rem; color: white; }

        .form-title {
            font-size: 1.8rem; font-weight: 900;
            color: var(--primary-green); margin-bottom: 0.5rem;
        }

        .form-label { font-weight: 600; margin-bottom: 0.5rem; color: #495057; }

        /* ✅ Inputs with green border */
        .form-control, .form-select {
            border-radius: 12px; border: 2px solid #c8e6c9;
            padding: 0.9rem 1rem; background: #f4faf6;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-light);
            box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.15);
            background: white;
        }

        /* ✅ Green submit button */
        .btn-submit {
            width: 100%; padding: 1.1rem;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border: none; border-radius: 12px; color: white;
            font-weight: 700; font-size: 1.05rem;
            text-transform: uppercase; letter-spacing: 1px;
            transition: all 0.3s ease; margin-top: 1.5rem;
            box-shadow: 0 10px 30px rgba(21, 87, 36, 0.3);
            cursor: pointer;
        }

        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(21, 87, 36, 0.45);
            color: white;
        }

        /* ✅ Back button with green hover */
        .back-btn {
            background: rgba(255,255,255,0.8);
            border: 2px solid #c8e6c9; color: #2c5f2e;
            padding: 0.75rem 1.5rem; border-radius: 12px;
            text-decoration: none; font-weight: 600;
            transition: all 0.3s ease; display: inline-block;
            margin-bottom: 2rem;
        }

        .back-btn:hover {
            background: white; color: var(--primary-green);
            border-color: var(--primary-green); transform: translateX(-5px);
        }

        .alert { border-radius: 12px; border: none; padding: 1rem; margin-bottom: 1.5rem; }

        /* ✅ Info box — green tint */
        .info-box {
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            border-left: 4px solid var(--primary-light);
            padding: 1rem; border-radius: 12px; margin-bottom: 2rem;
            color: var(--primary-green); font-weight: 500;
        }

        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: #e8f5e9; }
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border-radius: 10px;
        }
    </style>
</head>
<body>
<div class="container">

    <!-- ✅ FIX: Back goes to manage_staff.php -->
    <a href="manage_staff.php" class="back-btn">
        <i class="fas fa-arrow-left me-2"></i>Back to Staff List
    </a>

    <div class="form-container">
        <div class="form-card">
            <div class="form-header">
                <div class="form-icon"><i class="fas fa-user-edit"></i></div>
                <h1 class="form-title">Edit Staff Member</h1>
                <p class="text-muted">Update staff member information</p>
            </div>

            <?php
            if (isset($_GET['error'])) {
                $errors = [
                    'empty_fields'  => 'Please fill in all required fields.',
                    'invalid_email' => 'Please enter a valid email address.',
                    'email_exists'  => 'This email is already registered.',
                    'weak_password' => 'Password must be at least 6 characters.',
                    'invalid_role'  => 'Invalid role selected.',
                    'db_error'      => 'Database error. Please try again.',
                ];
                $msg = $errors[$_GET['error']] ?? 'An error occurred.';
                echo '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>' . $msg . '</div>';
            }
            ?>

            <div class="info-box">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Editing Staff ID:</strong> #<?php echo $staff['ad_id']; ?>
                &nbsp;|&nbsp; <strong>Email:</strong> <?php echo htmlspecialchars($staff['email']); ?>
            </div>

            <!-- ✅ FIX: Form posts to edit_staff_process.php -->
            <form action="edit_staff_process.php" method="POST" id="editForm">
                <input type="hidden" name="staff_id" value="<?php echo $staff['ad_id']; ?>">

                <div class="mb-3">
                    <label for="email" class="form-label">
                        <i class="fas fa-envelope me-2"></i>Email Address
                    </label>
                    <input type="email" class="form-control" id="email" name="email"
                           value="<?php echo htmlspecialchars($staff['email']); ?>" required>
                </div>

                <div class="mb-3">
                    <label for="role" class="form-label">
                        <i class="fas fa-user-tag me-2"></i>Role
                    </label>
                    <select class="form-select" id="role" name="role" required>
                        <option value="Staff"   <?php echo $staff['role'] == 'Staff'   ? 'selected' : ''; ?>>Staff</option>
                        <option value="Manager" <?php echo $staff['role'] == 'Manager' ? 'selected' : ''; ?>>Manager</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label">
                        <i class="fas fa-phone me-2"></i>Phone Number
                    </label>
                    <input type="tel" class="form-control" id="phone" name="phone"
                           value="<?php echo htmlspecialchars($staff['ph'] ?? ''); ?>"
                           pattern="[0-9]{10}" placeholder="10-digit number" maxlength="10">
                </div>

                <div class="mb-3">
                    <label for="new_password" class="form-label">
                        <i class="fas fa-lock me-2"></i>New Password <span class="text-muted">(Optional)</span>
                    </label>
                    <input type="password" class="form-control" id="new_password" name="new_password"
                           placeholder="Leave blank to keep current password" minlength="6">
                    <small class="text-muted">Only fill this if you want to change the password</small>
                </div>

                <button type="submit" class="btn-submit" id="submitBtn">
                    <i class="fas fa-save me-2"></i>Update Staff Details
                </button>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('phone').addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);
    });

    document.getElementById('editForm').addEventListener('submit', function() {
        const btn = document.getElementById('submitBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Updating...';
    });
</script>
</body>
</html>