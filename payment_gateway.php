<?php
// FILE: feedms/payment_gateway.php
session_start();
require_once 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: customer_login.php");
    exit();
}

// Check if pending order exists
if (!isset($_SESSION['pending_order'])) {
    $_SESSION['error_msg'] = "No pending order found.";
    header("Location: products.php");
    exit();
}

$order_data = $_SESSION['pending_order'];
$payment_method = $order_data['payment_method'];

// Handle payment confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment'])) {
    $transaction_id = 'TXN' . time() . rand(1000, 9999);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Insert into orders table
        $order_sql = "INSERT INTO orders (cus_id, pay_mode, status, total_amount, 
                     order_status, delivery_status, tracking_status, created_at) 
                     VALUES (?, ?, 'Placed', ?, 'Pending', 'Not Dispatched', 
                     'Order Received and Being Processed', NOW())";
        $stmt = $conn->prepare($order_sql);
        $stmt->bind_param("isd", $order_data['customer_id'], $payment_method, $order_data['total']);
        $stmt->execute();
        $order_id = $conn->insert_id;
        $stmt->close();
        
        // Insert into order_items table
        $item_sql = "INSERT INTO order_items (ord_id, fid, product_name, quantity, 
                    unit_price, total_price) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($item_sql);
        $item_total = $order_data['quantity'] * $order_data['unit_price'];
        $stmt->bind_param("iisidd", $order_id, $order_data['fid'], $order_data['product_name'], 
                        $order_data['quantity'], $order_data['unit_price'], $item_total);
        $stmt->execute();
        $stmt->close();
        
        // Insert payment record with transaction ID
        $payment_sql = "INSERT INTO payment (ord_id, pdat, amt, method, pstatus, transaction_id) 
                       VALUES (?, NOW(), ?, ?, 'Completed', ?)";
        $stmt = $conn->prepare($payment_sql);
        $stmt->bind_param("idss", $order_id, $order_data['total'], $payment_method, $transaction_id);
        $stmt->execute();
        $stmt->close();
        
        // Update product stock
        $update_stock_sql = "UPDATE feedinventory SET stock = stock - ? WHERE fid = ?";
        $stmt = $conn->prepare($update_stock_sql);
        $stmt->bind_param("ii", $order_data['quantity'], $order_data['fid']);
        $stmt->execute();
        $stmt->close();
        
        // Update customer address
        $update_addr_sql = "UPDATE customers SET address = ? WHERE cus_id = ?";
        $stmt = $conn->prepare($update_addr_sql);
        $stmt->bind_param("si", $order_data['delivery_address'], $order_data['customer_id']);
        $stmt->execute();
        $stmt->close();
        
        // Commit transaction
        $conn->commit();
        
        // Clear pending order
        unset($_SESSION['pending_order']);
        
        // Redirect to success page
        $_SESSION['success_msg'] = "Payment successful! Order placed.";
        header("Location: order_details.php?order_id=$order_id");
        exit();
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Payment processing failed. Please try again.";
    }
}

