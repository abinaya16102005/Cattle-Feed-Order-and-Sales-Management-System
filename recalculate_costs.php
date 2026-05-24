<?php
// FILE: feedms/recalculate_costs.php
// Manual tool to recalculate production costs for all feed products

session_start();
require_once 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';

// Handle recalculation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['recalculate'])) {
    $selected_products = $_POST['products'] ?? [];
    
    if (empty($selected_products)) {
        $_SESSION['error_msg'] = "Please select at least one product to recalculate.";
    } else {
        $success_count = 0;
        $results = [];
        
        foreach ($selected_products as $fid) {
            $fid = intval($fid);
            
            try {
                // Call stored procedure
                $conn->query("CALL calculate_feed_cost($fid)");
                
                // Get latest analysis
                $result_sql = "SELECT total_production_cost, profit_per_kg, profit_percentage, status 
                              FROM feed_cost_analysis 
                              WHERE fid = $fid 
                              ORDER BY analysis_id DESC LIMIT 1";
                $analysis = $conn->query($result_sql)->fetch_assoc();
                
                $results[$fid] = $analysis;
                $success_count++;
                
            } catch (Exception $e) {
                $results[$fid] = ['error' => $e->getMessage()];
            }
        }
        
        $_SESSION['success_msg'] = "Successfully recalculated costs for <strong>$success_count</strong> product(s).";
        $_SESSION['calculation_results'] = $results;
    }
    
    header("Location: recalculate_costs.php");
    exit();
}

// Fetch all products with their current cost analysis
$products_sql = "SELECT fi.fid, fi.fname, fi.cat, fi.uprice, fi.stock,
                        fca.total_production_cost, fca.profit_per_kg, 
                        fca.profit_percentage, fca.status, fca.calculation_date,
                        (SELECT COUNT(*) FROM product_ingredients WHERE fid = fi.fid) as ingredient_count
                 FROM feedinventory fi
                 LEFT JOIN (
                     SELECT fid, total_production_cost, profit_per_kg, profit_percentage, 
                            status, calculation_date
                     FROM feed_cost_analysis
                     WHERE analysis_id IN (
                         SELECT MAX(analysis_id) FROM feed_cost_analysis GROUP BY fid
                     )
                 ) fca ON fi.fid = fca.fid
                 ORDER BY fi.cat, fi.fname";
$products = $conn->query($products_sql);

