<?php
// FILE: feedms/cancel_order.php
// Customer Order Cancellation with Reason

session_start();
require_once 'db_connect.php';

// Check if customer is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: customer_login.php?error=unauthorized");
    exit();
}

$customer_id = $_SESSION['user_id'];
$customer_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Customer';

// Get order ID
if (!isset($_GET['order_id']) || empty($_GET['order_id'])) {
    $_SESSION['error_msg'] = "Invalid order ID.";
    header("Location: my_orders.php");
    exit();
}

$order_id = intval($_GET['order_id']);

// Fetch order details
$order_sql = "SELECT o.ord_id, o.cus_id, o.order_status, o.delivery_status, 
                     o.total_amount, o.created_at, o.pay_mode,
                     c.cname, c.ph, c.email
              FROM orders o
              JOIN customers c ON o.cus_id = c.cus_id
              WHERE o.ord_id = ? AND o.cus_id = ?";

$stmt = $conn->prepare($order_sql);
$stmt->bind_param("ii", $order_id, $customer_id);
$stmt->execute();
$order_result = $stmt->get_result();

if ($order_result->num_rows === 0) {
    $_SESSION['error_msg'] = "Order not found or you don't have permission to cancel this order.";
    header("Location: my_orders.php");
    exit();
}

$order = $order_result->fetch_assoc();
$stmt->close();

// Check if order can be cancelled
$cancellable_statuses = ['Pending', 'Processing', 'Confirmed'];
if (!in_array($order['order_status'], $cancellable_statuses)) {
    $_SESSION['error_msg'] = "This order cannot be cancelled. Current status: " . $order['order_status'];
    header("Location: my_orders.php");
    exit();
}

