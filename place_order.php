<?php
// FILE: feedms/place_order.php
// Direct order placement with address and payment selection

session_start();
require_once 'config.php';

// Check if customer is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    $_SESSION['error_msg'] = "Please login as a customer to place an order.";
    header("Location: login.php");
    exit();
}

$customer_id = $_SESSION['user_id'];
$customer_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Customer';

// Check if buy_now session exists
if (!isset($_SESSION['buy_now'])) {
    $_SESSION['error_msg'] = "No product selected. Please select a product first.";
    header("Location: products.php");
    exit();
}

$order_data = $_SESSION['buy_now'];

// Get customer details
$customer_sql = "SELECT cname, ph, email, address FROM customers WHERE cus_id = ?";
$stmt = $conn->prepare($customer_sql);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Handle order submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $delivery_address = trim($_POST['delivery_address']);
    $phone = trim($_POST['phone']);
    $payment_method = $_POST['payment_method'];
    
    // Validation
    $errors = [];
    if (empty($delivery_address)) {
        $errors[] = "Delivery address is required.";
    }
    if (empty($phone) || !preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = "Valid 10-digit phone number is required.";
    }
    if (empty($payment_method)) {
        $errors[] = "Please select a payment method.";
    }
    
    if (empty($errors)) {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Get current admin (for record keeping)
            $admin_id = 1; // Default admin, you can modify this
            
            // Insert into salesorders table
            $order_sql = "INSERT INTO salesorders (cus_id, fid, oqty, odat, tamt, status, ad_id) 
                         VALUES (?, ?, ?, NOW(), ?, 'Pending', ?)";
            $stmt = $conn->prepare($order_sql);
            $stmt->bind_param("iiidi", 
                $customer_id, 
                $order_data['fid'], 
                $order_data['quantity'], 
                $order_data['total'],
                $admin_id
            );
            $stmt->execute();
            $order_id = $conn->insert_id;
            $stmt->close();
            
            // Insert payment record
            $payment_status = ($payment_method === 'COD') ? 'Pending' : 'Pending';
            $payment_sql = "INSERT INTO payment (ord_id, pdat, amt, method, pstatus, ad_id) 
                           VALUES (?, NOW(), ?, ?, ?, ?)";
            $stmt = $conn->prepare($payment_sql);
            $stmt->bind_param("idssi", 
                $order_id, 
                $order_data['total'], 
                $payment_method, 
                $payment_status,
                $admin_id
            );
            $stmt->execute();
            $stmt->close();
            
            // Update product stock
            $update_stock_sql = "UPDATE feedinventory SET stock = stock - ? WHERE fid = ?";
            $stmt = $conn->prepare($update_stock_sql);
            $stmt->bind_param("ii", $order_data['quantity'], $order_data['fid']);
            $stmt->execute();
            $stmt->close();
            
            // Commit transaction
            $conn->commit();
            
            // Clear buy_now session
            unset($_SESSION['buy_now']);
            
            // Set success message
            $_SESSION['success_msg'] = "Order placed successfully! Order ID: #$order_id";
            
            // Redirect to order confirmation
            header("Location: order_success.php?order_id=$order_id");
            exit();
            
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            $errors[] = "Failed to place order. Please try again.";
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Place Order - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --primary-light: #27ae60;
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
        
        .order-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .section-title {
            color: var(--primary-green);
            font-weight: 700;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid var(--secondary-gold);
        }
        
        .product-summary {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 25px;
        }
        
        .product-info {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 15px;
        }
        
        .product-image-small {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 12px;
            border: 3px solid white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .no-image-small {
            width: 100px;
            height: 100px;
            background: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid #dee2e6;
        }
        
        .price-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #dee2e6;
        }
        
        .price-row:last-child {
            border-bottom: none;
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary-green);
            padding-top: 15px;
            margin-top: 10px;
            border-top: 2px solid var(--primary-green);
        }
        
        .form-label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
        }
        
        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 12px 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 4px rgba(21, 87, 36, 0.1);
        }
        
        .payment-option {
            border: 3px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
        }
        
        .payment-option:hover {
            border-color: var(--primary-green);
            background: #f8f9fa;
            transform: translateY(-2px);
        }
        
        .payment-option input[type="radio"] {
            width: 24px;
            height: 24px;
            margin-right: 15px;
            cursor: pointer;
            accent-color: var(--primary-green);
        }
        
        .payment-option.selected {
            border-color: var(--primary-green);
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
        }
        
        .payment-icon {
            font-size: 2rem;
            margin-right: 15px;
            width: 50px;
            text-align: center;
        }
        
        .btn-place-order {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white;
            border: none;
            padding: 18px 40px;
            border-radius: 15px;
            font-size: 1.2rem;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s;
            box-shadow: 0 4px 20px rgba(21, 87, 36, 0.3);
        }
        
        .btn-place-order:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(21, 87, 36, 0.4);
            color: white;
        }
        
        .security-badge {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            margin-top: 20px;
        }
    </style>
