<?php
session_start();
require_once 'config.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

$cart_items  = [];
$subtotal    = 0;
$total_items = 0;

$fids         = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($fids), '?'));

$sql  = "SELECT fid, fname, cat, uprice, stock, product_image FROM feedinventory WHERE fid IN ($placeholders)";
$stmt = $conn->prepare($sql);
$stmt->bind_param(str_repeat('i', count($fids)), ...$fids);
$stmt->execute();
$result = $stmt->get_result();

$stock_issues = [];

while ($row = $result->fetch_assoc()) {
    $fid      = $row['fid'];
    $quantity = $_SESSION['cart'][$fid];

    if ($quantity > $row['stock']) {
        $stock_issues[] = $row['fname'] . ' (only ' . $row['stock'] . ' kg available)';
    }

    $item_total   = $row['uprice'] * $quantity;
    $subtotal    += $item_total;
    $total_items += $quantity;

    $cart_items[] = [
        'fid'           => $fid,
        'fname'         => $row['fname'],
        'cat'           => $row['cat'],
        'uprice'        => $row['uprice'],
        'stock'         => $row['stock'],
        'product_image' => $row['product_image'],
        'quantity'      => $quantity,
        'item_total'    => $item_total
    ];
}
$stmt->close();

$tax_rate        = 5;
$tax_amount      = $subtotal * ($tax_rate / 100);
$delivery_charge = 0;
$total_amount    = $subtotal + $tax_amount + $delivery_charge;

