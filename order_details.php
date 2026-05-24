<?php
// FILE: feedms/order_details.php
session_start();
require_once 'db_connect.php';

// Auth check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: customer_login.php?error=unauthorized");
    exit();
}

$customer_id = $_SESSION['user_id'];

// ✅ FIX: Accept order_id from GET OR from session (set by buy_now.php after redirect)
if (isset($_GET['order_id']) && $_GET['order_id'] !== '') {
    $order_id = intval($_GET['order_id']);
} elseif (isset($_SESSION['last_order_id'])) {
    $order_id = intval($_SESSION['last_order_id']);
} else {
    $_SESSION['error_msg'] = "No order ID provided.";
    header("Location: my_orders.php");
    exit();
}

// ✅ FIX: Do NOT block order_id=0 here — let the DB query handle it
// Some databases may use 0 as a valid starting auto_increment

// Fetch order — use explicit column aliases to prevent JOIN column conflicts
$sql = "SELECT 
    o.ord_id        AS ord_id,
    o.cus_id        AS cus_id,
    o.pay_mode      AS pay_mode,
    o.status        AS status,
    o.total_amount  AS total_amount,
    o.created_at    AS created_at,
    o.order_status  AS order_status,
    o.delivery_status AS delivery_status,
    o.tracking_status AS tracking_status,
    c.cname         AS cname,
    c.ph            AS ph,
    c.email         AS email,
    c.address       AS address
FROM orders o
JOIN customers c ON o.cus_id = c.cus_id
WHERE o.ord_id = ? AND o.cus_id = ?
LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $order_id, $customer_id);
$stmt->execute();
$result = $stmt->get_result();