// Get calculation results if available
$calc_results = $_SESSION['calculation_results'] ?? [];
unset($_SESSION['calculation_results']);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recalculate Costs - SENGAM FEEDS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --secondary-gold: #FFD700;
        }
        
        body {
            background-color: #f4f6f9;
            font-family: 'Inter', sans-serif;
        }
        
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px 0;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .tool-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        }
        
        .section-title {
            color: #2c3e50;
            font-weight: 800;
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 3px solid var(--secondary-gold);
        }
        
        .product-card {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid #dee2e6;
            transition: all 0.3s;
        }
        
        .product-card:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .product-card.selected {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            border-left-color: #28a745;
        }
        
        .product-card.recalculated {
            background: linear-gradient(135deg, #cce5ff, #99caff);
            border-left-color: #007bff;
        }
        
        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
        }
        
        .status-profit { background: #d4edda; color: #155724; }
        .status-loss { background: #f8d7da; color: #721c24; }
        .status-breakeven { background: #fff3cd; color: #856404; }
        .status-pending { background: #e2e3e5; color: #383d41; }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .info-item {
            text-align: center;
            padding: 10px;
            background: white;
            border-radius: 8px;
        }
        
        .info-label {
            font-size: 0.75rem;
            color: #6c757d;
            text-transform: uppercase;
            font-weight: 600;
        }
        
        .info-value {
            font-size: 1.1rem;
            font-weight: 700;
            margin-top: 5px;
        }
        
        .calculation-result {
            background: #e7f3ff;
            border-left: 4px solid #007bff;
            padding: 15px;
            margin-top: 10px;
            border-radius: 8px;
        }
        
        .bulk-actions {
            background: linear-gradient(135deg, var(--primary-green), #27ae60);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
        }
        
        .progress-container {
            display: none;
            margin-top: 20px;
        }
    </style>
</head>
<body>

    <!-- Admin Header -->
    <div class="admin-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h2 class="mb-1">
                        <i class="fas fa-calculator me-2"></i>Recalculate Production Costs
                    </h2>
                    <small class="opacity-75">
                        Update cost analysis and profit margins for feed products
                    </small>
                </div>
                <div class="mt-3 mt-md-0">
                    <a href="cost_analysis.php" class="btn btn-light me-2">
                        <i class="fas fa-chart-line me-2"></i>Cost Analysis
                    </a>
                    <a href="admin_home.php" class="btn btn-outline-light">
                        <i class="fas fa-home me-2"></i>Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container mb-5">
        
        <!-- Display Messages -->
        <?php
        if (isset($_SESSION['success_msg'])) {
            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
            echo '<i class="fas fa-check-circle me-2"></i>' . $_SESSION['success_msg'];
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
            unset($_SESSION['success_msg']);
        }
        if (isset($_SESSION['error_msg'])) {
            echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
            echo '<i class="fas fa-exclamation-circle me-2"></i>' . $_SESSION['error_msg'];
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
            unset($_SESSION['error_msg']);
        }
        ?>

        <!-- Info Card -->
        <div class="tool-card" style="background: linear-gradient(135deg, #e3f2fd, #bbdefb);">
            <h5 class="mb-3">
                <i class="fas fa-info-circle me-2 text-primary"></i>
                When to Recalculate Costs?
            </h5>
            <div class="row">
                <div class="col-md-6">
                    <ul class="mb-0">
                        <li>After updating ingredient prices</li>
                        <li>When adding new ingredients to products</li>
                        <li>After changing product formulations</li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <ul class="mb-0">
                        <li>To verify current profit margins</li>
                        <li>Before setting new selling prices</li>
                        <li>Monthly cost review and analysis</li>
                    </ul>
                </div>
            </div>
        </div>

        <form method="POST" id="recalculateForm">
            <!-- Bulk Actions -->
            <div class="bulk-actions">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <div>
                        <h5 class="mb-2">
                            <i class="fas fa-tasks me-2"></i>Bulk Actions
                        </h5>
                        <small class="opacity-90">Select products to recalculate</small>
                    </div>
                    <div class="mt-3 mt-md-0">
                        <button type="button" class="btn btn-light me-2" onclick="selectAll()">
                            <i class="fas fa-check-square me-2"></i>Select All
                        </button>
                        <button type="button" class="btn btn-light me-2" onclick="selectCategory('Cattle')">
                            <i class="fas fa-cow me-2"></i>Cattle Only
                        </button>
                        <button type="button" class="btn btn-light" onclick="selectCategory('Poultry')">
                            <i class="fas fa-feather-alt me-2"></i>Poultry Only
                        </button>
                    </div>
                </div>
            </div>

            <!-- Products List -->
            <div class="tool-card">
                <h4 class="section-title">
                    <i class="fas fa-box me-2"></i>
                    Select Products to Recalculate
                </h4>
                
                <?php
                $current_category = '';
                if ($products && $products->num_rows > 0) {
                    while ($product = $products->fetch_assoc()) {
                        // Group by category
                        if ($current_category !== $product['cat']) {
                            if ($current_category !== '') echo "</div>";
                            $current_category = $product['cat'];
                            echo "<h5 class='mt-4 mb-3'>";
                            echo "<span class='badge bg-primary'>" . $current_category . " Feed</span>";
                            echo "</h5>";
                            echo "<div class='category-group' data-category='$current_category'>";
                        }
                        
                        $fid = $product['fid'];
                        $has_analysis = !empty($product['total_production_cost']);
                        $status_class = 'status-pending';
                        $status_text = 'Not Calculated';
                        
                        if ($has_analysis) {
                            $status_text = $product['status'];
                            $status_class = 'status-' . strtolower($product['status']);
                        }
                        
                        $is_recalculated = isset($calc_results[$fid]);
                        $card_class = $is_recalculated ? 'recalculated' : '';
                        
                        echo "<div class='product-card $card_class' id='card-$fid' data-category='$current_category'>";
                        echo "<div class='row align-items-center'>";
                        
                        // Checkbox
                        echo "<div class='col-md-1'>";
                        echo "<input type='checkbox' name='products[]' value='$fid' ";
                        echo "class='form-check-input product-checkbox' style='width: 25px; height: 25px;' ";
                        echo "onchange='toggleCard($fid)'>";
                        echo "</div>";
                        
                        // Product Info
                        echo "<div class='col-md-4'>";
                        echo "<h6 class='mb-1'>" . htmlspecialchars($product['fname']) . "</h6>";
                        echo "<small class='text-muted'>";
                        echo "<i class='fas fa-layer-group me-1'></i>" . $product['ingredient_count'] . " ingredients | ";
                        echo "<i class='fas fa-warehouse me-1'></i>Stock: " . $product['stock'] . " kg";
                        echo "</small>";
                        echo "</div>";
                        
                        // Current Analysis
                        echo "<div class='col-md-6'>";
                        if ($has_analysis) {
                            echo "<div class='info-grid'>";
                            echo "<div class='info-item'>";
                            echo "<div class='info-label'>Selling Price</div>";
                            echo "<div class='info-value'>₹" . number_format($product['uprice'], 2) . "</div>";
                            echo "</div>";
                            echo "<div class='info-item'>";
                            echo "<div class='info-label'>Production Cost</div>";
                            echo "<div class='info-value'>₹" . number_format($product['total_production_cost'], 2) . "</div>";
                            echo "</div>";
                            echo "<div class='info-item'>";
                            echo "<div class='info-label'>Profit/kg</div>";
                            $profit_color = $product['profit_per_kg'] >= 0 ? 'text-success' : 'text-danger';
                            echo "<div class='info-value $profit_color'>₹" . number_format($product['profit_per_kg'], 2) . "</div>";
                            echo "</div>";
                            echo "<div class='info-item'>";
                            echo "<div class='info-label'>Profit %</div>";
                            $pct_color = $product['profit_percentage'] >= 10 ? 'text-success' : ($product['profit_percentage'] >= 0 ? 'text-warning' : 'text-danger');
                            echo "<div class='info-value $pct_color'>" . number_format($product['profit_percentage'], 1) . "%</div>";
                            echo "</div>";
                            echo "</div>";
                            echo "<small class='text-muted mt-2 d-block'>Last calculated: " . date('d M Y', strtotime($product['calculation_date'])) . "</small>";
                        } else {
                            echo "<p class='text-muted mb-0 text-center'>No cost analysis available. Click recalculate to generate.</p>";
                        }
                        echo "</div>";
                        
                        // Status Badge
                        echo "<div class='col-md-1 text-center'>";
                        echo "<span class='status-badge $status_class'>$status_text</span>";
                        echo "</div>";
                        
                        echo "</div>";
                        
                        // Show calculation result if exists
                        if ($is_recalculated) {
                            $result = $calc_results[$fid];
                            if (isset($result['error'])) {
                                echo "<div class='calculation-result bg-danger text-white'>";
                                echo "<strong>Error:</strong> " . htmlspecialchars($result['error']);
                                echo "</div>";
                            } else {
                                echo "<div class='calculation-result'>";
                                echo "<strong><i class='fas fa-check-circle me-2'></i>Recalculated Successfully!</strong> ";
                                echo "New Cost: ₹" . number_format($result['total_production_cost'], 2) . " | ";
                                echo "Profit: ₹" . number_format($result['profit_per_kg'], 2) . " (" . number_format($result['profit_percentage'], 1) . "%) | ";
                                echo "Status: <strong>" . $result['status'] . "</strong>";
                                echo "</div>";
                            }
                        }
                        
                        echo "</div>";
                    }
                    echo "</div>";
                } else {
                    echo "<p class='text-center text-muted'>No products found</p>";
                }
                ?>
            </div>

            <!-- Submit Button -->
            <div class="text-center">
                <button type="submit" name="recalculate" class="btn btn-success btn-lg px-5" 
                        onclick="return confirmRecalculate()">
                    <i class="fas fa-sync-alt me-2"></i>Recalculate Selected Products
                </button>
                
                <div class="progress-container">
                    <div class="progress mt-3" style="height: 30px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" 
                             role="progressbar" style="width: 0%">0%</div>
                    </div>
                    <p class="text-center mt-2 text-muted">Processing...</p>
                </div>
            </div>
        </form>

        <!-- Help Section -->
        <div class="tool-card mt-4" style="background: #f8f9fa;">
            <h5 class="mb-3">
                <i class="fas fa-question-circle me-2 text-info"></i>
                How Cost Calculation Works
            </h5>
            <div class="row">
                <div class="col-md-6">
                    <h6>Formula:</h6>
                    <pre class="bg-white p-3 rounded">
Total Production Cost = 
  Ingredient Cost +
  Processing Cost (₹5/kg) +
  Packaging Cost (₹2/kg) +
  Overhead Cost (₹3/kg)

Profit = Selling Price - Production Cost
Profit % = (Profit / Cost) × 100
                    </pre>
                </div>
                <div class="col-md-6">
                    <h6>Status Classification:</h6>
                    <ul>
                        <li><strong>Profit:</strong> Profit margin > 0%</li>
                        <li><strong>Loss:</strong> Profit margin < 0%</li>
                        <li><strong>Break-Even:</strong> Profit margin = 0%</li>
                    </ul>
                    <p class="text-muted mt-3">
                        <i class="fas fa-lightbulb me-2"></i>
                        <strong>Tip:</strong> Maintain at least 10-15% profit margin for sustainable business.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleCard(fid) {
            const card = document.getElementById('card-' + fid);
            const checkbox = card.querySelector('.product-checkbox');
            if (checkbox.checked) {
                card.classList.add('selected');
            } else {
                card.classList.remove('selected');
            }
        }
        
        function selectAll() {
            document.querySelectorAll('.product-checkbox').forEach(cb => {
                cb.checked = true;
                const fid = cb.value;
                document.getElementById('card-' + fid).classList.add('selected');
            });
        }
        
        function selectCategory(category) {
            // Deselect all first
            document.querySelectorAll('.product-checkbox').forEach(cb => {
                cb.checked = false;
                const fid = cb.value;
                document.getElementById('card-' + fid).classList.remove('selected');
            });
            
            // Select only matching category
            document.querySelectorAll(`.product-card[data-category="${category}"]`).forEach(card => {
                const checkbox = card.querySelector('.product-checkbox');
                checkbox.checked = true;
                card.classList.add('selected');
            });
        }
        
        function confirmRecalculate() {
            const selected = document.querySelectorAll('.product-checkbox:checked').length;
            if (selected === 0) {
                alert('Please select at least one product to recalculate.');
                return false;
            }
            
            const confirmed = confirm(`Recalculate costs for ${selected} product(s)?\n\nThis will:\n- Update production costs\n- Recalculate profit margins\n- Generate new analysis reports`);
            
            if (confirmed) {
                document.querySelector('.progress-container').style.display = 'block';
            }
            
            return confirmed;
        }
    </script>
</body>
</html>

<?php $conn->close(); ?>