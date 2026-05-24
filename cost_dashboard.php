<?php
// FILE: feedms/cost_dashboard.php
// Comprehensive Cost Analysis Dashboard with Real-Time Updates

session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'staff', 'manager'])) {
    header("Location: login.php");
    exit();
}

$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Admin';

// Get current season
$current_month = (int)date('n');
if ($current_month >= 3 && $current_month <= 5) $current_season = 'Summer';
elseif ($current_month >= 6 && $current_month <= 9) $current_season = 'Monsoon';
elseif ($current_month >= 10 && $current_month <= 12) $current_season = 'Post-Harvest';
else $current_season = 'Winter';

// Recalculate all costs (this runs the stored procedure)
$conn->query("CALL recalculate_feed_costs()");

// Get updated analysis from view
$analysis_sql = "SELECT * FROM feed_cost_analysis ORDER BY profit_percentage DESC";
$result = mysqli_query($conn, $analysis_sql);

// Overall statistics
$profitable = 0;
$loss_making = 0;
$total_products = 0;
$total_potential_loss = 0;
$total_potential_profit = 0;

$result->data_seek(0);
while ($row = mysqli_fetch_assoc($result)) {
    $total_products++;
    if ($row['profit_loss'] > 0) {
        $profitable++;
        $total_potential_profit += $row['profit_loss'] * $row['stock'];
    } elseif ($row['profit_loss'] < 0) {
        $loss_making++;
        $total_potential_loss += abs($row['profit_loss']) * $row['stock'];
    }
}

// Top 5 profitable and loss-making products
$top_profit_sql = "SELECT * FROM feed_cost_analysis WHERE profit_loss > 0 ORDER BY profit_loss DESC LIMIT 5";
$top_profit = mysqli_query($conn, $top_profit_sql);

$top_loss_sql = "SELECT * FROM feed_cost_analysis WHERE profit_loss < 0 ORDER BY profit_loss ASC LIMIT 5";
$top_loss = mysqli_query($conn, $top_loss_sql);

// Recent price changes
$recent_changes_sql = "SELECT ph.*, i.ingredient_name, i.ingredient_type 
                       FROM ingredient_price_history ph
                       JOIN ingredients i ON ph.ingredient_id = i.ingredient_id
                       ORDER BY ph.change_date DESC LIMIT 10";
$recent_changes = mysqli_query($conn, $recent_changes_sql);

// Seasonal recommendations
$seasonal_rec_sql = "SELECT i.ingredient_name, i.cost_per_unit, i.min_price, i.max_price,
                            ROUND(((i.max_price - i.min_price) / i.min_price) * 100, 1) as variation_pct,
                            i.season_availability
                     FROM ingredients i
                     WHERE i.min_price > 0 AND i.max_price > 0
                     ORDER BY variation_pct DESC LIMIT 10";
