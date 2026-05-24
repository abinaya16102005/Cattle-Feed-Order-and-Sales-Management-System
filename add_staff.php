<?php
// FILE: feedms/add_staff.php
session_start();
require_once 'db_connect.php';

// Auth check — Manager only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin' || $_SESSION['admin_role'] != 'Manager') {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

// ✅ FIX: Handle form submission directly here — no separate add_staff_process.php needed
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_staff'])) {
    $email            = trim($_POST['email'] ?? '');
    $role             = trim($_POST['role'] ?? '');
    $phone            = trim($_POST['phone'] ?? '');
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $error = '';

    if (empty($email) || empty($role) || empty($password)) {
        $error = 'empty_fields';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'invalid_email';
    } elseif (!in_array($role, ['Staff', 'Manager'])) {
        $error = 'invalid_role';
    } elseif (strlen($password) < 6) {
        $error = 'weak_password';
    } elseif ($password !== $confirm_password) {
        $error = 'password_mismatch';
    } else {
        // Check if email already exists
        $check = $conn->prepare("SELECT ad_id FROM admin WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'email_exists';
        }
        $check->close();
    }

    if (empty($error)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $status = 'Active';
        $stmt   = $conn->prepare("INSERT INTO admin (email, pwd, role, ph, status, cdate) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("sssss", $email, $hashed, $role, $phone, $status);

        if ($stmt->execute()) {
            $_SESSION['success_msg'] = "Staff member '$email' added successfully!";
            $stmt->close();
            $conn->close();
            header("Location: manage_staff.php");
            exit();
        } else {
            $error = 'db_error';
            error_log("Add staff error: " . $conn->error);
        }
        $stmt->close();
    }
}