</head>
<body>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h2 class="mb-1">
                        <i class="fas fa-shopping-bag me-2"></i>Place Your Order
                    </h2>
                    <small class="opacity-75">
                        <i class="fas fa-user me-1"></i>
                        Welcome, <strong><?php echo htmlspecialchars($customer_name); ?></strong>
                    </small>
                </div>
                <div class="mt-3 mt-md-0">
                    <a href="products.php" class="btn btn-light me-2">
                        <i class="fas fa-arrow-left me-2"></i>Back to Products
                    </a>
                    <a href="customer_home.php" class="btn btn-outline-light">
                        <i class="fas fa-home me-2"></i>Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container mb-5">
        
        <!-- Display Errors -->
        <?php if (isset($errors) && !empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <strong>Please fix the following errors:</strong>
                <ul class="mb-0 mt-2">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo $error; ?></li>
                    <?php endforeach; ?>
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" id="orderForm">
            <div class="row">
                
                <!-- Order Summary -->
                <div class="col-lg-5 mb-4">
                    <div class="order-card">
                        <h4 class="section-title">
                            <i class="fas fa-clipboard-list me-2"></i>Order Summary
                        </h4>
                        
                        <div class="product-summary">
                            <div class="product-info">
                                <?php if (!empty($order_data['product_image']) && file_exists("uploads/products/" . $order_data['product_image'])): ?>
                                    <img src="uploads/products/<?php echo htmlspecialchars($order_data['product_image']); ?>" 
                                         class="product-image-small" 
                                         alt="<?php echo htmlspecialchars($order_data['fname']); ?>">
                                <?php else: ?>
                                    <div class="no-image-small">
                                        <i class="fas fa-box fa-2x text-muted"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="flex-grow-1">
                                    <h5 class="mb-1"><?php echo htmlspecialchars($order_data['fname']); ?></h5>
                                    <small class="text-muted">
                                        <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($order_data['cat']); ?>
                                    </small>
                                </div>
                            </div>
                            
                            <div class="price-row">
                                <span>Unit Price:</span>
                                <strong>₹<?php echo number_format($order_data['price'], 2); ?></strong>
                            </div>
                            <div class="price-row">
                                <span>Quantity:</span>
                                <strong><?php echo $order_data['quantity']; ?> units</strong>
                            </div>
                            <div class="price-row">
                                <span>Subtotal:</span>
                                <strong>₹<?php echo number_format($order_data['subtotal'], 2); ?></strong>
                            </div>
                            <div class="price-row">
                                <span>Tax (GST 18%):</span>
                                <strong>₹<?php echo number_format($order_data['tax'], 2); ?></strong>
                            </div>
                            <div class="price-row">
                                <span>Delivery:</span>
                                <strong class="text-success">FREE</strong>
                            </div>
                            <div class="price-row">
                                <span>Total Amount:</span>
                                <strong>₹<?php echo number_format($order_data['total'], 2); ?></strong>
                            </div>
                        </div>
                        
                        <div class="security-badge">
                            <i class="fas fa-shield-alt text-success fa-2x mb-2"></i>
                            <p class="mb-0"><strong>100% Secure Payment</strong></p>
                            <small class="text-muted">Your information is safe with us</small>
                        </div>
                    </div>
                </div>
                
                <!-- Delivery & Payment Details -->
                <div class="col-lg-7">
                    
                    <!-- Delivery Address -->
                    <div class="order-card">
                        <h4 class="section-title">
                            <i class="fas fa-map-marker-alt me-2"></i>Delivery Address
                        </h4>
                        
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-user me-2"></i>Full Name
                            </label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($customer['cname']); ?>" readonly>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-phone me-2"></i>Phone Number <span class="text-danger">*</span>
                            </label>
                            <input type="tel" name="phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($customer['ph']); ?>" 
                                   placeholder="Enter 10-digit mobile number" 
                                   pattern="[0-9]{10}" 
                                   maxlength="10"
                                   required>
                            <small class="text-muted">For delivery coordination</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-home me-2"></i>Delivery Address <span class="text-danger">*</span>
                            </label>
                            <textarea name="delivery_address" class="form-control" rows="4" 
                                      placeholder="Enter complete address with landmarks" 
                                      required><?php echo htmlspecialchars($customer['address']); ?></textarea>
                            <small class="text-muted">Include house/farm number, street, village/city, district, pincode</small>
                        </div>
                    </div>
                    
                    <!-- Payment Method -->
                    <div class="order-card">
                        <h4 class="section-title">
                            <i class="fas fa-credit-card me-2"></i>Payment Method
                        </h4>
                        
                        <div class="payment-option" onclick="selectPayment('COD')">
                            <label class="d-flex align-items-center mb-0">
                                <input type="radio" name="payment_method" value="COD" id="cod" required>
                                <div class="payment-icon">
                                    <i class="fas fa-money-bill-wave text-success"></i>
                                </div>
                                <div>
                                    <strong>Cash on Delivery (COD)</strong><br>
                                    <small class="text-muted">Pay when your order is delivered</small>
                                </div>
                            </label>
                        </div>
                        
                        <div class="payment-option" onclick="selectPayment('Card')">
                            <label class="d-flex align-items-center mb-0">
                                <input type="radio" name="payment_method" value="Card" id="card" required>
                                <div class="payment-icon">
                                    <i class="fas fa-credit-card text-primary"></i>
                                </div>
                                <div>
                                    <strong>Net Banking / Debit Card / Credit Card</strong><br>
                                    <small class="text-muted">Secure online payment</small>
                                </div>
                            </label>
                        </div>
                        
                        <div class="payment-option" onclick="selectPayment('UPI')">
                            <label class="d-flex align-items-center mb-0">
                                <input type="radio" name="payment_method" value="UPI" id="upi" required>
                                <div class="payment-icon">
                                    <i class="fas fa-mobile-alt text-info"></i>
                                </div>
                                <div>
                                    <strong>UPI / Google Pay / PhonePe / Paytm</strong><br>
                                    <small class="text-muted">Quick and easy payment</small>
                                </div>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Place Order Button -->
                    <div class="order-card">
                        <button type="submit" name="place_order" class="btn btn-place-order">
                            <i class="fas fa-check-circle me-2"></i>Place Order - ₹<?php echo number_format($order_data['total'], 2); ?>
                        </button>
                        
                        <div class="text-center mt-3">
                            <small class="text-muted">
                                By placing this order, you agree to our Terms & Conditions
                            </small>
                        </div>
                    </div>
                    
                </div>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectPayment(method) {
            // Remove selected class from all options
            document.querySelectorAll('.payment-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            // Add selected class to clicked option
            const radio = document.getElementById(method.toLowerCase());
            radio.checked = true;
            radio.closest('.payment-option').classList.add('selected');
        }
        
        // Add selected class on page load if radio is checked
        document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.querySelectorAll('.payment-option').forEach(option => {
                    option.classList.remove('selected');
                });
                if (this.checked) {
                    this.closest('.payment-option').classList.add('selected');
                }
            });
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>