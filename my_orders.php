<?php
// FILE: feedms/my_orders.php
// Customer Order History with Tracking

session_start();
require_once 'db_connect.php';

// Check if customer is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: customer_login.php?error=unauthorized");
    exit();
}

$customer_id = $_SESSION['user_id'];
$customer_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Customer';

// Get filter parameters
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build SQL query based on filters
$sql = "SELECT 
    o.ord_id,
    o.cus_id,
    o.pay_mode,
    o.status,
    o.total_amount,
    o.created_at,
    o.order_status,
    o.delivery_status,
    o.tracking_status,
    c.cname,
    c.ph,
    c.address
FROM orders o
JOIN customers c ON o.cus_id = c.cus_id
WHERE o.cus_id = ?";

// Add status filter
if ($filter_status != 'all') {
    if ($filter_status == 'pending') {
        $sql .= " AND o.order_status IN ('Pending', 'Processing')";
    } elseif ($filter_status == 'confirmed') {
        $sql .= " AND o.order_status = 'Confirmed'";
    } elseif ($filter_status == 'delivered') {
        $sql .= " AND o.delivery_status = 'Delivered'";
    } elseif ($filter_status == 'cancelled') {
        $sql .= " AND o.order_status = 'Cancelled'";
    }
}

// Add search filter
if (!empty($search_query)) {
    $sql .= " AND (o.ord_id LIKE ? OR o.tracking_status LIKE ?)";
}

$sql .= " ORDER BY o.created_at DESC";

// Prepare and execute query
$stmt = $conn->prepare($sql);

if (!empty($search_query)) {
    $search_param = "%{$search_query}%";
    $stmt->bind_param("iss", $customer_id, $search_param, $search_param);
} else {
    $stmt->bind_param("i", $customer_id);
}

$stmt->execute();
$orders_result = $stmt->get_result();

