<?php
// FILE: feedms/manage_orders.php
// Enhanced Admin Order Management System

session_start();
require_once 'db_connect.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error_msg'] = "Please login as admin to access this page.";
    header("Location: admin_login.php");
    exit();
}

$admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';

// Handle order status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $order_status = $_POST['order_status'];
    $delivery_status = $_POST['delivery_status'];
    $tracking_status = $_POST['tracking_status'];
    
    $update_sql = "UPDATE orders SET order_status = ?, delivery_status = ?, 
                   tracking_status = ?, updated_at = NOW() WHERE ord_id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("sssi", $order_status, $delivery_status, $tracking_status, $order_id);
    
    if ($stmt->execute()) {
        // If order is delivered, update payment status
        if ($order_status === 'Delivered') {
            $payment_sql = "UPDATE payment SET pstatus = 'Completed' WHERE ord_id = ?";
            $pstmt = $conn->prepare($payment_sql);
            $pstmt->bind_param("i", $order_id);
            $pstmt->execute();
            $pstmt->close();
        }
        $_SESSION['success_msg'] = "Order #$order_id status updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Failed to update order status.";
    }
    $stmt->close();
    header("Location: manage_orders.php");
    exit();
}

// Handle payment status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment'])) {
    $order_id = intval($_POST['order_id']);
    $payment_status = $_POST['payment_status'];
    
    $update_sql = "UPDATE payment SET pstatus = ? WHERE ord_id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("si", $payment_status, $order_id);
    
    if ($stmt->execute()) {
        $_SESSION['success_msg'] = "Payment status updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Failed to update payment status.";
    }
    $stmt->close();
    header("Location: manage_orders.php");
    exit();
}

// Handle order cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    $order_id = intval($_POST['order_id']);
    
    $conn->begin_transaction();
    try {
        // Get order items to restore stock
        $items_sql = "SELECT fid, quantity FROM order_items WHERE ord_id = ?";
        $stmt = $conn->prepare($items_sql);
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        $items = $stmt->get_result();
        
        // Restore stock
        while ($item = $items->fetch_assoc()) {
            $restore_sql = "UPDATE feedinventory SET stock = stock + ? WHERE fid = ?";
            $stmt2 = $conn->prepare($restore_sql);
            $stmt2->bind_param("ii", $item['quantity'], $item['fid']);
            $stmt2->execute();
            $stmt2->close();
        }
        $stmt->close();
        
        // Update order status
        $cancel_sql = "UPDATE orders SET order_status = 'Cancelled', 
                      delivery_status = 'Cancelled', 
                      tracking_status = 'Order Cancelled by Admin'
                      WHERE ord_id = ?";
        $stmt = $conn->prepare($cancel_sql);
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        $stmt->close();
        
        // Update payment status
        $payment_sql = "UPDATE payment SET pstatus = 'Refunded' WHERE ord_id = ?";
        $stmt = $conn->prepare($payment_sql);
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        $stmt->close();
        
        $conn->commit();
        $_SESSION['success_msg'] = "Order #$order_id cancelled successfully! Stock restored.";
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_msg'] = "Failed to cancel order.";
    }
    header("Location: manage_orders.php");
    exit();
}

// Filters
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';
$filter_payment = isset($_GET['payment']) ? $_GET['payment'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$sql = "SELECT o.ord_id, o.cus_id, o.pay_mode, o.status, o.total_amount, 
        o.order_status, o.delivery_status, o.tracking_status, o.created_at,
        c.cname, c.ph, c.email, c.address,
        p.pstatus, p.transaction_id,
        COUNT(oi.item_id) as item_count
        FROM orders o
        LEFT JOIN customers c ON o.cus_id = c.cus_id
        LEFT JOIN payment p ON o.ord_id = p.ord_id
        LEFT JOIN order_items oi ON o.ord_id = oi.ord_id
        WHERE 1=1";

if ($filter_status !== 'all') {
    $sql .= " AND o.order_status = '" . $conn->real_escape_string($filter_status) . "'";
}

if ($filter_payment !== 'all') {
    $sql .= " AND p.pstatus = '" . $conn->real_escape_string($filter_payment) . "'";
}

if (!empty($search)) {
    $search_term = $conn->real_escape_string($search);
    $sql .= " AND (o.ord_id LIKE '%$search_term%' 
              OR c.cname LIKE '%$search_term%' 
              OR c.ph LIKE '%$search_term%'
              OR c.email LIKE '%$search_term%')";
}

