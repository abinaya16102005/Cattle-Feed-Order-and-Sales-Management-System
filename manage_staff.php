<?php
// FILE: manage_staff.php
session_start();
require_once 'db_connect.php';

// Auth check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin' || $_SESSION['admin_role'] != 'Manager') {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

$manager_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Manager';

// ============================================================
// DELETE — triggered by GET ?action=delete&id=X
// ============================================================
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $del_id = (int)$_GET['id'];

    if ($del_id <= 0) {
        $_SESSION['error_msg'] = "Invalid staff ID.";
        header("Location: manage_staff.php");
        exit();
    }

    if ($del_id == (int)$_SESSION['user_id']) {
        $_SESSION['error_msg'] = "You cannot delete your own account.";
        header("Location: manage_staff.php");
        exit();
    }

    // Verify the staff exists and is Staff role
    $check = $conn->prepare("SELECT ad_id, email, role FROM admin WHERE ad_id = ?");
    $check->bind_param("i", $del_id);
    $check->execute();
    $check_result = $check->get_result();

    if ($check_result->num_rows === 0) {
        $check->close();
        $_SESSION['error_msg'] = "Staff member not found.";
        header("Location: manage_staff.php");
        exit();
    }

    $found = $check_result->fetch_assoc();
    $check->close();

    if ($found['role'] !== 'Staff') {
        $_SESSION['error_msg'] = "You can only delete Staff role accounts.";
        header("Location: manage_staff.php");
        exit();
    }

    $del = $conn->prepare("DELETE FROM admin WHERE ad_id = ?");
    $del->bind_param("i", $del_id);

    if ($del->execute() && $del->affected_rows > 0) {
        $_SESSION['success_msg'] = "Staff member '{$found['email']}' deleted successfully!";
    } else {
        $_SESSION['error_msg'] = "Delete failed: " . $conn->error;
    }
    $del->close();
    header("Location: manage_staff.php");
    exit();
}

// ============================================================
// UPDATE — triggered by POST with action=update
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $edit_id     = (int)($_POST['edit_id'] ?? 0);
    $edit_email  = trim($_POST['edit_email'] ?? '');
    $edit_phone  = trim($_POST['edit_phone'] ?? '');
    $edit_status = trim($_POST['edit_status'] ?? 'Active');

    if ($edit_id <= 0) {
        $_SESSION['error_msg'] = "Invalid staff ID.";
        header("Location: manage_staff.php");
        exit();
    }

    if (empty($edit_email)) {
        $_SESSION['error_msg'] = "Email address is required.";
        header("Location: manage_staff.php");
        exit();
    }

    if (!filter_var($edit_email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error_msg'] = "Please enter a valid email address.";
        header("Location: manage_staff.php");
        exit();
    }

    if (!in_array($edit_status, ['Active', 'Inactive'])) {
        $edit_status = 'Active';
    }

    // Check email not taken by someone else
    $email_check = $conn->prepare("SELECT ad_id FROM admin WHERE email = ? AND ad_id != ?");
    $email_check->bind_param("si", $edit_email, $edit_id);
    $email_check->execute();
    if ($email_check->get_result()->num_rows > 0) {
        $email_check->close();
        $_SESSION['error_msg'] = "That email is already used by another account.";
        header("Location: manage_staff.php");
        exit();
    }
    $email_check->close();

    $upd = $conn->prepare("UPDATE admin SET email = ?, ph = ?, status = ? WHERE ad_id = ? AND role = 'Staff'");
    $upd->bind_param("sssi", $edit_email, $edit_phone, $edit_status, $edit_id);

    if ($upd->execute()) {
        if ($upd->affected_rows >= 0) {
            $_SESSION['success_msg'] = "Staff member updated successfully!";
        } else {
            $_SESSION['error_msg'] = "No changes were made.";
        }
    } else {
        $_SESSION['error_msg'] = "Update failed: " . $conn->error;
    }
    $upd->close();
    header("Location: manage_staff.php");
    exit();
}

