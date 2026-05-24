<?php
// FILE: feedms/order_tracking.php
// Order tracking page with animated lorry movement and cancellation option

session_start();
require_once 'config.php';

// Check if customer is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit();
}

$customer_id = $_SESSION['user_id'];
$customer_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Customer';

// Get order ID
if (!isset($_GET['order_id'])) {
    header("Location: customer_home.php");
    exit();
}

$order_id = (int)$_GET['order_id'];

// Handle order cancellation
if (isset($_POST['cancel_order'])) {
    $cancel_order_id = (int)$_POST['order_id'];
    
    // Check if order can be cancelled (before Shipped status)
    $check_sql = "SELECT status FROM salesorders WHERE ord_id = ? AND cus_id = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("ii", $cancel_order_id, $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $order_status = $result->fetch_assoc();
    $stmt->close();
    
    if ($order_status && in_array($order_status['status'], ['Ordered', 'Packed'])) {
        // Update order status to Cancelled
        $cancel_sql = "UPDATE salesorders SET status = 'Cancelled' WHERE ord_id = ? AND cus_id = ?";
        $stmt = $conn->prepare($cancel_sql);
        $stmt->bind_param("ii", $cancel_order_id, $customer_id);
        
        if ($stmt->execute()) {
            // Restore stock
            $restore_sql = "UPDATE feedinventory fi 
                           JOIN salesorders so ON fi.fid = so.fid 
                           SET fi.stock = fi.stock + so.oqty 
                           WHERE so.ord_id = ?";
            $stmt2 = $conn->prepare($restore_sql);
            $stmt2->bind_param("i", $cancel_order_id);
            $stmt2->execute();
            $stmt2->close();
            
            $_SESSION['success_msg'] = "Order cancelled successfully. Stock has been restored.";
        } else {
            $_SESSION['error_msg'] = "Failed to cancel order.";
        }
        $stmt->close();
        header("Location: order_tracking.php?order_id=$cancel_order_id");
        exit();
    } else {
        $_SESSION['error_msg'] = "Cannot cancel order. It has already been shipped or delivered.";
        header("Location: order_tracking.php?order_id=$cancel_order_id");
        exit();
    }
}

// Fetch order details
$order_sql = "SELECT so.*, fi.fname, fi.cat, fi.uprice, fi.product_image,
                     c.cname, c.ph, c.email, c.address,
                     p.method as payment_method, p.pstatus as payment_status
              FROM salesorders so
              JOIN feedinventory fi ON so.fid = fi.fid
              JOIN customers c ON so.cus_id = c.cus_id
              LEFT JOIN payment p ON so.ord_id = p.ord_id
              WHERE so.ord_id = ? AND so.cus_id = ?";

$stmt = $conn->prepare($order_sql);
$stmt->bind_param("ii", $order_id, $customer_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['error_msg'] = "Order not found.";
    header("Location: customer_home.php");
    exit();
}

$order = $result->fetch_assoc();
$stmt->close();

// Calculate subtotal and tax
$subtotal = $order['oqty'] * $order['uprice'];
$tax = $subtotal * 0.18;

// Define order stages
$stages = ['Ordered', 'Packed', 'Shipped', 'Delivered'];
$current_status = $order['status'];

// Calculate progress percentage for lorry animation
$progress_map = [
    'Ordered' => 0,
    'Packed' => 33,
    'Shipped' => 66,
    'Delivered' => 100,
    'Cancelled' => 0
];
$progress = isset($progress_map[$current_status]) ? $progress_map[$current_status] : 0;

