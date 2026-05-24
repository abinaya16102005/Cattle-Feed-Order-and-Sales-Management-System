<?php
// FILE: feedms/order_confirmation.php
session_start();
require_once 'config.php';

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if (!$order_id) {
    header("Location: index.php");
    exit();
}

// Fetch order details
$order = null;
$stmt = $conn->prepare("SELECT * FROM orders WHERE ord_id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();
$order = $result->fetch_assoc();
$stmt->close();

if (!$order) {
    header("Location: index.php");
    exit();
}

// Fetch order items
$items = [];
$stmt = $conn->prepare("SELECT * FROM order_items WHERE ord_id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root { --primary-green: #155724; --primary-light: #27ae60; --secondary-gold: #FFD700; }
        body {
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 40%, #e8f5e9 70%, #d5ebd6 100%);
            background-attachment: fixed;
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
        }
        .success-card {
            background: white;
            border-radius: 25px;
            padding: 50px 40px;
            box-shadow: 0 10px 40px rgba(39,174,96,0.15);
            text-align: center;
            margin-bottom: 30px;
        }
        .success-icon {
            width: 120px; height: 120px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 30px;
            animation: scaleIn 0.5s ease;
        }
        @keyframes scaleIn {
            from { transform: scale(0); opacity: 0; }
            to   { transform: scale(1); opacity: 1; }
        }
        .order-number {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white;
            padding: 15px 30px;
            border-radius: 50px;
            font-size: 1.3rem;
            font-weight: 800;
            display: inline-block;
            margin: 20px 0;
        }
        .info-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 4px 20px rgba(39,174,96,0.1);
        }
        .section-title {
            color: var(--primary-green);
            font-weight: 800;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 3px solid var(--secondary-gold);
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .detail-row:last-child { border-bottom: none; }
        .detail-label { color: #6c757d; font-weight: 500; }
        .detail-value { font-weight: 700; color: #333; }
        .status-badge {
            background: #d4edda;
            color: #155724;
            padding: 6px 15px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
        }
        .item-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: #f8fffe;
            border-radius: 12px;
            margin-bottom: 10px;
            border: 1px solid #c8e6c9;
        }
        .total-section {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white;
            border-radius: 15px;
            padding: 20px 25px;
            margin-top: 20px;
        }
        .total-line {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        .total-line:last-child {
            border-bottom: none;
            font-size: 1.4rem;
            font-weight: 900;
            color: var(--secondary-gold);
            padding-top: 15px;
        }
        .btn-home {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white;
            padding: 15px 40px;
            border-radius: 15px;
            font-weight: 800;
            font-size: 1.1rem;
            border: none;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
            margin: 10px;
        }
        .btn-home:hover { transform: translateY(-3px); box-shadow: 0 8px 25px rgba(21,87,36,0.35); color: white; }
        .btn-outline-green {
            background: transparent;
            color: var(--primary-green);
            padding: 15px 40px;
            border-radius: 15px;
            font-weight: 800;
            font-size: 1.1rem;
            border: 3px solid var(--primary-green);
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
            margin: 10px;
        }
        .btn-outline-green:hover { background: var(--primary-green); color: white; transform: translateY(-3px); }
        .delivery-info {
            background: #fff8e1;
            border: 2px solid #FFD700;
            border-radius: 15px;
            padding: 20px;
            margin-top: 20px;
        }
        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: #e8f5e9; }
        ::-webkit-scrollbar-thumb { background: linear-gradient(135deg, var(--primary-green), var(--primary-light)); border-radius: 10px; }
    </style>
</head>
<body>

<div class="container py-5">

    <!-- Success Header -->
    <div class="success-card">
        <div class="success-icon">
            <i class="fas fa-check fa-3x text-white"></i>
        </div>
        <h1 style="color: var(--primary-green); font-weight: 900; font-size: 2.5rem;">Order Placed!</h1>
        <p class="text-muted fs-5">Thank you for your order. We'll process it right away.</p>
        <div class="order-number">
            <i class="fas fa-receipt me-2"></i>Order #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?>
        </div>
        <div class="delivery-info">
            <i class="fas fa-truck me-2" style="color: var(--primary-green);"></i>
            <strong>Expected Delivery:</strong> 3–5 business days
        </div>
    </div>

    <div class="row">
        <div class="col-lg-7 mb-4">

            <!-- Order Items -->
            <div class="info-card">
                <h4 class="section-title"><i class="fas fa-box me-2"></i>Items Ordered</h4>
                <?php foreach ($items as $item): ?>
                    <div class="item-row">
                        <div>
                            <div style="font-weight: 700; font-size: 1rem;"><?php echo htmlspecialchars($item['product_name']); ?></div>
                            <div style="color: #6c757d; font-size: 0.9rem;">
                                <?php echo $item['quantity']; ?> kg × ₹<?php echo number_format($item['unit_price'], 2); ?>
                            </div>
                        </div>
                        <div style="font-weight: 800; color: var(--primary-green); font-size: 1.1rem;">
                            ₹<?php echo number_format($item['total_price'], 2); ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Total -->
                <div class="total-section">
                    <?php
                        $subtotal   = array_sum(array_column($items, 'total_price'));
                        $tax        = $order['total_amount'] - $subtotal;
                    ?>
                    <div class="total-line">
                        <span>Subtotal</span>
                        <span>₹<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    <div class="total-line">
                        <span>GST (5%)</span>
                        <span>₹<?php echo number_format($tax, 2); ?></span>
                    </div>
                    <div class="total-line">
                        <span>Delivery</span>
                        <span>FREE</span>
                    </div>
                    <div class="total-line">
                        <span>Total</span>
                        <span>₹<?php echo number_format($order['total_amount'], 2); ?></span>
                    </div>
                </div>
            </div>

        </div>

        <div class="col-lg-5 mb-4">

            <!-- Order Details -->
            <div class="info-card">
                <h4 class="section-title"><i class="fas fa-info-circle me-2"></i>Order Details</h4>
                <div class="detail-row">
                    <span class="detail-label">Order ID</span>
                    <span class="detail-value">#<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Date</span>
                    <span class="detail-value"><?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Payment</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['pay_mode']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Status</span>
                    <span class="status-badge"><i class="fas fa-circle me-1" style="font-size:0.6rem;"></i><?php echo htmlspecialchars($order['status']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Delivery</span>
                    <span class="detail-value"><?php echo htmlspecialchars($order['delivery_status']); ?></span>
                </div>
            </div>

            <!-- Delivery Info -->
            <?php if (!empty($order['delivery_notes'])): ?>
            <div class="info-card">
                <h4 class="section-title"><i class="fas fa-map-marker-alt me-2"></i>Delivery Information</h4>
                <p style="color: #555; line-height: 1.8;">
                    <?php echo nl2br(htmlspecialchars(str_replace(' | ', "\n", $order['delivery_notes']))); ?>
                </p>
            </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- Action Buttons -->
    <div class="text-center mt-3">
        <a href="index.php" class="btn-home">
            <i class="fas fa-home me-2"></i>Back to Home
        </a>
        <a href="shop.php" class="btn-outline-green">
            <i class="fas fa-shopping-bag me-2"></i>Continue Shopping
        </a>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>