// Handle cancellation submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_cancel'])) {
    $cancellation_reason = trim($_POST['cancellation_reason']);
    $additional_comments = trim($_POST['additional_comments']);
    
    if (empty($cancellation_reason)) {
        $error_msg = "Please select a reason for cancellation.";
    } else {
        // Begin transaction
        $conn->begin_transaction();
        
        try {
            // Update order status to Cancelled
            $update_order = "UPDATE orders 
                            SET order_status = 'Cancelled', 
                                delivery_status = 'Cancelled',
                                tracking_status = 'Order Cancelled by Customer'
                            WHERE ord_id = ? AND cus_id = ?";
            $stmt = $conn->prepare($update_order);
            $stmt->bind_param("ii", $order_id, $customer_id);
            $stmt->execute();
            $stmt->close();
            
            // Insert cancellation record
            $cancellation_info = $cancellation_reason;
            if (!empty($additional_comments)) {
                $cancellation_info .= " - " . $additional_comments;
            }
            
            // Check if cancellations table exists, if not create it
            $table_check = "SHOW TABLES LIKE 'order_cancellations'";
            $table_exists = $conn->query($table_check);
            
            if ($table_exists->num_rows == 0) {
                // Create cancellations table if it doesn't exist
                $create_table = "CREATE TABLE order_cancellations (
                    cancellation_id INT AUTO_INCREMENT PRIMARY KEY,
                    ord_id INT NOT NULL,
                    cus_id INT NOT NULL,
                    cancellation_reason VARCHAR(255) NOT NULL,
                    additional_comments TEXT,
                    cancelled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (ord_id) REFERENCES orders(ord_id) ON DELETE CASCADE,
                    FOREIGN KEY (cus_id) REFERENCES customers(cus_id) ON DELETE CASCADE
                )";
                $conn->query($create_table);
            }
            
            // Insert cancellation record
            $insert_cancellation = "INSERT INTO order_cancellations 
                                   (ord_id, cus_id, cancellation_reason, additional_comments) 
                                   VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($insert_cancellation);
            $stmt->bind_param("iiss", $order_id, $customer_id, $cancellation_reason, $additional_comments);
            $stmt->execute();
            $stmt->close();
            
            // Restore product stock (if order items table exists)
            $items_check = "SHOW TABLES LIKE 'order_items'";
            $items_exists = $conn->query($items_check);
            
            if ($items_exists->num_rows > 0) {
                $restore_stock = "UPDATE feedinventory fi
                                 INNER JOIN order_items oi ON fi.fid = oi.fid
                                 SET fi.stock = fi.stock + oi.quantity
                                 WHERE oi.ord_id = ?";
                $stmt = $conn->prepare($restore_stock);
                $stmt->bind_param("i", $order_id);
                $stmt->execute();
                $stmt->close();
            }
            
            // Commit transaction
            $conn->commit();
            
            $_SESSION['success_msg'] = "Order #$order_id has been cancelled successfully. Refund will be processed within 5-7 business days.";
            header("Location: my_orders.php");
            exit();
            
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            $error_msg = "Failed to cancel order. Please try again or contact support.";
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancel Order #<?php echo $order_id; ?> - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    
    <style>
        :root {
            --primary-green: #27ae60;
            --primary-dark: #229954;
            --danger-red: #dc3545;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 40px 0;
        }

        .cancel-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .cancel-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
            margin-bottom: 30px;
        }

        .cancel-header {
            text-align: center;
            padding-bottom: 30px;
            border-bottom: 3px solid #f1f3f5;
            margin-bottom: 30px;
        }

        .cancel-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #fff3cd, #ffe69c);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 3rem;
            color: #856404;
        }

        .order-summary {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
        }

        .order-detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #dee2e6;
        }

        .order-detail-row:last-child {
            border-bottom: none;
        }

        .order-detail-label {
            font-weight: 600;
            color: #6c757d;
        }

        .order-detail-value {
            font-weight: 700;
            color: #212529;
        }

        .reason-option {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
        }

        .reason-option:hover {
            border-color: var(--primary-green);
            background: #f8fff9;
            transform: translateX(5px);
        }

        .reason-option.selected {
            border-color: var(--primary-green);
            background: linear-gradient(135deg, #f0fff4, #d4edda);
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.2);
        }

        .reason-radio {
            width: 24px;
            height: 24px;
            margin-right: 15px;
            cursor: pointer;
            accent-color: var(--primary-green);
        }

        .reason-text {
            flex: 1;
        }

        .reason-icon {
            font-size: 1.5rem;
            margin-right: 15px;
            opacity: 0.6;
        }

        .reason-option.selected .reason-icon {
            opacity: 1;
            color: var(--primary-green);
        }

        .warning-box {
            background: linear-gradient(135deg, #fff3cd, #ffe69c);
            border-left: 5px solid #ffc107;
            padding: 20px;
            border-radius: 12px;
            margin: 25px 0;
        }

        .warning-box ul {
            margin-bottom: 0;
            padding-left: 20px;
        }

        .warning-box li {
            margin-bottom: 8px;
        }

        .btn-cancel-order {
            background: linear-gradient(135deg, var(--danger-red), #c82333);
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 25px;
            font-weight: 700;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            width: 100%;
        }

        .btn-cancel-order:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(220, 53, 69, 0.4);
            color: white;
        }

        .btn-back {
            background: white;
            color: #6c757d;
            border: 2px solid #dee2e6;
            padding: 15px 40px;
            border-radius: 25px;
            font-weight: 700;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            width: 100%;
        }

        .btn-back:hover {
            background: #f8f9fa;
            border-color: #adb5bd;
            transform: translateY(-2px);
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 800;
            color: #212529;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }

        .section-title i {
            margin-right: 12px;
            color: var(--primary-green);
        }

        textarea.form-control {
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 15px;
            transition: all 0.3s ease;
        }

        textarea.form-control:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 0.25rem rgba(39, 174, 96, 0.25);
        }
    </style>
</head>
<body>

    <div class="cancel-container">
        
        <!-- Cancel Card -->
        <div class="cancel-card">
            
            <!-- Header -->
            <div class="cancel-header">
                <div class="cancel-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h2 class="fw-bold mb-2">Cancel Order</h2>
                <p class="text-muted mb-0">We're sorry to see you cancel your order</p>
            </div>

            <?php if (isset($error_msg)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_msg; ?>
                </div>
            <?php endif; ?>

            <!-- Order Summary -->
            <div class="order-summary">
                <h5 class="fw-bold mb-3"><i class="fas fa-receipt me-2"></i>Order Summary</h5>
                
                <div class="order-detail-row">
                    <span class="order-detail-label">Order ID:</span>
                    <span class="order-detail-value">#<?php echo $order_id; ?></span>
                </div>
                
                <div class="order-detail-row">
                    <span class="order-detail-label">Order Date:</span>
                    <span class="order-detail-value"><?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></span>
                </div>
                
                <div class="order-detail-row">
                    <span class="order-detail-label">Order Status:</span>
                    <span class="order-detail-value">
                        <span class="badge bg-warning"><?php echo htmlspecialchars($order['order_status']); ?></span>
                    </span>
                </div>
                
                <div class="order-detail-row">
                    <span class="order-detail-label">Payment Mode:</span>
                    <span class="order-detail-value"><?php echo htmlspecialchars($order['pay_mode']); ?></span>
                </div>
                
                <div class="order-detail-row">
                    <span class="order-detail-label">Total Amount:</span>
                    <span class="order-detail-value" style="color: var(--primary-green); font-size: 1.3rem;">
                        ₹<?php echo number_format($order['total_amount'], 2); ?>
                    </span>
                </div>
            </div>

            <!-- Cancellation Form -->
            <form method="POST" id="cancellationForm">
                
                <!-- Reason Selection -->
                <div class="mb-4">
                    <div class="section-title">
                        <i class="fas fa-question-circle"></i>
                        Why are you cancelling this order?
                    </div>
                    
                    <label class="reason-option" onclick="selectReason(this)">
                        <input type="radio" name="cancellation_reason" value="Changed my mind" class="reason-radio" required>
                        <i class="fas fa-mind-share reason-icon"></i>
                        <span class="reason-text">
                            <strong>Changed my mind</strong><br>
                            <small class="text-muted">I no longer need this product</small>
                        </span>
                    </label>
                    
                    <label class="reason-option" onclick="selectReason(this)">
                        <input type="radio" name="cancellation_reason" value="Found better price elsewhere" class="reason-radio" required>
                        <i class="fas fa-tag reason-icon"></i>
                        <span class="reason-text">
                            <strong>Found better price elsewhere</strong><br>
                            <small class="text-muted">I found a cheaper alternative</small>
                        </span>
                    </label>
                    
                    <label class="reason-option" onclick="selectReason(this)">
                        <input type="radio" name="cancellation_reason" value="Ordered by mistake" class="reason-radio" required>
                        <i class="fas fa-exclamation-circle reason-icon"></i>
                        <span class="reason-text">
                            <strong>Ordered by mistake</strong><br>
                            <small class="text-muted">I placed this order accidentally</small>
                        </span>
                    </label>
                    
                    <label class="reason-option" onclick="selectReason(this)">
                        <input type="radio" name="cancellation_reason" value="Delivery taking too long" class="reason-radio" required>
                        <i class="fas fa-clock reason-icon"></i>
                        <span class="reason-text">
                            <strong>Delivery taking too long</strong><br>
                            <small class="text-muted">I need the product sooner</small>
                        </span>
                    </label>
                    
                    <label class="reason-option" onclick="selectReason(this)">
                        <input type="radio" name="cancellation_reason" value="Want to modify order" class="reason-radio" required>
                        <i class="fas fa-edit reason-icon"></i>
                        <span class="reason-text">
                            <strong>Want to modify order</strong><br>
                            <small class="text-muted">Need to change quantity or product</small>
                        </span>
                    </label>
                    
                    <label class="reason-option" onclick="selectReason(this)">
                        <input type="radio" name="cancellation_reason" value="Payment issues" class="reason-radio" required>
                        <i class="fas fa-credit-card reason-icon"></i>
                        <span class="reason-text">
                            <strong>Payment issues</strong><br>
                            <small class="text-muted">Problems with payment method</small>
                        </span>
                    </label>
                    
                    <label class="reason-option" onclick="selectReason(this)">
                        <input type="radio" name="cancellation_reason" value="Other reason" class="reason-radio" required>
                        <i class="fas fa-ellipsis-h reason-icon"></i>
                        <span class="reason-text">
                            <strong>Other reason</strong><br>
                            <small class="text-muted">Please specify below</small>
                        </span>
                    </label>
                </div>

                <!-- Additional Comments -->
                <div class="mb-4">
                    <div class="section-title">
                        <i class="fas fa-comment-dots"></i>
                        Additional Comments (Optional)
                    </div>
                    <textarea name="additional_comments" class="form-control" rows="4" 
                              placeholder="Please provide any additional details about your cancellation..."></textarea>
                </div>

                <!-- Warning Box -->
                <div class="warning-box">
                    <h6 class="fw-bold mb-3">
                        <i class="fas fa-info-circle me-2"></i>Important Information:
                    </h6>
                    <ul>
                        <li>Once cancelled, this order cannot be restored</li>
                        <li>Refund will be processed to your original payment method</li>
                        <li>Refund processing time: 5-7 business days</li>
                        <li>For Cash on Delivery orders, no refund processing is needed</li>
                    </ul>
                </div>

                <!-- Action Buttons -->
                <div class="row g-3">
                    <div class="col-md-6">
                        <a href="my_orders.php" class="btn btn-back">
                            <i class="fas fa-arrow-left me-2"></i>Go Back
                        </a>
                    </div>
                    <div class="col-md-6">
                        <button type="submit" name="confirm_cancel" class="btn btn-cancel-order" 
                                onclick="return confirm('Are you sure you want to cancel this order? This action cannot be undone.')">
                            <i class="fas fa-times-circle me-2"></i>Confirm Cancellation
                        </button>
                    </div>
                </div>
            </form>

        </div>

        <!-- Help Section -->
        <div class="cancel-card text-center">
            <h5 class="fw-bold mb-3">Need Help?</h5>
            <p class="text-muted mb-3">
                If you're facing any issues with your order, our support team is here to help you.
            </p>
            <a href="contact.php" class="btn btn-outline-primary">
                <i class="fas fa-headset me-2"></i>Contact Support
            </a>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectReason(element) {
            // Remove selected class from all options
            document.querySelectorAll('.reason-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            
            // Add selected class to clicked option
            element.classList.add('selected');
            
            // Check the radio button
            element.querySelector('.reason-radio').checked = true;
        }
        
        // Form validation
        document.getElementById('cancellationForm').addEventListener('submit', function(e) {
            const selectedReason = document.querySelector('input[name="cancellation_reason"]:checked');
            
            if (!selectedReason) {
                e.preventDefault();
                alert('Please select a reason for cancellation.');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>

<?php 
$conn->close();
?>