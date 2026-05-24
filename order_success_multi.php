<?php
// FILE: feedms/order_success_multi.php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer' || !isset($_GET['order_ids'])) {
    header("Location: customer_home.php");
    exit();
}

$customer_id = $_SESSION['user_id'];
$order_ids_string = $_GET['order_ids'];
$order_ids = explode(',', $order_ids_string);
$order_ids = array_map('intval', $order_ids);

if (empty($order_ids)) {
    header("Location: customer_home.php");
    exit();
}

// Get order details
$placeholders = implode(',', array_fill(0, count($order_ids), '?'));
$sql = "SELECT o.ord_id, o.oqty, o.odat, o.tamt, o.status, 
               f.fname, f.cat, f.uprice,
               c.cname, c.email, c.ph, c.add
        FROM salesorders o
        JOIN feedinventory f ON o.fid = f.fid
        JOIN customers c ON o.cus_id = c.cus_id
        WHERE o.ord_id IN ($placeholders) AND o.cus_id = ?
        ORDER BY o.ord_id DESC";

$stmt = $conn->prepare($sql);
$types = str_repeat('i', count($order_ids)) . 'i';
$params = array_merge($order_ids, [$customer_id]);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$orders = array();
$total_amount = 0;
$customer_info = null;

while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
    $total_amount += $row['tamt'];
    if (!$customer_info) {
        $customer_info = array(
            'cname' => $row['cname'],
            'email' => $row['email'],
            'ph' => $row['ph'],
            'add' => $row['add']
        );
    }
}
$stmt->close();

if (empty($orders)) {
    header("Location: customer_home.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Confirmed - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .success-container {
            max-width: 900px;
            margin: 0 auto;
            animation: slideUp 0.8s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .success-card {
            background: white;
            border-radius: 25px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .success-icon {
            width: 120px;
            height: 120px;
            margin: 0 auto 30px;
            background: linear-gradient(135deg, #27ae60, #229954);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            color: white;
            animation: scaleIn 0.6s ease-out 0.3s both;
        }

        @keyframes scaleIn {
            from {
                transform: scale(0);
            }
            to {
                transform: scale(1);
            }
        }

        .order-item {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid #27ae60;
        }

        .total-summary {
            background: linear-gradient(135deg, #27ae60, #229954);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-top: 30px;
        }

        .btn-action {
            padding: 14px 40px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 1.05rem;
            transition: all 0.3s ease;
            margin: 10px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #27ae60, #229954);
            border: none;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(39, 174, 96, 0.4);
        }
    </style>
</head>
<body>

    <div class="success-container">
        <div class="success-card text-center">
            <div class="success-icon">
                <i class="fas fa-check"></i>
            </div>

            <h1 class="display-5 fw-bold text-success mb-3">Orders Placed Successfully! 🎉</h1>
            <p class="lead text-muted mb-4">
                Thank you for your order. We've received <?php echo count($orders); ?> order(s) and will process them shortly.
            </p>
        </div>

        <div class="success-card">
            <h4 class="fw-bold mb-4"><i class="fas fa-box me-2"></i>Your Orders</h4>
            
            <?php foreach ($orders as $order): ?>
                <div class="order-item">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h6 class="fw-bold mb-1">
                                <span class="badge bg-success me-2">#<?php echo $order['ord_id']; ?></span>
                                <?php echo htmlspecialchars($order['fname']); ?>
                            </h6>
                            <p class="text-muted small mb-0">
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($order['cat']); ?></span>
                                <span class="ms-2"><?php echo $order['oqty']; ?> units × ₹<?php echo number_format($order['uprice'], 2); ?></span>
                            </p>
                        </div>
                        <div class="col-md-4 text-end">
                            <h5 class="text-success fw-bold mb-0">₹<?php echo number_format($order['tamt'], 2); ?></h5>
                            <small class="text-muted"><?php echo date('d M Y', strtotime($order['odat'])); ?></small>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="total-summary text-center">
                <h5 class="mb-2">Total Order Value</h5>
                <h2 class="fw-bold mb-0">₹<?php echo number_format($total_amount, 2); ?></h2>
                <p class="mt-3 mb-0 opacity-75">
                    <i class="fas fa-info-circle me-2"></i>
                    <?php echo count($orders); ?> order(s) placed successfully
                </p>
            </div>

            <div class="mt-4 p-4 bg-light rounded">
                <h6 class="fw-bold mb-3"><i class="fas fa-truck me-2"></i>Delivery Information</h6>
                <div class="row">
                    <div class="col-md-6">
                        <p class="mb-2"><i class="fas fa-user me-2"></i> <strong>Name:</strong> <?php echo htmlspecialchars($customer_info['cname']); ?></p>
                        <p class="mb-2"><i class="fas fa-phone me-2"></i> <strong>Phone:</strong> <?php echo htmlspecialchars($customer_info['ph']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-2"><i class="fas fa-envelope me-2"></i> <strong>Email:</strong> <?php echo htmlspecialchars($customer_info['email']); ?></p>
                        <p class="mb-2"><i class="fas fa-map-marker-alt me-2"></i> <strong>Address:</strong> <?php echo htmlspecialchars($customer_info['add']); ?></p>
                    </div>
                </div>
            </div>

            <div class="alert alert-info mt-4">
                <i class="fas fa-info-circle me-2"></i>
                <strong>What's Next?</strong> Our team will verify your orders and contact you for payment and delivery details. You'll receive updates via email and phone.
            </div>

            <div class="text-center mt-4">
                <a href="customer_home.php" class="btn btn-primary btn-action">
                    <i class="fas fa-tachometer-alt me-2"></i> Go to Dashboard
                </a>
                <a href="products.php" class="btn btn-outline-secondary btn-action">
                    <i class="fas fa-shopping-bag me-2"></i> Continue Shopping
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>