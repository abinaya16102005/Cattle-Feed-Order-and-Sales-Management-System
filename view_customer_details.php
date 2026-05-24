<?php
// FILE: feedms/view_customer_details.php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';

$customer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$customer_id) {
    header("Location: manage_customers.php");
    exit();
}

// ── Fetch customer ───────────────────────────────────────────────────────────
$stmt = $conn->prepare("SELECT * FROM customers WHERE cus_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result   = $stmt->get_result();
$customer = $result->fetch_assoc();
$stmt->close();

if (!$customer) {
    $_SESSION['error_msg'] = "Customer not found.";
    header("Location: manage_customers.php");
    exit();
}

// ── Fetch orders ─────────────────────────────────────────────────────────────
$orders = [];
$stmt   = $conn->prepare("SELECT * FROM orders WHERE cus_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$order_result = $stmt->get_result();
while ($row = $order_result->fetch_assoc()) {
    $orders[] = $row;
}
$stmt->close();

// ── Order stats ───────────────────────────────────────────────────────────────
$total_orders  = count($orders);
$total_spent   = array_sum(array_column($orders, 'total_amount'));
$placed_orders = count(array_filter($orders, fn($o) => $o['status'] === 'Placed'));

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Details – SENGAM FEEDS Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root { --g: #155724; --gl: #27ae60; --gold: #FFD700; }
        body  { background: #f4f6f9; font-family: 'Inter', sans-serif; }

        .admin-header {
            background: linear-gradient(135deg, var(--g) 0%, #0c3e1b 100%);
            color: #fff; padding: 25px 0; margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,.2);
        }

        /* Profile card */
        .profile-card {
            background: linear-gradient(135deg, var(--g), var(--gl));
            border-radius: 20px;
            padding: 35px;
            color: white;
            box-shadow: 0 8px 25px rgba(21,87,36,.35);
            margin-bottom: 25px;
        }
        .avatar {
            width: 90px; height: 90px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 2.5rem;
            margin-bottom: 15px;
            border: 3px solid rgba(255,255,255,0.4);
        }
        .profile-stat {
            background: rgba(255,255,255,0.15);
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            backdrop-filter: blur(10px);
        }
        .profile-stat h3 { font-weight: 900; margin-bottom: 4px; color: var(--gold); }
        .profile-stat small { opacity: 0.85; font-size: 0.8rem; }

        /* Info card */
        .info-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 15px rgba(0,0,0,.08);
            margin-bottom: 25px;
        }
        .section-title {
            color: var(--g);
            font-weight: 800;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 3px solid var(--gold);
            font-size: 1.1rem;
        }
        .detail-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
            align-items: flex-start;
        }
        .detail-row:last-child { border-bottom: none; }
        .detail-label {
            min-width: 140px;
            color: #6c757d;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .detail-value { font-weight: 600; color: #333; }

        /* Order table */
        .orders-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 15px rgba(0,0,0,.08);
            margin-bottom: 25px;
        }
        .orders-card .card-header {
            background: linear-gradient(135deg, var(--g), var(--gl));
            color: white;
            padding: 18px 25px;
            font-weight: 800;
            font-size: 1.05rem;
        }
        .table thead { background: #f8f9fa; }
        .table thead th { color: var(--g); font-weight: 700; font-size: 0.85rem; text-transform: uppercase; }
        .table tbody tr:hover { background: #f8fff8; }

        .status-badge { font-size: .8rem; padding: 5px 13px; font-weight: 600; border-radius: 20px; }

        .id-badge {
            background: linear-gradient(135deg, var(--g), var(--gl));
            color: #fff; font-weight: 700; font-size: .8rem;
            padding: 3px 10px; border-radius: 20px;
        }

        .stat-mini-card {
            background: white;
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 2px 10px rgba(0,0,0,.07);
            border-left: 4px solid var(--g);
            margin-bottom: 20px;
        }

        .btn-back {
            background: linear-gradient(135deg, var(--g), var(--gl));
            color: white; border: none;
            padding: 10px 25px; border-radius: 10px;
            font-weight: 700; text-decoration: none;
            transition: all 0.3s;
        }
        .btn-back:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(21,87,36,.3); color: white; }

        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #e8f5e9; }
        ::-webkit-scrollbar-thumb { background: var(--g); border-radius: 8px; }
    </style>
</head>
<body>

<!-- Header -->
<div class="admin-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h2 class="mb-1"><i class="fas fa-user-circle me-2"></i>Customer Details</h2>
                <small class="opacity-75">
                    <i class="fas fa-user-shield me-1"></i>
                    Logged in as: <strong><?= htmlspecialchars($admin_name) ?></strong>
                </small>
            </div>
            <div class="mt-3 mt-md-0 d-flex gap-2 flex-wrap">
                <a href="manage_customers.php" class="btn btn-light">
                    <i class="fas fa-arrow-left me-1"></i> Back to Customers
                </a>
                <a href="admin_home.php" class="btn btn-outline-light">
                    <i class="fas fa-home me-1"></i> Dashboard
                </a>
                <a href="logout.php" class="btn btn-danger">
                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container mb-5">

    <div class="row">

        <!-- LEFT: Profile + Info -->
        <div class="col-lg-4">

            <!-- Profile Card -->
            <div class="profile-card text-center">
                <div class="avatar mx-auto">
                    <i class="fas fa-user"></i>
                </div>
                <h4 class="fw-bold mb-1"><?= htmlspecialchars($customer['cname']) ?></h4>
                <p class="mb-1 opacity-90"><i class="fas fa-envelope me-1"></i><?= htmlspecialchars($customer['email']) ?></p>
                <p class="mb-3 opacity-90"><i class="fas fa-phone me-1"></i><?= htmlspecialchars($customer['ph']) ?></p>

                <span class="badge bg-<?= $customer['stat'] === 'Active' ? 'success' : 'danger' ?> px-3 py-2 mb-4"
                      style="font-size:.9rem;">
                    <i class="fas fa-<?= $customer['stat'] === 'Active' ? 'check' : 'times' ?>-circle me-1"></i>
                    <?= $customer['stat'] ?>
                </span>

                <!-- Mini stats -->
                <div class="row g-2 mt-2">
                    <div class="col-4">
                        <div class="profile-stat">
                            <h3><?= $total_orders ?></h3>
                            <small>Orders</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="profile-stat">
                            <h3><?= $placed_orders ?></h3>
                            <small>Placed</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="profile-stat">
                            <h3 style="font-size:1rem;">₹<?= number_format($total_spent, 0) ?></h3>
                            <small>Spent</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Account Info -->
            <div class="info-card">
                <div class="section-title"><i class="fas fa-id-card me-2"></i>Account Information</div>
                <div class="detail-row">
                    <span class="detail-label"><i class="fas fa-hashtag me-1"></i>Customer ID</span>
                    <span class="detail-value"><span class="id-badge"><?= $customer['cus_id'] ?></span></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label"><i class="fas fa-user me-1"></i>Full Name</span>
                    <span class="detail-value"><?= htmlspecialchars($customer['cname']) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label"><i class="fas fa-envelope me-1"></i>Email</span>
                    <span class="detail-value" style="word-break:break-word;"><?= htmlspecialchars($customer['email']) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label"><i class="fas fa-phone me-1"></i>Phone</span>
                    <span class="detail-value"><?= htmlspecialchars($customer['ph']) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label"><i class="fas fa-map-marker-alt me-1"></i>Address</span>
                    <span class="detail-value"><?= htmlspecialchars($customer['address'] ?? 'N/A') ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label"><i class="fas fa-calendar me-1"></i>Registered</span>
                    <span class="detail-value"><?= date('d M Y', strtotime($customer['rdate'])) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label"><i class="fas fa-circle me-1"></i>Status</span>
                    <span class="detail-value">
                        <span class="badge bg-<?= $customer['stat'] === 'Active' ? 'success' : 'danger' ?>">
                            <?= $customer['stat'] ?>
                        </span>
                    </span>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="info-card">
                <div class="section-title"><i class="fas fa-bolt me-2"></i>Quick Actions</div>
                <form method="POST" action="manage_customers.php"
                      onsubmit="return confirm('Change status to <?= $customer['stat'] === 'Active' ? 'Inactive' : 'Active' ?>?')">
                    <input type="hidden" name="customer_id" value="<?= $customer['cus_id'] ?>">
                    <input type="hidden" name="status" value="<?= $customer['stat'] === 'Active' ? 'Inactive' : 'Active' ?>">
                    <button type="submit" name="update_status"
                            class="btn btn-<?= $customer['stat'] === 'Active' ? 'warning' : 'success' ?> w-100 mb-2 fw-bold">
                        <i class="fas fa-<?= $customer['stat'] === 'Active' ? 'ban' : 'check' ?> me-2"></i>
                        Set <?= $customer['stat'] === 'Active' ? 'Inactive' : 'Active' ?>
                    </button>
                </form>
                <a href="manage_customers.php?delete=<?= $customer['cus_id'] ?>"
                   class="btn btn-danger w-100 fw-bold"
                   onclick="return confirm('Delete this customer permanently?')">
                    <i class="fas fa-trash me-2"></i>Delete Customer
                </a>
            </div>

        </div>

        <!-- RIGHT: Orders -->
        <div class="col-lg-8">

            <!-- Order Summary Stats -->
            <div class="row g-3 mb-3">
                <?php
                $summary = [
                    ['Total Orders',   $total_orders,                                    'receipt',     'primary'],
                    ['Total Spent',    '₹' . number_format($total_spent, 2),             'rupee-sign',  'success'],
                    ['Placed Orders',  $placed_orders,                                   'check-circle','info'],
                    ['Member Since',   date('M Y', strtotime($customer['rdate'])),        'calendar',    'warning'],
                ];
                foreach ($summary as [$label, $val, $icon, $cls]):
                ?>
                <div class="col-6 col-md-3">
                    <div class="stat-mini-card" style="border-left-color: var(--<?= $cls === 'primary' ? 'g' : ($cls === 'success' ? 'gl' : ($cls === 'warning' ? 'gold' : '#17a2b8')) ?>)">
                        <div class="text-muted" style="font-size:.75rem; text-transform:uppercase; font-weight:700;"><?= $label ?></div>
                        <div class="fw-bold fs-5 mt-1" style="color:var(--g)"><?= $val ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Orders Table -->
            <div class="orders-card">
                <div class="card-header">
                    <i class="fas fa-shopping-bag me-2"></i>
                    Order History
                    <span class="badge bg-warning text-dark ms-2"><?= $total_orders ?> order(s)</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Date</th>
                                <th>Payment</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Delivery</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($orders)):
                            foreach ($orders as $order):
                                $status_colors = [
                                    'Placed'    => 'primary',
                                    'Confirmed' => 'info',
                                    'Shipped'   => 'warning',
                                    'Delivered' => 'success',
                                    'Cancelled' => 'danger',
                                ];
                                $s_cls = $status_colors[$order['order_status']] ?? 'secondary';
                        ?>
                        <tr>
                            <td><span class="id-badge">#<?= str_pad($order['ord_id'], 4, '0', STR_PAD_LEFT) ?></span></td>
                            <td><small><?= date('d M Y', strtotime($order['created_at'])) ?></small></td>
                            <td><small class="fw-bold"><?= htmlspecialchars($order['pay_mode']) ?></small></td>
                            <td><strong style="color:var(--g)">₹<?= number_format($order['total_amount'], 2) ?></strong></td>
                            <td>
                                <span class="badge bg-<?= $s_cls ?> status-badge">
                                    <?= htmlspecialchars($order['order_status']) ?>
                                </span>
                            </td>
                            <td>
                                <small class="text-muted"><?= htmlspecialchars($order['delivery_status']) ?></small>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="fas fa-inbox fa-3x text-muted d-block mb-3" style="opacity:.3"></i>
                                <h6 class="text-muted">No orders yet</h6>
                                <p class="text-muted small">This customer hasn't placed any orders.</p>
                            </td>
                        </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Delivery Notes -->
                <?php
                $orders_with_notes = array_filter($orders, fn($o) => !empty($o['delivery_notes']));
                if (!empty($orders_with_notes)):
                ?>
                <div class="p-3 bg-light border-top">
                    <h6 class="fw-bold text-success mb-3"><i class="fas fa-map-marker-alt me-2"></i>Delivery Addresses Used</h6>
                    <?php foreach ($orders_with_notes as $o): ?>
                        <div class="mb-2 p-2 bg-white rounded border" style="font-size:.85rem;">
                            <span class="id-badge me-2">#<?= str_pad($o['ord_id'], 4, '0', STR_PAD_LEFT) ?></span>
                            <?= htmlspecialchars(str_replace(' | ', ' · ', $o['delivery_notes'])) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

            </div><!-- /orders-card -->

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>