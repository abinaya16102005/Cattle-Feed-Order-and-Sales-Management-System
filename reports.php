<?php
// FILE: feedms/reports.php
// Main Reports Dashboard - SENGAM FEEDS

session_start();
require_once 'db_connect.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error_msg'] = "Please login as admin to access this page.";
    header("Location: admin_login.php");
    exit();
}

$admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';

// Date range filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Sales Overview
$sales_sql = "SELECT 
              COUNT(*) as total_orders,
              SUM(total_amount) as total_revenue,
              AVG(total_amount) as avg_order_value,
              SUM(CASE WHEN order_status = 'Delivered' THEN total_amount ELSE 0 END) as delivered_revenue,
              SUM(CASE WHEN order_status = 'Cancelled' THEN total_amount ELSE 0 END) as cancelled_revenue
              FROM orders 
              WHERE DATE(created_at) BETWEEN ? AND ?";
$stmt = $conn->prepare($sales_sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$sales_stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Order Status Breakdown
$status_sql = "SELECT order_status, COUNT(*) as count, SUM(total_amount) as revenue
               FROM orders 
               WHERE DATE(created_at) BETWEEN ? AND ?
               GROUP BY order_status";
$stmt = $conn->prepare($status_sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$status_result = $stmt->get_result();
$status_data = [];
while ($row = $status_result->fetch_assoc()) {
    $status_data[] = $row;
}
$stmt->close();

// Payment Method Analysis
$payment_sql = "SELECT o.pay_mode, COUNT(*) as count, SUM(o.total_amount) as revenue
                FROM orders o
                WHERE DATE(o.created_at) BETWEEN ? AND ?
                GROUP BY o.pay_mode";
$stmt = $conn->prepare($payment_sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$payment_result = $stmt->get_result();
$payment_data = [];
while ($row = $payment_result->fetch_assoc()) {
    $payment_data[] = $row;
}
$stmt->close();

// Top Selling Products (Limited for dashboard)
$products_sql = "SELECT f.fname, f.cat, SUM(oi.quantity) as total_sold, 
                 SUM(oi.total_price) as revenue, COUNT(DISTINCT oi.ord_id) as order_count
                 FROM order_items oi
                 JOIN feedinventory f ON oi.fid = f.fid
                 JOIN orders o ON oi.ord_id = o.ord_id
                 WHERE DATE(o.created_at) BETWEEN ? AND ?
                 GROUP BY oi.fid
                 ORDER BY total_sold DESC
                 LIMIT 5";
$stmt = $conn->prepare($products_sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$products_result = $stmt->get_result();
$top_products = [];
while ($row = $products_result->fetch_assoc()) {
    $top_products[] = $row;
}
$stmt->close();

// Top Customers (Limited for dashboard)
$customers_sql = "SELECT c.cname, c.ph, c.email, COUNT(o.ord_id) as order_count,
                  SUM(o.total_amount) as total_spent
                  FROM orders o
                  JOIN customers c ON o.cus_id = c.cus_id
                  WHERE DATE(o.created_at) BETWEEN ? AND ?
                  GROUP BY o.cus_id
                  ORDER BY total_spent DESC
                  LIMIT 5";
$stmt = $conn->prepare($customers_sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$customers_result = $stmt->get_result();
$top_customers = [];
while ($row = $customers_result->fetch_assoc()) {
    $top_customers[] = $row;
}
$stmt->close();

// Daily Sales Trend
$trend_sql = "SELECT DATE(created_at) as sale_date, COUNT(*) as orders, 
              SUM(total_amount) as revenue
              FROM orders
              WHERE DATE(created_at) BETWEEN ? AND ?
              GROUP BY DATE(created_at)
              ORDER BY sale_date ASC";
$stmt = $conn->prepare($trend_sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$trend_result = $stmt->get_result();
$sales_trend = [];
while ($row = $trend_result->fetch_assoc()) {
    $sales_trend[] = $row;
}
$stmt->close();

// Inventory Status
$inventory_sql = "SELECT 
                  COUNT(*) as total_products,
                  SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) as out_of_stock,
                  SUM(CASE WHEN stock < 50 THEN 1 ELSE 0 END) as low_stock,
                  SUM(stock) as total_stock_units
                  FROM feedinventory";
$inventory_stats = $conn->query($inventory_sql)->fetch_assoc();

// Category Performance
$category_sql = "SELECT f.cat, COUNT(DISTINCT f.fid) as product_count,
                 COALESCE(SUM(oi.quantity), 0) as units_sold, 
                 COALESCE(SUM(oi.total_price), 0) as revenue
                 FROM feedinventory f
                 LEFT JOIN order_items oi ON f.fid = oi.fid
                 LEFT JOIN orders o ON oi.ord_id = o.ord_id 
                 AND DATE(o.created_at) BETWEEN ? AND ?
                 GROUP BY f.cat";
$stmt = $conn->prepare($category_sql);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$category_result = $stmt->get_result();
$category_data = [];
while ($row = $category_result->fetch_assoc()) {
    $category_data[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        .admin-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, #0c3e1b 100%);
            color: white;
            padding: 25px 0;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
        }
        
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
            margin-bottom: 25px;
            border-left: 5px solid var(--primary-green);
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .stats-value {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--primary-green);
            margin: 10px 0;
        }
        
        .stats-label {
            color: #6c757d;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stats-icon {
            width: 70px;
            height: 70px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-bottom: 15px;
        }
        
        .chart-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        
        .chart-title {
            font-weight: 700;
            color: var(--primary-green);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid var(--secondary-gold);
        }
        
        .filter-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        
        .report-link-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 25px;
            transition: all 0.3s;
            border-left: 5px solid var(--primary-light);
        }
        
        .report-link-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .report-link-btn {
            display: inline-block;
            padding: 12px 25px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
            margin: 5px;
        }
        
        .report-link-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(39, 174, 96, 0.3);
            color: white;
        }
        
        .table-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 25px;
        }
        
        .table thead {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white;
        }
        
        .table thead th {
            border: none;
            font-weight: 600;
            padding: 15px;
        }
        
        .table tbody tr:hover {
            background: #f8f9fa;
        }
        
        .badge-rank {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }
        
        .print-btn {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: 600;
        }
        
        @media print {
            .no-print { display: none; }
            body { background: white; }
        }
    </style>
</head>
<body>

    <!-- Admin Header -->
    <div class="admin-header no-print">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h2 class="mb-1"><i class="fas fa-chart-line me-2"></i>Reports & Analytics Dashboard</h2>
                    <small class="opacity-75">
                        <i class="fas fa-calendar me-1"></i><?php echo date('d M Y', strtotime($start_date)); ?> 
                        to <?php echo date('d M Y', strtotime($end_date)); ?>
                    </small>
                </div>
                <div class="mt-3 mt-md-0">
                    <button onclick="window.print()" class="btn btn-light me-2">
                        <i class="fas fa-print me-2"></i>Print
                    </button>
                    <a href="admin_dashboard.php" class="btn btn-outline-light">
                        <i class="fas fa-home me-2"></i>Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container mb-5">
        
        <!-- Date Range Filter -->
        <div class="filter-card no-print">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-bold">
                        <i class="fas fa-calendar-alt me-2"></i>Start Date
                    </label>
                    <input type="date" name="start_date" class="form-control" 
                           value="<?php echo $start_date; ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">
                        <i class="fas fa-calendar-check me-2"></i>End Date
                    </label>
                    <input type="date" name="end_date" class="form-control" 
                           value="<?php echo $end_date; ?>" required>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn print-btn w-100">
                        <i class="fas fa-filter me-2"></i>Apply Filter
                    </button>
                </div>
            </form>
        </div>

        <!-- Detailed Reports Links -->
        <div class="report-link-card no-print">
            <h5 class="mb-3"><i class="fas fa-file-alt me-2"></i>Detailed Reports</h5>
            <p class="text-muted mb-3">Access comprehensive reports for in-depth analysis</p>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <a href="customers_report.php?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" 
                       class="report-link-btn w-100 text-center">
                        <i class="fas fa-users me-2"></i>Customer Report
                    </a>
                </div>
                <div class="col-md-4 mb-3">
                    <a href="products_report.php?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" 
                       class="report-link-btn w-100 text-center">
                        <i class="fas fa-box me-2"></i>Product Sales Report
                    </a>
                </div>
                <div class="col-md-4 mb-3">
                    <a href="payments_report.php?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" 
                       class="report-link-btn w-100 text-center">
                        <i class="fas fa-money-bill-wave me-2"></i>Payment Report
                    </a>
                </div>
            </div>
        </div>

        <!-- Key Metrics -->
        <h4 class="mb-3"><i class="fas fa-chart-bar me-2"></i>Key Performance Indicators</h4>
        <div class="row">
            <div class="col-md-3 col-sm-6">
                <div class="stats-card" style="border-left-color: #007bff;">
                    <div class="stats-icon bg-primary bg-opacity-10 text-primary">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="stats-label">Total Orders</div>
                    <div class="stats-value"><?php echo number_format($sales_stats['total_orders']); ?></div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stats-card" style="border-left-color: #28a745;">
                    <div class="stats-icon bg-success bg-opacity-10 text-success">
                        <i class="fas fa-rupee-sign"></i>
                    </div>
                    <div class="stats-label">Total Revenue</div>
                    <div class="stats-value">₹<?php echo number_format($sales_stats['total_revenue'], 2); ?></div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stats-card" style="border-left-color: #ffc107;">
                    <div class="stats-icon bg-warning bg-opacity-10 text-warning">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stats-label">Avg Order Value</div>
                    <div class="stats-value">₹<?php echo number_format($sales_stats['avg_order_value'], 2); ?></div>
                </div>
            </div>
            
            <div class="col-md-3 col-sm-6">
                <div class="stats-card" style="border-left-color: #17a2b8;">
                    <div class="stats-icon bg-info bg-opacity-10 text-info">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stats-label">Products in Stock</div>
                    <div class="stats-value"><?php echo number_format($inventory_stats['total_stock_units']); ?></div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row mt-4">
            <!-- Sales Trend Chart -->
            <div class="col-md-8">
                <div class="chart-card">
                    <h5 class="chart-title"><i class="fas fa-chart-area me-2"></i>Sales Trend</h5>
                    <canvas id="salesTrendChart"></canvas>
                </div>
            </div>
            
            <!-- Order Status Chart -->
            <div class="col-md-4">
                <div class="chart-card">
                    <h5 class="chart-title"><i class="fas fa-chart-pie me-2"></i>Order Status</h5>
                    <canvas id="orderStatusChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Payment & Category Charts -->
        <div class="row">
            <div class="col-md-6">
                <div class="chart-card">
                    <h5 class="chart-title"><i class="fas fa-wallet me-2"></i>Payment Methods</h5>
                    <canvas id="paymentChart"></canvas>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="chart-card">
                    <h5 class="chart-title"><i class="fas fa-layer-group me-2"></i>Category Performance</h5>
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Top Products Table (Summary) -->
        <div class="table-card mt-4">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-trophy text-warning me-2"></i>Top 5 Selling Products</h5>
                <a href="products_report.php?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" 
                   class="btn btn-sm btn-success no-print">
                    View Full Report <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Units Sold</th>
                            <th>Orders</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($top_products)): ?>
                            <?php foreach ($top_products as $index => $product): ?>
                                <tr>
                                    <td>
                                        <span class="badge-rank <?php 
                                            echo $index == 0 ? 'bg-warning text-dark' : 
                                                ($index == 1 ? 'bg-secondary' : 
                                                ($index == 2 ? 'bg-danger' : 'bg-light text-dark'));
                                        ?>">
                                            #<?php echo $index + 1; ?>
                                        </span>
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($product['fname']); ?></strong></td>
                                    <td><span class="badge bg-success"><?php echo htmlspecialchars($product['cat']); ?></span></td>
                                    <td><strong><?php echo number_format($product['total_sold']); ?></strong> units</td>
                                    <td><?php echo number_format($product['order_count']); ?> orders</td>
                                    <td><strong class="text-success">₹<?php echo number_format($product['revenue'], 2); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted">No product sales in this period</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top Customers Table (Summary) -->
        <div class="table-card mt-4">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-users text-primary me-2"></i>Top 5 Customers</h5>
                <a href="customers_report.php?start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" 
                   class="btn btn-sm btn-success no-print">
                    View Full Report <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Customer Name</th>
                            <th>Contact</th>
                            <th>Total Orders</th>
                            <th>Total Spent</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($top_customers)): ?>
                            <?php foreach ($top_customers as $index => $customer): ?>
                                <tr>
                                    <td>
                                        <span class="badge-rank <?php 
                                            echo $index == 0 ? 'bg-warning text-dark' : 
                                                ($index == 1 ? 'bg-secondary' : 
                                                ($index == 2 ? 'bg-danger' : 'bg-light text-dark'));
                                        ?>">
                                            #<?php echo $index + 1; ?>
                                        </span>
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($customer['cname']); ?></strong></td>
                                    <td>
                                        <small>
                                            <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($customer['ph']); ?><br>
                                            <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($customer['email']); ?>
                                        </small>
                                    </td>
                                    <td><strong><?php echo number_format($customer['order_count']); ?></strong> orders</td>
                                    <td><strong class="text-success">₹<?php echo number_format($customer['total_spent'], 2); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">No customer data in this period</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Sales Trend Chart
        const salesTrendCtx = document.getElementById('salesTrendChart').getContext('2d');
        new Chart(salesTrendCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($sales_trend, 'sale_date')); ?>,
                datasets: [{
                    label: 'Daily Revenue (₹)',
                    data: <?php echo json_encode(array_column($sales_trend, 'revenue')); ?>,
                    borderColor: '#27ae60',
                    backgroundColor: 'rgba(39, 174, 96, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: true }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });

        // Order Status Chart
        const orderStatusCtx = document.getElementById('orderStatusChart').getContext('2d');
        new Chart(orderStatusCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($status_data, 'order_status')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($status_data, 'count')); ?>,
                    backgroundColor: ['#ffc107', '#17a2b8', '#28a745', '#dc3545', '#6c757d']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });

        // Payment Method Chart
        const paymentCtx = document.getElementById('paymentChart').getContext('2d');
        new Chart(paymentCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($payment_data, 'pay_mode')); ?>,
                datasets: [{
                    label: 'Revenue by Payment Method (₹)',
                    data: <?php echo json_encode(array_column($payment_data, 'revenue')); ?>,
                    backgroundColor: ['#28a745', '#007bff', '#ffc107', '#17a2b8']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });

        // Category Performance Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        new Chart(categoryCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($category_data, 'cat')); ?>,
                datasets: [{
                    label: 'Units Sold by Category',
                    data: <?php echo json_encode(array_column($category_data, 'units_sold')); ?>,
                    backgroundColor: '#155724'
                }]
            },
            options: {
                responsive: true,
                indexAxis: 'y',
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: { beginAtZero: true }
                }
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>