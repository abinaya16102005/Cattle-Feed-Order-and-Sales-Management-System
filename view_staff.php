<?php
// FILE: feedms/view_staff.php
// Staff Details Page - Manager Only

session_start();
require_once 'db_connect.php';

// Check if user is logged in as Manager
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin' || $_SESSION['admin_role'] != 'Manager') {
    header("Location: admin_home.php?error=unauthorized");
    exit();
}

// Get staff ID from URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: admin_home.php?error=invalid_staff");
    exit();
}

$staff_id = intval($_GET['id']);
$admin_name = $_SESSION['username'];

// Get staff details
$sql = "SELECT ad_id, email, role, ph, cdate FROM Admin WHERE ad_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $stmt->close();
    header("Location: admin_home.php?error=staff_not_found");
    exit();
}

$staff = $result->fetch_assoc();
$stmt->close();

// Get activity statistics for this staff member
$stats = [];

// Orders processed by this staff
$result = $conn->query("SELECT COUNT(*) as count FROM salesorders WHERE ad_id = $staff_id");
$stats['orders_processed'] = $result->fetch_assoc()['count'];

// Production batches created
$result = $conn->query("SELECT COUNT(*) as count FROM production WHERE ad_id = $staff_id");
$stats['production_batches'] = $result->fetch_assoc()['count'];

// Raw material purchases
$result = $conn->query("SELECT COUNT(*) as count FROM rawmaterialpurchase WHERE ad_id = $staff_id");
$stats['purchases'] = $result->fetch_assoc()['count'];

// Recent activity - Last 5 orders processed
$recent_orders_sql = "SELECT o.ord_id, o.odat, o.tamt, o.status, c.cname, f.fname
                      FROM salesorders o
                      LEFT JOIN customers c ON o.cus_id = c.cus_id
                      LEFT JOIN feedinventory f ON o.fid = f.fid
                      WHERE o.ad_id = ?
                      ORDER BY o.odat DESC LIMIT 5";
$stmt = $conn->prepare($recent_orders_sql);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$recent_orders = $stmt->get_result();
$stmt->close();