$admin_name = $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Staff Member - SENGAM FEEDS</title>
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
            min-height: 100vh; padding: 2rem;
        }

        .form-container {
            max-width: 700px; margin: 0 auto;
            animation: slideUp 0.8s ease-out;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(50px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .form-card {
            background: white; border-radius: 25px; padding: 3rem;
            box-shadow: 0 20px 60px rgba(39, 174, 96, 0.15);
            position: relative; overflow: hidden;
        }

        .form-card::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0; height: 5px;
            background: linear-gradient(90deg, var(--primary-green), var(--primary-light));
        }

        .form-header { text-align: center; margin-bottom: 2.5rem; }

        .form-icon {
            width: 90px; height: 90px; margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border-radius: 20px; display: flex; align-items: center; justify-content: center;
            box-shadow: 0 10px 30px rgba(21, 87, 36, 0.35);
        }

        .form-icon i { font-size: 2.5rem; color: white; }

        .form-title {
            font-size: 1.8rem; font-weight: 900;
            color: var(--primary-green); margin-bottom: 0.5rem;
        }

        .form-label { font-weight: 600; margin-bottom: 0.5rem; color: #495057; }

        .form-control, .form-select {
            border-radius: 12px; border: 2px solid #c8e6c9;
            padding: 0.9rem 1rem; background: #f4faf6; transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-light);
            box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.15);
            background: white;
        }

        .btn-submit {
            width: 100%; padding: 1.1rem;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border: none; border-radius: 12px; color: white;
            font-weight: 700; font-size: 1.05rem; text-transform: uppercase; letter-spacing: 1px;
            transition: all 0.3s ease; margin-top: 1.5rem;
            box-shadow: 0 10px 30px rgba(21, 87, 36, 0.3); cursor: pointer;
        }

        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(21, 87, 36, 0.45); color: white;
        }

        .back-btn {
            background: rgba(255,255,255,0.8); border: 2px solid #c8e6c9; color: #2c5f2e;
            padding: 0.75rem 1.5rem; border-radius: 12px; text-decoration: none;
            font-weight: 600; transition: all 0.3s ease; display: inline-block; margin-bottom: 2rem;
        }

        .back-btn:hover {
            background: white; color: var(--primary-green);
            border-color: var(--primary-green); transform: translateX(-5px);
        }

        .alert { border-radius: 12px; border: none; padding: 1rem; margin-bottom: 1.5rem; }

        .info-box {
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            border-left: 4px solid var(--primary-light);
            padding: 1rem; border-radius: 12px; margin-bottom: 2rem;
            color: var(--primary-green); font-weight: 500;
        }

        .password-strength {
            height: 4px; background: #e9ecef;
            border-radius: 2px; margin-top: 0.5rem; overflow: hidden;
        }

        .password-strength-bar { height: 100%; transition: all 0.3s ease; border-radius: 2px; }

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

    <a href="manage_staff.php" class="back-btn">
        <i class="fas fa-arrow-left me-2"></i>Back to Staff List
    </a>

    <div class="form-container">
        <div class="form-card">
            <div class="form-header">
                <div class="form-icon"><i class="fas fa-user-plus"></i></div>
                <h1 class="form-title">Add New Staff Member</h1>
                <p class="text-muted">Create a new staff account for SENGAM FEEDS</p>
            </div>

            <?php
            // ✅ Show error from POST handling above
            if (!empty($error)) {
                $error_messages = [
                    'empty_fields'     => 'Please fill in all required fields.',
                    'invalid_email'    => 'Please enter a valid email address.',
                    'email_exists'     => 'This email is already registered.',
                    'weak_password'    => 'Password must be at least 6 characters.',
                    'invalid_role'     => 'Invalid role selected.',
                    'password_mismatch'=> 'Passwords do not match.',
                    'db_error'         => 'Database error. Please try again.',
                ];
                $msg = $error_messages[$error] ?? 'An error occurred.';
                echo '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>' . $msg . '</div>';
            }

            // Also handle GET-based errors from redirect (legacy support)
            if (isset($_GET['error'])) {
                $error_messages = [
                    'empty_fields'  => 'Please fill in all required fields.',
                    'invalid_email' => 'Please enter a valid email address.',
                    'email_exists'  => 'This email is already registered.',
                    'weak_password' => 'Password must be at least 6 characters.',
                    'db_error'      => 'Database error. Please try again.',
                ];
                $msg = $error_messages[$_GET['error']] ?? 'An error occurred.';
                echo '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>' . $msg . '</div>';
            }
            if (isset($_GET['success'])) {
                echo '<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>Staff member added successfully!</div>';
            }
            ?>

            <div class="info-box">
                <i class="fas fa-info-circle me-2"></i>
                <strong>Manager Access:</strong> You are creating a new staff account.
                Share login credentials securely with the new staff member.
            </div>

            <!-- ✅ FIX: Posts to same page -->
            <form action="add_staff.php" method="POST" id="staffForm">
                <input type="hidden" name="add_staff" value="1">

                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope me-2"></i>Email Address <span class="text-danger">*</span>
                        </label>
                        <input type="email" class="form-control" id="email" name="email"
                               placeholder="staff@sengamfeeds.com" required
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        <small class="text-muted">This will be used for login</small>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="role" class="form-label">
                            <i class="fas fa-user-tag me-2"></i>Role <span class="text-danger">*</span>
                        </label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="">Select Role</option>
                            <option value="Staff"   <?php echo ($_POST['role'] ?? '') == 'Staff'   ? 'selected' : ''; ?>>Staff</option>
                            <option value="Manager" <?php echo ($_POST['role'] ?? '') == 'Manager' ? 'selected' : ''; ?>>Manager</option>
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="phone" class="form-label">
                            <i class="fas fa-phone me-2"></i>Phone Number
                        </label>
                        <input type="tel" class="form-control" id="phone" name="phone"
                               placeholder="10-digit number" pattern="[0-9]{10}" maxlength="10"
                               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                    </div>

                    <div class="col-md-12 mb-3">
                        <label for="password" class="form-label">
                            <i class="fas fa-lock me-2"></i>Temporary Password <span class="text-danger">*</span>
                        </label>
                        <input type="password" class="form-control" id="password" name="password"
                               placeholder="Create a strong password" required minlength="6">
                        <div class="password-strength">
                            <div class="password-strength-bar" id="strengthBar"></div>
                        </div>
                        <small class="text-muted">Staff should change this after first login</small>
                    </div>

                    <div class="col-md-12 mb-3">
                        <label for="confirm_password" class="form-label">
                            <i class="fas fa-lock me-2"></i>Confirm Password <span class="text-danger">*</span>
                        </label>
                        <input type="password" class="form-control" id="confirm_password"
                               name="confirm_password" placeholder="Re-enter password" required>
                    </div>
                </div>

                <div class="alert alert-warning" style="background:#fff3cd;border:1px solid #ffe69c;color:#856404;border-radius:12px;">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Important:</strong> Share login credentials with the new staff member securely.
                </div>

                <button type="submit" class="btn-submit" id="submitBtn">
                    <i class="fas fa-user-plus me-2"></i>Add Staff Member
                </button>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Password strength
    document.getElementById('password').addEventListener('input', function() {
        const p = this.value, bar = document.getElementById('strengthBar');
        let s = 0;
        if (p.length >= 6)  s += 25;
        if (p.length >= 10) s += 25;
        if (/[a-z]/.test(p) && /[A-Z]/.test(p)) s += 25;
        if (/[0-9]/.test(p)) s += 25;
        bar.style.width = s + '%';
        bar.style.background = s <= 25 ? '#dc3545' : s <= 50 ? '#ffc107' : s <= 75 ? '#17a2b8' : '#28a745';
    });

    // Client-side password match check
    document.getElementById('staffForm').addEventListener('submit', function(e) {
        const p  = document.getElementById('password').value;
        const cp = document.getElementById('confirm_password').value;
        if (p !== cp) {
            e.preventDefault();
            alert('Passwords do not match!');
            return false;
        }
        const btn = document.getElementById('submitBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Adding Staff...';
    });

    // Phone digits only
    document.getElementById('phone').addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);
    });
</script>
</body>
</html>