$sql .= " GROUP BY o.ord_id ORDER BY o.created_at DESC";

$result = $conn->query($sql);

// Get statistics
$stats_sql = "SELECT 
              COUNT(*) as total_orders,
              SUM(CASE WHEN order_status = 'Pending' THEN 1 ELSE 0 END) as pending,
              SUM(CASE WHEN order_status = 'Processing' THEN 1 ELSE 0 END) as processing,
              SUM(CASE WHEN order_status = 'Delivered' THEN 1 ELSE 0 END) as delivered,
              SUM(CASE WHEN order_status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled,
              SUM(total_amount) as total_revenue
              FROM orders";
$stats = $conn->query($stats_sql)->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - SENGAM FEEDS Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --primary-light: #27ae60;
            --secondary-gold: #FFD700;
            --success-green: #28a745;
            --danger-red: #dc3545;
            --warning-yellow: #ffc107;
            --info-blue: #17a2b8;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e8eef3 100%);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
        }
        
        .admin-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, #0c3e1b 100%);
            color: white;
            padding: 25px 0;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
        }
        
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
            border-left: 5px solid var(--primary-green);
            margin-bottom: 20px;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .stats-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }
        
        .stats-value {
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary-green);
        }
        
        .stats-label {
            color: #6c757d;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .filter-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        
        .order-table {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table thead {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white;
        }
        
        .table thead th {
            border: none;
            font-weight: 600;
            padding: 15px 12px;
            font-size: 0.9rem;
            white-space: nowrap;
        }
        
        .table tbody td {
            padding: 12px;
            vertical-align: middle;
            font-size: 0.9rem;
        }
        
        .table tbody tr {
            transition: all 0.3s;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .table tbody tr:hover {
            background: #f8f9fa;
            transform: scale(1.01);
        }
        
        .badge-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.75rem;
            display: inline-block;
        }
        
        .btn-action {
            padding: 6px 10px;
            border-radius: 8px;
            font-size: 0.85rem;
            margin: 2px;
            border: none;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .btn-action:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.25);
        }
        
        /* Enhanced Modal Styles */
        .modal-content {
            border: none;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 50px rgba(0,0,0,0.3);
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--success-green), #1e7e34);
            color: white;
            border: none;
            padding: 20px 25px;
        }
        
        .modal-header.bg-danger {
            background: linear-gradient(135deg, var(--danger-red), #c82333) !important;
        }
        
        .modal-header .modal-title {
            font-weight: 700;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
        }
        
        .modal-header .btn-close {
            filter: brightness(0) invert(1);
            opacity: 1;
        }
        
        .modal-body {
            padding: 30px 25px;
        }
        
        .form-label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
        }
        
        .form-label i {
            margin-right: 8px;
            color: var(--primary-green);
        }
        
        .form-select, .form-control {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }
        
        .form-select:focus, .form-control:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 4px rgba(21, 87, 36, 0.1);
            outline: none;
        }
        
        .form-control:hover, .form-select:hover {
            border-color: var(--primary-light);
        }
        
        .modal-footer {
            padding: 20px 25px;
            background: #f8f9fa;
            border: none;
        }
        
        .modal-footer .btn {
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s;
        }
        
        .modal-footer .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.2);
        }
        
        /* Status Select Styling */
        .status-select-group {
            position: relative;
            margin-bottom: 20px;
        }
        
        .status-indicator {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            width: 12px;
            height: 12px;
            border-radius: 50%;
            pointer-events: none;
        }
        
        .status-indicator.pending {
            background: var(--warning-yellow);
            box-shadow: 0 0 10px rgba(255, 193, 7, 0.5);
        }
        
        .status-indicator.processing {
            background: var(--info-blue);
            box-shadow: 0 0 10px rgba(23, 162, 184, 0.5);
        }
        
        .status-indicator.shipped {
            background: #6f42c1;
            box-shadow: 0 0 10px rgba(111, 66, 193, 0.5);
        }
        
        .status-indicator.delivered {
            background: var(--success-green);
            box-shadow: 0 0 10px rgba(40, 167, 69, 0.5);
        }
        
        .status-indicator.cancelled {
            background: var(--danger-red);
            box-shadow: 0 0 10px rgba(220, 53, 69, 0.5);
        }
        
        /* Alert Styling */
        .alert {
            border-radius: 12px;
            border: none;
            padding: 15px 20px;
            font-weight: 500;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .alert i {
            margin-right: 10px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        /* Tracking Input Enhancement */
        .tracking-input-wrapper {
            position: relative;
        }

        .tracking-input-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-green);
        }

        .tracking-input-wrapper .form-control {
            padding-left: 40px;
        }

        /* Animation for modal */
        .modal.fade .modal-dialog {
            transform: scale(0.8) translateY(-50px);
            opacity: 0;
            transition: all 0.3s ease-out;
        }

        .modal.show .modal-dialog {
            transform: scale(1) translateY(0);
            opacity: 1;
        }
        
        @media (max-width: 768px) {
            .table thead th,
            .table tbody td {
                font-size: 0.8rem;
                padding: 8px 6px;
            }
            
            .btn-action {
                padding: 4px 8px;
                font-size: 0.75rem;
            }

            .modal-body {
                padding: 20px 15px;
            }

            .stats-value {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>

    <!-- Admin Header -->
    <div class="admin-header">
        <div class="container-fluid px-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h2 class="mb-1"><i class="fas fa-clipboard-list me-2"></i>Order Management</h2>
                    <small class="opacity-75">
                        <i class="fas fa-user-shield me-1"></i>Admin: <strong><?php echo htmlspecialchars($admin_name); ?></strong>
                    </small>
                </div>
                <div class="mt-3 mt-md-0">
                    <a href="reports.php" class="btn btn-warning me-2">
                        <i class="fas fa-chart-bar me-2"></i>Reports
                    </a>
                    <a href="admin_dashboard.php" class="btn btn-light">
                        <i class="fas fa-home me-2"></i>Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid px-4 mb-5">
        
        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success_msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i><?php echo $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_msg'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i><?php echo $_SESSION['error_msg']; unset($_SESSION['error_msg']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-label mb-1">TOTAL ORDERS</div>
                            <div class="stats-value"><?php echo number_format($stats['total_orders']); ?></div>
                        </div>
                        <div class="stats-icon bg-primary bg-opacity-10 text-primary">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card" style="border-left-color: #ffc107;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-label mb-1">PENDING ORDERS</div>
                            <div class="stats-value text-warning"><?php echo number_format($stats['pending'] + $stats['processing']); ?></div>
                        </div>
                        <div class="stats-icon bg-warning bg-opacity-10 text-warning">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card" style="border-left-color: #28a745;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-label mb-1">TOTAL REVENUE</div>
                            <div class="stats-value text-success">₹<?php echo number_format($stats['total_revenue'], 2); ?></div>
                        </div>
                        <div class="stats-icon bg-success bg-opacity-10 text-success">
                            <i class="fas fa-rupee-sign"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card" style="border-left-color: #17a2b8;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stats-label mb-1">DELIVERED</div>
                            <div class="stats-value text-info"><?php echo number_format($stats['delivered']); ?></div>
                        </div>
                        <div class="stats-icon bg-info bg-opacity-10 text-info">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-card">
            <form method="GET" class="row g-3">
                <div class="col-lg-3 col-md-4">
                    <label class="form-label"><i class="fas fa-filter me-2"></i>Order Status</label>
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="Pending" <?php echo $filter_status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Processing" <?php echo $filter_status === 'Processing' ? 'selected' : ''; ?>>Processing</option>
                        <option value="Shipped" <?php echo $filter_status === 'Shipped' ? 'selected' : ''; ?>>Shipped</option>
                        <option value="Delivered" <?php echo $filter_status === 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                        <option value="Cancelled" <?php echo $filter_status === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                
                <div class="col-lg-3 col-md-4">
                    <label class="form-label"><i class="fas fa-wallet me-2"></i>Payment Status</label>
                    <select name="payment" class="form-select" onchange="this.form.submit()">
                        <option value="all" <?php echo $filter_payment === 'all' ? 'selected' : ''; ?>>All Payments</option>
                        <option value="Pending" <?php echo $filter_payment === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Completed" <?php echo $filter_payment === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="Refunded" <?php echo $filter_payment === 'Refunded' ? 'selected' : ''; ?>>Refunded</option>
                    </select>
                </div>
                
                <div class="col-lg-4 col-md-4">
                    <label class="form-label"><i class="fas fa-search me-2"></i>Search Orders</label>
                    <input type="text" name="search" class="form-control" 
                           placeholder="Order ID, Customer Name, Phone..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="col-lg-2 col-md-12">
                    <label class="form-label d-none d-md-block">&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-2"></i>Search
                    </button>
                </div>
            </form>
        </div>

        <!-- Orders Table -->
        <div class="order-table">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Order Status</th>
                            <th>Delivery</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && $result->num_rows > 0): ?>
                            <?php while ($order = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><strong>#<?php echo $order['ord_id']; ?></strong></td>
                                    <td>
                                        <div><strong><?php echo htmlspecialchars($order['cname']); ?></strong></div>
                                        <small class="text-muted">
                                            <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($order['ph']); ?>
                                        </small>
                                    </td>
                                    <td><span class="badge bg-secondary badge-status"><?php echo $order['item_count']; ?> items</span></td>
                                    <td><strong>₹<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                    <td>
                                        <span class="badge badge-status <?php 
                                            echo $order['pstatus'] === 'Completed' ? 'bg-success' : 
                                                ($order['pstatus'] === 'Refunded' ? 'bg-danger' : 'bg-warning text-dark');
                                        ?>">
                                            <?php echo htmlspecialchars($order['pstatus']); ?>
                                        </span><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($order['pay_mode']); ?></small>
                                    </td>
                                    <td>
                                        <span class="badge badge-status <?php 
                                            echo $order['order_status'] === 'Delivered' ? 'bg-success' : 
                                                ($order['order_status'] === 'Cancelled' ? 'bg-danger' : 
                                                ($order['order_status'] === 'Processing' ? 'bg-info' : 'bg-warning text-dark'));
                                        ?>">
                                            <?php echo htmlspecialchars($order['order_status']); ?>
                                        </span>
                                    </td>
                                    <td><small><?php echo htmlspecialchars($order['delivery_status']); ?></small></td>
                                    <td><small><?php echo date('d M Y', strtotime($order['created_at'])); ?></small></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary btn-action" 
                                                onclick="viewOrder(<?php echo $order['ord_id']; ?>)" 
                                                title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($order['order_status'] !== 'Cancelled' && $order['order_status'] !== 'Delivered'): ?>
                                        <button class="btn btn-sm btn-success btn-action" 
                                                onclick="updateOrder(<?php echo $order['ord_id']; ?>, '<?php echo htmlspecialchars($order['order_status']); ?>', '<?php echo htmlspecialchars($order['delivery_status']); ?>', '<?php echo htmlspecialchars($order['tracking_status']); ?>')" 
                                                title="Update Status">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger btn-action" 
                                                onclick="cancelOrder(<?php echo $order['ord_id']; ?>)" 
                                                title="Cancel Order">
                                            <i class="fas fa-times"></i>
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9">
                                    <div class="empty-state">
                                        <i class="fas fa-inbox"></i>
                                        <h5>No Orders Found</h5>
                                        <p class="text-muted">Try adjusting your filters or search criteria</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Enhanced Update Order Modal -->
    <div class="modal fade" id="updateModal" tabindex="-1" aria-labelledby="updateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="updateModalLabel">
                        <i class="fas fa-edit me-2"></i>Update Order Status
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="updateForm">
                    <div class="modal-body">
                        <input type="hidden" name="order_id" id="update_order_id">
                        
                        <div class="status-select-group mb-4">
                            <label class="form-label">
                                <i class="fas fa-tasks"></i>
                                Order Status
                            </label>
                            <select name="order_status" id="update_order_status" class="form-select" required onchange="updateStatusIndicator('order')">
                                <option value="Pending">Pending</option>
                                <option value="Processing">Processing</option>
                                <option value="Shipped">Shipped</option>
                                <option value="Delivered">Delivered</option>
                            </select>
                            <span class="status-indicator pending" id="order-status-indicator"></span>
                        </div>
                        
                        <div class="status-select-group mb-4">
                            <label class="form-label">
                                <i class="fas fa-shipping-fast"></i>
                                Delivery Status
                            </label>
                            <select name="delivery_status" id="update_delivery_status" class="form-select" required onchange="updateStatusIndicator('delivery')">
                                <option value="Not Dispatched">Not Dispatched</option>
                                <option value="Dispatched">Dispatched</option>
                                <option value="In Transit">In Transit</option>
                                <option value="Out for Delivery">Out for Delivery</option>
                                <option value="Delivered">Delivered</option>
                            </select>
                            <span class="status-indicator pending" id="delivery-status-indicator"></span>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-map-marker-alt"></i>
                                Tracking Status / Notes
                            </label>
                            <div class="tracking-input-wrapper">
                                <i class="fas fa-comment-dots"></i>
                                <input type="text" 
                                       name="tracking_status" 
                                       id="update_tracking_status" 
                                       class="form-control" 
                                       placeholder="Enter tracking update or notes..." 
                                       required>
                            </div>
                            <small class="text-muted mt-1 d-block">
                                <i class="fas fa-info-circle me-1"></i>
                                Example: "Order dispatched from warehouse", "Out for delivery - ETA 2 hours"
                            </small>
                        </div>

                        <div class="alert alert-info mt-3">
                            <i class="fas fa-lightbulb me-2"></i>
                            <strong>Quick Tips:</strong>
                            <ul class="mb-0 mt-2" style="font-size: 0.85rem;">
                                <li>Update order status to "Delivered" to automatically mark payment as completed</li>
                                <li>Provide detailed tracking notes for better customer communication</li>
                            </ul>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>Cancel
                        </button>
                        <button type="submit" name="update_status" class="btn btn-success">
                            <i class="fas fa-save me-2"></i>Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Enhanced Cancel Order Confirmation Modal -->
    <div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger">
                    <h5 class="modal-title" id="cancelModalLabel">
                        <i class="fas fa-exclamation-triangle me-2"></i>Cancel Order
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="order_id" id="cancel_order_id">
                        <div class="alert alert-warning border-0">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Are you sure you want to cancel this order?</strong>
                        </div>
                        <p class="mb-2 fw-semibold">This action will:</p>
                        <ul class="mb-3">
                            <li><i class="fas fa-check-circle text-success me-2"></i>Restore product stock quantities</li>
                            <li><i class="fas fa-check-circle text-success me-2"></i>Mark payment status as "Refunded"</li>
                            <li><i class="fas fa-check-circle text-success me-2"></i>Update order status to "Cancelled"</li>
                            <li><i class="fas fa-check-circle text-success me-2"></i>Update tracking with cancellation notice</li>
                        </ul>
                        <div class="alert alert-danger border-0 mb-0">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <small><strong>Warning:</strong> This action cannot be undone!</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-arrow-left me-2"></i>Keep Order
                        </button>
                        <button type="submit" name="cancel_order" class="btn btn-danger">
                            <i class="fas fa-times-circle me-2"></i>Yes, Cancel Order
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Order Details Modal -->
    <div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header" style="background: linear-gradient(135deg, var(--info-blue), #117a8b);">
                    <h5 class="modal-title" id="viewModalLabel">
                        <i class="fas fa-receipt me-2"></i>Order Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="orderDetailsContent">
                        <div class="text-center py-5">
                            <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-3 text-muted">Loading order details...</p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // View order details
        function viewOrder(orderId) {
            const modal = new bootstrap.Modal(document.getElementById('viewModal'));
            modal.show();
            
            // Fetch order details via AJAX
            fetch(`get_order_details.php?order_id=${orderId}`)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('orderDetailsContent').innerHTML = data;
                })
                .catch(error => {
                    document.getElementById('orderDetailsContent').innerHTML = 
                        `<div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <strong>Error!</strong> Failed to load order details. Please try again.
                        </div>`;
                });
        }
        
        // Update order status
        function updateOrder(orderId, orderStatus, deliveryStatus, trackingStatus) {
            document.getElementById('update_order_id').value = orderId;
            document.getElementById('update_order_status').value = orderStatus;
            document.getElementById('update_delivery_status').value = deliveryStatus;
            document.getElementById('update_tracking_status').value = trackingStatus;
            
            // Update status indicators
            updateStatusIndicator('order');
            updateStatusIndicator('delivery');
            
            const modal = new bootstrap.Modal(document.getElementById('updateModal'));
            modal.show();
        }
        
        // Update status indicator color
        function updateStatusIndicator(type) {
            let select, indicator;
            
            if (type === 'order') {
                select = document.getElementById('update_order_status');
                indicator = document.getElementById('order-status-indicator');
            } else {
                select = document.getElementById('update_delivery_status');
                indicator = document.getElementById('delivery-status-indicator');
            }
            
            const value = select.value.toLowerCase();
            
            // Remove all classes
            indicator.className = 'status-indicator';
            
            // Add appropriate class based on status
            if (value.includes('pending') || value.includes('not')) {
                indicator.classList.add('pending');
            } else if (value.includes('processing') || value.includes('dispatched') || value.includes('transit')) {
                indicator.classList.add('processing');
            } else if (value.includes('shipped') || value.includes('out for delivery')) {
                indicator.classList.add('shipped');
            } else if (value.includes('delivered')) {
                indicator.classList.add('delivered');
            } else if (value.includes('cancelled')) {
                indicator.classList.add('cancelled');
            }
        }
        
        // Cancel order
        function cancelOrder(orderId) {
            document.getElementById('cancel_order_id').value = orderId;
            const modal = new bootstrap.Modal(document.getElementById('cancelModal'));
            modal.show();
        }
        
        // Auto-dismiss alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert-dismissible');
                alerts.forEach(alert => {
                    const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                    bsAlert.close();
                });
            }, 5000);
            
            // Initialize status indicators if modal is already open
            updateStatusIndicator('order');
            updateStatusIndicator('delivery');
        });

        // Form validation
        document.getElementById('updateForm').addEventListener('submit', function(e) {
            const trackingInput = document.getElementById('update_tracking_status');
            if (trackingInput.value.trim().length < 5) {
                e.preventDefault();
                trackingInput.classList.add('is-invalid');
                alert('Please provide a more detailed tracking status (at least 5 characters)');
                return false;
            }
            trackingInput.classList.remove('is-invalid');
        });
    </script>

</body>
</html>
<?php $conn->close(); ?>