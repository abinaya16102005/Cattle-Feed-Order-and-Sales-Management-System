<?php
// FILE: feedms/seasonal_forecast.php
// Predict best times to buy ingredients based on seasonal trends

session_start();
require_once 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';

// Get current season
$current_month = date('n');
if (in_array($current_month, [3,4,5])) {
    $current_season = 'Summer';
    $next_season = 'Monsoon';
} elseif (in_array($current_month, [6,7,8,9])) {
    $current_season = 'Monsoon';
    $next_season = 'Winter';
} else {
    $current_season = 'Winter';
    $next_season = 'Summer';
}

// Seasonal Ingredient Analysis
$seasonal_analysis_sql = "SELECT i.ingredient_id, i.ingredient_name, i.ingredient_type,
                                 i.cost_per_kg as current_price,
                                 i.best_season, i.seasonal_variation,
                                 CASE 
                                     WHEN i.best_season = '$current_season' THEN 'Buy Now'
                                     WHEN i.best_season = '$next_season' THEN 'Wait'
                                     ELSE 'Normal'
                                 END as recommendation,
                                 i.cost_per_kg * (1 - (i.seasonal_variation / 100)) as best_price,
                                 i.cost_per_kg * (1 + (i.seasonal_variation / 100)) as worst_price,
                                 (i.cost_per_kg * (i.seasonal_variation / 100)) as potential_savings
                          FROM ingredients i
                          WHERE i.seasonal_variation > 0
                          ORDER BY potential_savings DESC";
$seasonal_analysis = $conn->query($seasonal_analysis_sql);

// Price History Trends
$price_trends_sql = "SELECT i.ingredient_name,
                            iph.season,
                            AVG(iph.new_price) as avg_price,
                            MIN(iph.new_price) as min_price,
                            MAX(iph.new_price) as max_price,
                            COUNT(*) as price_changes
                     FROM ingredient_price_history iph
                     JOIN ingredients i ON iph.ingredient_id = i.ingredient_id
                     WHERE iph.effective_date >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR)
                     GROUP BY i.ingredient_id, iph.season
                     ORDER BY i.ingredient_name, iph.season";
$price_trends = $conn->query($price_trends_sql);

// Calculate potential annual savings
$savings_sql = "SELECT SUM(potential_savings * 1000) as total_potential_savings
                FROM (
                    SELECT i.cost_per_kg * (i.seasonal_variation / 100) as potential_savings
                    FROM ingredients i
                    WHERE i.seasonal_variation > 0
                ) as savings_calc";
$total_savings = $conn->query($savings_sql)->fetch_assoc()['total_potential_savings'] ?? 0;

