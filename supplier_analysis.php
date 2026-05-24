<?php
// FILE: feedms/supplier_analysis.php
// Supplier & Profit Analysis Dashboard for Staff and Manager

session_start();
require_once 'config.php';

// Check if admin (staff or manager) is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';

// Get filters
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01');
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');
$supplier_filter = isset($_GET['supplier']) ? $_GET['supplier'] : '';

// Build WHERE clause
$where_purchase = "WHERE pdat BETWEEN '$date_from' AND '$date_to'";
if (!empty($supplier_filter)) {
    $where_purchase .= " AND sup_id = '$supplier_filter'";
}

// 1. Total Purchases Summary
$total_purchases_sql = "SELECT COUNT(*) as total_orders,
                               SUM(tcost) as total_spent,
                               AVG(tcost) as avg_purchase
                        FROM rawmaterialpurchase
                        $where_purchase";
$purchase_summary = $conn->query($total_purchases_sql)->fetch_assoc();

// 2. Supplier Performance Metrics
$supplier_performance_sql = "SELECT s.sup_id, s.sname, s.sph,
                                    COUNT(rmp.pur_id) as purchase_count,
                                    SUM(rmp.tcost) as total_cost,
                                    AVG(rmp.tcost) as avg_order_value,
                                    SUM(rmp.qty) as total_quantity
                             FROM supplier s
                             LEFT JOIN rawmaterialpurchase rmp ON s.sup_id = rmp.sup_id
                             AND rmp.pdat BETWEEN '$date_from' AND '$date_to'
                             GROUP BY s.sup_id
                             ORDER BY total_cost DESC";
$supplier_performance = $conn->query($supplier_performance_sql);

// 3. Material-wise Purchase Analysis
$material_analysis_sql = "SELECT mname,
                                 COUNT(*) as purchase_count,
                                 SUM(qty) as total_qty,
                                 AVG(uprice) as avg_price,
                                 MIN(uprice) as min_price,
                                 MAX(uprice) as max_price,
                                 SUM(tcost) as total_spent
                          FROM rawmaterialpurchase
                          $where_purchase
                          GROUP BY mname
                          ORDER BY total_spent DESC";
$material_analysis = $conn->query($material_analysis_sql);

// 4. Purchase Trend (Daily)
$purchase_trend_sql = "SELECT DATE(pdat) as purchase_date,
                              COUNT(*) as order_count,
                              SUM(tcost) as daily_cost,
                              SUM(qty) as daily_qty
                       FROM rawmaterialpurchase
                       $where_purchase
                       GROUP BY DATE(pdat)
                       ORDER BY purchase_date";
$purchase_trend = $conn->query($purchase_trend_sql);

// 5. Ingredient Cost vs Product Profit Analysis
$cost_profit_analysis_sql = "SELECT i.ingredient_name,
                                    i.cost_per_kg as current_cost,
                                    i.supplier_name,
                                    COUNT(DISTINCT pi.fid) as products_used_in,
                                    AVG(fca.profit_percentage) as avg_profit_impact,
                                    SUM(pi.percentage) as total_usage_percentage
                             FROM ingredients i
                             LEFT JOIN product_ingredients pi ON i.ingredient_id = pi.ingredient_id
                             LEFT JOIN feed_cost_analysis fca ON pi.fid = fca.fid
                             WHERE fca.analysis_id IN (
                                 SELECT MAX(analysis_id) FROM feed_cost_analysis GROUP BY fid
                             )
                             GROUP BY i.ingredient_id
                             ORDER BY avg_profit_impact DESC";
$cost_profit_analysis = $conn->query($cost_profit_analysis_sql);

// 6. ROI Calculation per Supplier
$supplier_roi_sql = "SELECT s.sname,
                            SUM(rmp.tcost) as investment,
                            (SELECT SUM(so.tamt) 
                             FROM salesorders so 
                             JOIN feedinventory fi ON so.fid = fi.fid
                             WHERE so.odat BETWEEN '$date_from' AND '$date_to') as revenue,
                            (((SELECT SUM(so.tamt) FROM salesorders so WHERE so.odat BETWEEN '$date_from' AND '$date_to') - 
                              SUM(rmp.tcost)) / SUM(rmp.tcost) * 100) as roi_percentage
                     FROM supplier s
                     LEFT JOIN rawmaterialpurchase rmp ON s.sup_id = rmp.sup_id
                     WHERE rmp.pdat BETWEEN '$date_from' AND '$date_to'
                     GROUP BY s.sup_id
                     HAVING investment > 0
                     ORDER BY roi_percentage DESC";
