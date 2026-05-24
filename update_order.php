<?php
// FILE: feedms/update_order.php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$admin_id   = $_SESSION['user_id'];
$admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id            = (int)$_POST['order_id'];
    $new_order_status    = $_POST['new_order_status'];
    $new_delivery_status = $_POST['new_delivery_status'];
    $new_tracking_status = $_POST['new_tracking_status'];

    $update_sql = "UPDATE orders SET order_status=?, delivery_status=?, tracking_status=?, updated_at=NOW() WHERE ord_id=?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("sssi", $new_order_status, $new_delivery_status, $new_tracking_status, $order_id);

    if ($stmt->execute()) {
        $_SESSION['success_msg'] = "Order #$order_id status updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Failed to update order status.";
    }
    $stmt->close();
    header("Location: update_order.php");
    exit();
}

// Handle order deletion
if (isset($_GET['delete'])) {
    $order_id = (int)$_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM order_items WHERE ord_id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM orders WHERE ord_id = ?");
    $stmt->bind_param("i", $order_id);
    if ($stmt->execute()) {
        $_SESSION['success_msg'] = "Order #$order_id deleted successfully!";
    } else {
        $_SESSION['error_msg'] = "Failed to delete order.";
    }
    $stmt->close();
    header("Location: update_order.php");
    exit();
}

// Pagination & filtering
$records_per_page = 12;
$page   = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

$where_conditions = [];
$params = [];
$types  = "";

$status_filter = "";
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $status_filter = $_GET['status'];
    if ($status_filter == 'pending') {
        $where_conditions[] = "o.order_status IN ('Pending', 'Processing')";
    } elseif ($status_filter == 'confirmed') {
        $where_conditions[] = "o.order_status = 'Confirmed'";
    } elseif ($status_filter == 'delivered') {
        $where_conditions[] = "o.delivery_status = 'Delivered'";
    } elseif ($status_filter == 'cancelled') {
        $where_conditions[] = "o.order_status = 'Cancelled'";
    } else {
        $where_conditions[] = "o.order_status = ?";
        $params[] = $status_filter;
        $types   .= "s";
    }
}

$search = "";
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search      = trim($_GET['search']);
    $search_term = "%$search%";
    $where_conditions[] = "(o.ord_id LIKE ? OR c.cname LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
    $types   .= "ss";
}

$where_clause = count($where_conditions) > 0 ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Count total records
$count_sql  = "SELECT COUNT(*) as total FROM orders o JOIN customers c ON o.cus_id = c.cus_id $where_clause";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) $count_stmt->bind_param($types, ...$params);
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages   = ceil($total_records / $records_per_page);
$count_stmt->close();

// Fetch orders
$sql = "SELECT o.ord_id, o.cus_id, o.pay_mode, o.status, o.total_amount,
               o.created_at, o.order_status, o.delivery_status, o.tracking_status,
               c.cname, c.ph, c.email, c.address
        FROM orders o
        JOIN customers c ON o.cus_id = c.cus_id
        $where_clause
        ORDER BY o.created_at DESC
        LIMIT ? OFFSET ?";

$params_with_limit   = $params;
$params_with_limit[] = $records_per_page;
$params_with_limit[] = $offset;
$types_with_limit    = $types . "ii";

$stmt = $conn->prepare($sql);
if (!empty($params_with_limit)) $stmt->bind_param($types_with_limit, ...$params_with_limit);
$stmt->execute();
$result = $stmt->get_result();

