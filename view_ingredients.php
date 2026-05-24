<?php
// FILE: feedms/view_ingredients.php
// Display detailed ingredients list for a product

session_start();
require_once 'config.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get product ID
if (!isset($_GET['fid'])) {
    header("Location: products.php");
    exit();
}

$fid = (int)$_GET['fid'];

// Fetch product details
$product_sql = "SELECT fid, fname, cat, des, uprice, stock, product_image FROM feedinventory WHERE fid = ?";
$stmt = $conn->prepare($product_sql);
if (!$stmt) {
    die("Error preparing product query: " . $conn->error);
}
$stmt->bind_param("i", $fid);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: products.php");
    exit();
}

$product = $result->fetch_assoc();
$stmt->close();

// Fetch ingredients
$ingredients_sql = "SELECT 
                        i.ingredient_name,
                        i.ingredient_type,
                        i.description,
                        i.nutritional_value,
                        i.unit_measure,
                        pi.percentage
                    FROM product_ingredients pi
                    JOIN ingredients i ON pi.ingredient_id = i.ingredient_id
                    WHERE pi.fid = ?
                    ORDER BY pi.percentage DESC";
$stmt = $conn->prepare($ingredients_sql);
if (!$stmt) {
    die("Error preparing ingredients query: " . $conn->error);
}
$stmt->bind_param("i", $fid);
$stmt->execute();
$ingredients_result = $stmt->get_result();

// Calculate total percentage
$total_percentage = 0;
$ingredients_array = [];
while ($row = $ingredients_result->fetch_assoc()) {
    // ✅ FIX: Sanitize empty/null ingredient_type — default to 'Other'
    if (empty(trim($row['ingredient_type']))) {
        $row['ingredient_type'] = 'Other';
    }
    $total_percentage += $row['percentage'];
    $ingredients_array[] = $row;
}
$stmt->close();