$supplier_roi = $conn->query($supplier_roi_sql);

// 7. Price Fluctuation Analysis
$price_fluctuation_sql = "SELECT iph.ingredient_id,
                                 i.ingredient_name,
                                 iph.old_price,
                                 iph.new_price,
                                 iph.price_change_percentage,
                                 iph.season,
                                 iph.reason_for_change,
                                 iph.effective_date,
                                 (SELECT AVG(fca.profit_percentage) 
                                  FROM feed_cost_analysis fca
                                  JOIN product_ingredients pi ON fca.fid = pi.fid
                                  WHERE pi.ingredient_id = iph.ingredient_id
                                  AND fca.calculation_date >= iph.effective_date
                                  LIMIT 1) as profit_after_change
                          FROM ingredient_price_history iph
                          JOIN ingredients i ON iph.ingredient_id = i.ingredient_id
                          WHERE iph.effective_date BETWEEN '$date_from' AND '$date_to'
                          ORDER BY iph.effective_date DESC
                          LIMIT 10";
$price_fluctuation = $conn->query($price_fluctuation_sql);

// 8. Best & Worst Performing Ingredients
$best_ingredients_sql = "SELECT i.ingredient_name,
                                i.cost_per_kg,
                                AVG(fca.profit_percentage) as avg_profit,
                                COUNT(DISTINCT pi.fid) as product_count
                         FROM ingredients i
                         JOIN product_ingredients pi ON i.ingredient_id = pi.ingredient_id
                         JOIN feed_cost_analysis fca ON pi.fid = fca.fid
                         WHERE fca.analysis_id IN (
                             SELECT MAX(analysis_id) FROM feed_cost_analysis GROUP BY fid
                         )
                         GROUP BY i.ingredient_id
                         ORDER BY avg_profit DESC
                         LIMIT 5";
$best_ingredients = $conn->query($best_ingredients_sql);

$worst_ingredients_sql = "SELECT i.ingredient_name,
                                 i.cost_per_kg,
                                 AVG(fca.profit_percentage) as avg_profit,
                                 COUNT(DISTINCT pi.fid) as product_count
                          FROM ingredients i
                          JOIN product_ingredients pi ON i.ingredient_id = pi.ingredient_id
                          JOIN feed_cost_analysis fca ON pi.fid = fca.fid
                          WHERE fca.analysis_id IN (
                              SELECT MAX(analysis_id) FROM feed_cost_analysis GROUP BY fid
                          )
                          GROUP BY i.ingredient_id
                          ORDER BY avg_profit ASC
                          LIMIT 5";
$worst_ingredients = $conn->query($worst_ingredients_sql);

// Get all suppliers for filter dropdown
$suppliers_list = $conn->query("SELECT sup_id, sname FROM supplier ORDER BY sname");