// Calculate account age
$join_date = new DateTime($staff['cdate']);
$current_date = new DateTime();
$account_age = $current_date->diff($join_date);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Details - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 2rem;
        }

        .back-btn {
            background: white;
            border: 2px solid #e9ecef;
            color: #6c757d;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
            margin-bottom: 2rem;
        }

        .back-btn:hover {
            background: #f8f9fa;
            color: #dc3545;
            border-color: #dc3545;
            transform: translateX(-5px);
        }

        .staff-container {
            max-width: 1200px;
            margin: 0 auto;
            animation: slideUp 0.8s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .profile-card {
            background: white;
            border-radius: 25px;
            padding: 3rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .profile-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #dc3545, #b02a37);
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .profile-avatar {
            width: 150px;
            height: 150px;
            background: linear-gradient(135deg, #dc3545, #b02a37);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            color: white;
            box-shadow: 0 10px 30px rgba(220, 53, 69, 0.4);
            border: 5px solid white;
        }

        .profile-info h2 {
            font-size: 2rem;
            font-weight: 900;
            color: #212529;
            margin-bottom: 0.5rem;
        }

        .role-badge {
            padding: 10px 25px;
            border-radius: 25px;
            font-weight: 700;
            font-size: 0.9rem;
            display: inline-block;
            margin-bottom: 1rem;
        }

        .role-badge.manager {
            background: linear-gradient(135deg, #dc3545, #b02a37);
            color: white;
        }

        .role-badge.staff {
            background: linear-gradient(135deg, #17a2b8, #138496);
            color: white;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }

        .info-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.5rem;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 15px;
            border-left: 4px solid;
        }

        .info-item.email { border-left-color: #3498db; }
        .info-item.phone { border-left-color: #2ecc71; }
        .info-item.join-date { border-left-color: #f39c12; }
        .info-item.age { border-left-color: #9b59b6; }

        .info-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .info-item.email .info-icon { background: linear-gradient(135deg, #3498db, #2980b9); }
        .info-item.phone .info-icon { background: linear-gradient(135deg, #2ecc71, #27ae60); }
        .info-item.join-date .info-icon { background: linear-gradient(135deg, #f39c12, #e67e22); }
        .info-item.age .info-icon { background: linear-gradient(135deg, #9b59b6, #8e44ad); }

        .info-content h6 {
            font-size: 0.85rem;
            color: #6c757d;
            margin-bottom: 0.25rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-content p {
            font-size: 1.1rem;
            font-weight: 700;
            color: #212529;
            margin: 0;
        }

        .stats-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            margin-bottom: 2rem;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .stat-item {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            border-left: 5px solid;
        }

        .stat-item.blue { border-left-color: #3498db; }
        .stat-item.green { border-left-color: #2ecc71; }
        .stat-item.orange { border-left-color: #f39c12; }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 900;
            color: #212529;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 0.9rem;
            color: #6c757d;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .activity-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 800;
            color: #212529;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 3px solid #dc3545;
            display: inline-block;
        }

        .activity-table {
            margin-top: 1.5rem;
        }

        .activity-table .table {
            margin: 0;
        }

        .activity-table .table thead {
            background: linear-gradient(135deg, #dc3545, #b02a37);
            color: white;
        }

        .activity-table .table thead th {
            border: none;
            padding: 15px;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.85rem;
        }

        .activity-table .table tbody tr {
            transition: all 0.2s ease;
        }

        .activity-table .table tbody tr:hover {
            background: #f8f9fa;
            transform: scale(1.01);
        }

        .activity-table .table tbody td {
            padding: 15px;
            vertical-align: middle;
        }

        .badge-status {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.75rem;
            text-transform: uppercase;
        }

        .badge-pending {
            background: linear-gradient(135deg, #ffd89b, #19547b);
            color: white;
        }

        .badge-confirmed {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .badge-delivered {
            background: linear-gradient(135deg, #11998e, #38ef7d);
            color: white;
        }

        .badge-cancelled {
            background: linear-gradient(135deg, #eb3349, #f5576c);
            color: white;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            justify-content: center;
        }

        .btn-action {
            padding: 12px 30px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 1rem;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-edit {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
        }

        .btn-edit:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(243, 156, 18, 0.4);
            color: white;
        }

        .btn-delete {
            background: linear-gradient(135deg, #dc3545, #b02a37);
            color: white;
        }

        .btn-delete:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(220, 53, 69, 0.4);
            color: white;
        }

        .status-badge {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            padding: 10px 25px;
            border-radius: 25px;
            font-weight: 700;
            display: inline-block;
        }

        .empty-activity {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }

        .empty-activity i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }

        .alert {
            border-radius: 15px;
            border: none;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            animation: slideDown 0.5s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
            border-left: 5px solid #28a745;
        }

        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <div class="container">
        <a href="admin_home.php" class="back-btn">
            <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
        </a>

        <div class="staff-container">
            <!-- Success Message for Staff Update -->
            <?php if (isset($_GET['updated']) && $_GET['updated'] == 'success'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <strong>Success!</strong> Staff member details have been updated successfully.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Profile Card -->
            <div class="profile-card">
                <div class="profile-header">
                    <div class="profile-avatar">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="profile-info">
                        <h2><?php echo htmlspecialchars($staff['email']); ?></h2>
                        <span class="role-badge <?php echo strtolower($staff['role']); ?>">
                            <i class="fas <?php echo $staff['role'] == 'Manager' ? 'fa-crown' : 'fa-user'; ?> me-2"></i>
                            <?php echo htmlspecialchars($staff['role']); ?>
                        </span>
                        <br>
                        <span class="status-badge">
                            <i class="fas fa-check-circle me-2"></i> Active Account
                        </span>
                    </div>
                </div>

                <div class="info-grid">
                    <div class="info-item email">
                        <div class="info-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="info-content">
                            <h6>Email Address</h6>
                            <p><?php echo htmlspecialchars($staff['email']); ?></p>
                        </div>
                    </div>

                    <div class="info-item phone">
                        <div class="info-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="info-content">
                            <h6>Phone Number</h6>
                            <p><?php echo htmlspecialchars($staff['ph'] ?? 'Not Provided'); ?></p>
                        </div>
                    </div>

                    <div class="info-item join-date">
                        <div class="info-icon">
                            <i class="fas fa-calendar-plus"></i>
                        </div>
                        <div class="info-content">
                            <h6>Joined On</h6>
                            <p><?php echo date('d M Y', strtotime($staff['cdate'])); ?></p>
                        </div>
                    </div>

                    <div class="info-item age">
                        <div class="info-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="info-content">
                            <h6>Account Age</h6>
                            <p>
                                <?php 
                                if ($account_age->y > 0) {
                                    echo $account_age->y . ' year' . ($account_age->y > 1 ? 's' : '');
                                } elseif ($account_age->m > 0) {
                                    echo $account_age->m . ' month' . ($account_age->m > 1 ? 's' : '');
                                } else {
                                    echo $account_age->d . ' day' . ($account_age->d > 1 ? 's' : '');
                                }
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Activity Statistics -->
            <div class="stats-card">
                <h4 class="section-title">Activity Statistics</h4>
                <div class="stats-grid">
                    <div class="stat-item blue">
                        <div class="stat-number"><?php echo $stats['orders_processed']; ?></div>
                        <div class="stat-label">
                            <i class="fas fa-shopping-cart me-1"></i> Orders Processed
                        </div>
                    </div>

                    <div class="stat-item green">
                        <div class="stat-number"><?php echo $stats['production_batches']; ?></div>
                        <div class="stat-label">
                            <i class="fas fa-industry me-1"></i> Production Batches
                        </div>
                    </div>

                    <div class="stat-item orange">
                        <div class="stat-number"><?php echo $stats['purchases']; ?></div>
                        <div class="stat-label">
                            <i class="fas fa-shopping-bag me-1"></i> Material Purchases
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="activity-card">
                <h4 class="section-title">Recent Activity</h4>
                <p class="text-muted mb-4">Last 5 orders processed by this staff member</p>

                <?php if ($recent_orders->num_rows > 0): ?>
                    <div class="activity-table">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Product</th>
                                        <th>Amount</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($order = $recent_orders->fetch_assoc()): ?>
                                        <tr>
                                            <td class="fw-bold">#<?php echo $order['ord_id']; ?></td>
                                            <td><?php echo htmlspecialchars($order['cname']); ?></td>
                                            <td><?php echo htmlspecialchars($order['fname']); ?></td>
                                            <td class="fw-bold text-success">₹<?php echo number_format($order['tamt'], 2); ?></td>
                                            <td><?php echo date('d M Y', strtotime($order['odat'])); ?></td>
                                            <td>
                                                <span class="badge-status badge-<?php echo strtolower($order['status']); ?>">
                                                    <?php echo $order['status']; ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="empty-activity">
                        <i class="fas fa-inbox"></i>
                        <h5 class="mt-3">No Recent Activity</h5>
                        <p>This staff member hasn't processed any orders yet.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Action Buttons -->
            <?php if ($staff['role'] != 'Manager' || $_SESSION['user_id'] == $staff_id): ?>
            <div class="action-buttons">
                <a href="edit_staff.php?id=<?php echo $staff_id; ?>" class="btn btn-action btn-edit">
                    <i class="fas fa-edit me-2"></i> Edit Staff Details
                </a>
                <?php if ($staff['role'] != 'Manager'): ?>
                <button class="btn btn-action btn-delete" onclick="confirmDelete()">
                    <i class="fas fa-trash me-2"></i> Remove Staff
                </button>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmDelete() {
            if (confirm('Are you sure you want to remove this staff member? This action cannot be undone.')) {
                // Redirect to delete handler
                window.location.href = 'delete_staff.php?id=<?php echo $staff_id; ?>';
            }
        }

        // Add smooth scroll to top on load
        window.scrollTo({ top: 0, behavior: 'smooth' });

        // Auto-dismiss success alert after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert-success');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>
<?php $conn->close(); ?>