// Seasonal Calendar Data
$calendar_data = [];
$seasons = ['Summer', 'Monsoon', 'Winter'];
foreach ($seasons as $season) {
    $calendar_sql = "SELECT ingredient_name, cost_per_kg, seasonal_variation
                    FROM ingredients
                    WHERE best_season = '$season' AND seasonal_variation > 0
                    ORDER BY seasonal_variation DESC";
    $calendar_data[$season] = $conn->query($calendar_sql);
}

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
    <title>Seasonal Forecast - SENGAM FEEDS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        :root {
            --primary-green: #155724;
            --secondary-gold: #FFD700;
            --summer: #f6c23e;
            --monsoon: #36b9cc;
            --winter: #4e73df;
        }
        
        body {
            background-color: #f4f6f9;
            font-family: 'Inter', sans-serif;
        }
        
        .forecast-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 0;
            margin-bottom: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
            position: relative;
            overflow: hidden;
        }
        
        .forecast-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 400px;
            height: 400px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }
        
        .season-badge-large {
            position: absolute;
            top: 30px;
            right: 40px;
            padding: 15px 30px;
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            border-radius: 25px;
            font-weight: 700;
            font-size: 1.1rem;
        }
        
        .forecast-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 25px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }
        
        .savings-card {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            border-left: 5px solid #28a745;
        }
        
        .section-title {
            font-size: 1.4rem;
            font-weight: 800;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--secondary-gold);
        }
        
        .ingredient-forecast {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid #dee2e6;
            transition: all 0.3s;
        }
        
        .ingredient-forecast:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .recommendation-badge {
            padding: 10px 20px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 1rem;
        }
        
        .rec-buynow {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            color: #155724;
            border: 2px solid #28a745;
        }
        
        .rec-wait {
            background: linear-gradient(135deg, #fff3cd, #ffe69c);
            color: #856404;
            border: 2px solid #ffc107;
        }
        
        .rec-normal {
            background: linear-gradient(135deg, #e2e3e5, #d6d8db);
            color: #383d41;
            border: 2px solid #6c757d;
        }
        
        .price-comparison {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding: 15px;
            background: white;
            border-radius: 10px;
        }
        
        .price-box {
            text-align: center;
            padding: 10px 20px;
            border-radius: 8px;
        }
        
        .best-price {
            background: #d4edda;
            color: #155724;
        }
        
        .worst-price {
            background: #f8d7da;
            color: #721c24;
        }
        
        .current-price {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .seasonal-calendar {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 20px;
        }
        
        .season-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
        }
        
        .season-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
        }
        
        .season-summer { border-top: 5px solid var(--summer); }
        .season-monsoon { border-top: 5px solid var(--monsoon); }
        .season-winter { border-top: 5px solid var(--winter); }
        
        .season-icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }
        
        .chart-container {
            position: relative;
            height: 400px;
            margin-top: 20px;
        }
        
        @media (max-width: 768px) {
            .seasonal-calendar {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <!-- Forecast Header -->
    <div class="forecast-header position-relative">
        <div class="season-badge-large">
            <i class="fas fa-cloud-sun me-2"></i>Current: <?php echo $current_season; ?>
        </div>
        <div class="container">
            <h1 class="mb-2">
                <i class="fas fa-chart-line me-3"></i>Seasonal Buying Forecast
            </h1>
            <p class="mb-0 opacity-90">
                Smart purchasing recommendations based on seasonal price patterns
            </p>
        </div>
    </div>

    <div class="container mb-5">
        
        <!-- Potential Savings Card -->
        <div class="forecast-card savings-card">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h4 class="mb-3">
                        <i class="fas fa-piggy-bank me-2"></i>
                        Annual Savings Potential
                    </h4>
                    <p class="mb-0">
                        By buying ingredients during their best seasons, you could save up to 
                        <strong class="fs-3">₹<?php echo number_format($total_savings, 2); ?></strong> per year 
                        on a 1000 kg purchase of each seasonal ingredient.
                    </p>
                </div>
                <div class="col-md-4 text-center">
                    <i class="fas fa-hand-holding-usd fa-5x text-success opacity-25"></i>
                </div>
            </div>
        </div>

        <!-- Current Recommendations -->
        <div class="forecast-card">
            <h3 class="section-title">
                <i class="fas fa-calendar-check me-2"></i>
                Current Buying Recommendations
            </h3>
            
            <?php
            $buy_now = [];
            $wait = [];
            $normal = [];
            
            if ($seasonal_analysis && $seasonal_analysis->num_rows > 0) {
                while ($item = $seasonal_analysis->fetch_assoc()) {
                    if ($item['recommendation'] === 'Buy Now') {
                        $buy_now[] = $item;
                    } elseif ($item['recommendation'] === 'Wait') {
                        $wait[] = $item;
                    } else {
                        $normal[] = $item;
                    }
                }
                
                // Display Buy Now items
                if (!empty($buy_now)) {
                    echo "<h5 class='mb-3 text-success'>";
                    echo "<i class='fas fa-shopping-cart me-2'></i>Buy Now (Best Prices)";
                    echo "</h5>";
                    
                    foreach ($buy_now as $item) {
                        echo "<div class='ingredient-forecast' style='border-left-color: #28a745;'>";
                        echo "<div class='row align-items-center'>";
                        
                        echo "<div class='col-md-5'>";
                        echo "<h6 class='mb-1'>" . htmlspecialchars($item['ingredient_name']) . "</h6>";
                        echo "<small class='text-muted'>" . $item['ingredient_type'] . " | Best Season: " . $item['best_season'] . "</small>";
                        echo "</div>";
                        
                        echo "<div class='col-md-4'>";
                        echo "<div class='price-comparison'>";
                        echo "<div class='price-box best-price'>";
                        echo "<small>Best Price</small><br>";
                        echo "<strong>₹" . number_format($item['best_price'], 2) . "</strong>";
                        echo "</div>";
                        echo "<div class='price-box current-price'>";
                        echo "<small>Current</small><br>";
                        echo "<strong>₹" . number_format($item['current_price'], 2) . "</strong>";
                        echo "</div>";
                        echo "</div>";
                        echo "</div>";
                        
                        echo "<div class='col-md-3 text-end'>";
                        echo "<span class='recommendation-badge rec-buynow'>";
                        echo "<i class='fas fa-check-circle me-2'></i>BUY NOW";
                        echo "</span><br>";
                        echo "<small class='text-success mt-2 d-block'>";
                        echo "Save: ₹" . number_format($item['potential_savings'], 2) . "/kg";
                        echo "</small>";
                        echo "</div>";
                        
                        echo "</div>";
                        echo "</div>";
                    }
                }
                
                // Display Wait items
                if (!empty($wait)) {
                    echo "<h5 class='mb-3 mt-4 text-warning'>";
                    echo "<i class='fas fa-clock me-2'></i>Wait for Better Prices (Next Season: $next_season)";
                    echo "</h5>";
                    
                    foreach ($wait as $item) {
                        echo "<div class='ingredient-forecast' style='border-left-color: #ffc107;'>";
                        echo "<div class='row align-items-center'>";
                        
                        echo "<div class='col-md-5'>";
                        echo "<h6 class='mb-1'>" . htmlspecialchars($item['ingredient_name']) . "</h6>";
                        echo "<small class='text-muted'>" . $item['ingredient_type'] . " | Best Season: " . $item['best_season'] . "</small>";
                        echo "</div>";
                        
                        echo "<div class='col-md-4'>";
                        echo "<div class='price-comparison'>";
                        echo "<div class='price-box current-price'>";
                        echo "<small>Current</small><br>";
                        echo "<strong>₹" . number_format($item['current_price'], 2) . "</strong>";
                        echo "</div>";
                        echo "<div class='price-box worst-price'>";
                        echo "<small>Peak Price</small><br>";
                        echo "<strong>₹" . number_format($item['worst_price'], 2) . "</strong>";
                        echo "</div>";
                        echo "</div>";
                        echo "</div>";
                        
                        echo "<div class='col-md-3 text-end'>";
                        echo "<span class='recommendation-badge rec-wait'>";
                        echo "<i class='fas fa-hourglass-half me-2'></i>WAIT";
                        echo "</span><br>";
                        echo "<small class='text-muted mt-2 d-block'>";
                        echo "Wait for: " . $item['best_season'];
                        echo "</small>";
                        echo "</div>";
                        
                        echo "</div>";
                        echo "</div>";
                    }
                }
            }
            ?>
        </div>

        <!-- Seasonal Calendar -->
        <div class="forecast-card">
            <h3 class="section-title">
                <i class="fas fa-calendar-alt me-2"></i>
                Seasonal Buying Calendar
            </h3>
            
            <div class="seasonal-calendar">
                <!-- Summer -->
                <div class="season-card season-summer">
                    <div class="season-icon text-center" style="color: var(--summer);">
                        <i class="fas fa-sun"></i>
                    </div>
                    <h5 class="text-center mb-3">Summer (Mar-May)</h5>
                    <ul class="list-unstyled">
                        <?php
                        if ($calendar_data['Summer'] && $calendar_data['Summer']->num_rows > 0) {
                            while ($item = $calendar_data['Summer']->fetch_assoc()) {
                                echo "<li class='mb-2'>";
                                echo "<i class='fas fa-check text-success me-2'></i>";
                                echo "<strong>" . htmlspecialchars($item['ingredient_name']) . "</strong><br>";
                                echo "<small class='text-muted ms-4'>Save up to " . number_format($item['seasonal_variation'], 0) . "%</small>";
                                echo "</li>";
                            }
                        } else {
                            echo "<li class='text-muted text-center'>No seasonal items</li>";
                        }
                        ?>
                    </ul>
                </div>
                
                <!-- Monsoon -->
                <div class="season-card season-monsoon">
                    <div class="season-icon text-center" style="color: var(--monsoon);">
                        <i class="fas fa-cloud-rain"></i>
                    </div>
                    <h5 class="text-center mb-3">Monsoon (Jun-Sep)</h5>
                    <ul class="list-unstyled">
                        <?php
                        if ($calendar_data['Monsoon'] && $calendar_data['Monsoon']->num_rows > 0) {
                            while ($item = $calendar_data['Monsoon']->fetch_assoc()) {
                                echo "<li class='mb-2'>";
                                echo "<i class='fas fa-check text-success me-2'></i>";
                                echo "<strong>" . htmlspecialchars($item['ingredient_name']) . "</strong><br>";
                                echo "<small class='text-muted ms-4'>Save up to " . number_format($item['seasonal_variation'], 0) . "%</small>";
                                echo "</li>";
                            }
                        } else {
                            echo "<li class='text-muted text-center'>No seasonal items</li>";
                        }
                        ?>
                    </ul>
                </div>
                
                <!-- Winter -->
                <div class="season-card season-winter">
                    <div class="season-icon text-center" style="color: var(--winter);">
                        <i class="fas fa-snowflake"></i>
                    </div>
                    <h5 class="text-center mb-3">Winter (Oct-Feb)</h5>
                    <ul class="list-unstyled">
                        <?php
                        if ($calendar_data['Winter'] && $calendar_data['Winter']->num_rows > 0) {
                            while ($item = $calendar_data['Winter']->fetch_assoc()) {
                                echo "<li class='mb-2'>";
                                echo "<i class='fas fa-check text-success me-2'></i>";
                                echo "<strong>" . htmlspecialchars($item['ingredient_name']) . "</strong><br>";
                                echo "<small class='text-muted ms-4'>Save up to " . number_format($item['seasonal_variation'], 0) . "%</small>";
                                echo "</li>";
                            }
                        } else {
                            echo "<li class='text-muted text-center'>No seasonal items</li>";
                        }
                        ?>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Historical Price Trends Chart -->
        <div class="forecast-card">
            <h3 class="section-title">
                <i class="fas fa-chart-area me-2"></i>
                Historical Price Trends (Last 12 Months)
            </h3>
            <div class="chart-container">
                <canvas id="trendChart"></canvas>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="text-center mt-4">
            <a href="update_ingredient_prices.php" class="btn btn-success btn-lg me-2">
                <i class="fas fa-edit me-2"></i>Update Prices
            </a>
            <a href="supplier_analysis.php" class="btn btn-primary btn-lg">
                <i class="fas fa-chart-line me-2"></i>Supplier Analysis
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Prepare trend data
        const trendData = <?php 
            $price_trends->data_seek(0);
            echo result_to_json($price_trends);
        ?>;

        // Group data by ingredient
        const groupedData = {};
        trendData.forEach(item => {
            if (!groupedData[item.ingredient_name]) {
                groupedData[item.ingredient_name] = {};
            }
            groupedData[item.ingredient_name][item.season] = item.avg_price;
        });

        // Create chart
        const ctx = document.getElementById('trendChart').getContext('2d');
        const datasets = [];
        const colors = ['#4e73df', '#1cc88a', '#f6c23e', '#e74a3b', '#36b9cc'];
        let colorIndex = 0;

        Object.keys(groupedData).forEach(ingredient => {
            const data = ['Summer', 'Monsoon', 'Winter'].map(season => 
                groupedData[ingredient][season] || null
            );
            
            datasets.push({
                label: ingredient,
                data: data,
                borderColor: colors[colorIndex % colors.length],
                backgroundColor: colors[colorIndex % colors.length] + '33',
                tension: 0.4,
                fill: false
            });
            colorIndex++;
        });

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Summer', 'Monsoon', 'Winter'],
                datasets: datasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: (context) => context.dataset.label + ': ₹' + context.parsed.y.toFixed(2)
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        title: { display: true, text: 'Price (₹/kg)' }
                    }
                }
            }
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>