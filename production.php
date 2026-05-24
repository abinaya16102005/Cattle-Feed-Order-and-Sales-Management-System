<?php
// FILE: feedms/production.php
session_start();
require_once 'db_connect.php';

// Access control - Admin only
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

// Add reorder_level column if it doesn't exist
$check_column = $conn->query("SHOW COLUMNS FROM feedinventory LIKE 'reorder_level'");
if ($check_column->num_rows == 0) {
    $conn->query("ALTER TABLE feedinventory ADD COLUMN reorder_level INT(11) DEFAULT 100 AFTER stock");
}

// Fetch feed inventory
$stmt = $conn->prepare("SELECT fid, fname, stock, reorder_level FROM feedinventory ORDER BY fname ASC");
$stmt->execute();
$feed_result = $stmt->get_result();

// Calculate statistics
$total_items        = 0;
$low_stock_count    = 0;
$out_of_stock_count = 0;
$feeds              = [];

while ($row = $feed_result->fetch_assoc()) {
    $feeds[] = $row;
    $total_items++;
    if ($row['stock'] <= 0) {
        $out_of_stock_count++;
    } elseif ($row['stock'] <= ($row['reorder_level'] ?? 100)) {
        $low_stock_count++;
    }
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Production Dashboard - SENGAM FEEDS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --primary-light: #27ae60;
            --secondary-gold: #FFD700;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            /* ✅ Pastel green background */
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 40%, #e8f5e9 70%, #d5ebd6 100%);
            background-attachment: fixed;
            min-height: 100vh;
            padding: 20px;
        }

        .container { max-width: 1400px; margin: 0 auto; }

        /* ✅ Page header — white card with green shadow */
        .page-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(39, 174, 96, 0.15);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            position: relative;
            overflow: hidden;
        }

        /* ✅ Green top stripe */
        .page-header::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0; height: 5px;
            background: linear-gradient(90deg, var(--primary-green), var(--primary-light));
        }

        .page-header h1 {
            font-size: 32px; color: #1a1d29;
            display: flex; align-items: center; gap: 15px; margin: 0;
        }

        .page-header h1 i { color: var(--primary-light); }

        .header-actions { display: flex; gap: 10px; flex-wrap: wrap; }

        .btn {
            padding: 10px 20px; border: none; border-radius: 8px;
            font-weight: 600; cursor: pointer; transition: all 0.3s ease;
            display: inline-flex; align-items: center; gap: 8px;
            text-decoration: none; font-size: 14px;
        }

        /* ✅ Primary button — green */
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(21, 87, 36, 0.35);
            color: white;
        }

        /* ✅ Success button — slightly lighter green */
        .btn-success {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(39, 174, 96, 0.4);
            color: white;
        }

        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover { background: #5a6268; color: white; }

        /* ✅ Stats cards — white with green shadows */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px; margin-bottom: 30px;
        }

        .stat-card {
            background: white; border-radius: 12px; padding: 25px;
            box-shadow: 0 5px 20px rgba(39, 174, 96, 0.10);
            display: flex; align-items: center; gap: 20px;
            transition: transform 0.3s ease;
        }

        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(39, 174, 96, 0.18); }

        .stat-icon {
            width: 60px; height: 60px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 28px; color: white;
        }

        /* ✅ Blue stat → green */
        .stat-icon.blue   { background: linear-gradient(135deg, var(--primary-green), var(--primary-light)); }
        .stat-icon.green  { background: linear-gradient(135deg, #11998e, #38ef7d); }
        .stat-icon.orange { background: linear-gradient(135deg, #fd7e14, #ffc107); }
        .stat-icon.red    { background: linear-gradient(135deg, #dc3545, #c82333); }

        .stat-info h3 { font-size: 32px; color: #333; margin-bottom: 5px; }
        .stat-info p  { color: #6c757d; font-size: 14px; margin: 0; }

        /* ✅ Status alerts */
        .status-alert {
            background: white; border-radius: 12px; padding: 20px 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(39, 174, 96, 0.10);
            display: flex; align-items: center; gap: 15px;
            border-left: 5px solid var(--primary-light);
        }

        .status-alert.warning { border-left-color: #ffc107; background: #fffde7; }
        .status-alert.error   { border-left-color: #dc3545; background: #fff5f5; }

        .status-alert i { font-size: 32px; color: var(--primary-light); }
        .status-alert.warning i { color: #ffc107; }
        .status-alert.error i   { color: #dc3545; }

        .status-alert-content h4 { margin: 0 0 5px; color: #333; font-size: 18px; }
        .status-alert-content p  { margin: 0; color: #6c757d; font-size: 14px; }

        /* Content grid */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px; margin-bottom: 30px;
        }

        /* ✅ Cards — white with green shadow */
        .card {
            background: white; border-radius: 12px;
            box-shadow: 0 5px 20px rgba(39, 174, 96, 0.10); overflow: hidden;
        }

        /* ✅ Card headers — dark green */
        .card-header {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white; padding: 20px 25px;
            display: flex; justify-content: space-between; align-items: center;
        }

        .card-header h3 {
            margin: 0; font-size: 20px;
            display: flex; align-items: center; gap: 10px;
        }

        .card-body { padding: 0; }

        /* Table */
        .table-container { overflow-x: auto; }

        table { width: 100%; border-collapse: collapse; }

        th {
            background: #f4faf6;
            padding: 15px; text-align: left; font-weight: 600;
            color: #495057; font-size: 13px; text-transform: uppercase;
            letter-spacing: 0.5px; border-bottom: 2px solid #c8e6c9;
        }

        td {
            padding: 15px; border-bottom: 1px solid #e8f5e9;
            color: #212529;
        }

        tr:hover { background: #f4faf6; }
        tr:last-child td { border-bottom: none; }

        .stock-badge {
            display: inline-block; padding: 5px 12px;
            border-radius: 20px; font-size: 12px; font-weight: 600;
        }

        .stock-good { background: #d4edda; color: #155724; }
        .stock-low  { background: #fff3cd; color: #856404; }
        .stock-out  { background: #f8d7da; color: #721c24; }

        .progress-bar {
            width: 100%; height: 8px; background: #e8f5e9;
            border-radius: 10px; overflow: hidden; margin-top: 5px;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-green), var(--primary-light));
            border-radius: 10px; transition: width 0.3s ease;
        }

        .progress-fill.low { background: linear-gradient(90deg, #ffc107, #fd7e14); }
        .progress-fill.out { background: linear-gradient(90deg, #dc3545, #c82333); }

        /* ✅ Quick actions */
        .activity-item {
            padding: 18px 25px; border-bottom: 1px solid #e8f5e9;
            display: flex; gap: 15px; align-items: start;
            transition: all 0.3s ease;
        }

        .activity-item:hover { background: #f4faf6; }
        .activity-item:last-child { border-bottom: none; }

        /* ✅ Activity icons — green tint */
        .activity-icon {
            width: 40px; height: 40px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            background: #e8f5e9; color: var(--primary-green); flex-shrink: 0;
        }

        .activity-content { flex: 1; }
        .activity-content h5 { margin: 0 0 5px; font-size: 14px; color: #333; font-weight: 600; }
        .activity-content p  { margin: 0; font-size: 12px; color: #6c757d; }

        .activity-content a {
            color: var(--primary-light); text-decoration: none; font-weight: 600;
        }

        .activity-content a:hover { text-decoration: underline; color: var(--primary-green); }

        .empty-state { text-align: center; padding: 60px 20px; color: #6c757d; }
        .empty-state i { font-size: 64px; margin-bottom: 20px; opacity: 0.3; display: block; }

        /* ✅ Action button — green */
        .action-btn {
            padding: 6px 12px; font-size: 12px; border-radius: 8px;
            border: none; cursor: pointer; transition: all 0.2s;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white; display: inline-flex; align-items: center; gap: 5px;
            text-decoration: none;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(21, 87, 36, 0.3);
            color: white;
        }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: #e8f5e9; }
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border-radius: 10px;
        }

        @media (max-width: 1024px) { .content-grid { grid-template-columns: 1fr; } }

        @media (max-width: 768px) {
            .page-header { flex-direction: column; align-items: flex-start; }
            .stats-grid   { grid-template-columns: 1fr; }
            table { font-size: 13px; }
            th, td { padding: 10px; }
        }
    </style>
</head>
<body>

<div class="container">

    <!-- Page Header -->
    <div class="page-header">
        <h1>
            <i class="fas fa-industry"></i>
            Production Dashboard
        </h1>
        <div class="header-actions">
            <a href="admin_home.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Dashboard
            </a>
            <!-- ✅ FIX: Changed from add_feed.php → manage_products.php -->
            <a href="manage_products.php" class="btn btn-success">
                <i class="fas fa-boxes"></i> Manage Products
            </a>
            <button class="btn btn-primary" onclick="window.print()">
                <i class="fas fa-print"></i> Print Report
            </button>
        </div>
    </div>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-boxes"></i></div>
            <div class="stat-info">
                <h3><?= $total_items; ?></h3>
                <p>Total Feed Types</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
            <div class="stat-info">
                <h3><?= $total_items - $low_stock_count - $out_of_stock_count; ?></h3>
                <p>Good Stock Level</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon orange"><i class="fas fa-exclamation-triangle"></i></div>
            <div class="stat-info">
                <h3><?= $low_stock_count; ?></h3>
                <p>Low Stock Items</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon red"><i class="fas fa-times-circle"></i></div>
            <div class="stat-info">
                <h3><?= $out_of_stock_count; ?></h3>
                <p>Out of Stock</p>
            </div>
        </div>
    </div>

    <!-- Status Alert -->
    <?php if ($out_of_stock_count > 0): ?>
        <div class="status-alert error">
            <i class="fas fa-exclamation-circle"></i>
            <div class="status-alert-content">
                <h4>Critical: Items Out of Stock</h4>
                <p><?= $out_of_stock_count; ?> feed type(s) are out of stock. Immediate action required!</p>
            </div>
        </div>
    <?php elseif ($low_stock_count > 0): ?>
        <div class="status-alert warning">
            <i class="fas fa-exclamation-triangle"></i>
            <div class="status-alert-content">
                <h4>Warning: Low Stock Alert</h4>
                <p><?= $low_stock_count; ?> feed type(s) are running low. Consider reordering soon.</p>
            </div>
        </div>
    <?php else: ?>
        <div class="status-alert">
            <i class="fas fa-check-circle"></i>
            <div class="status-alert-content">
                <h4>Production Running Normally</h4>
                <p>All feed inventory levels are good. Production is operating smoothly. 🚜</p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Content -->
    <div class="content-grid">

        <!-- Feed Inventory Table -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-warehouse"></i> Feed Inventory Status</h3>
                <span style="font-size:14px;opacity:0.9;"><?= count($feeds); ?> items</span>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <?php if (count($feeds) > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Feed Name</th>
                                    <th>Current Stock</th>
                                    <th>Unit</th>
                                    <th>Status</th>
                                    <th>Stock Level</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($feeds as $feed): ?>
                                    <?php
                                        $stock    = $feed['stock'];
                                        $reorder  = $feed['reorder_level'] ?? 100;
                                        $max_stock= $reorder * 5;
                                        $pct      = min(($max_stock > 0 ? ($stock / $max_stock) * 100 : 0), 100);

                                        if ($stock <= 0) {
                                            $status_class  = 'stock-out';
                                            $status_text   = 'Out of Stock';
                                            $progress_class= 'out';
                                        } elseif ($stock <= $reorder) {
                                            $status_class  = 'stock-low';
                                            $status_text   = 'Low Stock';
                                            $progress_class= 'low';
                                        } else {
                                            $status_class  = 'stock-good';
                                            $status_text   = 'Good';
                                            $progress_class= '';
                                        }
                                    ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($feed['fname']); ?></strong></td>
                                        <td><strong style="font-size:16px;"><?= number_format($stock); ?></strong></td>
                                        <td>kg</td>
                                        <td>
                                            <span class="stock-badge <?= $status_class; ?>">
                                                <?= $status_text; ?>
                                            </span>
                                        </td>
                                        <td style="min-width:150px;">
                                            <div class="progress-bar">
                                                <div class="progress-fill <?= $progress_class; ?>"
                                                     style="width:<?= $pct; ?>%"></div>
                                            </div>
                                        </td>
                                        <td>
                                            <!-- ✅ FIX: View links to feed_details.php -->
                                            <a href="feed_details.php?id=<?= $feed['fid']; ?>" class="action-btn">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <h3>No Feed Inventory</h3>
                            <p>Start by adding feed items to your inventory.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
            </div>
            <div class="card-body">

                <!-- ✅ FIX: All product links now point to manage_products.php -->
                <div class="activity-item">
                    <div class="activity-icon"><i class="fas fa-boxes"></i></div>
                    <div class="activity-content">
                        <h5>Manage Products</h5>
                        <p><a href="manage_products.php">Add, edit or remove products</a></p>
                    </div>
                </div>

                <div class="activity-item">
                    <div class="activity-icon"><i class="fas fa-truck"></i></div>
                    <div class="activity-content">
                        <h5>Manage Suppliers</h5>
                        <p><a href="manage_suppliers.php">View and manage suppliers</a></p>
                    </div>
                </div>

                <div class="activity-item">
                    <div class="activity-icon"><i class="fas fa-shopping-cart"></i></div>
                    <div class="activity-content">
                        <h5>View Orders</h5>
                        <p><a href="update_order.php">Check customer orders</a></p>
                    </div>
                </div>

                <div class="activity-item">
                    <div class="activity-icon"><i class="fas fa-chart-line"></i></div>
                    <div class="activity-content">
                        <h5>View Reports</h5>
                        <p><a href="reports.php">Production analytics</a></p>
                    </div>
                </div>

                <div class="activity-item">
                    <div class="activity-icon"><i class="fas fa-tachometer-alt"></i></div>
                    <div class="activity-content">
                        <h5>Admin Dashboard</h5>
                        <p><a href="admin_home.php">Go to main dashboard</a></p>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
    // Auto-refresh every 5 minutes
    setTimeout(() => location.reload(), 300000);
</script>

</body>
</html>
<?php $conn->close(); ?>