// Check if order can be cancelled
$can_cancel = in_array($current_status, ['Ordered', 'Packed']);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order #<?php echo $order_id; ?> - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --secondary-gold: #FFD700;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e8eef3 100%);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, #0c3e1b 100%);
            color: white;
            padding: 30px 0;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        
        .tracking-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.1);
            padding: 40px;
            margin-bottom: 30px;
        }
        
        /* Animated Lorry Tracking */
        .tracking-container {
            position: relative;
            padding: 60px 0;
            margin: 40px 0;
        }
        
        .tracking-road {
            height: 4px;
            background: linear-gradient(to right, #e9ecef 0%, #e9ecef 100%);
            position: relative;
            margin: 30px 0;
        }
        
        .tracking-progress {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-green), #27ae60);
            width: <?php echo $progress; ?>%;
            transition: width 2s ease-in-out;
            position: relative;
        }
        
        .lorry-icon {
            position: absolute;
            left: <?php echo $progress; ?>%;
            top: -35px;
            transform: translateX(-50%);
            font-size: 3.5rem;
            color: var(--primary-green);
            animation: bounce 2s infinite;
            transition: left 2s ease-in-out;
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateX(-50%) translateY(0); }
            50% { transform: translateX(-50%) translateY(-10px); }
        }
        
        .tracking-stages {
            display: flex;
            justify-content: space-between;
            position: relative;
            margin-top: 20px;
        }
        
        .stage {
            text-align: center;
            flex: 1;
            position: relative;
        }
        
        .stage-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: #e9ecef;
            color: #6c757d;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-size: 1.5rem;
            border: 4px solid #e9ecef;
            transition: all 0.3s;
        }
        
        .stage.active .stage-icon {
            background: linear-gradient(135deg, var(--primary-green), #27ae60);
            color: white;
            border-color: var(--primary-green);
            box-shadow: 0 0 20px rgba(21, 87, 36, 0.5);
            animation: pulse 2s infinite;
        }
        
        .stage.completed .stage-icon {
            background: var(--primary-green);
            color: white;
            border-color: var(--primary-green);
        }
        
        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 20px rgba(21, 87, 36, 0.5); }
            50% { box-shadow: 0 0 30px rgba(21, 87, 36, 0.8); }
        }
        
        .stage-label {
            font-weight: 600;
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .stage.active .stage-label,
        .stage.completed .stage-label {
            color: var(--primary-green);
        }
        
        .order-id-badge {
            background: linear-gradient(135deg, var(--secondary-gold), #ffd700);
            color: var(--primary-green);
            padding: 15px 30px;
            border-radius: 15px;
            font-size: 1.5rem;
            font-weight: 800;
            display: inline-block;
            margin-bottom: 20px;
        }
        
        .status-badge {
            padding: 10px 25px;
            border-radius: 25px;
            font-weight: 700;
            font-size: 1.1rem;
        }
        
        .status-ordered { background: linear-gradient(135deg, #cce5ff, #99caff); color: #004085; }
        .status-packed { background: linear-gradient(135deg, #fff3cd, #ffe69c); color: #856404; }
        .status-shipped { background: linear-gradient(135deg, #d1ecf1, #bee5eb); color: #0c5460; }
        .status-delivered { background: linear-gradient(135deg, #d4edda, #c3e6cb); color: #155724; }
        .status-cancelled { background: linear-gradient(135deg, #f8d7da, #f5c6cb); color: #721c24; }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        
        .info-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            border-left: 4px solid var(--primary-green);
        }
        
        .info-label {
            color: #6c757d;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        
        .info-value {
            color: #2c3e50;
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        .btn-cancel {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-cancel:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(220, 53, 69, 0.4);
            color: white;
        }
        
        .cancelled-overlay {
            position: relative;
        }
        
        .cancelled-overlay::after {
            content: "CANCELLED";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-15deg);
            font-size: 4rem;
            font-weight: 900;
            color: rgba(220, 53, 69, 0.2);
            z-index: 10;
            pointer-events: none;
        }
    </style>
</head>
<body>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h2 class="mb-1"><i class="fas fa-shipping-fast me-2"></i>Track Your Order</h2>
                    <small class="opacity-75">Real-time order tracking</small>
                </div>
                <div class="mt-3 mt-md-0">
                    <a href="customer_home.php" class="btn btn-light me-2">
                        <i class="fas fa-home me-2"></i>Dashboard
                    </a>
                    <a href="products.php" class="btn btn-outline-light">
                        <i class="fas fa-shopping-bag me-2"></i>Shop More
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
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
            unset($_SESSION['success_msg']);
        }
        if (isset($_SESSION['error_msg'])) {
            echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
            echo '<i class="fas fa-exclamation-circle me-2"></i>' . $_SESSION['error_msg'];
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
            unset($_SESSION['error_msg']);
        }
        ?>

        <!-- Order Tracking Card -->
        <div class="tracking-card <?php echo $current_status === 'Cancelled' ? 'cancelled-overlay' : ''; ?>">
            
            <div class="text-center mb-4">
                <div class="order-id-badge">
                    Order #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?>
                </div>
                <div>
                    <span class="status-badge status-<?php echo strtolower($current_status); ?>">
                        <?php
                        $icons = [
                            'Ordered' => 'fa-receipt',
                            'Packed' => 'fa-box',
                            'Shipped' => 'fa-truck',
                            'Delivered' => 'fa-check-circle',
                            'Cancelled' => 'fa-times-circle'
                        ];
                        $icon = isset($icons[$current_status]) ? $icons[$current_status] : 'fa-info-circle';
                        ?>
                        <i class="fas <?php echo $icon; ?> me-2"></i><?php echo $current_status; ?>
                    </span>
                </div>
            </div>

            <?php if ($current_status !== 'Cancelled'): ?>
            <!-- Animated Lorry Tracking -->
            <div class="tracking-container">
                <div class="tracking-road">
                    <div class="tracking-progress"></div>
                    <div class="lorry-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                </div>
                
                <div class="tracking-stages">
                    <?php
                    $stage_icons = [
                        'Ordered' => 'fa-receipt',
                        'Packed' => 'fa-box',
                        'Shipped' => 'fa-shipping-fast',
                        'Delivered' => 'fa-home'
                    ];
                    
                    foreach ($stages as $index => $stage) {
                        $is_completed = array_search($current_status, $stages) > $index;
                        $is_active = $stage === $current_status;
                        $class = $is_completed ? 'completed' : ($is_active ? 'active' : '');
                        
                        echo '<div class="stage ' . $class . '">';
                        echo '<div class="stage-icon">';
                        echo '<i class="fas ' . $stage_icons[$stage] . '"></i>';
                        echo '</div>';
                        echo '<div class="stage-label">' . $stage . '</div>';
                        echo '</div>';
                    }
                    ?>
                </div>
            </div>
            <?php else: ?>
            <div class="alert alert-danger text-center" role="alert">
                <i class="fas fa-times-circle fa-3x mb-3"></i>
                <h4>Order Cancelled</h4>
                <p>This order has been cancelled. The amount will be refunded if payment was made.</p>
            </div>
            <?php endif; ?>

            <!-- Order Information Grid -->
            <div class="info-grid">
                <div class="info-box">
                    <div class="info-label"><i class="fas fa-calendar me-2"></i>Order Date</div>
                    <div class="info-value"><?php echo date('d M Y, h:i A', strtotime($order['odat'])); ?></div>
                </div>
                
                <div class="info-box">
                    <div class="info-label"><i class="fas fa-box me-2"></i>Product</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['fname']); ?></div>
                </div>
                
                <div class="info-box">
                    <div class="info-label"><i class="fas fa-layer-group me-2"></i>Quantity</div>
                    <div class="info-value"><?php echo $order['oqty']; ?> units</div>
                </div>
                
                <div class="info-box">
                    <div class="info-label"><i class="fas fa-rupee-sign me-2"></i>Total Amount</div>
                    <div class="info-value">₹<?php echo number_format($order['tamt'], 2); ?></div>
                </div>
                
                <div class="info-box">
                    <div class="info-label"><i class="fas fa-credit-card me-2"></i>Payment Method</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['payment_method']); ?></div>
                </div>
                
                <div class="info-box">
                    <div class="info-label"><i class="fas fa-map-marker-alt me-2"></i>Delivery To</div>
                    <div class="info-value"><?php echo htmlspecialchars(substr($order['address'], 0, 30)); ?>...</div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="d-flex justify-content-between align-items-center mt-4 pt-4 border-top">
                <div>
                    <?php if ($can_cancel): ?>
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to cancel this order?')">
                            <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                            <button type="submit" name="cancel_order" class="btn btn-cancel">
                                <i class="fas fa-times-circle me-2"></i>Cancel Order
                            </button>
                        </form>
                    <?php else: ?>
                        <span class="text-muted">
                            <i class="fas fa-info-circle me-2"></i>
                            Order cannot be cancelled after shipment
                        </span>
                    <?php endif; ?>
                </div>
                
                <div>
                    <a href="customer_home.php" class="btn btn-outline-success">
                        <i class="fas fa-list me-2"></i>View All Orders
                    </a>
                </div>
            </div>
        </div>

        <!-- Contact Support -->
        <div class="text-center p-4 bg-white rounded shadow-sm">
            <h5 class="mb-3"><i class="fas fa-headset text-success me-2"></i>Need Help?</h5>
            <p class="text-muted mb-3">Our support team is ready to assist you</p>
            <a href="tel:+919344920420" class="btn btn-success me-2">
                <i class="fas fa-phone me-2"></i>Call: +91 93449 20420
            </a>
            <a href="mailto:sengamfeeds@gmail.com" class="btn btn-outline-success">
                <i class="fas fa-envelope me-2"></i>Email Support
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>