<?php
// FILE: feedms/update_order.php
// Admin/Staff page to view and update order status - CORRECTED & ENHANCED VERSION

session_start();
require_once 'config.php';

// Check if user is logged in and has proper role (admin, staff, or manager)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'staff', 'manager'])) {
    $_SESSION['error_msg'] = "Access denied. Admin, Staff, or Manager privileges required.";
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : (isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin');
$user_role = $_SESSION['role'];

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['new_status'];
    
    // Validate status
    $valid_statuses = ['Pending', 'Processing', 'Confirmed', 'Packed', 'Shipped', 'Delivered', 'Cancelled'];
    if (in_array($new_status, $valid_statuses)) {
        $update_sql = "UPDATE orders SET order_status = ?, tracking_status = ? WHERE ord_id = ?";
        $stmt = $conn->prepare($update_sql);
        
        // Set tracking status based on order status
        $tracking_status = $new_status;
        if ($new_status == 'Shipped') {
            $tracking_status = 'Order Received and Being Processed';
        } elseif ($new_status == 'Delivered') {
            $tracking_status = 'Order Received and Being Processed';
            // Also update delivery status
            $delivery_update = "UPDATE orders SET delivery_status = 'Delivered' WHERE ord_id = ?";
            $delivery_stmt = $conn->prepare($delivery_update);
            $delivery_stmt->bind_param("i", $order_id);
            $delivery_stmt->execute();
            $delivery_stmt->close();
        }
        
        $stmt->bind_param("ssi", $new_status, $tracking_status, $order_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_msg'] = "Order #$order_id status updated to <strong>$new_status</strong> successfully!";
        } else {
            $_SESSION['error_msg'] = "Failed to update order status: " . $conn->error;
        }
        $stmt->close();
    } else {
        $_SESSION['error_msg'] = "Invalid status selected.";
    }
    
    header("Location: update_order.php");
    exit();
}

// Handle order deletion
if (isset($_GET['delete'])) {
    $order_id = (int)$_GET['delete'];
    
    // Delete order (payment records should cascade delete if foreign keys are set)
    $delete_order = "DELETE FROM orders WHERE ord_id = ?";
    $stmt = $conn->prepare($delete_order);
    $stmt->bind_param("i", $order_id);
    
    if ($stmt->execute()) {
        $_SESSION['success_msg'] = "Order #$order_id deleted successfully!";
    } else {
        $_SESSION['error_msg'] = "Failed to delete order: " . $conn->error;
    }
    $stmt->close();
    
    header("Location: update_order.php");
    exit();
}

// Pagination and filtering
$records_per_page = 15;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $records_per_page;

// Filter by status
$status_filter = "";
$where_clause = "";
$params = [];
$types = "";

if (isset($_GET['status']) && !empty($_GET['status'])) {
    $status_filter = $_GET['status'];
    $where_clause = "WHERE o.order_status = ?";
    $params[] = $status_filter;
    $types = "s";
}

// Search by order ID or customer name
$search = "";
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search = trim($_GET['search']);
    $search_term = "%$search%";
    
    if (empty($where_clause)) {
        $where_clause = "WHERE (o.ord_id LIKE ? OR c.cname LIKE ?)";
    } else {
        $where_clause .= " AND (o.ord_id LIKE ? OR c.cname LIKE ?)";
    }
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

// Count total records
$count_sql = "SELECT COUNT(*) as total 
              FROM orders o 
              JOIN customers c ON o.cus_id = c.cus_id 
              $where_clause";

if (!empty($params)) {
    $count_stmt = $conn->prepare($count_sql);
    $count_stmt->bind_param($types, ...$params);
    $count_stmt->execute();
    $total_records = $count_stmt->get_result()->fetch_assoc()['total'];
    $count_stmt->close();
} else {
    $total_records = $conn->query($count_sql)->fetch_assoc()['total'];
}

$total_pages = ceil($total_records / $records_per_page);

// Fetch orders with customer details
$sql = "SELECT o.ord_id, o.cus_id, o.pay_mode, o.status, o.order_status, 
               o.delivery_status, o.tracking_status, o.total_amount, o.created_at,
               c.cus_id, c.cname, c.ph, c.email, c.address
        FROM orders o
        JOIN customers c ON o.cus_id = c.cus_id
        $where_clause
        ORDER BY o.created_at DESC
        LIMIT ? OFFSET ?";