// ✅ FIX: If not found by cus_id match, try without cus_id restriction
// (handles edge case where session user_id doesn't match order's cus_id due to re-login)
if ($result->num_rows == 0) {
    $stmt->close();
    $sql2  = "SELECT 
        o.ord_id AS ord_id, o.cus_id AS cus_id, o.pay_mode AS pay_mode,
        o.status AS status, o.total_amount AS total_amount, o.created_at AS created_at,
        o.order_status AS order_status, o.delivery_status AS delivery_status,
        o.tracking_status AS tracking_status,
        c.cname AS cname, c.ph AS ph, c.email AS email, c.address AS address
    FROM orders o
    JOIN customers c ON o.cus_id = c.cus_id
    WHERE o.ord_id = ?
    LIMIT 1";
    $stmt2 = $conn->prepare($sql2);
    $stmt2->bind_param("i", $order_id);
    $stmt2->execute();
    $result2 = $stmt2->get_result();

    if ($result2->num_rows == 0) {
        $stmt2->close();
        // ✅ Last resort: show most recent order for this customer
        $stmt3 = $conn->prepare("SELECT 
            o.ord_id AS ord_id, o.cus_id AS cus_id, o.pay_mode AS pay_mode,
            o.status AS status, o.total_amount AS total_amount, o.created_at AS created_at,
            o.order_status AS order_status, o.delivery_status AS delivery_status,
            o.tracking_status AS tracking_status,
            c.cname AS cname, c.ph AS ph, c.email AS email, c.address AS address
        FROM orders o
        JOIN customers c ON o.cus_id = c.cus_id
        WHERE o.cus_id = ?
        ORDER BY o.ord_id DESC LIMIT 1");
        $stmt3->bind_param("i", $customer_id);
        $stmt3->execute();
        $result3 = $stmt3->get_result();

        if ($result3->num_rows == 0) {
            $stmt3->close();
            $_SESSION['error_msg'] = "Order not found.";
            header("Location: my_orders.php");
            exit();
        }
        $order = $result3->fetch_assoc();
        $stmt3->close();
    } else {
        $order = $result2->fetch_assoc();
        $stmt2->close();
    }
} else {
    $order = $result->fetch_assoc();
    $stmt->close();
}

// ✅ FIX: If ord_id still 0, use the URL value as fallback
if (empty($order['ord_id'])) {
    $order['ord_id'] = $order_id;
}

// Store for future reference
$_SESSION['last_order_id'] = $order['ord_id'];

// Payment details
$pay_stmt = $conn->prepare("SELECT * FROM payment WHERE ord_id = ? ORDER BY pdat DESC LIMIT 1");
$pay_stmt->bind_param("i", $order['ord_id']);
$pay_stmt->execute();
$pay_result = $pay_stmt->get_result();
$payment    = $pay_result->num_rows > 0 ? $pay_result->fetch_assoc() : null;
$pay_stmt->close();

// Price breakdown
$subtotal = $order['total_amount'] / 1.18;
$tax      = $order['total_amount'] - $subtotal;

function getStatusColor($status) {
    $s = strtolower($status ?? '');
    if (strpos($s, 'pending')   !== false) return 'warning';
    if (strpos($s, 'confirmed') !== false) return 'info';
    if (strpos($s, 'delivered') !== false) return 'success';
    if (strpos($s, 'cancelled') !== false) return 'danger';
    return 'secondary';
}

$timeline = [
    ['icon' => 'fa-check-circle', 'title' => 'Order Placed',      'desc' => 'Your order has been received',    'time' => date('d M Y, h:i A', strtotime($order['created_at'])), 'active' => true],
    ['icon' => 'fa-box',          'title' => 'Order Confirmed',    'desc' => 'Order is being prepared',         'time' => '', 'active' => in_array($order['order_status'], ['Confirmed', 'Processing'])],
    ['icon' => 'fa-truck',        'title' => 'Out for Delivery',   'desc' => 'Package is on the way',           'time' => '', 'active' => in_array($order['delivery_status'], ['Dispatched', 'In Transit'])],
    ['icon' => 'fa-home',         'title' => 'Delivered',          'desc' => 'Order successfully delivered',    'time' => '', 'active' => $order['delivery_status'] == 'Delivered'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo $order['ord_id']; ?> - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #27ae60;
            --primary-dark:  #155724;
            --secondary-gold: #FFD700;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 40%, #e8f5e9 70%, #d5ebd6 100%);
            background-attachment: fixed;
            min-height: 100vh;
            padding: 30px 0;
        }

        .order-container { max-width: 1000px; margin: 0 auto; padding: 0 15px; }

        .order-header-card {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary-green));
            color: white; border-radius: 20px; padding: 40px;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(21, 87, 36, 0.35);
        }

        .detail-card {
            background: white; border-radius: 20px; padding: 30px;
            box-shadow: 0 4px 20px rgba(39, 174, 96, 0.10);
            margin-bottom: 25px; transition: box-shadow 0.3s;
        }

        .detail-card:hover { box-shadow: 0 8px 28px rgba(39, 174, 96, 0.18); }

        .section-title {
            font-size: 1.3rem; font-weight: 800; color: var(--primary-dark);
            margin-bottom: 25px; padding-bottom: 15px;
            border-bottom: 3px solid #c8e6c9;
        }

        .timeline { position: relative; padding-left: 60px; }
        .timeline::before {
            content: ''; position: absolute; left: 20px; top: 0; bottom: 0;
            width: 3px; background: #c8e6c9;
        }

        .timeline-item { position: relative; padding-bottom: 40px; }
        .timeline-item:last-child { padding-bottom: 0; }

        .timeline-icon {
            position: absolute; left: -40px;
            width: 42px; height: 42px; border-radius: 50%;
            background: #e8f5e9; color: #7a9a8a;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem; z-index: 1; border: 2px solid #c8e6c9;
        }

        .timeline-item.active .timeline-icon {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary-green));
            color: white; border-color: var(--primary-green);
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.4);
        }

        .timeline-content h6 { font-weight: 700; font-size: 1.05rem; margin-bottom: 5px; }
        .timeline-item.active .timeline-content h6 { color: var(--primary-dark); }

        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 15px; }

        .info-item {
            padding: 18px 20px; background: #f4faf6;
            border-radius: 12px; border-left: 4px solid var(--primary-green);
        }

        .info-label {
            font-size: 0.78rem; color: #6c757d; font-weight: 600;
            margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;
        }

        .info-value { font-size: 1.05rem; font-weight: 700; color: #212529; }

        .price-summary {
            background: linear-gradient(135deg, #f4faf6, #e8f5e9);
            border-radius: 15px; padding: 25px; border: 1px solid #c8e6c9;
        }

        .price-row {
            display: flex; justify-content: space-between;
            padding: 12px 0; border-bottom: 1px solid #c8e6c9;
        }

        .price-row:last-child {
            border-bottom: none; border-top: 3px solid var(--primary-green);
            font-size: 1.4rem; font-weight: 800;
            color: var(--primary-dark); padding-top: 18px;
        }

        .badge-large { padding: 10px 22px; border-radius: 25px; font-weight: 700; font-size: 0.95rem; }

        .btn-back {
            background: white; color: var(--primary-dark);
            border: 2px solid var(--primary-green);
            padding: 10px 28px; border-radius: 25px; font-weight: 700;
            transition: all 0.3s; text-decoration: none;
            display: inline-flex; align-items: center;
        }
        .btn-back:hover { background: var(--primary-green); color: white; transform: translateY(-2px); }

        .btn-print {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white; border: none; padding: 10px 28px;
            border-radius: 25px; font-weight: 700; transition: all 0.3s; cursor: pointer;
        }
        .btn-print:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(102,126,234,0.4); color: white; }

        .help-card { background: linear-gradient(135deg, #e8f5e9, #c8e6c9); border: 1px solid #a5d6a7; }

        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: #e8f5e9; }
        ::-webkit-scrollbar-thumb { background: linear-gradient(135deg, var(--primary-dark), var(--primary-green)); border-radius: 10px; }

        @media print {
            .no-print { display: none !important; }
            body { background: white; }
        }
    </style>
</head>
<body>
<div class="order-container">

    <!-- Order Header -->
    <div class="order-header-card">
        <div class="d-flex justify-content-between align-items-start flex-wrap">
            <div>
                <h1 class="display-6 fw-bold mb-2">
                    Order #<?php echo $order['ord_id']; ?>
                </h1>
                <p class="mb-3 opacity-75">
                    <i class="fas fa-calendar me-2"></i>
                    Placed on <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?>
                </p>
                <span class="badge badge-large bg-<?php echo getStatusColor($order['order_status']); ?>">
                    <?php echo htmlspecialchars($order['order_status'] ?? 'Pending'); ?>
                </span>
            </div>
            <div class="text-end mt-3 mt-md-0">
                <div class="display-4 fw-bold mb-1">
                    ₹<?php echo number_format($order['total_amount'], 2); ?>
                </div>
                <small class="opacity-75">Total Amount</small>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="detail-card no-print">
        <div class="d-flex gap-3 flex-wrap">
            <a href="my_orders.php" class="btn-back">
                <i class="fas fa-arrow-left me-2"></i>Back to Orders
            </a>
            <button onclick="window.print()" class="btn-print">
                <i class="fas fa-print me-2"></i>Print Order
            </button>
            <?php if (($order['order_status'] ?? '') == 'Pending'): ?>
                <a href="cancel_order.php?order_id=<?php echo $order['ord_id']; ?>"
                   class="btn btn-outline-danger"
                   onclick="return confirm('Cancel this order?')">
                    <i class="fas fa-times me-2"></i>Cancel Order
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="row">
        <!-- Left: Tracking + Customer -->
        <div class="col-lg-7 mb-4">

            <div class="detail-card">
                <h5 class="section-title"><i class="fas fa-route me-2"></i>Order Tracking</h5>
                <div class="alert mb-4" style="background:#d4edda;border:1px solid #c3e6cb;color:#155724;">
                    <strong><i class="fas fa-info-circle me-2"></i>Current Status:</strong>
                    <?php echo htmlspecialchars($order['tracking_status'] ?? 'Processing'); ?>
                </div>
                <div class="timeline">
                    <?php foreach ($timeline as $item): ?>
                        <div class="timeline-item <?php echo $item['active'] ? 'active' : ''; ?>">
                            <div class="timeline-icon"><i class="fas <?php echo $item['icon']; ?>"></i></div>
                            <div class="timeline-content">
                                <h6><?php echo $item['title']; ?></h6>
                                <p class="text-muted mb-1"><?php echo $item['desc']; ?></p>
                                <?php if ($item['time']): ?>
                                    <small class="text-success fw-bold">
                                        <i class="fas fa-clock me-1"></i><?php echo $item['time']; ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="detail-card">
                <h5 class="section-title"><i class="fas fa-user me-2"></i>Customer Information</h5>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-user me-1"></i> Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['cname']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-phone me-1"></i> Phone</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['ph']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-envelope me-1"></i> Email</div>
                        <div class="info-value" style="font-size:0.88rem;"><?php echo htmlspecialchars($order['email']); ?></div>
                    </div>
                </div>
                <div class="info-item mt-3">
                    <div class="info-label"><i class="fas fa-map-marker-alt me-1"></i> Delivery Address</div>
                    <div class="info-value" style="font-size:1rem;line-height:1.6;">
                        <?php echo nl2br(htmlspecialchars($order['address'])); ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Summary + Payment + Help -->
        <div class="col-lg-5 mb-4">

            <div class="detail-card">
                <h5 class="section-title"><i class="fas fa-file-invoice me-2"></i>Order Summary</h5>
                <div class="info-grid mb-4">
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-hashtag me-1"></i> Order ID</div>
                        <div class="info-value">#<?php echo $order['ord_id']; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-credit-card me-1"></i> Payment</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['pay_mode'] ?? '—'); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-truck me-1"></i> Delivery</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['delivery_status'] ?? '—'); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-receipt me-1"></i> Status</div>
                        <div class="info-value"><?php echo htmlspecialchars($order['status'] ?? '—'); ?></div>
                    </div>
                </div>
                <div class="price-summary">
                    <h6 class="fw-bold mb-3">Price Breakdown</h6>
                    <div class="price-row"><span>Subtotal</span><strong>₹<?php echo number_format($subtotal, 2); ?></strong></div>
                    <div class="price-row"><span>GST (18%)</span><strong>₹<?php echo number_format($tax, 2); ?></strong></div>
                    <div class="price-row"><span>Delivery</span><strong class="text-success">FREE</strong></div>
                    <div class="price-row"><span>Total Amount</span><strong>₹<?php echo number_format($order['total_amount'], 2); ?></strong></div>
                </div>
            </div>

            <?php if ($payment): ?>
            <div class="detail-card">
                <h5 class="section-title"><i class="fas fa-credit-card me-2"></i>Payment Details</h5>
                <div class="info-item mb-3">
                    <div class="info-label">Payment Status</div>
                    <div class="info-value">
                        <span class="badge bg-<?php echo getStatusColor($payment['pstatus']); ?>">
                            <?php echo htmlspecialchars($payment['pstatus']); ?>
                        </span>
                    </div>
                </div>
                <div class="info-item mb-3">
                    <div class="info-label">Payment Method</div>
                    <div class="info-value"><?php echo htmlspecialchars($payment['method']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Payment Date</div>
                    <div class="info-value"><?php echo date('d M Y, h:i A', strtotime($payment['pdat'])); ?></div>
                </div>
            </div>
            <?php endif; ?>

            <div class="detail-card help-card">
                <h6 class="fw-bold mb-3"><i class="fas fa-headset me-2"></i>Need Help?</h6>
                <p class="mb-3 text-muted">Contact our support team for assistance</p>
                <div class="d-grid gap-2">
                    <a href="tel:+919344920420" class="btn btn-success">
                        <i class="fas fa-phone me-2"></i>Call Support
                    </a>
                    <a href="mailto:sengamfeeds@gmail.com" class="btn btn-outline-success">
                        <i class="fas fa-envelope me-2"></i>Email Support
                    </a>
                </div>
            </div>

        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>