// ============================================================
// FETCH data for display
// ============================================================
$staff_result   = $conn->query("SELECT ad_id, email, ph, role, status, cdate FROM admin WHERE role = 'Staff' ORDER BY cdate DESC");
$total_staff    = $conn->query("SELECT COUNT(*) as c FROM admin WHERE role='Staff'")->fetch_assoc()['c'];
$active_staff   = $conn->query("SELECT COUNT(*) as c FROM admin WHERE role='Staff' AND status='Active'")->fetch_assoc()['c'];
$inactive_staff = $conn->query("SELECT COUNT(*) as c FROM admin WHERE role='Staff' AND status='Inactive'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --primary-light: #27ae60;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 40%, #e8f5e9 70%, #d5ebd6 100%);
            background-attachment: fixed;
            min-height: 100vh;
        }

        /* Header */
        .top-header {
            background: rgba(255,255,255,0.96);
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 20px rgba(39,174,96,0.15);
            padding: 20px 0;
            position: sticky; top: 0; z-index: 1000;
        }

        .header-content {
            display: flex; justify-content: space-between; align-items: center;
            max-width: 1400px; margin: 0 auto; padding: 0 30px;
        }

        .logo-section { display: flex; align-items: center; gap: 15px; }

        .logo-icon {
            width: 50px; height: 50px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border-radius: 12px; display: flex; align-items: center; justify-content: center;
            color: white; font-size: 1.5rem;
            box-shadow: 0 4px 15px rgba(21,87,36,0.3);
        }

        .logo-text h1 { font-size: 1.5rem; font-weight: 800; color: #1a1d29; margin: 0; }
        .logo-text p  { font-size: 0.85rem; color: #6c757d; margin: 0; }

        .nav-menu { display: flex; gap: 10px; }

        .nav-btn {
            padding: 10px 20px; border-radius: 10px;
            background: white; border: 2px solid #c8e6c9;
            color: #495057; text-decoration: none; font-weight: 600;
            transition: all 0.3s; display: flex; align-items: center; gap: 8px;
        }

        .nav-btn:hover, .nav-btn.active {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white; border-color: var(--primary-green);
            transform: translateY(-2px);
        }

        .user-info {
            display: flex; align-items: center; gap: 12px;
            padding: 10px 20px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border-radius: 50px; color: white;
        }

        .user-avatar {
            width: 40px; height: 40px; border-radius: 50%;
            background: white; display: flex; align-items: center; justify-content: center;
            color: var(--primary-green); font-weight: 700;
        }

        /* Main */
        .main-content { max-width: 1400px; margin: 40px auto; padding: 0 30px; }

        .page-title-section {
            background: white; border-radius: 20px; padding: 40px; margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(39,174,96,0.12);
            position: relative; overflow: hidden;
        }

        .page-title-section::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; height: 5px;
            background: linear-gradient(90deg, var(--primary-green), var(--primary-light));
        }

        /* Stats */
        .stats-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(280px,1fr));
            gap: 25px; margin-bottom: 30px;
        }

        .stat-card {
            background: white; border-radius: 20px; padding: 30px;
            box-shadow: 0 10px 30px rgba(39,174,96,0.10);
            transition: all 0.3s; position: relative; overflow: hidden;
        }

        .stat-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 4px; }
        .stat-card.total::before    { background: linear-gradient(90deg, var(--primary-green), var(--primary-light)); }
        .stat-card.active::before   { background: linear-gradient(90deg, #11998e, #38ef7d); }
        .stat-card.inactive::before { background: linear-gradient(90deg, #eb3349, #f5576c); }
        .stat-card:hover { transform: translateY(-8px); box-shadow: 0 15px 40px rgba(39,174,96,0.18); }

        .stat-icon {
            width: 60px; height: 60px; border-radius: 15px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.8rem; color: white; margin-bottom: 20px;
        }

        .stat-card.total .stat-icon    { background: linear-gradient(135deg, var(--primary-green), var(--primary-light)); }
        .stat-card.active .stat-icon   { background: linear-gradient(135deg, #11998e, #38ef7d); }
        .stat-card.inactive .stat-icon { background: linear-gradient(135deg, #eb3349, #f5576c); }

        .stat-number { font-size: 2.5rem; font-weight: 900; color: #1a1d29; margin-bottom: 5px; }
        .stat-label  { color: #6c757d; font-weight: 600; text-transform: uppercase; font-size: 0.9rem; }

        /* Table */
        .staff-table-container {
            background: white; border-radius: 20px; overflow: hidden;
            box-shadow: 0 10px 40px rgba(39,174,96,0.12);
        }

        .table-header {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            padding: 25px 30px; color: white;
            display: flex; justify-content: space-between; align-items: center;
        }

        .add-staff-btn {
            padding: 12px 30px; background: white; color: var(--primary-green);
            border: none; border-radius: 50px; font-weight: 700; cursor: pointer;
            transition: all 0.3s; text-decoration: none;
            display: inline-flex; align-items: center; gap: 8px;
        }

        .add-staff-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255,255,255,0.3);
            color: var(--primary-green);
        }

        .table { margin: 0; }
        .table thead { background: #f4faf6; }
        .table thead th {
            padding: 18px; font-weight: 700; text-transform: uppercase;
            font-size: 0.85rem; color: #495057; border: none;
        }
        .table tbody tr { border-bottom: 1px solid #e8f5e9; transition: background 0.2s; }
        .table tbody tr:hover { background: #f4faf6; }
        .table tbody td { padding: 20px 18px; vertical-align: middle; }

        .staff-avatar {
            width: 45px; height: 45px; border-radius: 12px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 1.1rem; font-weight: 700; flex-shrink: 0;
        }

        .badge-status { padding: 6px 14px; border-radius: 50px; font-weight: 700; font-size: 0.75rem; }
        .badge-active   { background: linear-gradient(135deg, #11998e, #38ef7d); color: white; }
        .badge-inactive { background: linear-gradient(135deg, #6c757d, #495057); color: white; }

        .action-btn {
            padding: 8px 14px; border: none; border-radius: 10px;
            font-weight: 600; cursor: pointer; transition: all 0.3s;
            margin: 0 3px; display: inline-flex; align-items: center; gap: 5px;
            font-size: 0.85rem;
        }
        .btn-edit   { background: linear-gradient(135deg, var(--primary-green), var(--primary-light)); color: white; }
        .btn-delete { background: linear-gradient(135deg, #eb3349, #f5576c); color: white; }
        .action-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(0,0,0,0.2); color: white; }

        .alert { border-radius: 15px; border: none; padding: 15px 20px; margin-bottom: 20px; }

        .empty-state { padding: 80px 40px; text-align: center; }
        .empty-icon {
            width: 120px; height: 120px; margin: 0 auto 30px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border-radius: 30px; display: flex; align-items: center; justify-content: center;
            color: white; font-size: 4rem;
        }

        /* Modal */
        .modal-header {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white; border-radius: 15px 15px 0 0;
        }
        .modal-content { border-radius: 20px; border: none; box-shadow: 0 20px 60px rgba(0,0,0,0.2); }
        .modal .form-control, .modal .form-select {
            border: 2px solid #c8e6c9; border-radius: 10px; background: #f4faf6;
            padding: 10px 14px;
        }
        .modal .form-control:focus, .modal .form-select:focus {
            border-color: var(--primary-light);
            box-shadow: 0 0 0 4px rgba(39,174,96,0.15);
            background: white;
        }
        .modal .form-label { font-weight: 600; color: #2c3e50; margin-bottom: 6px; }
        .btn-save {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white; border: none; padding: 10px 28px;
            border-radius: 25px; font-weight: 700; cursor: pointer; transition: all 0.3s;
        }
        .btn-save:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(21,87,36,0.3); color: white; }

        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: #e8f5e9; }
        ::-webkit-scrollbar-thumb { background: linear-gradient(135deg, var(--primary-green), var(--primary-light)); border-radius: 10px; }

        @media (max-width: 768px) {
            .header-content { flex-direction: column; gap: 20px; }
            .nav-menu { flex-wrap: wrap; justify-content: center; }
            .table-header { flex-direction: column; gap: 15px; text-align: center; }
        }
    </style>
</head>
<body>

<!-- Header -->
<div class="top-header">
    <div class="header-content">
        <div class="logo-section">
            <div class="logo-icon"><i class="fas fa-shield-alt"></i></div>
            <div class="logo-text">
                <h1>SENGAM FEEDS</h1>
                <p>Manager Panel - Staff Management</p>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:20px;">
            <div class="nav-menu">
                <a href="admin_home.php" class="nav-btn"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="manage_staff.php" class="nav-btn active"><i class="fas fa-user-tie"></i> Staffs</a>
                <a href="logout.php" class="nav-btn"><i class="fas fa-sign-out-alt"></i></a>
            </div>
            <div class="user-info">
                <div class="user-avatar"><?php echo strtoupper(substr($manager_name,0,1)); ?></div>
                <div>
                    <div style="font-weight:600;"><?php echo htmlspecialchars($manager_name); ?></div>
                    <small style="opacity:0.8;">Manager</small>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="main-content">

    <!-- Messages -->
    <?php if (isset($_SESSION['success_msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($_SESSION['success_msg']); unset($_SESSION['success_msg']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_msg'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($_SESSION['error_msg']); unset($_SESSION['error_msg']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Page Title -->
    <div class="page-title-section">
        <h2 class="mb-2" style="font-weight:800;font-size:2.5rem;color:#1a1d29;">
            <i class="fas fa-user-tie me-3" style="color:var(--primary-light);"></i>Staff Management
        </h2>
        <p style="color:#6c757d;font-size:1.1rem;">Manage your staff members and their access</p>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card total">
            <div class="stat-icon"><i class="fas fa-users"></i></div>
            <div class="stat-number"><?php echo $total_staff; ?></div>
            <div class="stat-label">Total Staff</div>
        </div>
        <div class="stat-card active">
            <div class="stat-icon"><i class="fas fa-user-check"></i></div>
            <div class="stat-number"><?php echo $active_staff; ?></div>
            <div class="stat-label">Active Staff</div>
        </div>
        <div class="stat-card inactive">
            <div class="stat-icon"><i class="fas fa-user-slash"></i></div>
            <div class="stat-number"><?php echo $inactive_staff; ?></div>
            <div class="stat-label">Inactive Staff</div>
        </div>
    </div>

    <!-- Staff Table -->
    <div class="staff-table-container">
        <div class="table-header">
            <h4 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>All Staff Members</h4>
            <a href="add_staff.php" class="add-staff-btn">
                <i class="fas fa-plus me-2"></i>Add New Staff
            </a>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($staff_result && $staff_result->num_rows > 0): ?>
                        <?php while ($staff = $staff_result->fetch_assoc()): ?>
                            <tr>
                                <td class="fw-bold text-muted">#<?php echo $staff['ad_id']; ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="staff-avatar"><?php echo strtoupper(substr($staff['email'],0,1)); ?></div>
                                        <span class="fw-bold"><?php echo htmlspecialchars($staff['email']); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <i class="fas fa-phone me-2 text-muted"></i>
                                    <?php echo htmlspecialchars($staff['ph'] ?? '—'); ?>
                                </td>
                                <td><span class="badge bg-success px-3 py-2"><?php echo htmlspecialchars($staff['role']); ?></span></td>
                                <td>
                                    <span class="badge-status badge-<?php echo strtolower($staff['status']); ?>">
                                        <?php echo $staff['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d M Y', strtotime($staff['cdate'])); ?></td>
                                <td>
                                    <!-- EDIT button — opens modal with this staff's data -->
                                    <button type="button" class="action-btn btn-edit"
                                            onclick="openEdit(
                                                <?php echo (int)$staff['ad_id']; ?>,
                                                '<?php echo htmlspecialchars(addslashes($staff['email'])); ?>',
                                                '<?php echo htmlspecialchars(addslashes($staff['ph'] ?? '')); ?>',
                                                '<?php echo $staff['status']; ?>'
                                            )">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>

                                    <!-- DELETE button — links to ?action=delete&id=X -->
                                    <a href="manage_staff.php?action=delete&id=<?php echo (int)$staff['ad_id']; ?>"
                                       class="action-btn btn-delete"
                                       onclick="return confirm('Delete staff member \'<?php echo htmlspecialchars(addslashes($staff['email'])); ?>\'?\n\nThis cannot be undone.')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <div class="empty-icon"><i class="fas fa-users-slash"></i></div>
                                    <h3 style="color:#1a1d29;font-weight:700;">No Staff Members</h3>
                                    <p style="color:#6c757d;">Start by adding your first staff member</p>
                                    <a href="add_staff.php" class="btn btn-success btn-lg rounded-pill mt-3">
                                        <i class="fas fa-plus me-2"></i>Add Staff Member
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Modal — form POSTs to manage_staff.php with action=update -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-edit me-2"></i>Edit Staff Member
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <form method="POST" action="manage_staff.php" id="editForm">
                <!-- ✅ action=update distinguishes this from other POSTs -->
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="edit_id" id="modal_edit_id" value="">

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-hashtag me-2 text-muted"></i>Staff ID</label>
                        <input type="text" class="form-control" id="modal_display_id" readonly
                               style="background:#e8f5e9;color:#155724;font-weight:700;">
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-envelope me-2"></i>Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="edit_email" id="modal_email" class="form-control"
                               placeholder="staff@example.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-phone me-2"></i>Phone Number</label>
                        <input type="text" name="edit_phone" id="modal_phone" class="form-control"
                               placeholder="10-digit phone" maxlength="10">
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-toggle-on me-2"></i>Status</label>
                        <select name="edit_status" id="modal_status" class="form-select">
                            <option value="Active">✅ Active</option>
                            <option value="Inactive">❌ Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="modal-footer border-0 px-4 pb-4">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4"
                            data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-save" id="saveBtn">
                        <i class="fas fa-save me-2"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // ✅ Open edit modal and populate with staff data
    function openEdit(id, email, phone, status) {
        document.getElementById('modal_edit_id').value    = id;
        document.getElementById('modal_display_id').value = '#' + id;
        document.getElementById('modal_email').value      = email;
        document.getElementById('modal_phone').value      = phone;
        document.getElementById('modal_status').value     = status;

        // Show the modal
        var modal = new bootstrap.Modal(document.getElementById('editModal'));
        modal.show();
    }

    // Phone — digits only
    document.getElementById('modal_phone').addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);
    });

    // Prevent double submit
    document.getElementById('editForm').addEventListener('submit', function() {
        const btn = document.getElementById('saveBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';
    });

    // Auto-dismiss alerts after 5s
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(a => {
            try { new bootstrap.Alert(a).close(); } catch(e) {}
        });
    }, 5000);
</script>
</body>
</html>
<?php $conn->close(); ?>