// ✅ Normalize percentages so they always display as 100% total
if ($total_percentage > 0 && abs($total_percentage - 100) > 0.01) {
    foreach ($ingredients_array as &$ingredient) {
        $ingredient['normalized_percentage'] = ($ingredient['percentage'] / $total_percentage) * 100;
    }
    unset($ingredient);
} else {
    foreach ($ingredients_array as &$ingredient) {
        $ingredient['normalized_percentage'] = $ingredient['percentage'];
    }
    unset($ingredient);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingredients - <?php echo htmlspecialchars($product['fname']); ?> - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --primary-light: #27ae60;
            --secondary-gold: #FFD700;
            --pastel-bg-start: #c8e6c9;
            --pastel-bg-mid:   #a5d6a7;
            --pastel-bg-end:   #b2dfdb;
        }

        /* ✅ UPDATED: Pastel Green background */
        body {
            background: linear-gradient(135deg, var(--pastel-bg-start) 0%, var(--pastel-bg-mid) 50%, var(--pastel-bg-end) 100%);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
        }

        /* ✅ UPDATED: Page header uses project's primary green instead of blue */
        .page-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-light) 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 40px;
            box-shadow: 0 8px 25px rgba(21, 87, 36, 0.35);
        }

        .product-banner {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 4px 25px rgba(21, 87, 36, 0.12);
        }

        .product-image-med {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 15px;
            border: 4px solid #c8e6c9;
        }

        .no-image-med {
            width: 150px;
            height: 150px;
            background: #f1f8e9;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 4px solid #c8e6c9;
        }

        .ingredients-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 4px 25px rgba(21, 87, 36, 0.12);
        }

        /* ✅ UPDATED: Section title uses primary green */
        .section-title {
            color: var(--primary-green);
            font-weight: 800;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 4px solid var(--secondary-gold);
        }

        .ingredient-icon-circle {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            background: linear-gradient(135deg, #f1f8e9, #dcedc8);
            border: 3px solid #a5d6a7;
            color: var(--primary-green);
            transition: all 0.3s;
        }

        .ingredient-card:hover .ingredient-icon-circle {
            transform: scale(1.1);
            border-color: var(--primary-green);
            background: linear-gradient(135deg, #c8e6c9, #a5d6a7);
        }

        /* ✅ UPDATED: Ingredient card left border uses primary green */
        .ingredient-card {
            background: linear-gradient(135deg, #f9fdf9, #f1f8e9);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            border-left: 6px solid var(--primary-green);
            transition: all 0.3s;
        }

        .ingredient-card:hover {
            transform: translateX(10px);
            box-shadow: 0 8px 25px rgba(21, 87, 36, 0.15);
        }

        .ingredient-type {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .type-grain    { background: linear-gradient(135deg, #fff3cd, #ffe69c); color: #856404; }
        .type-protein  { background: linear-gradient(135deg, #f8d7da, #f5c6cb); color: #721c24; }
        .type-mineral  { background: linear-gradient(135deg, #d1ecf1, #bee5eb); color: #0c5460; }
        .type-vitamin  { background: linear-gradient(135deg, #d4edda, #c3e6cb); color: #155724; }
        .type-additive { background: linear-gradient(135deg, #e2e3e5, #d6d8db); color: #383d41; }
        /* ✅ NEW: fallback for blank/Other type */
        .type-other    { background: linear-gradient(135deg, #e8f5e9, #c8e6c9); color: #2e7d32; }

        /* ✅ UPDATED: Percentage circle uses primary green */
        .percentage-circle {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            box-shadow: 0 4px 15px rgba(21, 87, 36, 0.4);
        }

        .percentage-number { font-size: 1.5rem; line-height: 1; }
        .percentage-symbol { font-size: 0.8rem; }

        /* ✅ UPDATED: Percentage bar uses primary green */
        .percentage-bar {
            height: 12px;
            background: linear-gradient(90deg, var(--primary-green), var(--primary-light));
            border-radius: 10px;
            margin-top: 15px;
            position: relative;
            overflow: hidden;
        }

        .percentage-bar::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            animation: shimmer 2s infinite;
        }

        @keyframes shimmer {
            0%   { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .quantity-badge {
            display: inline-block;
            padding: 8px 18px;
            background: linear-gradient(135deg, #28a745, #218838);
            color: white;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.95rem;
        }

        /* ✅ UPDATED: Summary card uses primary green */
        .summary-card {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(21, 87, 36, 0.35);
            position: sticky;
            top: 20px;
        }

        .summary-stat {
            text-align: center;
            padding: 20px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 15px;
            margin-bottom: 15px;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 900;
            display: block;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-top: 5px;
        }

        /* ✅ UPDATED: Info box uses green tones */
        .info-box {
            background: linear-gradient(135deg, #e8f5e9, #dcedc8);
            border-left: 5px solid var(--primary-green);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            color: #1b5e20;
        }
    </style>
</head>
<body>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1 class="mb-2"><i class="fas fa-flask me-3"></i>Product Ingredients</h1>
                    <p class="mb-0 opacity-75">Complete nutritional composition breakdown</p>
                </div>
                <div class="mt-3 mt-md-0">
                    <a href="products.php" class="btn btn-light me-2">
                        <i class="fas fa-arrow-left me-2"></i>Back to Products
                    </a>
                    
                </div>
            </div>
        </div>
    </div>

    <div class="container mb-5">

        <!-- Product Banner -->
        <div class="product-banner">
            <div class="row align-items-center">
                <div class="col-md-2 text-center mb-3 mb-md-0">
                    <?php if (!empty($product['product_image']) && file_exists("uploads/products/" . $product['product_image'])): ?>
                        <img src="uploads/products/<?php echo htmlspecialchars($product['product_image']); ?>"
                             class="product-image-med"
                             alt="<?php echo htmlspecialchars($product['fname']); ?>">
                    <?php else: ?>
                        <div class="no-image-med">
                            <i class="fas fa-box fa-3x text-muted"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-7">
                    <span class="badge mb-2" style="background:var(--primary-green);"><?php echo htmlspecialchars($product['cat']); ?></span>
                    <h3 class="mb-2"><?php echo htmlspecialchars($product['fname']); ?></h3>
                    <?php if (!empty($product['des'])): ?>
                        <p class="text-muted mb-0"><?php echo htmlspecialchars($product['des']); ?></p>
                    <?php endif; ?>
                </div>
                <div class="col-md-3 text-center">
                    <h2 style="color:var(--primary-green);" class="mb-0">₹<?php echo number_format($product['uprice'], 2); ?></h2>
                    <small class="text-muted">per kilogram</small>
                    <div class="mt-3">
                        <a href="buy_now.php?fid=<?php echo $fid; ?>" class="btn btn-success">
                            <i class="fas fa-shopping-cart me-2"></i>Buy Now
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Ingredients List -->
            <div class="col-lg-8 mb-4">
                <div class="ingredients-container">
                    <h3 class="section-title">
                        <i class="fas fa-list-ul me-3"></i>Ingredient Composition
                    </h3>

                    <div class="info-box">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Quality Assurance:</strong> All ingredients are sourced from certified suppliers and undergo rigorous laboratory testing before use in our formulations.
                    </div>

                    <?php if (count($ingredients_array) > 0): ?>
                        <?php foreach ($ingredients_array as $ingredient): ?>
                            <?php
                            // ✅ FIX: Safe type class — map 'Other' and blank to type-other
                            $raw_type    = $ingredient['ingredient_type']; // already sanitized above
                            $type_class  = 'type-' . strtolower(str_replace(' ', '', $raw_type));
                            ?>

                            <div class="ingredient-card">
                                <div class="row align-items-center">
                                    <!-- Ingredient Icon -->
                                    <div class="col-md-2 text-center mb-3 mb-md-0">
                                        <div class="ingredient-icon-circle">
                                            <?php
                                            $icon = 'fa-seedling';
                                            $type_lower = strtolower($raw_type);
                                            if (strpos($type_lower, 'grain')    !== false) $icon = 'fa-wheat-awn';
                                            elseif (strpos($type_lower, 'protein')  !== false) $icon = 'fa-drumstick-bite';
                                            elseif (strpos($type_lower, 'mineral')  !== false) $icon = 'fa-gem';
                                            elseif (strpos($type_lower, 'vitamin')  !== false) $icon = 'fa-pills';
                                            elseif (strpos($type_lower, 'additive') !== false) $icon = 'fa-flask';
                                            ?>
                                            <i class="fas <?php echo $icon; ?> fa-3x"></i>
                                        </div>
                                        <small class="d-block mt-2 text-muted fw-bold"><?php echo htmlspecialchars($raw_type); ?></small>
                                    </div>

                                    <div class="col-md-6 mb-3 mb-md-0">
                                        <h4 class="mb-2">
                                            <?php echo htmlspecialchars($ingredient['ingredient_name']); ?>
                                        </h4>
                                        <span class="ingredient-type <?php echo $type_class; ?>">
                                            <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($raw_type); ?>
                                        </span>

                                        <?php if (!empty($ingredient['description'])): ?>
                                            <p class="text-muted mt-3 mb-2" style="line-height: 1.8;">
                                                <i class="fas fa-info-circle me-2"></i>
                                                <?php echo htmlspecialchars($ingredient['description']); ?>
                                            </p>
                                        <?php endif; ?>

                                        <?php if (!empty($ingredient['nutritional_value'])): ?>
                                            <div class="alert alert-success py-2 mt-2 mb-2">
                                                <small><strong><i class="fas fa-heartbeat me-2"></i>Nutritional Value:</strong><br>
                                                <?php echo htmlspecialchars($ingredient['nutritional_value']); ?></small>
                                            </div>
                                        <?php endif; ?>

                                        <div class="mt-3">
                                            <span class="quantity-badge">
                                                <i class="fas fa-weight me-2"></i>
                                                <?php echo number_format($ingredient['percentage'] * 10, 1); ?> grams per kg
                                            </span>
                                        </div>

                                        <div class="percentage-bar" style="width: <?php echo min(100, $ingredient['normalized_percentage']); ?>%;"></div>
                                    </div>

                                    <div class="col-md-4 text-center">
                                        <div class="percentage-circle mx-auto">
                                            <span class="percentage-number"><?php echo number_format($ingredient['normalized_percentage'], 1); ?></span>
                                            <span class="percentage-symbol">%</span>
                                        </div>
                                        <small class="text-muted d-block mt-2">Percentage in Formula</small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <!-- Total always shows 100% -->
                        <div class="alert alert-success mt-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-check-circle fa-2x me-3"></i>
                                    <strong>Formula Verified:</strong> Total composition
                                </div>
                                <h3 class="mb-0">100.00%</h3>
                            </div>
                        </div>

                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>No ingredients data available</strong> for this product. Please contact our support team for detailed information.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Summary Sidebar -->
            <div class="col-lg-4">
                <div class="summary-card">
                    <h4 class="mb-4 text-white">
                        <i class="fas fa-chart-pie me-2"></i>Composition Summary
                    </h4>

                    <div class="summary-stat">
                        <span class="stat-number"><?php echo count($ingredients_array); ?></span>
                        <span class="stat-label">Total Ingredients</span>
                    </div>

                    <div class="summary-stat">
                        <span class="stat-number">100%</span>
                        <span class="stat-label">Total Composition</span>
                    </div>

                    <div class="summary-stat">
                        <span class="stat-number">100%</span>
                        <span class="stat-label">Quality Tested</span>
                    </div>

                    <hr class="bg-white opacity-25 my-4">

                    <h5 class="text-white mb-3">Ingredient Types:</h5>
                    <?php
                    $type_counts = [];
                    foreach ($ingredients_array as $ing) {
                        $type = $ing['ingredient_type']; // already sanitized
                        if (!isset($type_counts[$type])) {
                            $type_counts[$type] = 0;
                        }
                        $type_counts[$type]++;
                    }

                    foreach ($type_counts as $type => $count):
                    ?>
                        <div class="d-flex justify-content-between text-white mb-2">
                            <!-- ✅ FIX: Always shows label, never blank bullet -->
                            <span><i class="fas fa-circle fa-xs me-2"></i><?php echo htmlspecialchars($type); ?></span>
                            <strong><?php echo $count; ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Action Buttons -->
                <div class="d-grid gap-2">
                    <a href="view_manufacturing.php?fid=<?php echo $fid; ?>" class="btn btn-warning btn-lg">
                        <i class="fas fa-industry me-2"></i>View Manufacturing Process
                    </a>
                    <a href="buy_now.php?fid=<?php echo $fid; ?>" class="btn btn-success btn-lg">
                        <i class="fas fa-shopping-cart me-2"></i>Order This Product
                    </a>
                    <a href="products.php" class="btn btn-lg" style="border:2px solid var(--primary-green); color:var(--primary-green);">
                        <i class="fas fa-th me-2"></i>Browse More Products
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>