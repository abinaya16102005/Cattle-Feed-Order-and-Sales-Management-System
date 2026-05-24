<?php
include 'dbconnect.php';
session_start();

// Check if admin is logged in
if(!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true){
    header("Location: adminlogin.php");
    exit;
}

// Get order ID from URL
$ord_id = isset($_GET['ord_id']) ? intval($_GET['ord_id']) : 0;

if($ord_id == 0) {
    header("Location: admindashboard.php?page=orders");
    exit;
}

// Fetch order details
$order_query = $conn->query("
    SELECT o.*, 
           c.name as customer_name, 
           c.email as customer_email,
           c.phone as customer_phone,
           c.address as customer_address,
           s.staff_name as delivery_person,
           s.phone as delivery_phone
    FROM orders o
    LEFT JOIN customers c ON o.cus_id = c.cus_id
    LEFT JOIN staff s ON o.delivery_staff_id = s.staff_id
    WHERE o.ord_id = $ord_id
");

if($order_query->num_rows == 0) {
    header("Location: admindashboard.php?page=orders");
    exit;
}

$order = $order_query->fetch_assoc();

// Fetch order items
$items_query = $conn->query("
    SELECT oi.*, fi.fname as product_name, fi.category, fi.unit
    FROM order_items oi
    LEFT JOIN feedinventory fi ON oi.fid = fi.fid
    WHERE oi.ord_id = $ord_id
");

// Fetch order tracking history
$tracking_query = $conn->query("
    SELECT * FROM order_tracking
    WHERE ord_id = $ord_id
    ORDER BY created_at DESC
");

// Fetch payment details if exists
$payment_query = $conn->query("
    SELECT * FROM payments
    WHERE ord_id = $ord_id
");
$payment = $payment_query->num_rows > 0 ? $payment_query->fetch_assoc() : null;

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Order Details #ORD-<?php echo $ord_id; ?> - Feed Management</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* { margin: 0; padding: 0; box-sizing: border-box; }

body {
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    color: #2d3748;
    padding: 40px 20px;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
}

.header-section {
    background: white;
    padding: 30px;
    border-radius: 16px;
    margin-bottom: 30px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
}

.header-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    flex-wrap: wrap;
    gap: 20px;
}

.back-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    padding: 12px 24px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
}

.back-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
}

.order-title {
    font-size: 28px;
    font-weight: 700;
    color: #2d3748;
}

.order-subtitle {
    color: #718096;
    font-size: 14px;
    margin-top: 5px;
}

.action-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.btn {
    padding: 10px 20px;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
}

.btn-primary {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
}

.btn-success {
    background: linear-gradient(135deg, #26de81, #20bf6b);
    color: white;
}

.btn-danger {
    background: linear-gradient(135deg, #fc5c65, #eb3b5a);
    color: white;
}

.btn-print {
    background: linear-gradient(135deg, #45aaf2, #2d98da);
    color: white;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

.content-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
    margin-bottom: 30px;
}

.card {
    background: white;
    padding: 30px;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
}

.card-title {
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 20px;
    color: #2d3748;
    display: flex;
    align-items: center;
    gap: 10px;
}

.card-title .icon {
    font-size: 24px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid #f0f0f0;
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    font-weight: 600;
    color: #4a5568;
}

.info-value {
    color: #2d3748;
    text-align: right;
}

.status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    display: inline-block;
}

.status-badge.pending {
    background: #fff3cd;
    color: #856404;
}

.status-badge.confirmed {
    background: #d1ecf1;
    color: #0c5460;
}

.status-badge.processing {
    background: #e2e3e5;
    color: #383d41;
}

.status-badge.dispatched {
    background: #cce5ff;
    color: #004085;
}

.status-badge.delivered {
    background: #d4edda;
    color: #155724;
}

.status-badge.cancelled {
    background: #f8d7da;
    color: #721c24;
}

.items-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

.items-table th {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    padding: 12px;
    text-align: left;
    font-weight: 600;
    font-size: 14px;
}

.items-table td {
    padding: 12px;
    border-bottom: 1px solid #f0f0f0;
}

.items-table tr:last-child td {
    border-bottom: none;
}

.items-table tr:hover {
    background: rgba(102, 126, 234, 0.05);
}

.total-row {
    background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
    font-weight: 700;
    font-size: 16px;
}

.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline-item {
    position: relative;
    padding-bottom: 30px;
}

.timeline-item:last-child {
    padding-bottom: 0;
}

.timeline-item::before {
    content: '';
    position: absolute;
    left: -23px;
    top: 0;
    width: 2px;
    height: 100%;
    background: #e2e8f0;
}

.timeline-item:last-child::before {
    display: none;
}

.timeline-dot {
    position: absolute;
    left: -30px;
    top: 0;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea, #764ba2);
    border: 3px solid white;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

.timeline-content {
    background: #f7fafc;
    padding: 15px;
    border-radius: 8px;
}

.timeline-title {
    font-weight: 600;
    color: #2d3748;
    margin-bottom: 5px;
}

.timeline-desc {
    color: #718096;
    font-size: 14px;
    margin-bottom: 5px;
}

.timeline-time {
    color: #a0aec0;
    font-size: 12px;
}

.customer-info {
    background: linear-gradient(135deg, rgba(102, 126, 234, 0.05), rgba(118, 75, 162, 0.05));
    padding: 20px;
    border-radius: 12px;
    margin-top: 20px;
}

.customer-info p {
    margin: 8px 0;
    color: #4a5568;
}

.customer-info strong {
    color: #2d3748;
}

.alert {
    padding: 15px 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-weight: 500;
}

.alert.info {
    background: #d1ecf1;
    color: #0c5460;
    border-left: 4px solid #17a2b8;
}

.alert.warning {
    background: #fff3cd;
    color: #856404;
    border-left: 4px solid #ffc107;
}

@media (max-width: 968px) {
    .content-grid {
        grid-template-columns: 1fr;
    }
    
    .header-top {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .action-buttons {
        width: 100%;
    }
    
    .btn {
        flex: 1;
        text-align: center;
    }
}

@media print {
    body {
        background: white;
        padding: 0;
    }
    
    .back-btn,
    .action-buttons {
        display: none !important;
    }
    
    .card {
        box-shadow: none;
        border: 1px solid #ddd;
    }
}
</style>
</head>

<body>

<div class="container">
    <!-- Header Section -->
    <div class="header-section">
        <div class="header-top">
            <div>
                <a href="admindashboard.php?page=orders" class="back-btn">
                    ← Back to Orders
                </a>
            </div>
            <div class="action-buttons">
                <button class="btn btn-print" onclick="window.print()">🖨️ Print</button>
                <button class="btn btn-primary" onclick="updateStatus()">📝 Update Status</button>
                <?php if(!$order['delivery_staff_id'] && $order['order_status'] != 'Cancelled'): ?>
                <button class="btn btn-success" onclick="assignDelivery()">🚚 Assign Delivery</button>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="order-title">Order #ORD-<?php echo $ord_id; ?></div>
        <div class="order-subtitle">
            Placed on <?php echo date('F d, Y \a\t h:i A', strtotime($order['created_at'])); ?>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="content-grid">
        <!-- Left Column -->
        <div>
            <!-- Order Items -->
            <div class="card">
                <div class="card-title">
                    <span class="icon">📦</span>
                    Order Items
                </div>
                
                <?php if($items_query->num_rows > 0): ?>
                <table class="items-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Unit Price</th>
                            <th>Quantity</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $subtotal = 0;
                        while($item = $items_query->fetch_assoc()): 
                            $subtotal += $item['total_price'];
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($item['product_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($item['category'] ?? 'General'); ?></td>
                            <td>₹<?php echo number_format($item['unit_price'], 2); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td><strong>₹<?php echo number_format($item['total_price'], 2); ?></strong></td>
                        </tr>
                        <?php endwhile; ?>
                        <tr class="total-row">
                            <td colspan="4" style="text-align: right;">Total Amount:</td>
                            <td>₹<?php echo number_format($order['total_amount'], 2); ?></td>
                        </tr>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="alert info">No items found for this order.</div>
                <?php endif; ?>
            </div>

            <!-- Customer Information -->
            <div class="card" style="margin-top: 30px;">
                <div class="card-title">
                    <span class="icon">👤</span>
                    Customer Information
                </div>
                <div class="customer-info">
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($order['customer_name'] ?? 'N/A'); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($order['customer_email'] ?? 'N/A'); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['customer_phone'] ?? 'N/A'); ?></p>
                    <p><strong>Address:</strong> <?php echo htmlspecialchars($order['customer_address'] ?? 'N/A'); ?></p>
                </div>
            </div>

            <!-- Tracking History -->
            <?php if($tracking_query->num_rows > 0): ?>
            <div class="card" style="margin-top: 30px;">
                <div class="card-title">
                    <span class="icon">📍</span>
                    Tracking History
                </div>
                <div class="timeline">
                    <?php while($track = $tracking_query->fetch_assoc()): ?>
                    <div class="timeline-item">
                        <div class="timeline-dot"></div>
                        <div class="timeline-content">
                            <div class="timeline-title"><?php echo htmlspecialchars($track['status']); ?></div>
                            <?php if($track['description']): ?>
                            <div class="timeline-desc"><?php echo htmlspecialchars($track['description']); ?></div>
                            <?php endif; ?>
                            <div class="timeline-time">
                                <?php echo date('F d, Y \a\t h:i A', strtotime($track['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Right Column -->
        <div>
            <!-- Order Status -->
            <div class="card">
                <div class="card-title">
                    <span class="icon">📊</span>
                    Order Status
                </div>
                <div class="info-row">
                    <div class="info-label">Order Status:</div>
                    <div class="info-value">
                        <span class="status-badge <?php echo strtolower(str_replace(' ', '', $order['order_status'])); ?>">
                            <?php echo $order['order_status']; ?>
                        </span>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-label">Delivery Status:</div>
                    <div class="info-value">
                        <span class="status-badge <?php echo strtolower(str_replace(' ', '', $order['delivery_status'])); ?>">
                            <?php echo $order['delivery_status']; ?>
                        </span>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-label">Tracking:</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['tracking_status']); ?></div>
                </div>
            </div>

            <!-- Payment Information -->
            <div class="card" style="margin-top: 30px;">
                <div class="card-title">
                    <span class="icon">💳</span>
                    Payment Information
                </div>
                <div class="info-row">
                    <div class="info-label">Payment Method:</div>
                    <div class="info-value"><?php echo $order['pay_mode']; ?></div>
                </div>
                <?php if($payment): ?>
                <div class="info-row">
                    <div class="info-label">Payment Status:</div>
                    <div class="info-value">
                        <span class="status-badge <?php echo strtolower($payment['payment_status']); ?>">
                            <?php echo $payment['payment_status']; ?>
                        </span>
                    </div>
                </div>
                <?php if($payment['transaction_id']): ?>
                <div class="info-row">
                    <div class="info-label">Transaction ID:</div>
                    <div class="info-value"><?php echo htmlspecialchars($payment['transaction_id']); ?></div>
                </div>
                <?php endif; ?>
                <?php endif; ?>
                <div class="info-row">
                    <div class="info-label">Total Amount:</div>
                    <div class="info-value"><strong>₹<?php echo number_format($order['total_amount'], 2); ?></strong></div>
                </div>
            </div>

            <!-- Delivery Information -->
            <?php if($order['delivery_staff_id']): ?>
            <div class="card" style="margin-top: 30px;">
                <div class="card-title">
                    <span class="icon">🚚</span>
                    Delivery Information
                </div>
                <div class="info-row">
                    <div class="info-label">Delivery Person:</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['delivery_person']); ?></div>
                </div>
                <div class="info-row">
                    <div class="info-label">Contact:</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['delivery_phone'] ?? 'N/A'); ?></div>
                </div>
                <?php if($order['expected_delivery']): ?>
                <div class="info-row">
                    <div class="info-label">Expected Delivery:</div>
                    <div class="info-value"><?php echo date('d M Y', strtotime($order['expected_delivery'])); ?></div>
                </div>
                <?php endif; ?>
                <?php if($order['delivery_notes']): ?>
                <div class="info-row">
                    <div class="info-label">Notes:</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['delivery_notes']); ?></div>
                </div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="card" style="margin-top: 30px;">
                <div class="card-title">
                    <span class="icon">⚠️</span>
                    Delivery Information
                </div>
                <div class="alert warning">
                    No delivery staff assigned yet.
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function updateStatus() {
    window.location.href = 'admindashboard.php?page=orders&action=update&ord_id=<?php echo $ord_id; ?>';
}

function assignDelivery() {
    window.location.href = 'admindashboard.php?page=orders&action=assign&ord_id=<?php echo $ord_id; ?>';
}
</script>

</body>
</html>