// Handle payment cancellation
if (isset($_GET['cancel'])) {
    unset($_SESSION['pending_order']);
    $_SESSION['error_msg'] = "Payment cancelled.";
    header("Location: products.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Gateway - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --primary-light: #27ae60;
            --pastel-green-light: #c8e6c9;
            --pastel-green-mid: #a5d6a7;
            --pastel-green-dark: #81c784;
        }
        
        body {
            /* ✅ UPDATED: Pastel Green background replacing the purple gradient */
            background: linear-gradient(135deg, #c8e6c9 0%, #a5d6a7 50%, #b2dfdb 100%);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .payment-container {
            background: white;
            border-radius: 25px;
            box-shadow: 0 20px 60px rgba(27, 94, 32, 0.2);
            max-width: 500px;
            width: 100%;
            overflow: hidden;
        }
        
        .payment-header {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .payment-body {
            padding: 40px;
        }
        
        .qr-container {
            background: linear-gradient(135deg, #f1f8e9, #dcedc8);
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            margin-bottom: 25px;
        }
        
        .qr-code {
            width: 280px;
            height: 280px;
            background: white;
            border: 5px solid var(--primary-green);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            position: relative;
        }
        
        .qr-placeholder {
            font-size: 6rem;
            color: var(--primary-green);
        }
        
        .amount-display {
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
            border: 3px solid #ffc107;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 25px;
            text-align: center;
        }
        
        .amount-label {
            color: #856404;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .amount-value {
            color: #856404;
            font-size: 2.5rem;
            font-weight: 800;
        }
        
        .payment-instructions {
            background: #e8f5e9;
            border-left: 4px solid var(--primary-light);
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
        }
        
        .btn-confirm {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border: none;
            padding: 15px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 1.1rem;
            width: 100%;
            transition: all 0.3s;
        }
        
        .btn-confirm:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(40, 167, 69, 0.4);
            color: white;
        }
        
        .btn-cancel {
            background: #f8f9fa;
            color: #6c757d;
            border: 2px solid #dee2e6;
            padding: 12px;
            border-radius: 12px;
            font-weight: 600;
            width: 100%;
            margin-top: 10px;
            transition: all 0.3s;
        }
        
        .btn-cancel:hover {
            background: #e9ecef;
            border-color: #adb5bd;
        }
        
        .payment-icon {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 2.5rem;
        }
        
        .order-details {
            background: #f1f8e9;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #c8e6c9;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        .qr-code {
            animation: pulse 2s infinite;
        }
    </style>
</head>
<body>
    <div class="payment-container">
        <div class="payment-header">
            <div class="payment-icon">
                <?php if ($payment_method === 'UPI'): ?>
                    <i class="fas fa-mobile-alt text-info"></i>
                <?php elseif ($payment_method === 'Card'): ?>
                    <i class="fas fa-credit-card text-primary"></i>
                <?php else: ?>
                    <i class="fas fa-wallet text-success"></i>
                <?php endif; ?>
            </div>
            <h3 class="mb-2">
                <?php 
                if ($payment_method === 'UPI') {
                    echo 'UPI Payment';
                } elseif ($payment_method === 'Card') {
                    echo 'Card Payment';
                } else {
                    echo 'Online Payment';
                }
                ?>
            </h3>
            <p class="mb-0 opacity-75">Secure Payment Gateway</p>
        </div>
        
        <div class="payment-body">
            
            <!-- Amount Display -->
            <div class="amount-display">
                <div class="amount-label">
                    <i class="fas fa-rupee-sign me-1"></i>TOTAL AMOUNT
                </div>
                <div class="amount-value">
                    ₹<?php echo number_format($order_data['total'], 2); ?>
                </div>
            </div>
            
            <!-- Order Details -->
            <div class="order-details">
                <div class="detail-row">
                    <span><i class="fas fa-box text-muted me-2"></i>Product:</span>
                    <strong><?php echo htmlspecialchars($order_data['product_name']); ?></strong>
                </div>
                <div class="detail-row">
                    <span><i class="fas fa-shopping-cart text-muted me-2"></i>Quantity:</span>
                    <strong><?php echo $order_data['quantity']; ?> units</strong>
                </div>
                <div class="detail-row">
                    <span><i class="fas fa-tag text-muted me-2"></i>Subtotal:</span>
                    <strong>₹<?php echo number_format($order_data['subtotal'], 2); ?></strong>
                </div>
                <div class="detail-row">
                    <span><i class="fas fa-percent text-muted me-2"></i>Tax (18%):</span>
                    <strong>₹<?php echo number_format($order_data['tax'], 2); ?></strong>
                </div>
            </div>
            
            <?php if ($payment_method === 'UPI'): ?>
            <!-- QR Code for UPI -->
            <div class="qr-container">
                <h5 class="mb-3"><i class="fas fa-qrcode me-2"></i>Scan QR Code</h5>
                <div class="qr-code">
                    <!-- Replace with actual QR code image -->
                    <i class="fas fa-qrcode qr-placeholder"></i>
                    <!-- <img src="path/to/gpay-qr-code.png" alt="GPay QR" style="width: 100%; height: 100%; object-fit: contain;"> -->
                </div>
                <p class="text-muted mb-0">
                    <small>Scan with any UPI app (GPay, PhonePe, Paytm, etc.)</small>
                </p>
            </div>
            
            <div class="payment-instructions">
                <strong><i class="fas fa-info-circle me-2"></i>Payment Instructions:</strong>
                <ol class="mb-0 mt-2 ps-3">
                    <li>Open your UPI app (GPay/PhonePe/Paytm)</li>
                    <li>Scan the QR code above</li>
                    <li>Verify amount: ₹<?php echo number_format($order_data['total'], 2); ?></li>
                    <li>Complete the payment</li>
                    <li>Click "I Have Paid" button below</li>
                </ol>
            </div>
            <?php elseif ($payment_method === 'Card'): ?>
            <div class="payment-instructions">
                <strong><i class="fas fa-info-circle me-2"></i>Payment Instructions:</strong>
                <ol class="mb-0 mt-2 ps-3">
                    <li>Click "Proceed to Payment" below</li>
                    <li>Enter your card details securely</li>
                    <li>Complete OTP verification</li>
                    <li>Payment will be processed</li>
                </ol>
            </div>
            <?php endif; ?>
            
            <!-- Payment Confirmation Form -->
            <form method="POST">
                <button type="submit" name="confirm_payment" class="btn btn-confirm">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo ($payment_method === 'UPI') ? 'I Have Paid' : 'Proceed to Payment'; ?>
                </button>
            </form>
            
            <a href="?cancel=1" class="btn btn-cancel">
                <i class="fas fa-times me-2"></i>Cancel Payment
            </a>
            
            <div class="text-center mt-3">
                <small class="text-muted">
                    <i class="fas fa-shield-alt text-success me-1"></i>
                    Secured by SSL Encryption
                </small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>