// Get order statistics
$stats_sql = "SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN order_status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN order_status = 'Confirmed' THEN 1 ELSE 0 END) as confirmed,
    SUM(CASE WHEN delivery_status = 'Delivered' THEN 1 ELSE 0 END) as delivered,
    SUM(CASE WHEN order_status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled,
    IFNULL(SUM(total_amount), 0) as total_spent
FROM orders 
WHERE cus_id = ?";
$stats_stmt = $conn->prepare($stats_sql);
$stats_stmt->bind_param("i", $customer_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();
$stats_stmt->close();

// Function to get status color
function getStatusColor($status) {
    $status = strtolower($status);
    if (strpos($status, 'pending') !== false || strpos($status, 'processing') !== false) {
        return 'warning';
    } elseif (strpos($status, 'confirmed') !== false || strpos($status, 'dispatched') !== false) {
        return 'info';
    } elseif (strpos($status, 'delivered') !== false || strpos($status, 'completed') !== false) {
        return 'success';
    } elseif (strpos($status, 'cancelled') !== false || strpos($status, 'failed') !== false) {
        return 'danger';
    }
    return 'secondary';
}

// Function to get tracking progress percentage
function getTrackingProgress($tracking_status, $delivery_status) {
    $tracking_lower = strtolower($tracking_status);
    if (strpos($tracking_lower, 'delivered') !== false || $delivery_status == 'Delivered') {
        return 100;
    } elseif (strpos($tracking_lower, 'transit') !== false || strpos($tracking_lower, 'shipped') !== false) {
        return 66;
    } elseif (strpos($tracking_lower, 'dispatched') !== false || strpos($tracking_lower, 'processing') !== false) {
        return 33;
    }
    return 10;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    
    <style>
        :root {
            --primary-green: #27ae60;
            --primary-dark: #229954;
            --secondary-gold: #FFD700;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 40px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }

        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border-left: 5px solid;
            margin-bottom: 20px;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }

        .stats-card.total { border-left-color: #667eea; }
        .stats-card.pending { border-left-color: #f39c12; }
        .stats-card.confirmed { border-left-color: #3498db; }
        .stats-card.delivered { border-left-color: #27ae60; }

        .stats-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
            margin-bottom: 15px;
        }

        .stats-card.total .stats-icon { background: linear-gradient(135deg, #667eea, #764ba2); }
        .stats-card.pending .stats-icon { background: linear-gradient(135deg, #f39c12, #e67e22); }
        .stats-card.confirmed .stats-icon { background: linear-gradient(135deg, #3498db, #2980b9); }
        .stats-card.delivered .stats-icon { background: linear-gradient(135deg, #27ae60, #229954); }

        .stats-number {
            font-size: 2rem;
            font-weight: 900;
            color: #212529;
        }

        .stats-label {
            color: #6c757d;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
        }

        .filter-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }

        .filter-btn {
            padding: 10px 20px;
            border-radius: 25px;
            border: 2px solid #e9ecef;
            background: white;
            color: #6c757d;
            font-weight: 600;
            transition: all 0.3s ease;
            margin: 5px;
        }

        .filter-btn:hover,
        .filter-btn.active {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-dark));
            color: white;
            border-color: var(--primary-green);
            transform: translateY(-2px);
        }

        .order-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .order-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
            border-color: var(--primary-green);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f3f5;
            margin-bottom: 20px;
        }

        .order-id {
            font-size: 1.3rem;
            font-weight: 800;
            color: var(--primary-green);
        }

        .order-date {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .tracking-progress {
            background: #e9ecef;
            height: 8px;
            border-radius: 10px;
            overflow: hidden;
            margin: 20px 0;
        }

        .tracking-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-green), #2ecc71);
            transition: width 0.5s ease;
        }

        .tracking-steps {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
        }

        .tracking-step {
            text-align: center;
            flex: 1;
            position: relative;
        }

        .tracking-step-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e9ecef;
            color: #6c757d;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 8px;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }

        .tracking-step.active .tracking-step-icon {
            background: linear-gradient(135deg, var(--primary-green), #2ecc71);
            color: white;
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
        }

        .tracking-step-label {
            font-size: 0.75rem;
            color: #6c757d;
            font-weight: 600;
        }

        .tracking-step.active .tracking-step-label {
            color: var(--primary-green);
            font-weight: 700;
        }

        .order-details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .detail-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 12px;
        }

        .detail-label {
            font-size: 0.85rem;
            color: #6c757d;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .detail-value {
            font-size: 1.1rem;
            font-weight: 700;
            color: #212529;
        }

        .order-amount {
            font-size: 1.8rem;
            font-weight: 900;
            color: var(--primary-green);
        }

        .badge-custom {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.85rem;
            text-transform: uppercase;
        }

        .btn-track {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-dark));
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 25px;
            font-weight: 700;
            transition: all 0.3s ease;
        }

        .btn-track:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(39, 174, 96, 0.3);
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .empty-state i {
            font-size: 5rem;
            color: #e9ecef;
            margin-bottom: 20px;
        }

        .search-box {
            position: relative;
        }

        .search-box input {
            padding-left: 45px;
            border-radius: 25px;
            border: 2px solid #e9ecef;
        }

        .search-box i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .order-card {
            animation: fadeInUp 0.6s ease forwards;
            opacity: 0;
        }

        .order-card:nth-child(1) { animation-delay: 0.1s; }
        .order-card:nth-child(2) { animation-delay: 0.2s; }
        .order-card:nth-child(3) { animation-delay: 0.3s; }
        .order-card:nth-child(4) { animation-delay: 0.4s; }
    </style>
</head>
<body>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1 class="mb-2"><i class="fas fa-box me-3"></i>My Orders</h1>
                    <p class="mb-0 opacity-75">Track and manage your feed orders</p>
                </div>
                <div class="mt-3 mt-md-0">
                    <a href="products.php" class="btn btn-light me-2">
                        <i class="fas fa-shopping-bag me-2"></i>Shop More
                    </a>
                    <a href="customer_home.php" class="btn btn-outline-light">
                        <i class="fas fa-home me-2"></i>Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container mb-5">
        
        <!-- Order Statistics -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="stats-card total">
                    <div class="stats-icon">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stats-number"><?php echo $stats['total_orders']; ?></div>
                    <div class="stats-label">Total Orders</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stats-card pending">
                    <div class="stats-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stats-number"><?php echo $stats['pending']; ?></div>
                    <div class="stats-label">Pending</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stats-card confirmed">
                    <div class="stats-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stats-number"><?php echo $stats['confirmed']; ?></div>
                    <div class="stats-label">Confirmed</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stats-card delivered">
                    <div class="stats-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="stats-number"><?php echo $stats['delivered']; ?></div>
                    <div class="stats-label">Delivered</div>
                </div>
            </div>
        </div>

        <!-- Filters and Search -->
        <div class="filter-card">
            <div class="row align-items-center">
                <div class="col-lg-8 mb-3 mb-lg-0">
                    <div class="d-flex flex-wrap">
                        <a href="my_orders.php?status=all" class="filter-btn <?php echo $filter_status == 'all' ? 'active' : ''; ?>">
                            <i class="fas fa-th me-2"></i>All Orders
                        </a>
                        <a href="my_orders.php?status=pending" class="filter-btn <?php echo $filter_status == 'pending' ? 'active' : ''; ?>">
                            <i class="fas fa-clock me-2"></i>Pending
                        </a>
                        <a href="my_orders.php?status=confirmed" class="filter-btn <?php echo $filter_status == 'confirmed' ? 'active' : ''; ?>">
                            <i class="fas fa-check me-2"></i>Confirmed
                        </a>
                        <a href="my_orders.php?status=delivered" class="filter-btn <?php echo $filter_status == 'delivered' ? 'active' : ''; ?>">
                            <i class="fas fa-truck me-2"></i>Delivered
                        </a>
                        <a href="my_orders.php?status=cancelled" class="filter-btn <?php echo $filter_status == 'cancelled' ? 'active' : ''; ?>">
                            <i class="fas fa-times me-2"></i>Cancelled
                        </a>
                    </div>
                </div>
                <div class="col-lg-4">
                    <form method="GET" class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" class="form-control" 
                               placeholder="Search by Order ID..." 
                               value="<?php echo htmlspecialchars($search_query); ?>">
                        <input type="hidden" name="status" value="<?php echo htmlspecialchars($filter_status); ?>">
                    </form>
                </div>
            </div>
        </div>

        <!-- Orders List -->
        <?php if ($orders_result->num_rows > 0): ?>
            <?php while ($order = $orders_result->fetch_assoc()): 
                $progress = getTrackingProgress($order['tracking_status'], $order['delivery_status']);
            ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <div class="order-id">#<?php echo $order['ord_id']; ?></div>
                            <div class="order-date">
                                <i class="fas fa-calendar me-2"></i>
                                <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="badge-custom bg-<?php echo getStatusColor($order['order_status']); ?>">
                                <?php echo htmlspecialchars($order['order_status']); ?>
                            </span>
                            <div class="order-amount mt-2">
                                ₹<?php echo number_format($order['total_amount'], 2); ?>
                            </div>
                        </div>
                    </div>

                    <!-- Tracking Progress Bar -->
                    <div class="tracking-section">
                        <h6 class="fw-bold mb-3">
                            <i class="fas fa-route me-2 text-primary"></i>
                            Order Tracking: <span class="text-success"><?php echo htmlspecialchars($order['tracking_status']); ?></span>
                        </h6>
                        
                        <div class="tracking-progress">
                            <div class="tracking-progress-bar" style="width: <?php echo $progress; ?>%"></div>
                        </div>
                        
                        <div class="tracking-steps">
                            <div class="tracking-step <?php echo $progress >= 10 ? 'active' : ''; ?>">
                                <div class="tracking-step-icon">
                                    <i class="fas fa-check"></i>
                                </div>
                                <div class="tracking-step-label">Order Placed</div>
                            </div>
                            <div class="tracking-step <?php echo $progress >= 33 ? 'active' : ''; ?>">
                                <div class="tracking-step-icon">
                                    <i class="fas fa-box"></i>
                                </div>
                                <div class="tracking-step-label">Processing</div>
                            </div>
                            <div class="tracking-step <?php echo $progress >= 66 ? 'active' : ''; ?>">
                                <div class="tracking-step-icon">
                                    <i class="fas fa-truck"></i>
                                </div>
                                <div class="tracking-step-label">In Transit</div>
                            </div>
                            <div class="tracking-step <?php echo $progress >= 100 ? 'active' : ''; ?>">
                                <div class="tracking-step-icon">
                                    <i class="fas fa-home"></i>
                                </div>
                                <div class="tracking-step-label">Delivered</div>
                            </div>
                        </div>
                    </div>

                    <!-- Order Details -->
                    <div class="order-details-grid">
                        <div class="detail-item">
                            <div class="detail-label"><i class="fas fa-credit-card me-1"></i>Payment Mode</div>
                            <div class="detail-value"><?php echo htmlspecialchars($order['pay_mode']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label"><i class="fas fa-shipping-fast me-1"></i>Delivery Status</div>
                            <div class="detail-value"><?php echo htmlspecialchars($order['delivery_status']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label"><i class="fas fa-info-circle me-1"></i>Order Status</div>
                            <div class="detail-value"><?php echo htmlspecialchars($order['status']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label"><i class="fas fa-map-marker-alt me-1"></i>Delivery To</div>
                            <div class="detail-value" style="font-size: 0.9rem;">
                                <?php echo htmlspecialchars(substr($order['address'], 0, 30)) . '...'; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex gap-2 mt-4 flex-wrap">
                        <a href="order_details.php?order_id=<?php echo $order['ord_id']; ?>" 
                           class="btn btn-track">
                            <i class="fas fa-eye me-2"></i>View Details
                        </a>
                        <?php if ($order['order_status'] == 'Pending'): ?>
                            <button class="btn btn-outline-danger" onclick="cancelOrder(<?php echo $order['ord_id']; ?>)">
                                <i class="fas fa-times me-2"></i>Cancel Order
                            </button>
                        <?php endif; ?>
                        <?php if ($order['delivery_status'] == 'Delivered'): ?>
                            <a href="feedback.php?order_id=<?php echo $order['ord_id']; ?>" 
                               class="btn btn-outline-primary">
                                <i class="fas fa-star me-2"></i>Rate Order
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <h3 class="fw-bold mb-3">No Orders Found</h3>
                <p class="text-muted mb-4">
                    <?php if (!empty($search_query)): ?>
                        No orders match your search "<?php echo htmlspecialchars($search_query); ?>"
                    <?php elseif ($filter_status != 'all'): ?>
                        You don't have any <?php echo htmlspecialchars($filter_status); ?> orders yet.
                    <?php else: ?>
                        You haven't placed any orders yet. Start shopping now!
                    <?php endif; ?>
                </p>
                <a href="products.php" class="btn btn-track">
                    <i class="fas fa-shopping-bag me-2"></i>Browse Products
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function cancelOrder(orderId) {
            if (confirm('Are you sure you want to cancel this order?')) {
                window.location.href = 'cancel_order.php?order_id=' + orderId;
            }
        }

        // Auto-refresh every 30 seconds for pending orders
        <?php if ($filter_status == 'pending' || $filter_status == 'all'): ?>
        setTimeout(function() {
            location.reload();
        }, 30000);
        <?php endif; ?>
    </script>
</body>
</html>
<?php 
$stmt->close();
$conn->close(); 
?>