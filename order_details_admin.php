<?php
// FILE: feedms/order_details_admin.php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$admin_id   = $_SESSION['user_id'];
$admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';

// Get order ID from URL
if (!isset($_GET['order_id']) || empty($_GET['order_id'])) {
    $_SESSION['error_msg'] = "Invalid order ID.";
    header("Location: update_order.php");
    exit();
}

$order_id = (int)$_GET['order_id'];

// Fetch order details with customer info
$order_sql = "SELECT o.ord_id, o.cus_id, o.total_amount, o.pay_mode, o.status, 
                     o.order_status, o.delivery_status, o.tracking_status, 
                     o.created_at, o.updated_at,
                     c.cname, c.ph, c.email, c.address 
              FROM orders o
              JOIN customers c ON o.cus_id = c.cus_id
              WHERE o.ord_id = ?";
$stmt = $conn->prepare($order_sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_result = $stmt->get_result();

if ($order_result->num_rows === 0) {
    $_SESSION['error_msg'] = "Order not found.";
    header("Location: update_order.php");
    exit();
}

$order = $order_result->fetch_assoc();
$stmt->close();

// Fetch order items with product details
$items_sql = "SELECT oi.item_id, oi.fid, oi.quantity, oi.unit_price, oi.total_price,
                     fi.fname, fi.cat 
              FROM order_items oi
              JOIN feedinventory fi ON oi.fid = fi.fid
              WHERE oi.ord_id = ?
              ORDER BY oi.item_id";
$stmt = $conn->prepare($items_sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items_result = $stmt->get_result();
$stmt->close();

function getStatusColor($status) {
    $s = strtolower($status ?? '');
    if (strpos($s, 'pending') !== false || strpos($s, 'processing') !== false || strpos($s, 'received') !== false) return 'warning';
    if (strpos($s, 'confirmed') !== false || strpos($s, 'dispatched') !== false || strpos($s, 'transit') !== false) return 'info';
    if (strpos($s, 'delivered') !== false || strpos($s, 'completed') !== false) return 'success';
    if (strpos($s, 'cancelled') !== false || strpos($s, 'failed') !== false) return 'danger';
    return 'secondary';
}

function getStatusIcon($status) {
    $s = strtolower($status ?? '');
    if (strpos($s, 'pending') !== false) return 'fa-clock';
    if (strpos($s, 'processing') !== false) return 'fa-cog';
    if (strpos($s, 'confirmed') !== false) return 'fa-check-circle';
    if (strpos($s, 'dispatched') !== false) return 'fa-box';
    if (strpos($s, 'transit') !== false) return 'fa-truck';
    if (strpos($s, 'delivery') !== false) return 'fa-shipping-fast';
    if (strpos($s, 'delivered') !== false) return 'fa-check-double';
    if (strpos($s, 'cancelled') !== false) return 'fa-times-circle';
    return 'fa-info-circle';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details #<?php echo $order_id; ?> - SENGAM FEEDS Admin</title>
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
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 40%, #e8f5e9 70%, #d5ebd6 100%);
            background-attachment: fixed;
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
        }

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

        .content-card {
            background: white;
            border-radius: 20px;
            padding: 35px;
            box-shadow: 0 8px 30px rgba(39, 174, 96, 0.10);
            margin-bottom: 30px;
            border: 2px solid transparent;
            transition: all 0.4s ease;
            animation: fadeInUp 0.6s ease forwards;
        }

        .content-card:hover {
            box-shadow: 0 15px 50px rgba(39, 174, 96, 0.18);
            border-color: #c8e6c9;
        }

        .order-header-card {
            background: linear-gradient(135deg, #f4faf6, #e8f5e9);
            border-left: 5px solid var(--primary-light);
            position: relative;
            overflow: hidden;
        }

        .order-header-card::before {
            content: '';
            position: absolute;
            top: -50px; right: -50px;
            width: 200px; height: 200px;
            background: rgba(39, 174, 96, 0.05);
            border-radius: 50%;
        }

        .order-id-display {
            font-size: 2.5rem;
            font-weight: 900;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
        }

        .order-date {
            color: #6c757d;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .status-badge {
            padding: 10px 24px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary-green);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 3px solid #c8e6c9;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-title i {
            width: 45px;
            height: 45px;
            background: var(--gradient-primary);
            color: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .customer-card {
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            border: none;
            border-radius: 15px;
            padding: 25px;
        }

        .customer-name {
            font-size: 1.8rem;
            font-weight: 900;
            color: var(--primary-green);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .customer-name i {
            width: 50px;
            height: 50px;
            background: var(--gradient-primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .contact-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px;
            background: white;
            border-radius: 10px;
            margin-bottom: 10px;
            font-size: 1rem;
        }

        .contact-item i {
            width: 40px;
            height: 40px;
            background: var(--gradient-primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .tracking-timeline {
            position: relative;
            padding-left: 40px;
        }

        .timeline-item {
            position: relative;
            padding: 20px;
            background: #f4faf6;
            border-radius: 12px;
            margin-bottom: 15px;
            border-left: 4px solid #c8e6c9;
            transition: all 0.3s ease;
        }

        .timeline-item:hover {
            background: #e8f5e9;
            border-left-color: var(--primary-light);
            transform: translateX(5px);
        }

        .timeline-item.active {
            background: linear-gradient(135deg, #c8e6c9, #a5d6a7);
            border-left-color: var(--primary-green);
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -42px;
            top: 25px;
            width: 20px;
            height: 20px;
            background: white;
            border: 4px solid #c8e6c9;
            border-radius: 50%;
        }

        .timeline-item.active::before {
            background: var(--primary-light);
            border-color: var(--primary-green);
            box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.2);
        }

        .timeline-status {
            font-weight: 700;
            font-size: 1.1rem;
            color: var(--primary-green);
            margin-bottom: 5px;
        }

        .timeline-time {
            font-size: 0.9rem;
            color: #6c757d;
        }

        .products-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 12px;
        }

        .products-table thead th {
            background: var(--gradient-primary);
            color: white;
            padding: 18px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.9rem;
            border: none;
        }

        .products-table thead th:first-child { border-radius: 12px 0 0 12px; }
        .products-table thead th:last-child  { border-radius: 0 12px 12px 0; }

        .products-table tbody tr {
            background: #f4faf6;
            transition: all 0.3s ease;
        }

        .products-table tbody tr:hover {
            background: #e8f5e9;
            transform: scale(1.02);
            box-shadow: 0 5px 20px rgba(39, 174, 96, 0.15);
        }

        .products-table tbody td {
            padding: 20px;
            border: none;
            vertical-align: middle;
        }

        .products-table tbody tr td:first-child { border-radius: 12px 0 0 12px; }
        .products-table tbody tr td:last-child  { border-radius: 0 12px 12px 0; }

        .product-name {
            font-weight: 700;
            font-size: 1.1rem;
            color: #212529;
            margin-bottom: 5px;
        }

        .product-category {
            font-size: 0.85rem;
            color: #6c757d;
            padding: 4px 12px;
            background: white;
            border-radius: 20px;
            display: inline-block;
        }

        .summary-card {
            background: linear-gradient(135deg, #f4faf6, #e8f5e9);
            border-radius: 15px;
            padding: 25px;
            border-left: 5px solid var(--primary-light);
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 2px dashed #c8e6c9;
        }

        .summary-row:last-child {
            border-bottom: none;
            padding-top: 20px;
            margin-top: 10px;
            border-top: 3px solid var(--primary-light);
        }

        .summary-label {
            font-weight: 600;
            font-size: 1rem;
            color: #6c757d;
        }

        .summary-value {
            font-weight: 700;
            font-size: 1.1rem;
            color: #212529;
        }

        .summary-row:last-child .summary-label {
            font-size: 1.3rem;
            color: var(--primary-green);
        }

        .summary-row:last-child .summary-value {
            font-size: 2rem;
            background: var(--gradient-success);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .action-buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 30px;
        }

        .btn-modern {
            padding: 14px 30px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 1rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-primary  { background: var(--gradient-primary); color: white; }
        .btn-info     { background: var(--gradient-info);    color: white; }
        .btn-success  { background: var(--gradient-success); color: white; }
        .btn-danger   { background: var(--gradient-danger);  color: white; }

        .btn-modern:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            color: white;
        }

        .btn-outline {
            background: white;
            border: 2px solid var(--primary-light);
            color: var(--primary-green);
        }

        .btn-outline:hover {
            background: var(--gradient-primary);
            border-color: transparent;
            color: white;
        }

        .info-item {
            background: #f4faf6;
            padding: 20px;
            border-radius: 12px;
            border-left: 4px solid var(--primary-light);
            transition: all 0.3s ease;
            margin-bottom: 15px;
        }

        .info-item:hover {
            background: #e8f5e9;
            transform: translateX(5px);
        }

        .info-label {
            font-size: 0.85rem;
            color: #6c757d;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-value {
            font-size: 1.1rem;
            font-weight: 700;
            color: #212529;
        }

        .print-header {
            display: none;
        }

        @media print {
            body {
                background: white;
            }

            .admin-header,
            .action-buttons,
            .btn-modern,
            .no-print {
                display: none !important;
            }

            .print-header {
                display: block;
                text-align: center;
                margin-bottom: 30px;
                padding-bottom: 20px;
                border-bottom: 3px solid #155724;
            }

            .content-card {
                box-shadow: none;
                border: 1px solid #ddd;
                page-break-inside: avoid;
            }
        }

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
            .action-buttons {
                flex-direction: column;
            }
            .btn-modern {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>

<!-- Admin Header -->
<div class="admin-header no-print">
    <div class="container position-relative">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h1 class="mb-2 fw-bold">
                    <i class="fas fa-file-invoice me-3"></i>Order Details
                </h1>
                <p class="mb-0 opacity-75">
                    <i class="fas fa-user-shield me-2"></i>
                    Logged in as: <strong><?php echo htmlspecialchars($admin_name); ?></strong>
                </p>
            </div>
            <div class="mt-3 mt-md-0">
                <a href="update_order.php" class="btn btn-light me-2">
                    <i class="fas fa-arrow-left me-2"></i>Back to Orders
                </a>
                <a href="admin_home.php" class="btn btn-light me-2">
                    <i class="fas fa-home me-2"></i>Dashboard
                </a>
                <a href="logout.php" class="btn btn-danger">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Print Header -->
<div class="print-header">
    <h1 style="color: #155724; font-weight: 900;">SENGAM FEEDS</h1>
    <p style="color: #6c757d;">Cattle Feed Order and Sales Management</p>
    <h3 style="margin-top: 20px;">ORDER INVOICE</h3>
</div>

<div class="container mb-5">

    <!-- Order Header -->
    <div class="content-card order-header-card">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="order-id-display">
                    <i class="fas fa-receipt me-3"></i>
                    #ORD-<?php echo str_pad($order['ord_id'], 5, '0', STR_PAD_LEFT); ?>
                </div>
                <div class="order-date">
                    <i class="fas fa-calendar-alt"></i>
                    <strong>Order Date:</strong>
                    <?php echo date('d F Y, h:i A', strtotime($order['created_at'])); ?>
                </div>
                <?php if (!empty($order['updated_at']) && $order['updated_at'] != $order['created_at']): ?>
                    <div class="order-date mt-2">
                        <i class="fas fa-sync-alt"></i>
                        <strong>Last Updated:</strong>
                        <?php echo date('d F Y, h:i A', strtotime($order['updated_at'])); ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-md-6 text-md-end mt-3 mt-md-0">
                <div class="mb-3">
                    <span class="status-badge bg-<?php echo getStatusColor($order['order_status']); ?>">
                        <i class="fas <?php echo getStatusIcon($order['order_status']); ?>"></i>
                        <?php echo htmlspecialchars($order['order_status']); ?>
                    </span>
                </div>
                <div class="mb-2">
                    <span class="status-badge bg-<?php echo getStatusColor($order['delivery_status']); ?>">
                        <i class="fas fa-truck"></i>
                        <?php echo htmlspecialchars($order['delivery_status']); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Left Column -->
        <div class="col-lg-8">
            
            <!-- Customer Information -->
            <div class="content-card">
                <div class="section-title">
                    <i class="fas fa-user-circle"></i>
                    <span>Customer Information</span>
                </div>
                
                <div class="customer-card">
                    <div class="customer-name">
                        <i class="fas fa-user"></i>
                        <?php echo htmlspecialchars($order['cname']); ?>
                    </div>
                    
                    <div class="contact-item">
                        <i class="fas fa-phone"></i>
                        <div>
                            <strong>Phone:</strong>
                            <?php echo htmlspecialchars($order['ph']); ?>
                        </div>
                    </div>

                    <?php if (!empty($order['email'])): ?>
                        <div class="contact-item">
                            <i class="fas fa-envelope"></i>
                            <div>
                                <strong>Email:</strong>
                                <?php echo htmlspecialchars($order['email']); ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="contact-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <strong>Delivery Address:</strong><br>
                            <?php echo nl2br(htmlspecialchars($order['address'])); ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Items -->
            <div class="content-card">
                <div class="section-title">
                    <i class="fas fa-shopping-bag"></i>
                    <span>Ordered Products</span>
                </div>

                <div class="table-responsive">
                    <table class="products-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Product Details</th>
                                <th>Unit Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $item_number = 1;
                            $subtotal = 0;
                            while ($item = $items_result->fetch_assoc()):
                                $subtotal += $item['total_price'];
                            ?>
                                <tr>
                                    <td class="fw-bold"><?php echo $item_number++; ?></td>
                                    <td>
                                        <div class="product-name">
                                            <?php echo htmlspecialchars($item['fname']); ?>
                                        </div>
                                        <div class="product-category">
                                            <i class="fas fa-tag me-1"></i>
                                            <?php echo htmlspecialchars($item['cat']); ?>
                                        </div>
                                    </td>
                                    <td class="fw-bold">₹<?php echo number_format($item['unit_price'], 2); ?></td>
                                    <td>
                                        <span style="background: white; padding: 8px 16px; border-radius: 20px; font-weight: 700;">
                                            <?php echo $item['quantity']; ?> units
                                        </span>
                                    </td>
                                    <td class="fw-bold" style="color: var(--primary-green); font-size: 1.1rem;">
                                        ₹<?php echo number_format($item['total_price'], 2); ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tracking Timeline -->
            <div class="content-card">
                <div class="section-title">
                    <i class="fas fa-map-marked-alt"></i>
                    <span>Order Tracking</span>
                </div>

                <div class="tracking-timeline">
                    <div class="timeline-item <?php echo ($order['tracking_status'] == 'Order Received') ? 'active' : ''; ?>">
                        <div class="timeline-status">
                            <i class="fas fa-check-circle me-2"></i>Order Received
                        </div>
                        <div class="timeline-time">
                            <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?>
                        </div>
                    </div>

                    <div class="timeline-item <?php echo ($order['tracking_status'] == 'Processing') ? 'active' : ''; ?>">
                        <div class="timeline-status">
                            <i class="fas fa-cog me-2"></i>Processing
                        </div>
                        <div class="timeline-time">Order is being prepared</div>
                    </div>

                    <div class="timeline-item <?php echo ($order['tracking_status'] == 'Dispatched') ? 'active' : ''; ?>">
                        <div class="timeline-status">
                            <i class="fas fa-box me-2"></i>Dispatched
                        </div>
                        <div class="timeline-time">Order has been dispatched</div>
                    </div>

                    <div class="timeline-item <?php echo ($order['tracking_status'] == 'In Transit') ? 'active' : ''; ?>">
                        <div class="timeline-status">
                            <i class="fas fa-shipping-fast me-2"></i>In Transit
                        </div>
                        <div class="timeline-time">Order is on the way</div>
                    </div>

                    <div class="timeline-item <?php echo ($order['tracking_status'] == 'Out for Delivery') ? 'active' : ''; ?>">
                        <div class="timeline-status">
                            <i class="fas fa-truck me-2"></i>Out for Delivery
                        </div>
                        <div class="timeline-time">Order is out for delivery</div>
                    </div>

                    <div class="timeline-item <?php echo ($order['delivery_status'] == 'Delivered') ? 'active' : ''; ?>">
                        <div class="timeline-status">
                            <i class="fas fa-check-double me-2"></i>Delivered
                        </div>
                        <div class="timeline-time">
                            <?php echo ($order['delivery_status'] == 'Delivered') ? 'Order delivered successfully!' : 'Awaiting delivery'; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Right Column -->
        <div class="col-lg-4">
            
            <!-- Order Summary -->
            <div class="content-card">
                <div class="section-title">
                    <i class="fas fa-calculator"></i>
                    <span>Order Summary</span>
                </div>

                <div class="summary-card">
                    <div class="summary-row">
                        <span class="summary-label">Subtotal</span>
                        <span class="summary-value">₹<?php echo number_format($subtotal, 2); ?></span>
                    </div>

                    <div class="summary-row">
                        <span class="summary-label">TOTAL AMOUNT</span>
                        <span class="summary-value">₹<?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                </div>
            </div>

            <!-- Payment Information -->
            <div class="content-card">
                <div class="section-title">
                    <i class="fas fa-credit-card"></i>
                    <span>Payment Details</span>
                </div>

                <div class="info-item">
                    <div class="info-label">
                        <i class="fas fa-money-bill-wave"></i>
                        Payment Mode
                    </div>
                    <div class="info-value">
                        <?php
                        $pay_mode = htmlspecialchars($order['pay_mode']);
                        $mode_icon = 'fa-money-bill';
                        if (stripos($pay_mode, 'card') !== false) $mode_icon = 'fa-credit-card';
                        elseif (stripos($pay_mode, 'upi') !== false) $mode_icon = 'fa-mobile-alt';
                        elseif (stripos($pay_mode, 'online') !== false) $mode_icon = 'fa-laptop';
                        ?>
                        <i class="fas <?php echo $mode_icon; ?> me-2"></i>
                        <?php echo $pay_mode; ?>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-label">
                        <i class="fas fa-info-circle"></i>
                        Payment Status
                    </div>
                    <div class="info-value">
                        <span class="status-badge bg-<?php echo getStatusColor($order['status']); ?>">
                            <?php echo htmlspecialchars($order['status']); ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="content-card no-print">
                <div class="action-buttons">
                    <button onclick="window.print()" class="btn-modern btn-primary">
                        <i class="fas fa-print"></i>
                        Print Invoice
                    </button>

                    <a href="update_order.php" class="btn-modern btn-info">
                        <i class="fas fa-edit"></i>
                        Update Status
                    </a>

                    <a href="update_order.php" class="btn-modern btn-outline">
                        <i class="fas fa-arrow-left"></i>
                        Back to Orders
                    </a>
                </div>
            </div>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
<?php
$conn->close();
?>