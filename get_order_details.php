<?php
// FILE: feedms/get_order_details.php
// AJAX handler for fetching order details

session_start();
require_once 'db_connect.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo '<div class="alert alert-danger"><i class="fas fa-lock me-2"></i>Unauthorized access</div>';
    exit();
}

if (!isset($_GET['order_id'])) {
    echo '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>Order ID not provided</div>';
    exit();
}

$order_id = intval($_GET['order_id']);

// Fetch order details
$order_sql = "SELECT o.*, c.cname, c.ph, c.email, c.address,
              p.pstatus, p.transaction_id
              FROM orders o
              LEFT JOIN customers c ON o.cus_id = c.cus_id
              LEFT JOIN payment p ON o.ord_id = p.ord_id
              WHERE o.ord_id = ?";

$stmt = $conn->prepare($order_sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    echo '<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>Order not found</div>';
    exit();
}

// Fetch order items
$items_sql = "SELECT oi.*, f.fname, f.price, f.unit
              FROM order_items oi
              LEFT JOIN feedinventory f ON oi.fid = f.fid
              WHERE oi.ord_id = ?";

$stmt = $conn->prepare($items_sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items = $stmt->get_result();
$stmt->close();
?>

<style>
    .detail-section {
        margin-bottom: 25px;
        padding: 20px;
        background: #f8f9fa;
        border-radius: 12px;
        border-left: 4px solid #155724;
    }
    
    .detail-section h6 {
        color: #155724;
        font-weight: 700;
        margin-bottom: 15px;
        font-size: 1rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .detail-row {
        display: flex;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px solid #dee2e6;
    }
    
    .detail-row:last-child {
        border-bottom: none;
    }
    
    .detail-label {
        font-weight: 600;
        color: #495057;
        display: flex;
        align-items: center;
    }
    
    .detail-label i {
        margin-right: 8px;
        color: #155724;
        width: 20px;
    }
    
    .detail-value {
        color: #212529;
        font-weight: 500;
        text-align: right;
    }
    
    .item-card {
        background: white;
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 12px;
        border: 1px solid #e9ecef;
        transition: all 0.3s;
    }
    
    .item-card:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        transform: translateY(-2px);
    }
    
    .item-name {
        font-weight: 700;
        color: #155724;
        font-size: 1.05rem;
        margin-bottom: 8px;
    }
    
    .item-details {
        display: flex;
        justify-content: space-between;
        font-size: 0.9rem;
        color: #6c757d;
    }
    
    .status-badge {
        padding: 8px 16px;
        border-radius: 25px;
        font-weight: 600;
        font-size: 0.85rem;
        display: inline-block;
    }
    
    .timeline {
        position: relative;
        padding-left: 30px;
    }
    
    .timeline::before {
        content: '';
        position: absolute;
        left: 8px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: #dee2e6;
    }
    
    .timeline-item {
        position: relative;
        padding-bottom: 20px;
    }
    
    .timeline-item::before {
        content: '';
        position: absolute;
        left: -26px;
        top: 0;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #155724;
        border: 3px solid white;
        box-shadow: 0 0 0 2px #155724;
    }
    
    .timeline-content {
        background: white;
        padding: 12px 15px;
        border-radius: 8px;
        border: 1px solid #e9ecef;
    }
    
    .total-section {
        background: linear-gradient(135deg, #155724, #27ae60);
        color: white;
        padding: 20px;
        border-radius: 12px;
        margin-top: 20px;
    }
    
    .total-row {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        font-size: 1.1rem;
    }
    
    .total-row.grand-total {
        border-top: 2px solid rgba(255,255,255,0.3);
        margin-top: 10px;
        padding-top: 15px;
        font-size: 1.4rem;
        font-weight: 800;
    }
</style>

<div class="container-fluid p-0">
    <!-- Order Header -->
    <div class="detail-section" style="background: linear-gradient(135deg, #155724, #27ae60); color: white; border-left: none;">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-1"><i class="fas fa-hashtag me-2"></i>Order #<?php echo $order['ord_id']; ?></h4>
                <p class="mb-0 opacity-75">
                    <i class="fas fa-calendar me-2"></i>
                    Placed on <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?>
                </p>
            </div>
            <div class="text-end">
                <span class="status-badge <?php 
                    echo $order['order_status'] === 'Delivered' ? 'bg-success' : 
                        ($order['order_status'] === 'Cancelled' ? 'bg-danger' : 
                        ($order['order_status'] === 'Processing' ? 'bg-info' : 'bg-warning text-dark'));
                ?>">
                    <?php echo htmlspecialchars($order['order_status']); ?>
                </span>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Left Column -->
        <div class="col-md-6">
            <!-- Customer Information -->
            <div class="detail-section">
                <h6><i class="fas fa-user-circle me-2"></i>Customer Information</h6>
                <div class="detail-row">
                    <span class="detail-label"><i class="fas fa-user"></i>Name</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['cname']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label"><i class="fas fa-phone"></i>Phone</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['ph']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label"><i class="fas fa-envelope"></i>Email</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['email']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label"><i class="fas fa-map-marker-alt"></i>Address</span>
                    <span class="detail-value" style="max-width: 60%; text-align: right;">
                        <?php echo htmlspecialchars($order['address']); ?>
                    </span>
                </div>
            </div>

            <!-- Payment Information -->
            <div class="detail-section">
                <h6><i class="fas fa-credit-card me-2"></i>Payment Information</h6>
                <div class="detail-row">
                    <span class="detail-label"><i class="fas fa-wallet"></i>Payment Method</span>
                    <span class="detail-value">
                        <span class="badge bg-primary"><?php echo htmlspecialchars($order['pay_mode']); ?></span>
                    </span>
                </div>
                <div class="detail-row">
                    <span class="detail-label"><i class="fas fa-check-circle"></i>Payment Status</span>
                    <span class="detail-value">
                        <span class="badge <?php 
                            echo $order['pstatus'] === 'Completed' ? 'bg-success' : 
                                ($order['pstatus'] === 'Refunded' ? 'bg-danger' : 'bg-warning text-dark');
                        ?>">
                            <?php echo htmlspecialchars($order['pstatus']); ?>
                        </span>
                    </span>
                </div>
                <?php if (!empty($order['transaction_id'])): ?>
                <div class="detail-row">
                    <span class="detail-label"><i class="fas fa-hashtag"></i>Transaction ID</span>
                    <span class="detail-value"><code><?php echo htmlspecialchars($order['transaction_id']); ?></code></span>
                </div>
                <?php endif; ?>
                <div class="detail-row">
                    <span class="detail-label"><i class="fas fa-rupee-sign"></i>Total Amount</span>
                    <span class="detail-value" style="font-size: 1.2rem; font-weight: 700; color: #155724;">
                        ₹<?php echo number_format($order['total_amount'], 2); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div class="col-md-6">
            <!-- Delivery Status -->
            <div class="detail-section">
                <h6><i class="fas fa-shipping-fast me-2"></i>Delivery Status</h6>
                <div class="timeline">
                    <div class="timeline-item">
                        <div class="timeline-content">
                            <strong><i class="fas fa-tasks me-2"></i>Order Status</strong>
                            <p class="mb-0 text-muted mt-1"><?php echo htmlspecialchars($order['order_status']); ?></p>
                        </div>
                    </div>
                    <div class="timeline-item">
                        <div class="timeline-content">
                            <strong><i class="fas fa-truck me-2"></i>Delivery Status</strong>
                            <p class="mb-0 text-muted mt-1"><?php echo htmlspecialchars($order['delivery_status']); ?></p>
                        </div>
                    </div>
                    <div class="timeline-item" style="padding-bottom: 0;">
                        <div class="timeline-content">
                            <strong><i class="fas fa-info-circle me-2"></i>Tracking Info</strong>
                            <p class="mb-0 text-muted mt-1">
                                <?php echo htmlspecialchars($order['tracking_status']); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Items -->
    <div class="detail-section">
        <h6><i class="fas fa-shopping-cart me-2"></i>Order Items</h6>
        <?php 
        $subtotal = 0;
        if ($items && $items->num_rows > 0): 
            while ($item = $items->fetch_assoc()): 
                $item_total = $item['quantity'] * $item['price'];
                $subtotal += $item_total;
        ?>
            <div class="item-card">
                <div class="item-name">
                    <i class="fas fa-box me-2"></i><?php echo htmlspecialchars($item['fname']); ?>
                </div>
                <div class="item-details">
                    <div>
                        <span class="badge bg-secondary">Qty: <?php echo $item['quantity']; ?> <?php echo htmlspecialchars($item['unit']); ?></span>
                        <span class="ms-2">× ₹<?php echo number_format($item['price'], 2); ?></span>
                    </div>
                    <div>
                        <strong style="color: #155724; font-size: 1.1rem;">₹<?php echo number_format($item_total, 2); ?></strong>
                    </div>
                </div>
            </div>
        <?php 
            endwhile;
        else: 
        ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>No items found for this order
            </div>
        <?php endif; ?>

        <!-- Order Total -->
        <div class="total-section">
            <div class="total-row">
                <span><i class="fas fa-calculator me-2"></i>Subtotal</span>
                <span>₹<?php echo number_format($subtotal, 2); ?></span>
            </div>
            <div class="total-row">
                <span><i class="fas fa-plus me-2"></i>Tax & Charges</span>
                <span>₹<?php echo number_format($order['total_amount'] - $subtotal, 2); ?></span>
            </div>
            <div class="total-row grand-total">
                <span><i class="fas fa-receipt me-2"></i>GRAND TOTAL</span>
                <span>₹<?php echo number_format($order['total_amount'], 2); ?></span>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="detail-section" style="background: #fff3cd; border-left-color: #ffc107;">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div class="mb-3 mb-md-0">
                <h6 class="mb-2" style="color: #856404;"><i class="fas fa-bolt me-2"></i>Quick Actions</h6>
                <p class="mb-0 text-muted" style="font-size: 0.9rem;">
                    Manage this order directly from the management interface
                </p>
            </div>
            <div>
                <?php if ($order['order_status'] !== 'Cancelled' && $order['order_status'] !== 'Delivered'): ?>
                    <button class="btn btn-success me-2 mb-2 mb-md-0" onclick="updateOrderFromModal(<?php echo $order['ord_id']; ?>)">
                        <i class="fas fa-edit me-2"></i>Update Status
                    </button>
                    <button class="btn btn-danger mb-2 mb-md-0" onclick="cancelOrderFromModal(<?php echo $order['ord_id']; ?>)">
                        <i class="fas fa-times me-2"></i>Cancel Order
                    </button>
                <?php else: ?>
                    <span class="badge bg-secondary p-3">
                        <i class="fas fa-lock me-2"></i>Order is <?php echo $order['order_status']; ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    function updateOrderFromModal(orderId) {
        // Close the view modal
        const viewModal = bootstrap.Modal.getInstance(document.getElementById('viewModal'));
        if (viewModal) {
            viewModal.hide();
        }
        
        // Get order details and open update modal
        setTimeout(() => {
            const orderStatus = '<?php echo addslashes($order['order_status']); ?>';
            const deliveryStatus = '<?php echo addslashes($order['delivery_status']); ?>';
            const trackingStatus = '<?php echo addslashes($order['tracking_status']); ?>';
            updateOrder(orderId, orderStatus, deliveryStatus, trackingStatus);
        }, 300);
    }
    
    function cancelOrderFromModal(orderId) {
        // Close the view modal
        const viewModal = bootstrap.Modal.getInstance(document.getElementById('viewModal'));
        if (viewModal) {
            viewModal.hide();
        }
        
        // Open cancel modal
        setTimeout(() => {
            cancelOrder(orderId);
        }, 300);
    }
</script>

<?php
$conn->close();
?>