$params[] = $records_per_page;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Get statistics
$total_orders = $conn->query("SELECT COUNT(*) as total FROM orders")->fetch_assoc()['total'];
$pending = $conn->query("SELECT COUNT(*) as total FROM orders WHERE order_status IN ('Pending', 'Processing')")->fetch_assoc()['total'];
$confirmed = $conn->query("SELECT COUNT(*) as total FROM orders WHERE order_status = 'Confirmed'")->fetch_assoc()['total'];
$packed = $conn->query("SELECT COUNT(*) as total FROM orders WHERE order_status = 'Packed'")->fetch_assoc()['total'];
$shipped = $conn->query("SELECT COUNT(*) as total FROM orders WHERE order_status = 'Shipped'")->fetch_assoc()['total'];
$delivered = $conn->query("SELECT COUNT(*) as total FROM orders WHERE delivery_status = 'Delivered'")->fetch_assoc()['total'];
$cancelled = $conn->query("SELECT COUNT(*) as total FROM orders WHERE order_status = 'Cancelled'")->fetch_assoc()['total'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Orders - SENGAM FEEDS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --secondary-gold: #FFD700;
        }
        
        body {
            background-color: #f4f6f9;
            font-family: 'Inter', sans-serif;
        }
        
        .admin-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, #0c3e1b 100%);
            color: white;
            padding: 25px 0;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .stats-card {
            border: none;
            border-radius: 12px;
            border-left: 5px solid var(--primary-green);
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            background: white;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .stats-icon {
            font-size: 2.5rem;
            opacity: 0.2;
        }
        
        .table-card {
            box-shadow: 0 0 25px rgba(0,0,0,0.08);
            border-radius: 12px;
            overflow: hidden;
            background: white;
        }
        
        .table thead {
            background: linear-gradient(135deg, var(--primary-green), #1a7431);
            color: white;
        }
        
        .table tbody tr {
            transition: background-color 0.2s;
        }
        
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        
        .status-badge {
            font-size: 0.8rem;
            padding: 6px 14px;
            font-weight: 600;
            border-radius: 20px;
        }
        
        .status-pending { background: linear-gradient(135deg, #fff3cd, #ffe69c); color: #856404; }
        .status-processing { background: linear-gradient(135deg, #cfe2ff, #9ec5fe); color: #084298; }
        .status-confirmed { background: linear-gradient(135deg, #cce5ff, #99caff); color: #004085; }
        .status-packed { background: linear-gradient(135deg, #e7f3ff, #c5dbff); color: #0a58ca; }
        .status-shipped { background: linear-gradient(135deg, #d1ecf1, #bee5eb); color: #0c5460; }
        .status-delivered { background: linear-gradient(135deg, #d4edda, #c3e6cb); color: #155724; }
        .status-cancelled { background: linear-gradient(135deg, #f8d7da, #f5c6cb); color: #721c24; }
        
        .action-btn {
            font-size: 0.875rem;
            padding: 6px 12px;
            border-radius: 6px;
            transition: all 0.2s;
        }
        
        .action-btn:hover {
            transform: scale(1.05);
        }
        
        .search-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--primary-green), #1a7431);
            color: white;
        }
        
        .filter-badge {
            background-color: var(--secondary-gold);
            color: var(--primary-green);
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 600;
        }
    </style>
</head>
<body>

    <!-- Admin Header -->
    <div class="admin-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h2 class="mb-1">
                        <i class="fas fa-shopping-cart me-2"></i>Order Management
                    </h2>
                    <small class="opacity-75">
                        <i class="fas fa-user-shield me-1"></i>
                        Logged in as: <strong><?php echo htmlspecialchars($user_name); ?></strong>
                        <span class="badge bg-warning text-dark ms-2"><?php echo ucfirst($user_role); ?></span>
                    </small>
                </div>
                <div class="mt-3 mt-md-0">
                    <a href="dashboard.php" class="btn btn-light me-2">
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
        
        <!-- Display Messages -->
        <?php
        if (isset($_SESSION['success_msg'])) {
            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
            echo '<i class="fas fa-check-circle me-2"></i>' . $_SESSION['success_msg'];
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
            echo '</div>';
            unset($_SESSION['success_msg']);
        }
        
        if (isset($_SESSION['error_msg'])) {
            echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
            echo '<i class="fas fa-exclamation-circle me-2"></i>' . $_SESSION['error_msg'];
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
            echo '</div>';
            unset($_SESSION['error_msg']);
        }
        ?>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-2 col-md-4 col-6 mb-3">
                <div class="card stats-card">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted text-uppercase" style="font-size: 0.7rem;">Total</small>
                                <h4 class="mb-0 fw-bold"><?php echo $total_orders; ?></h4>
                            </div>
                            <i class="fas fa-boxes stats-icon text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-2 col-md-4 col-6 mb-3">
                <div class="card stats-card" style="border-left-color: #856404;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted text-uppercase" style="font-size: 0.7rem;">Pending</small>
                                <h4 class="mb-0 fw-bold text-warning"><?php echo $pending; ?></h4>
                            </div>
                            <i class="fas fa-clock stats-icon" style="color: #856404;"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-2 col-md-4 col-6 mb-3">
                <div class="card stats-card" style="border-left-color: #004085;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted text-uppercase" style="font-size: 0.7rem;">Confirmed</small>
                                <h4 class="mb-0 fw-bold text-primary"><?php echo $confirmed; ?></h4>
                            </div>
                            <i class="fas fa-check-circle stats-icon" style="color: #004085;"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-2 col-md-4 col-6 mb-3">
                <div class="card stats-card" style="border-left-color: #0a58ca;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted text-uppercase" style="font-size: 0.7rem;">Packed</small>
                                <h4 class="mb-0 fw-bold" style="color: #0a58ca;"><?php echo $packed; ?></h4>
                            </div>
                            <i class="fas fa-box stats-icon" style="color: #0a58ca;"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-2 col-md-4 col-6 mb-3">
                <div class="card stats-card" style="border-left-color: #0c5460;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted text-uppercase" style="font-size: 0.7rem;">Shipped</small>
                                <h4 class="mb-0 fw-bold text-info"><?php echo $shipped; ?></h4>
                            </div>
                            <i class="fas fa-truck stats-icon" style="color: #0c5460;"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-2 col-md-4 col-6 mb-3">
                <div class="card stats-card" style="border-left-color: #28a745;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted text-uppercase" style="font-size: 0.7rem;">Delivered</small>
                                <h4 class="mb-0 fw-bold text-success"><?php echo $delivered; ?></h4>
                            </div>
                            <i class="fas fa-check-double stats-icon text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search and Filter -->
        <div class="card search-card mb-4">
            <div class="card-body">
                <form method="GET" action="update_order.php" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">
                            <i class="fas fa-search me-1"></i>Search Orders
                        </label>
                        <input type="text" name="search" class="form-control" 
                               placeholder="Order ID or Customer Name..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label fw-bold">
                            <i class="fas fa-filter me-1"></i>Filter by Status
                        </label>
                        <select name="status" class="form-select">
                            <option value="">All Status</option>
                            <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="Processing" <?php echo $status_filter === 'Processing' ? 'selected' : ''; ?>>Processing</option>
                            <option value="Confirmed" <?php echo $status_filter === 'Confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="Packed" <?php echo $status_filter === 'Packed' ? 'selected' : ''; ?>>Packed</option>
                            <option value="Shipped" <?php echo $status_filter === 'Shipped' ? 'selected' : ''; ?>>Shipped</option>
                            <option value="Delivered" <?php echo $status_filter === 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                            <option value="Cancelled" <?php echo $status_filter === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fas fa-search me-1"></i>Search
                        </button>
                    </div>
                    
                    <div class="col-md-3">
                        <a href="update_order.php" class="btn btn-outline-secondary w-100">
                            <i class="fas fa-redo me-1"></i>Reset Filters
                        </a>
                    </div>
                </form>
                
                <?php if (!empty($search) || !empty($status_filter)): ?>
                    <div class="mt-3">
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            Showing <?php echo $total_records; ?> result(s)
                            <?php if (!empty($search)): ?>
                                <span class="filter-badge ms-2">Search: "<?php echo htmlspecialchars($search); ?>"</span>
                            <?php endif; ?>
                            <?php if (!empty($status_filter)): ?>
                                <span class="filter-badge ms-2">Status: <?php echo $status_filter; ?></span>
                            <?php endif; ?>
                        </small>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Orders Table -->
        <div class="table-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 80px;">Order ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Order Status</th>
                            <th>Delivery</th>
                            <th>Date</th>
                            <th style="width: 200px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($result->num_rows > 0) {
                            while ($row = $result->fetch_assoc()) {
                                $status_class = 'status-' . strtolower(str_replace(' ', '', $row['order_status']));
                                
                                echo "<tr>";
                                echo "<td class='fw-bold'>#" . $row['ord_id'] . "</td>";
                                echo "<td>";
                                echo "<strong>" . htmlspecialchars($row['cname']) . "</strong><br>";
                                echo "<small class='text-muted'><i class='fas fa-phone me-1'></i>" . htmlspecialchars($row['ph']) . "</small>";
                                echo "</td>";
                                echo "<td class='fw-bold'>₹" . number_format($row['total_amount'], 2) . "</td>";
                                echo "<td><small>" . htmlspecialchars($row['pay_mode']) . "</small></td>";
                                echo "<td><span class='status-badge $status_class'>" . htmlspecialchars($row['order_status']) . "</span></td>";
                                echo "<td><small class='text-muted'>" . htmlspecialchars($row['delivery_status']) . "</small></td>";
                                echo "<td><small>" . date('d-M-Y', strtotime($row['created_at'])) . "</small></td>";
                                echo "<td>";
                                
                                // Update Status Button
                                echo "<button type='button' class='btn btn-sm btn-primary action-btn me-1' ";
                                echo "data-bs-toggle='modal' data-bs-target='#updateModal' ";
                                echo "data-order-id='" . $row['ord_id'] . "' ";
                                echo "data-current-status='" . htmlspecialchars($row['order_status']) . "' ";
                                echo "title='Update Status'>";
                                echo "<i class='fas fa-edit'></i></button>";
                                
                                // View Details
                                echo "<a href='order_details.php?order_id=" . $row['ord_id'] . "' class='btn btn-sm btn-info action-btn me-1' title='View Details'>";
                                echo "<i class='fas fa-eye'></i></a>";
                                
                                // Delete
                                echo "<a href='update_order.php?delete=" . $row['ord_id'] . "' class='btn btn-sm btn-danger action-btn' ";
                                echo "title='Delete' onclick='return confirm(\"Delete order #" . $row['ord_id'] . "? This action cannot be undone.\")'>";
                                echo "<i class='fas fa-trash'></i></a>";
                                
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='8' class='text-center py-5'>";
                            echo "<i class='fas fa-inbox fa-4x text-muted mb-3 d-block'></i>";
                            echo "<h5 class='text-muted'>No orders found</h5>";
                            if (!empty($search) || !empty($status_filter)) {
                                echo "<p class='text-muted'>Try adjusting your filters</p>";
                            }
                            echo "</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="card-footer bg-light">
                    <nav>
                        <ul class="pagination pagination-sm justify-content-center mb-0">
                            <?php
                            $query_params = [];
                            if (!empty($search)) $query_params[] = "search=" . urlencode($search);
                            if (!empty($status_filter)) $query_params[] = "status=" . urlencode($status_filter);
                            $query_string = !empty($query_params) ? '&' . implode('&', $query_params) : '';
                            
                            if ($page > 1) {
                                echo '<li class="page-item"><a class="page-link" href="?page=' . ($page - 1) . $query_string . '"><i class="fas fa-chevron-left"></i></a></li>';
                            }
                            
                            for ($i = 1; $i <= $total_pages; $i++) {
                                $active = $i == $page ? 'active' : '';
                                echo '<li class="page-item ' . $active . '"><a class="page-link" href="?page=' . $i . $query_string . '">' . $i . '</a></li>';
                            }
                            
                            if ($page < $total_pages) {
                                echo '<li class="page-item"><a class="page-link" href="?page=' . ($page + 1) . $query_string . '"><i class="fas fa-chevron-right"></i></a></li>';
                            }
                            ?>
                        </ul>
                    </nav>
                    <div class="text-center mt-2">
                        <small class="text-muted">
                            Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $records_per_page, $total_records); ?> of <?php echo $total_records; ?> entries
                        </small>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Update Order Status</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="order_id" id="modal-order-id">
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Order ID</label>
                            <input type="text" class="form-control" id="modal-order-display" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Current Status</label>
                            <input type="text" class="form-control" id="modal-current-status" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">New Status <span class="text-danger">*</span></label>
                            <select name="new_status" class="form-select form-select-lg" required>
                                <option value="">-- Select New Status --</option>
                                <option value="Pending">⏳ Pending</option>
                                <option value="Processing">⚙️ Processing</option>
                                <option value="Confirmed">✅ Confirmed</option>
                                <option value="Packed">📦 Packed</option>
                                <option value="Shipped">🚚 Shipped</option>
                                <option value="Delivered">🏠 Delivered</option>
                                <option value="Cancelled">❌ Cancelled</option>
                            </select>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Note:</strong> Updating the order status will also update the tracking information visible to customers.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_status" class="btn btn-success">
                            <i class="fas fa-check me-2"></i>Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Populate modal with order data
        const updateModal = document.getElementById('updateModal');
        if (updateModal) {
            updateModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                const orderId = button.getAttribute('data-order-id');
                const currentStatus = button.getAttribute('data-current-status');
                
                document.getElementById('modal-order-id').value = orderId;
                document.getElementById('modal-order-display').value = '#' + orderId;
                document.getElementById('modal-current-status').value = currentStatus;
            });
        }
        
        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>
                          
<?php 
$stmt->close();
$conn->close(); 
?>