// ── Handle POST ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {

    if (!empty($stock_issues)) {
        $_SESSION['error_message'] = 'Stock issues: ' . implode(', ', $stock_issues);
    } else {
        $name     = trim($_POST['customer_name']    ?? '');
        $email    = trim($_POST['customer_email']   ?? '');
        $phone    = trim($_POST['customer_phone']   ?? '');
        $address  = trim($_POST['delivery_address'] ?? '');
        $city     = trim($_POST['city']             ?? '');
        $state    = trim($_POST['state']            ?? '');
        $pincode  = trim($_POST['pincode']          ?? '');
        $pay_mode = trim($_POST['payment_method']   ?? 'COD');
        $notes    = trim($_POST['notes']            ?? '');

        $delivery_notes = "Name: $name | Phone: $phone | Email: $email | Address: $address, $city, $state - $pincode";
        if (!empty($notes)) $delivery_notes .= " | Notes: $notes";

        $errors = [];
        if (empty($name))    $errors[] = 'Name is required';
        if (empty($phone))   $errors[] = 'Phone is required';
        if (empty($address)) $errors[] = 'Address is required';
        if (empty($city))    $errors[] = 'City is required';
        if (empty($state))   $errors[] = 'State is required';
        if (empty($pincode)) $errors[] = 'Pincode is required';

        if (!empty($errors)) {
            $_SESSION['error_message'] = implode(', ', $errors);
        } else {

            // STEP 1: Insert order
            $order_sql = "INSERT INTO orders (cus_id, pay_mode, total_amount, status, order_status, delivery_notes)
                          VALUES (?, ?, ?, 'Placed', 'Pending', ?)";
            $stmt = $conn->prepare($order_sql);
            if (!$stmt) {
                die("<div style='background:red;color:white;padding:30px;font-size:20px;'>
                    <b>PREPARE ERROR (orders):</b><br>" . $conn->error . "</div>");
            }

            $stmt->bind_param("isds", $user_id, $pay_mode, $total_amount, $delivery_notes);

            if (!$stmt->execute()) {
                die("<div style='background:red;color:white;padding:30px;font-size:20px;'>
                    <b>EXECUTE ERROR (orders):</b><br>" . $stmt->error . "</div>");
            }

            $order_id = $conn->insert_id;
            $stmt->close();

            // STEP 2: Insert order items
            $item_sql = "INSERT INTO order_items (ord_id, fid, product_name, quantity, unit_price, total_price)
                         VALUES (?, ?, ?, ?, ?, ?)";

            foreach ($cart_items as $item) {
                $stmt = $conn->prepare($item_sql);
                if (!$stmt) {
                    die("<div style='background:red;color:white;padding:30px;font-size:20px;'>
                        <b>PREPARE ERROR (order_items):</b><br>" . $conn->error . "</div>");
                }
                $stmt->bind_param("iisidd",
                    $order_id,
                    $item['fid'],
                    $item['fname'],
                    $item['quantity'],
                    $item['uprice'],
                    $item['item_total']
                );
                if (!$stmt->execute()) {
                    die("<div style='background:red;color:white;padding:30px;font-size:20px;'>
                        <b>EXECUTE ERROR (order_items):</b><br>" . $stmt->error . "</div>");
                }
                $stmt->close();

                // STEP 3: Deduct stock
                $s = $conn->prepare("UPDATE feedinventory SET stock = stock - ? WHERE fid = ?");
                if (!$s) {
                    die("<div style='background:red;color:white;padding:30px;font-size:20px;'>
                        <b>PREPARE ERROR (stock):</b><br>" . $conn->error . "</div>");
                }
                $s->bind_param("ii", $item['quantity'], $item['fid']);
                if (!$s->execute()) {
                    die("<div style='background:red;color:white;padding:30px;font-size:20px;'>
                        <b>EXECUTE ERROR (stock):</b><br>" . $s->error . "</div>");
                }
                $s->close();
            }

            // SUCCESS
            $_SESSION['cart'] = [];
            $conn->close();
            header("Location: order_confirmation.php?order_id=" . $order_id);
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root { --primary-green: #155724; --primary-light: #27ae60; --secondary-gold: #FFD700; }
        body { background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 40%, #e8f5e9 70%, #d5ebd6 100%); background-attachment: fixed; font-family: 'Inter', sans-serif; min-height: 100vh; }
        .page-header { background: linear-gradient(135deg, var(--primary-green) 0%, #0c3e1b 100%); color: white; padding: 40px 0; margin-bottom: 40px; box-shadow: 0 8px 25px rgba(21,87,36,0.35); }
        .checkout-container { background: white; border-radius: 20px; padding: 40px; margin-bottom: 30px; box-shadow: 0 4px 25px rgba(39,174,96,0.12); }
        .section-title { color: var(--primary-green); font-weight: 800; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 3px solid var(--secondary-gold); }
        .form-label { font-weight: 600; color: #495057; margin-bottom: 8px; }
        .form-control, .form-select { border: 2px solid #c8e6c9; border-radius: 10px; padding: 12px 15px; transition: all 0.3s; background: #f4faf6; }
        .form-control:focus, .form-select:focus { border-color: var(--primary-light); box-shadow: 0 0 0 0.2rem rgba(39,174,96,0.2); background: white; }
        .payment-option { border: 3px solid #c8e6c9; border-radius: 15px; padding: 20px; margin-bottom: 15px; cursor: pointer; transition: all 0.3s; background: #f4faf6; }
        .payment-option:hover { border-color: var(--primary-light); background: #e8f5e9; transform: translateX(5px); }
        .payment-option.selected { border-color: var(--primary-green); background: #e8f5e9; box-shadow: 0 4px 12px rgba(39,174,96,0.2); }
        .payment-icon { width: 60px; height: 60px; background: white; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; transition: all 0.3s; border: 2px solid #c8e6c9; }
        .payment-option.selected .payment-icon { background: var(--primary-green); color: white; border-color: var(--primary-green); }
        .order-summary-card { background: linear-gradient(135deg, var(--primary-green), var(--primary-light)); color: white; border-radius: 20px; padding: 30px; box-shadow: 0 8px 25px rgba(21,87,36,0.35); position: sticky; top: 20px; }
        .summary-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 2px solid rgba(255,255,255,0.2); }
        .total-row { font-size: 1.8rem; font-weight: 900; border-bottom: none; padding-top: 20px; color: var(--secondary-gold); }
        .btn-place-order { background: var(--secondary-gold); color: #333; font-weight: 800; font-size: 1.3rem; padding: 18px; border-radius: 15px; border: none; width: 100%; margin-top: 20px; transition: all 0.3s; cursor: pointer; }
        .btn-place-order:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(255,215,0,0.5); color: #000; }
        .btn-place-order:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }
        .progress-steps { display: flex; justify-content: space-between; margin-bottom: 40px; position: relative; }
        .progress-steps::before { content: ''; position: absolute; top: 25px; left: 0; right: 0; height: 4px; background: #c8e6c9; z-index: 0; }
        .step { text-align: center; position: relative; z-index: 1; flex: 1; }
        .step-circle { width: 50px; height: 50px; background: white; border: 4px solid #c8e6c9; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; font-weight: 800; transition: all 0.3s; }
        .step.active .step-circle { background: var(--primary-green); border-color: var(--primary-green); color: white; }
        .step.completed .step-circle { background: var(--primary-light); border-color: var(--primary-light); color: white; }
        .step-label { font-size: 0.9rem; font-weight: 600; color: #6c757d; }
        .step.active .step-label { color: var(--primary-green); }
        .step.completed .step-label { color: var(--primary-light); }
        .product-mini { display: flex; align-items: center; padding: 10px; background: rgba(255,255,255,0.08); border-radius: 8px; margin-bottom: 10px; }
        .product-mini-img { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; margin-right: 15px; }
        .security-badge { background: rgba(255,255,255,0.15); padding: 15px; border-radius: 12px; text-align: center; margin-top: 20px; }
        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: #e8f5e9; }
        ::-webkit-scrollbar-thumb { background: linear-gradient(135deg, var(--primary-green), var(--primary-light)); border-radius: 10px; }
    </style>
</head>
<body>

<div class="page-header">
    <div class="container text-center">
        <h1 class="mb-2"><i class="fas fa-credit-card me-3"></i>Secure Checkout</h1>
        <p class="mb-0 opacity-75">Complete your order in just a few steps</p>
    </div>
</div>

<div class="container mb-5">

    <div class="progress-steps">
        <div class="step completed">
            <div class="step-circle"><i class="fas fa-shopping-cart"></i></div>
            <div class="step-label">Cart</div>
        </div>
        <div class="step active">
            <div class="step-circle"><i class="fas fa-credit-card"></i></div>
            <div class="step-label">Checkout</div>
        </div>
        <div class="step">
            <div class="step-circle"><i class="fas fa-check"></i></div>
            <div class="step-label">Confirmation</div>
        </div>
    </div>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($stock_issues)): ?>
        <div class="alert alert-warning alert-dismissible fade show">
            <strong>Stock Issues:</strong> <?php echo implode(', ', $stock_issues); ?>
            <a href="cart.php" class="btn btn-sm btn-warning ms-3">Update Cart</a>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- ✅ hidden input so place_order is always in POST regardless of button state -->
    <form method="POST" id="checkoutForm">
        <input type="hidden" name="place_order" value="1">
        <div class="row">
            <div class="col-lg-8 mb-4">

                <!-- Customer Information -->
                <div class="checkout-container">
                    <h3 class="section-title"><i class="fas fa-user me-2"></i>Customer Information</h3>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="customer_name" placeholder="Enter your full name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" name="customer_email" placeholder="your@email.com">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" id="customer_phone" name="customer_phone" placeholder="10-digit mobile number" maxlength="10" required>
                        </div>
                    </div>
                </div>

                <!-- Delivery Address -->
                <div class="checkout-container">
                    <h3 class="section-title"><i class="fas fa-map-marker-alt me-2"></i>Delivery Address</h3>
                    <div class="row">
                        <div class="col-12 mb-3">
                            <label class="form-label">Street Address <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="delivery_address" rows="3" placeholder="Enter your full street address" required></textarea>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">City <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="city" placeholder="City" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">State <span class="text-danger">*</span></label>
                            <select class="form-select" name="state" required>
                                <option value="">Select State</option>
                                <option>Andhra Pradesh</option>
                                <option>Karnataka</option>
                                <option>Kerala</option>
                                <option>Maharashtra</option>
                                <option>Tamil Nadu</option>
                                <option>Telangana</option>
                                <option>Gujarat</option>
                                <option>Rajasthan</option>
                                <option>Uttar Pradesh</option>
                                <option>West Bengal</option>
                                <option>Punjab</option>
                                <option>Haryana</option>
                                <option>Madhya Pradesh</option>
                                <option>Bihar</option>
                                <option>Odisha</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Pincode <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="pincode" name="pincode" placeholder="6-digit pincode" maxlength="6" required>
                        </div>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="checkout-container">
                    <h3 class="section-title"><i class="fas fa-credit-card me-2"></i>Payment Method</h3>
                    <div class="payment-option selected" id="opt-cod">
                        <div class="d-flex align-items-center">
                            <input type="radio" name="payment_method" value="COD" id="cod" class="me-3" checked>
                            <label for="cod" class="flex-grow-1 mb-0" style="cursor:pointer;">
                                <div class="d-flex align-items-center">
                                    <div class="payment-icon me-3"><i class="fas fa-money-bill-wave text-success"></i></div>
                                    <div><h5 class="mb-0">Cash on Delivery</h5><small class="text-muted">Pay when you receive your order</small></div>
                                </div>
                            </label>
                        </div>
                    </div>
                    <div class="payment-option" id="opt-online">
                        <div class="d-flex align-items-center">
                            <input type="radio" name="payment_method" value="Online" id="online" class="me-3">
                            <label for="online" class="flex-grow-1 mb-0" style="cursor:pointer;">
                                <div class="d-flex align-items-center">
                                    <div class="payment-icon me-3"><i class="fas fa-credit-card text-primary"></i></div>
                                    <div><h5 class="mb-0">Online Payment</h5><small class="text-muted">UPI, Cards, Net Banking</small></div>
                                </div>
                            </label>
                        </div>
                    </div>
                    <div class="payment-option" id="opt-bank">
                        <div class="d-flex align-items-center">
                            <input type="radio" name="payment_method" value="Bank Transfer" id="bank_transfer" class="me-3">
                            <label for="bank_transfer" class="flex-grow-1 mb-0" style="cursor:pointer;">
                                <div class="d-flex align-items-center">
                                    <div class="payment-icon me-3"><i class="fas fa-university text-info"></i></div>
                                    <div><h5 class="mb-0">Bank Transfer</h5><small class="text-muted">Direct bank account transfer</small></div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <div class="checkout-container">
                    <h3 class="section-title"><i class="fas fa-comment me-2"></i>Additional Notes (Optional)</h3>
                    <textarea class="form-control" name="notes" rows="4" placeholder="Any special instructions..."></textarea>
                </div>

            </div>

            <!-- Order Summary -->
            <div class="col-lg-4">
                <div class="order-summary-card">
                    <h4 class="text-white mb-4 text-center"><i class="fas fa-shopping-bag me-2"></i>Order Summary</h4>
                    <div class="mb-4">
                        <h6 class="text-white mb-3">Items (<?php echo count($cart_items); ?>)</h6>
                        <?php foreach ($cart_items as $item): ?>
                            <div class="product-mini">
                                <?php if (!empty($item['product_image']) && file_exists("uploads/products/" . $item['product_image'])): ?>
                                    <img src="uploads/products/<?php echo htmlspecialchars($item['product_image']); ?>" class="product-mini-img" alt="">
                                <?php else: ?>
                                    <div class="product-mini-img" style="background:rgba(255,255,255,0.2);display:flex;align-items:center;justify-content:center;">
                                        <i class="fas fa-box text-white"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="flex-grow-1">
                                    <div style="font-size:0.9rem;font-weight:600;"><?php echo htmlspecialchars($item['fname']); ?></div>
                                    <div style="font-size:0.85rem;opacity:0.9;"><?php echo $item['quantity']; ?> kg × ₹<?php echo number_format($item['uprice'], 2); ?></div>
                                </div>
                                <div style="font-weight:700;">₹<?php echo number_format($item['item_total'], 2); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <hr class="bg-white opacity-25 my-4">
                    <div class="summary-row"><span>Subtotal:</span><strong>₹<?php echo number_format($subtotal, 2); ?></strong></div>
                    <div class="summary-row"><span>GST (<?php echo $tax_rate; ?>%):</span><strong>₹<?php echo number_format($tax_amount, 2); ?></strong></div>
                    <div class="summary-row"><span>Delivery:</span><strong class="text-warning">FREE</strong></div>
                    <div class="summary-row total-row"><span>Total:</span><strong>₹<?php echo number_format($total_amount, 2); ?></strong></div>

                    <button type="submit" class="btn-place-order" <?php echo !empty($stock_issues) ? 'disabled' : ''; ?>>
                        <i class="fas fa-lock me-2"></i>Place Order
                    </button>

                    <div class="security-badge">
                        <i class="fas fa-shield-alt fa-2x mb-2"></i><br>
                        <strong>100% Secure Payment</strong><br>
                        <small class="opacity-90">Your information is protected</small>
                    </div>
                    <div class="text-center mt-3">
                        <a href="cart.php" class="text-white" style="text-decoration:none;">
                            <i class="fas fa-arrow-left me-2"></i>Back to Cart
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('checkoutForm').addEventListener('submit', function(e) {
        const phone   = document.getElementById('customer_phone').value;
        const pincode = document.getElementById('pincode').value;
        if (phone.length !== 10) { e.preventDefault(); alert('Please enter a valid 10-digit phone number'); return false; }
        if (pincode.length !== 6) { e.preventDefault(); alert('Please enter a valid 6-digit pincode'); return false; }

        // ✅ Delay so form submits first, THEN disable button
        const btn = document.querySelector('.btn-place-order');
        setTimeout(function() {
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing Order...';
            btn.disabled = true;
        }, 100);
    });

    document.querySelectorAll('.payment-option').forEach(option => {
        option.addEventListener('click', function() {
            document.querySelectorAll('.payment-option').forEach(o => o.classList.remove('selected'));
            this.classList.add('selected');
            const radio = this.querySelector('input[type="radio"]');
            if (radio) radio.checked = true;
        });
    });

    document.getElementById('customer_phone').addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);
    });
    document.getElementById('pincode').addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
    });
</script>
</body>
</html>
<?php $conn->close(); ?>