function result_to_json($result) {
    $data = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    return json_encode($data);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier & Profit Analysis - SENGAM FEEDS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        :root {
            --primary-green: #155724;
            --secondary-gold: #FFD700;
            --success-green: #28a745;
            --danger-red: #dc3545;
        }
        
        body {
            background-color: #f4f6f9;
            font-family: 'Segoe UI', sans-serif;
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, #0c3e1b 100%);
            color: white;
            padding: 25px 0;
            margin-bottom: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }
        
        .metric-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: all 0.3s;
            border-left: 5px solid;
        }
        
        .metric-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
        }
        
        .metric-card-1 { border-left-color: #4e73df; }
        .metric-card-2 { border-left-color: #1cc88a; }
        .metric-card-3 { border-left-color: #f6c23e; }
        
        .metric-value {
            font-size: 2rem;
            font-weight: 800;
            margin: 10px 0;
        }
        
        .metric-label {
            color: #858796;
            font-size: 0.85rem;
            text-transform: uppercase;
            font-weight: 600;
        }
        
        .analysis-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        }
        
        .section-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--secondary-gold);
        }
        
        .chart-container {
            position: relative;
            height: 350px;
            margin-top: 20px;
        }
        
        .supplier-card {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid var(--primary-green);
            transition: all 0.3s;
        }
        
        .supplier-card:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .roi-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
        }
        
        .roi-positive { background: #d4edda; color: #155724; }
        .roi-negative { background: #f8d7da; color: #721c24; }
        
        .trend-indicator {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .trend-up { background: #f8d7da; color: #721c24; }
        .trend-down { background: #d4edda; color: #155724; }
        .trend-stable { background: #fff3cd; color: #856404; }
        
        .filter-panel {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        }
        
        .comparison-bar {
            height: 25px;
            border-radius: 12px;
            background: linear-gradient(90deg, var(--success-green), #20c997);
            position: relative;
            margin: 10px 0;
        }
        
        .profit-impact-indicator {
            width: 15px;
            height: 15px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
        }
        
        .impact-high { background: #28a745; }
        .impact-medium { background: #ffc107; }
        .impact-low { background: #dc3545; }
    </style>
</head>
<body>

    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h2 class="mb-1">
                        <i class="fas fa-chart-line me-2"></i>Supplier & Profit Analysis
                    </h2>
                    <small class="opacity-75">
                        <i class="fas fa-user-shield me-1"></i>
                        Analyst: <strong><?php echo htmlspecialchars($admin_name); ?></strong> | 
                        Period: <strong><?php echo date('d M Y', strtotime($date_from)) . ' - ' . date('d M Y', strtotime($date_to)); ?></strong>
                    </small>
                </div>
                <div class="mt-3 mt-md-0">
                    <a href="reports.php" class="btn btn-light me-2">
                        <i class="fas fa-chart-bar me-2"></i>Main Reports
                    </a>
                    <a href="admin_home.php" class="btn btn-outline-light">
                        <i class="fas fa-home me-2"></i>Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid px-4">
        
        <!-- Filter Panel -->
        <div class="filter-panel">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="fw-bold mb-2">
                        <i class="fas fa-calendar-alt me-2"></i>Date From
                    </label>
                    <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
                </div>
                
                <div class="col-md-3">
                    <label class="fw-bold mb-2">
                        <i class="fas fa-calendar-alt me-2"></i>Date To
                    </label>
                    <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
                </div>
                
                <div class="col-md-4">
                    <label class="fw-bold mb-2">
                        <i class="fas fa-truck me-2"></i>Filter by Supplier
                    </label>
                    <select name="supplier" class="form-select">
                        <option value="">All Suppliers</option>
                        <?php
                        if ($suppliers_list && $suppliers_list->num_rows > 0) {
                            while ($sup = $suppliers_list->fetch_assoc()) {
                                $selected = $supplier_filter == $sup['sup_id'] ? 'selected' : '';
                                echo "<option value='{$sup['sup_id']}' $selected>" . htmlspecialchars($sup['sname']) . "</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
                
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100">
                        <i class="fas fa-filter me-2"></i>Apply
                    </button>
                </div>
            </form>
        </div>

        <!-- KPI Metrics -->
        <div class="row">
            <div class="col-lg-4 col-md-6">
                <div class="metric-card metric-card-1">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="metric-label">Total Purchase Orders</div>
                            <div class="metric-value text-primary">
                                <?php echo number_format($purchase_summary['total_orders'] ?? 0); ?>
                            </div>
                        </div>
                        <i class="fas fa-shopping-cart fa-3x text-primary opacity-25"></i>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6">
                <div class="metric-card metric-card-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="metric-label">Total Amount Spent</div>
                            <div class="metric-value text-success">
                                ₹<?php echo number_format($purchase_summary['total_spent'] ?? 0, 2); ?>
                            </div>
                        </div>
                        <i class="fas fa-rupee-sign fa-3x text-success opacity-25"></i>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4 col-md-6">
                <div class="metric-card metric-card-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="metric-label">Average Purchase Value</div>
                            <div class="metric-value text-warning">
                                ₹<?php echo number_format($purchase_summary['avg_purchase'] ?? 0, 2); ?>
                            </div>
                        </div>
                        <i class="fas fa-calculator fa-3x text-warning opacity-25"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 1: Charts -->
        <div class="row">
            <!-- Purchase Trend Chart -->
            <div class="col-lg-8">
                <div class="analysis-card">
                    <div class="section-title">
                        <i class="fas fa-chart-area me-2 text-primary"></i>
                        Daily Purchase Trend
                    </div>
                    <div class="chart-container">
                        <canvas id="purchaseTrendChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Material Distribution -->
            <div class="col-lg-4">
                <div class="analysis-card">
                    <div class="section-title">
                        <i class="fas fa-chart-pie me-2 text-success"></i>
                        Material-wise Spending
                    </div>
                    <div class="chart-container">
                        <canvas id="materialChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Supplier Performance -->
        <div class="analysis-card">
            <div class="section-title">
                <i class="fas fa-truck me-2 text-info"></i>
                Supplier Performance Analysis
            </div>
            
            <div class="row">
                <?php
                if ($supplier_performance && $supplier_performance->num_rows > 0) {
                    while ($supplier = $supplier_performance->fetch_assoc()) {
                        if ($supplier['purchase_count'] > 0) {
                            echo "<div class='col-lg-6 mb-3'>";
                            echo "<div class='supplier-card'>";
                            echo "<div class='d-flex justify-content-between align-items-start'>";
                            echo "<div class='flex-grow-1'>";
                            echo "<h5 class='mb-2'>" . htmlspecialchars($supplier['sname']) . "</h5>";
                            echo "<small class='text-muted'><i class='fas fa-phone me-1'></i>" . htmlspecialchars($supplier['sph']) . "</small>";
                            echo "<div class='mt-3'>";
                            echo "<div class='d-flex justify-content-between mb-2'>";
                            echo "<span>Orders:</span><strong>" . $supplier['purchase_count'] . "</strong>";
                            echo "</div>";
                            echo "<div class='d-flex justify-content-between mb-2'>";
                            echo "<span>Total Quantity:</span><strong>" . number_format($supplier['total_quantity']) . " kg</strong>";
                            echo "</div>";
                            echo "<div class='d-flex justify-content-between mb-2'>";
                            echo "<span>Avg Order Value:</span><strong>₹" . number_format($supplier['avg_order_value'], 2) . "</strong>";
                            echo "</div>";
                            echo "</div>";
                            echo "</div>";
                            echo "<div class='text-end'>";
                            echo "<h3 class='text-success mb-0'>₹" . number_format($supplier['total_cost'], 2) . "</h3>";
                            echo "<small class='text-muted'>Total Spent</small>";
                            echo "</div>";
                            echo "</div>";
                            echo "</div>";
                            echo "</div>";
                        }
                    }
                } else {
                    echo "<p class='text-center text-muted'>No supplier data available</p>";
                }
                ?>
            </div>
        </div>

        <!-- Cost vs Profit Impact Analysis -->
        <div class="row">
            <div class="col-lg-6">
                <div class="analysis-card">
                    <div class="section-title">
                        <i class="fas fa-chart-line me-2 text-success"></i>
                        Best Performing Ingredients (By Profit Impact)
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Ingredient</th>
                                    <th>Cost/kg</th>
                                    <th>Products</th>
                                    <th>Avg Profit Impact</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($best_ingredients && $best_ingredients->num_rows > 0) {
                                    while ($ing = $best_ingredients->fetch_assoc()) {
                                        $profit = $ing['avg_profit'] ?? 0;
                                        $indicator_class = $profit > 15 ? 'impact-high' : ($profit > 5 ? 'impact-medium' : 'impact-low');
                                        echo "<tr>";
                                        echo "<td><span class='profit-impact-indicator $indicator_class'></span>" . htmlspecialchars($ing['ingredient_name']) . "</td>";
                                        echo "<td>₹" . number_format($ing['cost_per_kg'], 2) . "</td>";
                                        echo "<td><span class='badge bg-primary'>" . $ing['product_count'] . "</span></td>";
                                        echo "<td><strong class='text-success'>" . number_format($profit, 1) . "%</strong></td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='4' class='text-center'>No data</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="analysis-card">
                    <div class="section-title">
                        <i class="fas fa-exclamation-triangle me-2 text-danger"></i>
                        Worst Performing Ingredients (By Profit Impact)
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Ingredient</th>
                                    <th>Cost/kg</th>
                                    <th>Products</th>
                                    <th>Avg Profit Impact</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($worst_ingredients && $worst_ingredients->num_rows > 0) {
                                    while ($ing = $worst_ingredients->fetch_assoc()) {
                                        $profit = $ing['avg_profit'] ?? 0;
                                        $indicator_class = 'impact-low';
                                        echo "<tr>";
                                        echo "<td><span class='profit-impact-indicator $indicator_class'></span>" . htmlspecialchars($ing['ingredient_name']) . "</td>";
                                        echo "<td>₹" . number_format($ing['cost_per_kg'], 2) . "</td>";
                                        echo "<td><span class='badge bg-warning'>" . $ing['product_count'] . "</span></td>";
                                        echo "<td><strong class='text-danger'>" . number_format($profit, 1) . "%</strong></td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='4' class='text-center'>No data</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Price Fluctuation Impact -->
        <div class="analysis-card">
            <div class="section-title">
                <i class="fas fa-exchange-alt me-2 text-warning"></i>
                Recent Price Fluctuations & Profit Impact
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Ingredient</th>
                            <th>Old Price</th>
                            <th>New Price</th>
                            <th>Change</th>
                            <th>Season</th>
                            <th>Reason</th>
                            <th>Date</th>
                            <th>Profit After Change</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($price_fluctuation && $price_fluctuation->num_rows > 0) {
                            while ($price = $price_fluctuation->fetch_assoc()) {
                                $change = $price['price_change_percentage'];
                                $trend_class = $change > 5 ? 'trend-up' : ($change < -5 ? 'trend-down' : 'trend-stable');
                                $arrow = $change > 0 ? '↑' : ($change < 0 ? '↓' : '→');
                                
                                echo "<tr>";
                                echo "<td><strong>" . htmlspecialchars($price['ingredient_name']) . "</strong></td>";
                                echo "<td>₹" . number_format($price['old_price'], 2) . "</td>";
                                echo "<td>₹" . number_format($price['new_price'], 2) . "</td>";
                                echo "<td><span class='trend-indicator $trend_class'>$arrow " . abs(number_format($change, 1)) . "%</span></td>";
                                echo "<td><span class='badge bg-info'>" . $price['season'] . "</span></td>";
                                echo "<td><small>" . htmlspecialchars($price['reason_for_change']) . "</small></td>";
                                echo "<td><small>" . date('d M Y', strtotime($price['effective_date'])) . "</small></td>";
                                
                                $profit_after = $price['profit_after_change'] ?? 0;
                                $profit_color = $profit_after > 10 ? 'success' : ($profit_after > 0 ? 'warning' : 'danger');
                                echo "<td><strong class='text-$profit_color'>" . number_format($profit_after, 1) . "%</strong></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='8' class='text-center py-4'>No price changes in selected period</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Insights Box -->
        <div class="analysis-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
            <h4 class="mb-4">
                <i class="fas fa-lightbulb me-2"></i>Key Insights & Recommendations
            </h4>
            <div class="row">
                <div class="col-md-6">
                    <h6 class="mb-3"><i class="fas fa-check-circle me-2"></i>Positive Indicators:</h6>
                    <ul>
                        <li>Monitor ingredients with high profit impact for consistent quality</li>
                        <li>Seasonal purchases during favorable seasons reduce costs</li>
                        <li>Diversified supplier base reduces dependency risk</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <h6 class="mb-3"><i class="fas fa-exclamation-triangle me-2"></i>Action Required:</h6>
                    <ul>
                        <li>Review pricing for products using worst-performing ingredients</li>
                        <li>Negotiate better rates with high-volume suppliers</li>
                        <li>Consider alternative ingredients for low-profit products</li>
                    </ul>
                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Prepare data
        const purchaseTrendData = <?php 
            $purchase_trend->data_seek(0);
            echo result_to_json($purchase_trend); 
        ?>;
        const materialData = <?php 
            $material_analysis->data_seek(0);
            echo result_to_json($material_analysis); 
        ?>;

        // 1. Purchase Trend Chart
        const purchaseCtx = document.getElementById('purchaseTrendChart').getContext('2d');
        new Chart(purchaseCtx, {
            type: 'line',
            data: {
                labels: purchaseTrendData.map(d => new Date(d.purchase_date).toLocaleDateString('en-IN', {month: 'short', day: 'numeric'})),
                datasets: [{
                    label: 'Daily Purchase Cost (₹)',
                    data: purchaseTrendData.map(d => parseFloat(d.daily_cost)),
                    borderColor: '#4e73df',
                    backgroundColor: 'rgba(78, 115, 223, 0.1)',
                    tension: 0.4,
                    fill: true
                }, {
                    label: 'Quantity Purchased (kg)',
                    data: purchaseTrendData.map(d => parseFloat(d.daily_qty)),
                    borderColor: '#1cc88a',
                    backgroundColor: 'rgba(28, 200, 138, 0.1)',
                    tension: 0.4,
                    fill: true,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: { display: true, text: 'Cost (₹)' }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: { display: true, text: 'Quantity (kg)' },
                        grid: { drawOnChartArea: false }
                    }
                }
            }
        });

        // 2. Material Distribution Chart
        const materialCtx = document.getElementById('materialChart').getContext('2d');
        new Chart(materialCtx, {
            type: 'doughnut',
            data: {
                labels: materialData.map(d => d.mname),
                datasets: [{
                    data: materialData.map(d => parseFloat(d.total_spent)),
                    backgroundColor: ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b', '#858796', '#5a5c69'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>