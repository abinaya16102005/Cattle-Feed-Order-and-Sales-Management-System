<?php
// FILE: feedms/buy_now.php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    $_SESSION['error_msg'] = "Please login as a customer to make a purchase.";
    header("Location: customer_login.php");
    exit();
}

$customer_id   = $_SESSION['user_id'];
$customer_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Customer';

if (isset($_GET['fid'])) {
    $fid = intval($_GET['fid']);
} elseif (isset($_GET['product_id'])) {
    $fid = intval($_GET['product_id']);
} else {
    $_SESSION['error_msg'] = "Invalid product selection.";
    header("Location: products.php");
    exit();
}

// Fetch product
$stmt = $conn->prepare("SELECT fid, fname, cat, des, uprice, stock FROM feedinventory WHERE fid = ?");
$stmt->bind_param("i", $fid);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['error_msg'] = "Product not found.";
    header("Location: products.php");
    exit();
}

$product = $result->fetch_assoc();
$stmt->close();

if ($product['stock'] <= 0) {
    $_SESSION['error_msg'] = "{$product['fname']} is currently out of stock.";
    header("Location: products.php");
    exit();
}

// Fetch customer details
$stmt = $conn->prepare("SELECT cname, ph, email, address FROM customers WHERE cus_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

$qty = 1;
if (isset($_GET['quantity']) && intval($_GET['quantity']) > 0) {
    $qty = min(intval($_GET['quantity']), $product['stock']);
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $qty              = intval($_POST['quantity']);
    $delivery_address = trim($_POST['delivery_address']);
    $phone            = trim($_POST['phone']);
    $payment_method   = $_POST['payment_method'];

    if ($qty < 1) {
        $error = "Quantity must be at least 1.";
    } elseif ($qty > $product['stock']) {
        $error = "Only {$product['stock']} kg available.";
    } elseif (empty($delivery_address)) {
        $error = "Delivery address is required.";
    } elseif (empty($phone) || !preg_match('/^[0-9]{10}$/', $phone)) {
        $error = "Valid 10-digit phone number is required.";
    } elseif (empty($payment_method)) {
        $error = "Please select a payment method.";
    } else {

        $subtotal = $qty * $product['uprice'];
        $tax      = $subtotal * 0.18;
        $total    = $subtotal + $tax;

        if ($payment_method === 'COD') {

            $conn->begin_transaction();

            try {
                // ✅ FIX: INSERT matches EXACT columns from your DESCRIBE orders output
                // Columns: cus_id, pay_mode, status, total_amount, created_at(auto),
                //          order_status, delivery_status, tracking_status
                // ord_id is AUTO_INCREMENT — do NOT include it in the INSERT
                $order_sql = "INSERT INTO orders 
                    (cus_id, pay_mode, status, total_amount, 
                     order_status, delivery_status, tracking_status) 
                    VALUES (?, ?, 'Placed', ?, 'Pending', 'Not Dispatched', 
                     'Order Received and Being Processed')";

                $stmt = $conn->prepare($order_sql);

                if (!$stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }

                // ✅ FIX: bind_param "isd" = int, string, decimal — exactly 3 params for 3 ?
                $stmt->bind_param("isd", $customer_id, $payment_method, $total);
                
                if (!$stmt->execute()) {
                    throw new Exception("Execute failed: " . $stmt->error);
                }

                // ✅ FIX: Get the new auto-incremented ord_id immediately after insert
                $order_id = $conn->insert_id;
                $stmt->close();

                // ✅ Safety check: if insert_id is still 0, fix the table first
                if ($order_id == 0) {
                    throw new Exception("ord_id is 0 — run ALTER TABLE orders MODIFY COLUMN ord_id INT AUTO_INCREMENT PRIMARY KEY; in phpMyAdmin first.");
                }

                // Insert order item
                // ✅ FIX: column names match your order_items table
                $item_sql   = "INSERT INTO order_items (ord_id, fid, product_name, quantity, unit_price, total_price) 
                               VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($item_sql);
                if (!$stmt) throw new Exception("Item prepare failed: " . $conn->error);

                $item_total = $qty * $product['uprice'];
                // ✅ FIX: "iisidd" = int ord_id, int fid, string name, int qty, double price, double total
                $stmt->bind_param("iisidd",
                    $order_id,
                    $fid,
                    $product['fname'],
                    $qty,
                    $product['uprice'],
                    $item_total
                );
                if (!$stmt->execute()) throw new Exception("Item insert failed: " . $stmt->error);
                $stmt->close();

                // Insert payment record
                $pay_sql = "INSERT INTO payment (ord_id, pdat, amt, method, pstatus) 
                            VALUES (?, NOW(), ?, ?, 'Pending')";
                $stmt = $conn->prepare($pay_sql);
                if (!$stmt) throw new Exception("Payment prepare failed: " . $conn->error);

                // ✅ "ids" = int ord_id, double total, string method
                $stmt->bind_param("ids", $order_id, $total, $payment_method);
                if (!$stmt->execute()) throw new Exception("Payment insert failed: " . $stmt->error);
                $stmt->close();

                // Update product stock
                $stmt = $conn->prepare("UPDATE feedinventory SET stock = stock - ? WHERE fid = ?");
                $stmt->bind_param("ii", $qty, $fid);
                if (!$stmt->execute()) throw new Exception("Stock update failed: " . $stmt->error);
                $stmt->close();

                // Update customer address/phone
                $stmt = $conn->prepare("UPDATE customers SET address = ?, ph = ? WHERE cus_id = ?");
                $stmt->bind_param("ssi", $delivery_address, $phone, $customer_id);
                $stmt->execute();
                $stmt->close();

                $conn->commit();

                // ✅ Store order_id in session so order_details.php can find it
                $_SESSION['last_order_id']  = $order_id;
                $_SESSION['success_msg']    = "Order #$order_id placed successfully!";

                header("Location: order_details.php?order_id=" . $order_id);
                exit();

            } catch (Exception $e) {
                $conn->rollback();
                $error = "Failed to place order: " . $e->getMessage();
            }

        } else {
            // Online payment — store in session and redirect to gateway
            $_SESSION['pending_order'] = [
                'customer_id'      => $customer_id,
                'fid'              => $fid,
                'product_name'     => $product['fname'],
                'quantity'         => $qty,
                'unit_price'       => $product['uprice'],
                'subtotal'         => $subtotal,
                'tax'              => $tax,
                'total'            => $total,
                'payment_method'   => $payment_method,
                'delivery_address' => $delivery_address,
                'phone'            => $phone
            ];
            header("Location: payment_gateway.php");
            exit();
        }
    }
}

// Recalculate for display
$subtotal = $qty * $product['uprice'];
$tax      = $subtotal * 0.18;
$total    = $subtotal + $tax;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buy Now - <?php echo htmlspecialchars($product['fname']); ?> - SENGAM FEEDS</title>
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
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 40%, #e8f5e9 70%, #d5ebd6 100%);
            background-attachment: fixed;
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, #0c3e1b 100%);
            color: white; padding: 25px 0; margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(21, 87, 36, 0.35);
        }

        .order-card {
            background: white; border-radius: 20px;
            box-shadow: 0 4px 25px rgba(39, 174, 96, 0.12);
            padding: 30px; margin-bottom: 25px;
        }

        .section-title {
            color: var(--primary-green); font-weight: 700;
            margin-bottom: 20px; padding-bottom: 10px;
            border-bottom: 3px solid var(--secondary-gold);
            display: inline-block;
        }

        .product-summary {
            background: linear-gradient(135deg, #f4faf6, #e8f5e9);
            border-radius: 15px; padding: 20px; margin-bottom: 25px;
            border: 1px solid #c8e6c9;
        }

        .product-info { display: flex; align-items: center; gap: 20px; margin-bottom: 15px; }

        .product-icon {
            width: 80px; height: 80px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border-radius: 15px; display: flex; align-items: center; justify-content: center;
            font-size: 2.5rem; color: white;
            box-shadow: 0 4px 15px rgba(21, 87, 36, 0.3);
        }

        .quantity-selector { display: flex; align-items: center; gap: 15px; margin: 20px 0; }

        .quantity-input {
            width: 100px; height: 45px; text-align: center;
            font-size: 1.1rem; font-weight: 600;
            border: 2px solid #c8e6c9; border-radius: 10px; background: white;
        }

        .qty-btn {
            width: 45px; height: 45px; border-radius: 10px;
            border: 2px solid var(--primary-green); background: white;
            color: var(--primary-green); font-size: 1.2rem; cursor: pointer; transition: all 0.3s;
        }

        .qty-btn:hover { background: var(--primary-green); color: white; }

        .price-row {
            display: flex; justify-content: space-between;
            padding: 10px 0; border-bottom: 1px solid #c8e6c9;
        }

        .price-row:last-child {
            border-bottom: none; font-size: 1.3rem; font-weight: 700;
            color: var(--primary-green); padding-top: 15px;
            border-top: 2px solid var(--primary-light);
        }

        .form-control, .form-select {
            border: 2px solid #c8e6c9; border-radius: 10px; padding: 12px 15px;
            background: #f4faf6; transition: all 0.3s;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-light);
            box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.15);
            background: white;
        }

        .form-control[readonly] { background: #e8f5e9; }

        .payment-option {
            border: 3px solid #c8e6c9; border-radius: 15px; padding: 18px;
            margin-bottom: 15px; cursor: pointer; transition: all 0.3s; background: #f4faf6;
        }

        .payment-option:hover { border-color: var(--primary-light); background: #e8f5e9; transform: translateY(-2px); }

        .payment-option.selected {
            border-color: var(--primary-green);
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            box-shadow: 0 4px 15px rgba(21, 87, 36, 0.18);
        }

        .payment-icon { font-size: 2rem; margin-right: 15px; width: 50px; text-align: center; }

        .btn-place-order {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white; border: none; padding: 18px 40px; border-radius: 15px;
            font-size: 1.2rem; font-weight: 700; width: 100%; transition: all 0.3s;
            box-shadow: 0 4px 20px rgba(21, 87, 36, 0.3); cursor: pointer;
        }

        .btn-place-order:hover { transform: translateY(-3px); box-shadow: 0 8px 30px rgba(21, 87, 36, 0.4); color: white; }

        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: #e8f5e9; }
        ::-webkit-scrollbar-thumb { background: linear-gradient(135deg, var(--primary-green), var(--primary-light)); border-radius: 10px; }
    </style>
</head>
<body>

<div class="page-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="mb-1"><i class="fas fa-bolt me-2"></i>Quick Checkout</h2>
                <small class="opacity-75">
                    <i class="fas fa-user me-1"></i>Welcome, <strong><?php echo htmlspecialchars($customer_name); ?></strong>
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

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form method="POST" id="buyNowForm">
        <div class="row">

            <!-- Order Summary -->
            <div class="col-lg-5 mb-4">
                <div class="order-card">
                    <h5 class="section-title"><i class="fas fa-shopping-bag me-2"></i>Order Summary</h5>

                    <div class="product-summary">
                        <div class="product-info">
                            <div class="product-icon">
                                <i class="fas <?php echo strpos($product['cat'], 'Cattle') !== false ? 'fa-cow' : 'fa-feather-alt'; ?>"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h5 class="mb-1"><?php echo htmlspecialchars($product['fname']); ?></h5>
                                <span class="badge bg-success"><?php echo htmlspecialchars($product['cat']); ?></span>
                            </div>
                        </div>

                        <?php if (!empty($product['des'])): ?>
                            <p class="text-muted mb-3"><small><?php echo htmlspecialchars(substr($product['des'], 0, 100)); ?>...</small></p>
                        <?php endif; ?>

                        <div class="quantity-selector">
                            <label class="fw-bold">Quantity:</label>
                            <button type="button" class="qty-btn" onclick="decreaseQty()"><i class="fas fa-minus"></i></button>
                            <input type="number" name="quantity" id="qtyInput" class="quantity-input"
                                   value="<?php echo $qty; ?>" min="1" max="<?php echo $product['stock']; ?>"
                                   onchange="updateTotal()" required>
                            <button type="button" class="qty-btn" onclick="increaseQty()"><i class="fas fa-plus"></i></button>
                        </div>

                        <div class="alert alert-success py-2 mb-3" style="background:#d4edda;border:1px solid #c3e6cb;color:#155724;">
                            <i class="fas fa-box me-2"></i><strong><?php echo $product['stock']; ?></strong> kg in stock
                        </div>

                        <div class="price-row"><span>Unit Price:</span><strong>₹<?php echo number_format($product['uprice'], 2); ?>/kg</strong></div>
                        <div class="price-row"><span>Subtotal:</span><strong id="subtotalDisplay">₹<?php echo number_format($subtotal, 2); ?></strong></div>
                        <div class="price-row"><span>GST (18%):</span><strong id="taxDisplay">₹<?php echo number_format($tax, 2); ?></strong></div>
                        <div class="price-row"><span>Delivery:</span><strong class="text-success">FREE</strong></div>
                        <div class="price-row"><span>Total Amount:</span><strong id="totalDisplay">₹<?php echo number_format($total, 2); ?></strong></div>
                    </div>
                </div>
            </div>

            <!-- Delivery & Payment -->
            <div class="col-lg-7">

                <div class="order-card">
                    <h5 class="section-title"><i class="fas fa-map-marker-alt me-2"></i>Delivery Address</h5>

                    <div class="mb-3">
                        <label class="form-label fw-bold"><i class="fas fa-user me-2"></i>Customer Name</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($customer['cname'] ?? ''); ?>" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold"><i class="fas fa-phone me-2"></i>Phone Number <span class="text-danger">*</span></label>
                        <input type="tel" name="phone" class="form-control"
                               value="<?php echo htmlspecialchars($customer['ph'] ?? ''); ?>"
                               placeholder="10-digit mobile number" maxlength="10" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold"><i class="fas fa-home me-2"></i>Delivery Address <span class="text-danger">*</span></label>
                        <textarea name="delivery_address" class="form-control" rows="4"
                                  placeholder="House/Farm No, Street, Village/City, District, Pincode"
                                  required><?php echo htmlspecialchars($customer['address'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div class="order-card">
                    <h5 class="section-title"><i class="fas fa-wallet me-2"></i>Payment Method</h5>

                    <div class="payment-option selected" id="opt-cod" onclick="selectPayment('COD')">
                        <label class="d-flex align-items-center mb-0">
                            <input type="radio" name="payment_method" value="COD" id="cod" checked>
                            <div class="payment-icon ms-3"><i class="fas fa-money-bill-wave text-success"></i></div>
                            <div class="ms-2">
                                <strong>Cash on Delivery (COD)</strong><br>
                                <small class="text-muted">Pay when order arrives</small>
                            </div>
                        </label>
                    </div>

                    <div class="payment-option" id="opt-card" onclick="selectPayment('Card')">
                        <label class="d-flex align-items-center mb-0">
                            <input type="radio" name="payment_method" value="Card" id="card">
                            <div class="payment-icon ms-3"><i class="fas fa-credit-card text-primary"></i></div>
                            <div class="ms-2">
                                <strong>Net Banking / Debit / Credit Card</strong><br>
                                <small class="text-muted">Secure online payment</small>
                            </div>
                        </label>
                    </div>

                    <div class="payment-option" id="opt-upi" onclick="selectPayment('UPI')">
                        <label class="d-flex align-items-center mb-0">
                            <input type="radio" name="payment_method" value="UPI" id="upi">
                            <div class="payment-icon ms-3"><i class="fas fa-mobile-alt text-info"></i></div>
                            <div class="ms-2">
                                <strong>GPay / PhonePe / Paytm / UPI</strong><br>
                                <small class="text-muted">Quick UPI payment</small>
                            </div>
                        </label>
                    </div>
                </div>

                <button type="submit" name="place_order" class="btn-place-order">
                    <i class="fas fa-check-circle me-2"></i>
                    Place Order — ₹<span id="btnTotal"><?php echo number_format($total, 2); ?></span>
                </button>

                <div class="text-center mt-3">
                    <small class="text-muted">
                        <i class="fas fa-shield-alt text-success me-1"></i>100% Secure &amp; Safe Payment
                    </small>
                </div>
            </div>

        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const unitPrice = <?php echo $product['uprice']; ?>;
    const maxStock  = <?php echo $product['stock']; ?>;

    function updateTotal() {
        let qty = parseInt(document.getElementById('qtyInput').value) || 1;
        qty = Math.max(1, Math.min(qty, maxStock));
        document.getElementById('qtyInput').value = qty;
        const sub   = qty * unitPrice;
        const tax   = sub * 0.18;
        const total = sub + tax;
        document.getElementById('subtotalDisplay').textContent = '₹' + sub.toFixed(2);
        document.getElementById('taxDisplay').textContent      = '₹' + tax.toFixed(2);
        document.getElementById('totalDisplay').textContent    = '₹' + total.toFixed(2);
        document.getElementById('btnTotal').textContent        = total.toFixed(2);
    }

    function increaseQty() {
        const i = document.getElementById('qtyInput');
        if (parseInt(i.value) < maxStock) { i.value = parseInt(i.value) + 1; updateTotal(); }
    }

    function decreaseQty() {
        const i = document.getElementById('qtyInput');
        if (parseInt(i.value) > 1) { i.value = parseInt(i.value) - 1; updateTotal(); }
    }

    function selectPayment(method) {
        document.querySelectorAll('.payment-option').forEach(o => o.classList.remove('selected'));
        const idMap = { 'COD': 'opt-cod', 'Card': 'opt-card', 'UPI': 'opt-upi' };
        const radioMap = { 'COD': 'cod', 'Card': 'card', 'UPI': 'upi' };
        document.getElementById(idMap[method]).classList.add('selected');
        document.getElementById(radioMap[method]).checked = true;
    }

    // Phone digits only
    document.querySelector('input[name="phone"]').addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);
    });
</script>
</body>
</html>
<?php $conn->close(); ?>