$seasonal_rec = mysqli_query($conn, $seasonal_rec_sql);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cost Analysis Dashboard - SENGAM FEEDS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-green: #155724;
            --profit-green: #28a745;
            --loss-red: #dc3545;
            --warning-orange: #ff9800;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e8eef3 100%);
            min-height: 100vh;
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary-green), #0d4a1f);
            color: white;
            padding: 30px 0;
            box-shadow: 0 5px 20px rgba(0,0,0,0.3);
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 25px;
            border-left: 5px solid;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 900;
            margin: 10px 0;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .card-custom {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 25px;
        }
        
        .section-title {
            font-weight: 800;
            color: #212529;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--primary-green);
        }
        
        .product-row {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 5px solid;
            transition: all 0.3s;
        }
        
        .product-row:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .product-row.profit { border-left-color: var(--profit-green); }
        .product-row.loss { border-left-color: var(--loss-red); }
        
        .price-change-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .price-up { background: #ffebee; color: #c62828; }
        .price-down { background: #e8f5e9; color: #2e7d32; }
        
        .recommendation-box {
            background: linear-gradient(135deg, #fff3cd, #ffe69c);
            border-left: 5px solid var(--warning-orange);
            padding: 20px;
            border-radius: 12px;
            margin: 15px 0;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn-action {
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .realtime-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            background: #28a745;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
    </style>
</head>
<body>

    <div class="dashboard-header">
        <div class="container-fluid px-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h2><i class="fas fa-chart-line me-3"></i>Cost Analysis Dashboard</h2>
                    <small class="opacity-75">
                        <span class="realtime-indicator me-2"></span>
                        Real-time data • Current Season: <strong><?php echo $current_season; ?></strong>
                    </small>
                </div>
                <div class="action-buttons">
                    <a href="manage_ingredients.php" class="btn btn-light">
                        <i class="fas fa-leaf me-2"></i>Ingredients
                    </a>
                    <a href="seasonal_report.php" class="btn btn-warning">
                        <i class="fas fa-calendar me-2"></i>Seasonal Report
                    </a>
                    <a href="cost_analysis.php" class="btn btn-info">
                        <i class="fas fa-chart-pie me-2"></i>Detailed Analysis
                    </a>
                    <a href="dashboard.php" class="btn btn-outline-light">
                        <i class="fas fa-home me-2"></i>Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid px-4">
        
        <!-- Statistics -->
        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="stat-card" style="border-left-color: #007bff;">
                    <div class="stat-label">Total Products</div>
                    <div class="stat-number text-primary"><?php echo $total_products; ?></div>
                    <small class="text-muted">Active feed products</small>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stat-card" style="border-left-color: var(--profit-green);">
                    <div class="stat-label">Profitable Products</div>
                    <div class="stat-number text-success"><?php echo $profitable; ?></div>
                    <small class="text-success">
                        Potential Profit: ₹<?php echo number_format($total_potential_profit, 0); ?>
                    </small>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stat-card" style="border-left-color: var(--loss-red);">
                    <div class="stat-label">Loss-Making Products</div>
                    <div class="stat-number text-danger"><?php echo $loss_making; ?></div>
                    <small class="text-danger">
                        Potential Loss: ₹<?php echo number_format($total_potential_loss, 0); ?>
                    </small>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <div class="stat-card" style="border-left-color: var(--warning-orange);">
                    <div class="stat-label">Profitability Rate</div>
                    <div class="stat-number text-warning">
                        <?php echo $total_products > 0 ? round(($profitable/$total_products)*100, 1) : 0; ?>%
                    </div>
                    <small class="text-muted">Products making profit</small>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Top 5 Profitable Products -->
            <div class="col-lg-6">
                <div class="card-custom">
                    <h5 class="section-title">
                        <i class="fas fa-trophy me-2 text-success"></i>
                        Top 5 Profitable Products
                    </h5>
                    
                    <?php if ($top_profit && mysqli_num_rows($top_profit) > 0): ?>
                        <?php while ($prod = mysqli_fetch_assoc($top_profit)): ?>
                            <div class="product-row profit">
                                <div class="row align-items-center">
                                    <div class="col-md-7">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($prod['feed_name']); ?></h6>
                                        <small class="text-muted">
                                            <i class="fas fa-tag me-1"></i><?php echo $prod['category']; ?>
                                        </small>
                                    </div>
                                    <div class="col-md-5 text-end">
                                        <div class="fs-4 fw-bold text-success">
                                            +₹<?php echo number_format($prod['profit_loss'], 2); ?>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo number_format($prod['profit_percentage'], 1); ?>% profit
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No profitable products yet. Add ingredients to calculate costs.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Top 5 Loss-Making Products -->
            <div class="col-lg-6">
                <div class="card-custom">
                    <h5 class="section-title">
                        <i class="fas fa-exclamation-triangle me-2 text-danger"></i>
                        Top 5 Products Needing Attention
                    </h5>
                    
                    <?php if ($top_loss && mysqli_num_rows($top_loss) > 0): ?>
                        <?php while ($prod = mysqli_fetch_assoc($top_loss)): ?>
                            <div class="product-row loss">
                                <div class="row align-items-center">
                                    <div class="col-md-7">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($prod['feed_name']); ?></h6>
                                        <small class="text-muted">
                                            <i class="fas fa-tag me-1"></i><?php echo $prod['category']; ?>
                                        </small>
                                    </div>
                                    <div class="col-md-5 text-end">
                                        <div class="fs-4 fw-bold text-danger">
                                            ₹<?php echo number_format($prod['profit_loss'], 2); ?>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo number_format(abs($prod['profit_percentage']), 1); ?>% loss
                                        </small>
                                    </div>
                                </div>
                                
                                <div class="recommendation-box mt-3">
                                    <strong><i class="fas fa-lightbulb me-2"></i>Action Required:</strong>
                                    <ul class="mb-0 mt-2">
                                        <li>Increase price to ₹<?php echo number_format($prod['total_cost'] * 1.15, 2); ?> for 15% profit</li>
                                        <li>Reduce production cost by ₹<?php echo number_format(abs($prod['profit_loss']) + 5, 2); ?></li>
                                    </ul>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i>
                            Great! No products are making losses.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Price Changes -->
        <div class="card-custom">
            <h5 class="section-title">
                <i class="fas fa-history me-2"></i>
                Recent Ingredient Price Changes
            </h5>
            
            <?php if ($recent_changes && mysqli_num_rows($recent_changes) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Ingredient</th>
                                <th>Type</th>
                                <th>Old Price</th>
                                <th>New Price</th>
                                <th>Change</th>
                                <th>Season</th>
                                <th>Market Condition</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($change = mysqli_fetch_assoc($recent_changes)): ?>
                                <tr>
                                    <td><?php echo date('d M Y, h:i A', strtotime($change['change_date'])); ?></td>
                                    <td><strong><?php echo htmlspecialchars($change['ingredient_name']); ?></strong></td>
                                    <td><span class="badge bg-secondary"><?php echo $change['ingredient_type']; ?></span></td>
                                    <td>₹<?php echo number_format($change['old_price'], 2); ?></td>
                                    <td>₹<?php echo number_format($change['new_price'], 2); ?></td>
                                    <td>
                                        <span class="price-change-badge <?php echo $change['price_change_percent'] > 0 ? 'price-up' : 'price-down'; ?>">
                                            <i class="fas fa-<?php echo $change['price_change_percent'] > 0 ? 'arrow-up' : 'arrow-down'; ?>"></i>
                                            <?php echo number_format(abs($change['price_change_percent']), 2); ?>%
                                        </span>
                                    </td>
                                    <td><span class="badge bg-info"><?php echo $change['season']; ?></span></td>
                                    <td><small><?php echo htmlspecialchars($change['market_condition']); ?></small></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    No price changes recorded yet. System will auto-log when ingredient prices are updated.
                </div>
            <?php endif; ?>
        </div>

        <!-- Seasonal Procurement Recommendations -->
        <div class="card-custom">
            <h5 class="section-title">
                <i class="fas fa-shopping-cart me-2"></i>
                Seasonal Procurement Strategy (<?php echo $current_season; ?>)
            </h5>
            
            <div class="row">
                <div class="col-lg-6">
                    <div class="recommendation-box">
                        <h6><i class="fas fa-thumbs-up me-2"></i>Best Time to Buy Now</h6>
                        <ul class="mb-0">
                            <?php if ($current_season === 'Post-Harvest'): ?>
                                <li><strong>All Grains:</strong> Buy in bulk - prices 20-30% lower</li>
                                <li><strong>Stock up:</strong> 3-month inventory recommended</li>
                            <?php elseif ($current_season === 'Summer'): ?>
                                <li><strong>Avoid bulk grain purchases</strong> - prices at peak</li>
                                <li><strong>Buy only immediate needs</strong></li>
                            <?php else: ?>
                                <li><strong>Moderate purchases:</strong> Stable pricing expected</li>
                                <li><strong>Plan for next season</strong></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <h6 class="fw-bold mb-3">High-Variation Ingredients</h6>
                    <?php if ($seasonal_rec && mysqli_num_rows($seasonal_rec) > 0): ?>
                        <?php $count = 0; while ($ing = mysqli_fetch_assoc($seasonal_rec)): if ($count++ >= 5) break; ?>
                            <div class="d-flex justify-content-between align-items-center mb-2 p-2" style="background: #f8f9fa; border-radius: 8px;">
                                <div>
                                    <strong><?php echo htmlspecialchars($ing['ingredient_name']); ?></strong><br>
                                    <small class="text-muted">Peak: <?php echo $ing['season_availability']; ?></small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-danger"><?php echo $ing['variation_pct']; ?>% variation</span><br>
                                    <small class="text-success">Save up to ₹<?php echo number_format($ing['max_price'] - $ing['min_price'], 2); ?></small>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh every 5 minutes
        setTimeout(function() {
            location.reload();
        }, 300000);
    </script>
</body>
</html>

<?php mysqli_close($conn); ?>