// Statistics
$stats_sql    = "SELECT COUNT(*) as total_orders,
    SUM(CASE WHEN order_status='Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN order_status='Confirmed' THEN 1 ELSE 0 END) as confirmed,
    SUM(CASE WHEN order_status='Processing' THEN 1 ELSE 0 END) as processing,
    SUM(CASE WHEN delivery_status='Delivered' THEN 1 ELSE 0 END) as delivered,
    SUM(CASE WHEN order_status='Cancelled' THEN 1 ELSE 0 END) as cancelled,
    IFNULL(SUM(total_amount), 0) as total_revenue
FROM orders";
$stats = $conn->query($stats_sql)->fetch_assoc();

function getStatusColor($status) {
    $s = strtolower($status ?? '');
    if (strpos($s, 'pending') !== false || strpos($s, 'processing') !== false) return 'warning';
    if (strpos($s, 'confirmed') !== false || strpos($s, 'dispatched') !== false) return 'info';
    if (strpos($s, 'delivered') !== false || strpos($s, 'completed') !== false) return 'success';
    if (strpos($s, 'cancelled') !== false || strpos($s, 'failed') !== false) return 'danger';
    return 'secondary';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management - SENGAM FEEDS Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --primary-light: #27ae60;
            --secondary-gold: #FFD700;
            --gradient-primary: linear-gradient(135deg, #155724 0%, #27ae60 100%);
            --gradient-success: linear-gradient(135deg, #27ae60, #229954);
            --gradient-warning: linear-gradient(135deg, #f39c12, #e67e22);
            --gradient-info:    linear-gradient(135deg, #3498db, #2980b9);
            --gradient-danger:  linear-gradient(135deg, #e74c3c, #c0392b);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            /* ✅ Pastel green background — matches all other pages */
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 40%, #e8f5e9 70%, #d5ebd6 100%);
            background-attachment: fixed;
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
        }

        /* ✅ Admin header — dark green (consistent with other admin pages) */
        .admin-header {
            background: var(--gradient-primary);
            color: white;
            padding: 30px 0;
            margin-bottom: 40px;
            box-shadow: 0 8px 30px rgba(21, 87, 36, 0.35);
            position: relative;
            overflow: hidden;
        }

        .admin-header::before {
            content: '';
            position: absolute;
            top: -50%; right: -10%;
            width: 500px; height: 500px;
            background: rgba(255,255,255,0.08);
            border-radius: 50%;
        }

        /* ✅ Stats cards — white with green-tinted shadows */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stats-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 8px 30px rgba(39, 174, 96, 0.10);
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }

        .stats-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 5px;
        }

        .stats-card.total::before     { background: var(--gradient-primary); }
        .stats-card.pending::before   { background: var(--gradient-warning); }
        .stats-card.confirmed::before { background: var(--gradient-info); }
        .stats-card.delivered::before { background: var(--gradient-success); }
        .stats-card.cancelled::before { background: var(--gradient-danger); }

        .stats-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 50px rgba(39, 174, 96, 0.18);
        }

        .stats-icon {
            width: 70px; height: 70px;
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem; color: white; margin-bottom: 15px;
        }

        .stats-card.total .stats-icon     { background: var(--gradient-primary); }
        .stats-card.pending .stats-icon   { background: var(--gradient-warning); }
        .stats-card.confirmed .stats-icon { background: var(--gradient-info); }
        .stats-card.delivered .stats-icon { background: var(--gradient-success); }
        .stats-card.cancelled .stats-icon { background: var(--gradient-danger); }

        .stats-number {
            font-size: 2.5rem; font-weight: 900;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stats-label {
            color: #6c757d; font-weight: 600;
            font-size: 0.95rem; text-transform: uppercase; letter-spacing: 1px;
        }

        /* ✅ Search/filter card */
        .search-filter-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 8px 30px rgba(39, 174, 96, 0.10);
            margin-bottom: 30px;
        }

        .filter-btn {
            padding: 12px 25px;
            border-radius: 30px;
            border: 2px solid #c8e6c9;
            background: white;
            color: #6c757d; font-weight: 600;
            transition: all 0.3s ease;
            margin: 5px; cursor: pointer;
            text-decoration: none; display: inline-block;
        }

        .filter-btn:hover,
        .filter-btn.active {
            background: var(--gradient-primary);
            border-color: transparent;
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(21, 87, 36, 0.25);
        }

        .search-box { position: relative; }

        .search-box input {
            padding: 15px 20px 15px 50px;
            border-radius: 25px;
            border: 2px solid #c8e6c9;
            background: #f4faf6;
            transition: all 0.3s;
        }

        .search-box input:focus {
            border-color: var(--primary-light);
            box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.15);
            background: white;
        }

        .search-box i { position: absolute; left: 20px; top: 50%; transform: translateY(-50%); color: #6c757d; }

        /* ✅ Order cards */
        .orders-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(500px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .order-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 8px 30px rgba(39, 174, 96, 0.10);
            transition: all 0.4s ease;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.6s ease forwards;
        }

        .order-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 5px;
            background: var(--gradient-primary);
        }

        .order-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 50px rgba(39, 174, 96, 0.20);
            border-color: var(--primary-light);
        }

        .order-header {
            display: flex; justify-content: space-between; align-items: center;
            padding-bottom: 20px;
            border-bottom: 2px solid #e8f5e9;
            margin-bottom: 20px;
        }

        .order-id {
            font-size: 1.5rem; font-weight: 900;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .order-date { color: #6c757d; font-size: 0.9rem; display: flex; align-items: center; gap: 5px; }

        .customer-info {
            background: #f4faf6;
            border-radius: 12px; padding: 15px; margin-bottom: 15px;
            border-left: 3px solid var(--primary-light);
        }

        .customer-name { font-weight: 700; color: #212529; font-size: 1.1rem; margin-bottom: 5px; }
        .customer-contact { color: #6c757d; font-size: 0.9rem; }

        .order-details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px; margin: 15px 0;
        }

        .detail-item {
            background: #f4faf6;
            padding: 12px; border-radius: 10px;
            border-left: 3px solid #c8e6c9;
        }

        .detail-label { font-size: 0.8rem; color: #6c757d; font-weight: 600; margin-bottom: 4px; text-transform: uppercase; }
        .detail-value { font-size: 1rem; font-weight: 700; color: #212529; }

        .order-amount {
            font-size: 2rem; font-weight: 900;
            background: var(--gradient-success);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .status-badge {
            padding: 8px 18px; border-radius: 25px;
            font-weight: 700; font-size: 0.85rem;
            text-transform: uppercase; letter-spacing: 0.5px;
        }

        .tracking-info {
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            padding: 15px; border-radius: 12px;
            margin: 15px 0; border-left: 4px solid var(--primary-light);
        }

        .tracking-status { font-weight: 700; color: var(--primary-green); font-size: 0.95rem; }

        .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 20px; }

        .btn-modern {
            padding: 10px 20px; border-radius: 25px;
            font-weight: 700; font-size: 0.9rem;
            transition: all 0.3s ease; border: none; cursor: pointer;
            text-decoration: none; display: inline-flex; align-items: center;
        }

        .btn-edit   { background: var(--gradient-info);    color: white; }
        .btn-view   { background: var(--gradient-success); color: white; }
        .btn-delete { background: var(--gradient-danger);  color: white; }

        .btn-modern:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            color: white;
        }

        /* Modal */
        .modal-header {
            background: var(--gradient-primary);
            color: white; border-radius: 15px 15px 0 0;
        }

        .modal-content { border-radius: 20px; border: none; }

        .modal .form-select {
            border: 2px solid #c8e6c9;
            border-radius: 10px; background: #f4faf6;
        }

        .modal .form-select:focus {
            border-color: var(--primary-light);
            box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.15);
        }

        /* Empty state */
        .empty-state {
            text-align: center; padding: 80px 20px;
            background: white; border-radius: 20px;
            box-shadow: 0 8px 30px rgba(39, 174, 96, 0.10);
        }

        .empty-state i {
            font-size: 5rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 20px; display: block;
        }

        /* Pagination */
        .pagination { justify-content: center; gap: 8px; }

        .page-link {
            border-radius: 12px;
            border: 2px solid #c8e6c9;
            color: var(--primary-green);
            font-weight: 700; padding: 10px 18px; margin: 0 4px;
        }

        .page-link:hover {
            background: var(--gradient-primary);
            color: white; border-color: transparent;
        }

        .page-item.active .page-link {
            background: var(--gradient-primary);
            border-color: transparent; color: white;
        }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: #e8f5e9; }
        ::-webkit-scrollbar-thumb {
            background: var(--gradient-primary);
            border-radius: 10px;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 768px) {
            .orders-grid { grid-template-columns: 1fr; }
            .order-details-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<!-- Admin Header -->
<div class="admin-header">
    <div class="container position-relative">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h1 class="mb-2 fw-bold">
                    <i class="fas fa-shopping-cart me-3"></i>Order Management Center
                </h1>
                <p class="mb-0 opacity-75">
                    <i class="fas fa-user-shield me-2"></i>
                    Logged in as: <strong><?php echo htmlspecialchars($admin_name); ?></strong>
                </p>
            </div>
            <div class="mt-3 mt-md-0">
                <a href="admin_home.php" class="btn btn-light me-2">
                    <i class="fas fa-arrow-left me-2"></i>Dashboard
                </a>
                <a href="logout.php" class="btn btn-danger">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container mb-5">

    <!-- Messages -->
    <?php
    if (isset($_SESSION['success_msg'])) {
        echo '<div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i>' . $_SESSION['success_msg'] . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        unset($_SESSION['success_msg']);
    }
    if (isset($_SESSION['error_msg'])) {
        echo '<div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-circle me-2"></i>' . $_SESSION['error_msg'] . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        unset($_SESSION['error_msg']);
    }
    ?>

    <!-- Statistics -->
    <div class="stats-container">
        <div class="stats-card total">
            <div class="stats-icon"><i class="fas fa-shopping-cart"></i></div>
            <div class="stats-number"><?php echo $stats['total_orders']; ?></div>
            <div class="stats-label">Total Orders</div>
            <div class="mt-2 text-muted small"><i class="fas fa-rupee-sign me-1"></i><?php echo number_format($stats['total_revenue'], 2); ?></div>
        </div>
        <div class="stats-card pending">
            <div class="stats-icon"><i class="fas fa-clock"></i></div>
            <div class="stats-number"><?php echo $stats['pending']; ?></div>
            <div class="stats-label">Pending</div>
            <div class="mt-2 text-muted small">Awaiting Processing</div>
        </div>
        <div class="stats-card confirmed">
            <div class="stats-icon"><i class="fas fa-check-circle"></i></div>
            <div class="stats-number"><?php echo $stats['confirmed']; ?></div>
            <div class="stats-label">Confirmed</div>
            <div class="mt-2 text-muted small">Being Processed</div>
        </div>
        <div class="stats-card delivered">
            <div class="stats-icon"><i class="fas fa-truck"></i></div>
            <div class="stats-number"><?php echo $stats['delivered']; ?></div>
            <div class="stats-label">Delivered</div>
            <div class="mt-2 text-muted small">Successfully Completed</div>
        </div>
        <div class="stats-card cancelled">
            <div class="stats-icon"><i class="fas fa-times-circle"></i></div>
            <div class="stats-number"><?php echo $stats['cancelled']; ?></div>
            <div class="stats-label">Cancelled</div>
            <div class="mt-2 text-muted small">Need Attention</div>
        </div>
    </div>

    <!-- Search and Filter -->
    <div class="search-filter-card">
        <h5 class="fw-bold mb-3"><i class="fas fa-filter me-2"></i>Filter & Search Orders</h5>

        <div class="row mb-3">
            <div class="col-12">
                <div class="d-flex flex-wrap">
                    <a href="update_order.php" class="filter-btn <?php echo empty($status_filter) ? 'active' : ''; ?>">
                        <i class="fas fa-th me-2"></i>All Orders
                    </a>
                    <a href="update_order.php?status=pending" class="filter-btn <?php echo $status_filter === 'pending' ? 'active' : ''; ?>">
                        <i class="fas fa-clock me-2"></i>Pending
                    </a>
                    <a href="update_order.php?status=confirmed" class="filter-btn <?php echo $status_filter === 'confirmed' ? 'active' : ''; ?>">
                        <i class="fas fa-check me-2"></i>Confirmed
                    </a>
                    <a href="update_order.php?status=delivered" class="filter-btn <?php echo $status_filter === 'delivered' ? 'active' : ''; ?>">
                        <i class="fas fa-truck me-2"></i>Delivered
                    </a>
                    <a href="update_order.php?status=cancelled" class="filter-btn <?php echo $status_filter === 'cancelled' ? 'active' : ''; ?>">
                        <i class="fas fa-times me-2"></i>Cancelled
                    </a>
                </div>
            </div>
        </div>

        <form method="GET" class="row g-3">
            <div class="col-md-10">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" class="form-control"
                           placeholder="Search by Order ID or Customer Name..."
                           value="<?php echo htmlspecialchars($search); ?>">
                    <?php if (!empty($status_filter)): ?>
                        <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn-modern btn-view w-100">
                    <i class="fas fa-search me-2"></i>Search
                </button>
            </div>
        </form>

        <?php if (!empty($search) || !empty($status_filter)): ?>
            <div class="mt-3">
                <small class="text-muted">
                    <i class="fas fa-info-circle me-1"></i>
                    Showing <strong><?php echo $total_records; ?></strong> result(s)
                    <?php if (!empty($search)): ?>
                        <span class="badge bg-success ms-2">Search: "<?php echo htmlspecialchars($search); ?>"</span>
                    <?php endif; ?>
                    <a href="update_order.php" class="btn btn-sm btn-outline-secondary ms-2">
                        <i class="fas fa-redo me-1"></i>Clear All
                    </a>
                </small>
            </div>
        <?php endif; ?>
    </div>

    <!-- Orders Grid -->
    <?php if ($result->num_rows > 0): ?>
        <div class="orders-grid">
            <?php while ($order = $result->fetch_assoc()): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <div class="order-id">#ORD-<?php echo str_pad($order['ord_id'], 5, '0', STR_PAD_LEFT); ?></div>
                            <div class="order-date">
                                <i class="fas fa-calendar"></i>
                                <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="status-badge bg-<?php echo getStatusColor($order['order_status']); ?>">
                                <?php echo htmlspecialchars($order['order_status']); ?>
                            </span>
                            <div class="order-amount mt-2">
                                ₹<?php echo number_format($order['total_amount'], 2); ?>
                            </div>
                        </div>
                    </div>

                    <div class="customer-info">
                        <div class="customer-name">
                            <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($order['cname']); ?>
                        </div>
                        <div class="customer-contact">
                            <i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($order['ph']); ?>
                            <?php if (!empty($order['email'])): ?>
                                <span class="ms-3"><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($order['email']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="tracking-info">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted d-block mb-1">TRACKING STATUS</small>
                                <div class="tracking-status">
                                    <i class="fas fa-shipping-fast me-2"></i>
                                    <?php echo htmlspecialchars($order['tracking_status']); ?>
                                </div>
                            </div>
                            <div class="text-end">
                                <small class="text-muted d-block mb-1">DELIVERY</small>
                                <span class="badge bg-<?php echo getStatusColor($order['delivery_status']); ?>">
                                    <?php echo htmlspecialchars($order['delivery_status']); ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="order-details-grid">
                        <div class="detail-item">
                            <div class="detail-label"><i class="fas fa-credit-card me-1"></i>Payment Mode</div>
                            <div class="detail-value"><?php echo htmlspecialchars($order['pay_mode']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label"><i class="fas fa-map-marker-alt me-1"></i>Delivery Address</div>
                            <div class="detail-value" style="font-size:0.85rem;">
                                <?php echo htmlspecialchars(substr($order['address'], 0, 35)) . '...'; ?>
                            </div>
                        </div>
                    </div>

                    <div class="action-buttons">
                        <button type="button" class="btn-modern btn-edit"
                                data-bs-toggle="modal"
                                data-bs-target="#updateModal"
                                data-order-id="<?php echo $order['ord_id']; ?>"
                                data-order-status="<?php echo htmlspecialchars($order['order_status']); ?>"
                                data-delivery-status="<?php echo htmlspecialchars($order['delivery_status']); ?>"
                                data-tracking-status="<?php echo htmlspecialchars($order['tracking_status']); ?>">
                            <i class="fas fa-edit me-2"></i>Update Status
                        </button>

                        <a href="order_details_admin.php?order_id=<?php echo $order['ord_id']; ?>"
                           class="btn-modern btn-view">
                            <i class="fas fa-eye me-2"></i>View Details
                        </a>

                        <button onclick="deleteOrder(<?php echo $order['ord_id']; ?>)"
                                class="btn-modern btn-delete">
                            <i class="fas fa-trash me-2"></i>Delete
                        </button>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <nav class="mt-5">
                <ul class="pagination">
                    <?php
                    $qp = [];
                    if (!empty($search)) $qp[] = "search=" . urlencode($search);
                    if (!empty($status_filter)) $qp[] = "status=" . urlencode($status_filter);
                    $qs = !empty($qp) ? '&' . implode('&', $qp) : '';

                    if ($page > 1) echo '<li class="page-item"><a class="page-link" href="?page=' . ($page-1) . $qs . '"><i class="fas fa-chevron-left"></i></a></li>';

                    for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++) {
                        echo '<li class="page-item ' . ($i==$page?'active':'') . '"><a class="page-link" href="?page=' . $i . $qs . '">' . $i . '</a></li>';
                    }

                    if ($page < $total_pages) echo '<li class="page-item"><a class="page-link" href="?page=' . ($page+1) . $qs . '"><i class="fas fa-chevron-right"></i></a></li>';
                    ?>
                </ul>
                <div class="text-center mt-3">
                    <small class="text-muted">
                        Showing <?php echo $offset+1; ?> to <?php echo min($offset+$records_per_page, $total_records); ?> of <?php echo $total_records; ?> orders
                    </small>
                </div>
            </nav>
        <?php endif; ?>

    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-box-open"></i>
            <h3 class="fw-bold mb-3">No Orders Found</h3>
            <p class="text-muted mb-4">
                <?php if (!empty($search)): ?>
                    No orders match your search "<?php echo htmlspecialchars($search); ?>"
                <?php elseif (!empty($status_filter)): ?>
                    No <?php echo htmlspecialchars($status_filter); ?> orders found.
                <?php else: ?>
                    No orders have been placed yet.
                <?php endif; ?>
            </p>
            <a href="update_order.php" class="btn-modern btn-view">
                <i class="fas fa-redo me-2"></i>Show All Orders
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- Update Status Modal -->
<div class="modal fade" id="updateModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-edit me-2"></i>Update Order Status
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="order_id" id="modal-order-id">

                    <div class="alert alert-success" style="background:#d4edda;border:1px solid #c3e6cb;color:#155724;">
                        <i class="fas fa-info-circle me-2"></i>
                        Update the order status to keep customers informed about their order progress.
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Order Status</label>
                            <select name="new_order_status" id="modal-order-status" class="form-select" required>
                                <option value="Pending">📋 Pending</option>
                                <option value="Processing">⚙️ Processing</option>
                                <option value="Confirmed">✅ Confirmed</option>
                                <option value="Cancelled">❌ Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Delivery Status</label>
                            <select name="new_delivery_status" id="modal-delivery-status" class="form-select" required>
                                <option value="Not Dispatched">📦 Not Dispatched</option>
                                <option value="Dispatched">🚚 Dispatched</option>
                                <option value="In Transit">🛣️ In Transit</option>
                                <option value="Out for Delivery">🚛 Out for Delivery</option>
                                <option value="Delivered">✅ Delivered</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Tracking Status</label>
                            <select name="new_tracking_status" id="modal-tracking-status" class="form-select" required>
                                <option value="Order Received">📝 Order Received</option>
                                <option value="Processing">⚙️ Processing</option>
                                <option value="Dispatched">📦 Dispatched</option>
                                <option value="In Transit">🚚 In Transit</option>
                                <option value="Out for Delivery">🚛 Out for Delivery</option>
                                <option value="Delivered">✅ Delivered</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_status" class="btn-modern btn-view">
                        <i class="fas fa-check me-2"></i>Update Status
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Populate modal
    document.getElementById('updateModal').addEventListener('show.bs.modal', function(event) {
        const btn = event.relatedTarget;
        document.getElementById('modal-order-id').value        = btn.getAttribute('data-order-id');
        document.getElementById('modal-order-status').value    = btn.getAttribute('data-order-status');
        document.getElementById('modal-delivery-status').value = btn.getAttribute('data-delivery-status');
        document.getElementById('modal-tracking-status').value = btn.getAttribute('data-tracking-status');
    });

    function deleteOrder(orderId) {
        if (confirm('⚠️ Are you sure you want to delete Order #' + orderId + '?\n\nThis action cannot be undone!')) {
            window.location.href = 'update_order.php?delete=' + orderId;
        }
    }

    // Auto-dismiss alerts after 5s
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(a => {
            try { new bootstrap.Alert(a).close(); } catch(e) {}
        });
    }, 5000);
</script>
</body>
</html>
<?php
$stmt->close();
$conn->close();
?>