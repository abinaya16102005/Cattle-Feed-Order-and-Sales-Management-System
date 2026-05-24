<?php
// FILE: feedms/feed_details.php
session_start();
require_once 'db_connect.php';

if (!isset($_GET['id'])) {
    header("Location: products.php");
    exit();
}

$feed_id = intval($_GET['id']);

// Get complete feed information
$sql = "SELECT
    f.fid, f.fname, f.cat, f.des, f.uprice, f.stock,
    fd.ingredients, fd.protein_content, fd.energy_content,
    fd.calcium_content, fd.phosphorus_content, fd.manufacturing_steps,
    fd.quality_parameters, fd.packaging_info, fd.shelf_life, fd.storage_conditions
FROM FeedInventory f
LEFT JOIN FeedDetails fd ON f.fid = fd.fid
WHERE f.fid = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $feed_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: products.php");
    exit();
}

$feed = $result->fetch_assoc();
$stmt->close();

// Parse manufacturing steps
$steps = array();
if ($feed['manufacturing_steps']) {
    $steps_raw = explode("\n", $feed['manufacturing_steps']);
    foreach ($steps_raw as $step) {
        $step = trim($step);
        if (!empty($step) && preg_match('/^\d+\./', $step)) {
            $steps[] = $step;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($feed['fname']); ?> - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
   
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }

        .product-header {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
            color: white;
            padding: 60px 0;
            margin-bottom: 40px;
        }

        .product-icon {
            width: 120px;
            height: 120px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            margin: 0 auto 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
        }

        .info-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 1.8rem;
            font-weight: 800;
            color: #27ae60;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 4px solid #27ae60;
            display: inline-block;
        }

        .ingredient-tag {
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
            border: 2px solid #27ae60;
            border-radius: 25px;
            padding: 10px 20px;
            margin: 5px;
            display: inline-block;
            font-weight: 600;
            color: #27ae60;
            transition: all 0.3s ease;
        }

        .ingredient-tag:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.3);
        }

        .nutrition-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 25px 0;
        }

        .nutrition-item {
            background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            border-left: 5px solid #27ae60;
            transition: all 0.3s ease;
        }

        .nutrition-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .nutrition-value {
            font-size: 2rem;
            font-weight: 900;
            color: #27ae60;
            margin-bottom: 5px;
        }

        .nutrition-label {
            font-weight: 600;
            color: #6c757d;
            text-transform: uppercase;
            font-size: 0.85rem;
        }

        .manufacturing-timeline {
            position: relative;
            padding-left: 60px;
            margin: 30px 0;
        }

        .manufacturing-timeline::before {
            content: '';
            position: absolute;
            left: 20px;
            top: 0;
            bottom: 0;
            width: 4px;
            background: linear-gradient(180deg, #27ae60 0%, #229954 100%);
        }

        .step-item {
            position: relative;
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            animation: fadeInLeft 0.6s ease forwards;
            opacity: 0;
        }

        .step-item:nth-child(1) { animation-delay: 0.1s; }
        .step-item:nth-child(2) { animation-delay: 0.2s; }
        .step-item:nth-child(3) { animation-delay: 0.3s; }
        .step-item:nth-child(4) { animation-delay: 0.4s; }
        .step-item:nth-child(5) { animation-delay: 0.5s; }
        .step-item:nth-child(6) { animation-delay: 0.6s; }

        @keyframes fadeInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .step-item:hover {
            transform: translateX(10px);
            box-shadow: 0 8px 25px rgba(39, 174, 96, 0.2);
        }

        .step-number {
            position: absolute;
            left: -40px;
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #27ae60, #229954);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 900;
            font-size: 1.2rem;
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.4);
            border: 4px solid white;
        }

        .step-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: #27ae60;
            margin-bottom: 15px;
        }

        .step-title {
            font-size: 1.2rem;
            font-weight: 800;
            color: #212529;
            margin-bottom: 10px;
        }

        .step-description {
            color: #6c757d;
            line-height: 1.6;
        }

        .quality-badge {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border: 2px solid #f39c12;
            border-radius: 15px;
            padding: 15px 25px;
            margin: 10px;
            display: inline-block;
            font-weight: 700;
            color: #856404;
        }

        .price-section {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
            color: white;
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(39, 174, 96, 0.3);
        }

        .price {
            font-size: 3rem;
            font-weight: 900;
            margin: 20px 0;
        }

        .stock-info {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
        }

        .btn-order {
            background: white;
            color: #27ae60;
            border: none;
            padding: 15px 50px;
            border-radius: 50px;
            font-weight: 800;
            font-size: 1.2rem;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .btn-order:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
            color: #27ae60;
        }

        .machine-showcase {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 20px;
            padding: 40px;
            margin: 30px 0;
        }

        .machine-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            height: 100%;
        }

        .machine-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }

        .machine-icon {
            font-size: 3.5rem;
            color: #27ae60;
            margin-bottom: 15px;
        }

        .storage-box {
            background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%);
            border-left: 5px solid #ff9800;
            border-radius: 12px;
            padding: 20px;
            margin: 20px 0;
        }

        .alert-info-custom {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-left: 5px solid #2196f3;
            border-radius: 12px;
            padding: 20px;
            margin: 20px 0;
        }
    </style>
</head>
<body>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php" style="color: #27ae60; font-size: 1.5rem;">
                <i class="fas fa-leaf me-2"></i> SENGAM FEEDS
            </a>
            <a href="products.php" class="btn btn-outline-success">
                <i class="fas fa-arrow-left me-2"></i> Back to Products
            </a>
        </div>
    </nav>

    <!-- Product Header -->
    <div class="product-header">
        <div class="container text-center">
            <div class="product-icon">
                <i class="fas <?php echo strpos($feed['cat'], 'Cattle') !== false ? 'fa-cow' : 'fa-feather-alt'; ?>"></i>
            </div>
            <h1 class="display-4 fw-bold mb-3"><?php echo htmlspecialchars($feed['fname']); ?></h1>
            <p class="lead mb-0"><?php echo htmlspecialchars($feed['des']); ?></p>
            <span class="badge bg-warning text-dark fs-5 mt-3">
                <i class="fas fa-tag me-2"></i><?php echo htmlspecialchars($feed['cat']); ?>
            </span>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container mb-5">
        <div class="row">
            <!-- Left Column -->
            <div class="col-lg-8">
               
                <!-- Ingredients Section -->
                <?php if ($feed['ingredients']): ?>
                <div class="info-card">
                    <h2 class="section-title">
                        <i class="fas fa-seedling me-3"></i>Ingredients Composition
                    </h2>
                    <div class="mt-4">
                        <?php
                        $ingredients = explode(',', $feed['ingredients']);
                        foreach ($ingredients as $ingredient) {
                            echo '<span class="ingredient-tag">' . trim($ingredient) . '</span>';
                        }
                        ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Nutritional Profile -->
                <?php if ($feed['protein_content'] || $feed['energy_content']): ?>
                <div class="info-card">
                    <h2 class="section-title">
                        <i class="fas fa-chart-pie me-3"></i>Nutritional Profile
                    </h2>
                    <div class="nutrition-grid">
                        <?php if ($feed['protein_content']): ?>
                        <div class="nutrition-item">
                            <div class="nutrition-value"><?php echo htmlspecialchars($feed['protein_content']); ?></div>
                            <div class="nutrition-label">Crude Protein</div>
                        </div>
                        <?php endif; ?>

                        <?php if ($feed['energy_content']): ?>
                        <div class="nutrition-item">
                            <div class="nutrition-value"><?php echo htmlspecialchars(explode(' ', $feed['energy_content'])[0]); ?></div>
                            <div class="nutrition-label">Energy Content</div>
                        </div>
                        <?php endif; ?>

                        <?php if ($feed['calcium_content']): ?>
                        <div class="nutrition-item">
                            <div class="nutrition-value"><?php echo htmlspecialchars($feed['calcium_content']); ?></div>
                            <div class="nutrition-label">Calcium</div>
                        </div>
                        <?php endif; ?>

                        <?php if ($feed['phosphorus_content']): ?>
                        <div class="nutrition-item">
                            <div class="nutrition-value"><?php echo htmlspecialchars($feed['phosphorus_content']); ?></div>
                            <div class="nutrition-label">Phosphorus</div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Manufacturing Process -->
                <?php if (!empty($steps)): ?>
                <div class="info-card">
                    <h2 class="section-title">
                        <i class="fas fa-industry me-3"></i>Manufacturing Process
                    </h2>
                   
                    <div class="alert-info-custom">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Quality Assurance:</strong> Every batch undergoes rigorous quality control at each stage to ensure premium feed quality.
                    </div>

                    <!-- Machinery Section -->
                    <div class="machine-showcase">
                        <h4 class="fw-bold text-center mb-4">
                            <i class="fas fa-cogs me-2"></i>Our Advanced Machinery
                        </h4>
                        <div class="row g-4">
                            <div class="col-md-4">
                                <div class="machine-card">
                                    <i class="fas fa-wind machine-icon"></i>
                                    <h6 class="fw-bold">Cleaning & Grading</h6>
                                    <p class="text-muted small mb-0">Vibrating screener, Magnetic separator, Destoner</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="machine-card">
                                    <i class="fas fa-blender machine-icon"></i>
                                    <h6 class="fw-bold">Grinding Mill</h6>
                                    <p class="text-muted small mb-0">Hammer mill with precision screens (50-100 HP)</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="machine-card">
                                    <i class="fas fa-sync-alt machine-icon"></i>
                                    <h6 class="fw-bold">Ribbon Mixer</h6>
                                    <p class="text-muted small mb-0">500-1000 kg capacity with liquid addition system</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="machine-card">
                                    <i class="fas fa-compress-arrows-alt machine-icon"></i>
                                    <h6 class="fw-bold">Pellet Mill</h6>
                                    <p class="text-muted small mb-0">200-500 kg/hr with steam conditioner</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="machine-card">
                                    <i class="fas fa-snowflake machine-icon"></i>
                                    <h6 class="fw-bold">Cooling System</h6>
                                    <p class="text-muted small mb-0">Counter-flow cooler with vibrating screen</p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="machine-card">
                                    <i class="fas fa-boxes machine-icon"></i>
                                    <h6 class="fw-bold">Packing Unit</h6>
                                    <p class="text-muted small mb-0">Auto weighing, bagging & heat sealing machine</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step-by-Step Process -->
                    <h4 class="fw-bold mt-5 mb-4">
                        <i class="fas fa-tasks me-2"></i>Step-by-Step Manufacturing
                    </h4>
                   
                    <?php
                    // Get manufacturing photos
                    $photos_sql = "SELECT step_number, photo_path, description
                                  FROM ManufacturingPhotos
                                  WHERE is_active = 1
                                  ORDER BY display_order, step_number";
                    $photos_result = $conn->query($photos_sql);
                    $photos_array = [];
                    while ($photo_row = $photos_result->fetch_assoc()) {
                        $photos_array[$photo_row['step_number']] = $photo_row;
                    }
                    ?>
                   
                    <div class="manufacturing-timeline">
                        <?php
                        $icons = [
                            'fa-truck-loading', 'fa-flask', 'fa-broom', 'fa-blender',
                            'fa-weight', 'fa-sync-alt', 'fa-compress', 'fa-snowflake',
                            'fa-filter', 'fa-check-circle', 'fa-box', 'fa-warehouse'
                        ];
                       
                        foreach ($steps as $index => $step) {
                            // Extract step number and content
                            preg_match('/^(\d+)\.\s*(.+?):?\s*(.*)$/s', $step, $matches);
                            $stepNum = $matches[1] ?? ($index + 1);
                            $stepTitle = $matches[2] ?? 'Step ' . ($index + 1);
                            $stepDesc = $matches[3] ?? $step;
                           
                            $icon = $icons[$index % count($icons)];
                           
                            echo '<div class="step-item">';
                            echo '  <div class="step-number">' . $stepNum . '</div>';
                           
                            // Show photo if available
                            if (isset($photos_array[$stepNum])) {
                                $photo = $photos_array[$stepNum];
                                echo '  <div class="mb-3">';
                                echo '    <img src="' . htmlspecialchars($photo['photo_path']) . '" ';
                                echo '         alt="' . htmlspecialchars($stepTitle) . '" ';
                                echo '         style="width: 100%; max-height: 300px; object-fit: cover; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">';
                                echo '  </div>';
                            }
                           
                            echo '  <div class="step-icon"><i class="fas ' . $icon . '"></i></div>';
                            echo '  <h5 class="step-title">' . htmlspecialchars($stepTitle) . '</h5>';
                            echo '  <p class="step-description">' . nl2br(htmlspecialchars($stepDesc)) . '</p>';
                            echo '</div>';
                        }
                        ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Quality Parameters -->
                <?php if ($feed['quality_parameters']): ?>
                <div class="info-card">
                    <h2 class="section-title">
                        <i class="fas fa-certificate me-3"></i>Quality Standards
                    </h2>
                    <div class="mt-4">
                        <?php
                        $params = explode(',', $feed['quality_parameters']);
                        foreach ($params as $param) {
                            echo '<span class="quality-badge">' . trim($param) . '</span>';
                        }
                        ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Storage Conditions -->
                <?php if ($feed['storage_conditions']): ?>
                <div class="info-card">
                    <h2 class="section-title">
                        <i class="fas fa-box-open me-3"></i>Storage & Handling
                    </h2>
                    <div class="storage-box">
                        <h5 class="fw-bold mb-3">
                            <i class="fas fa-exclamation-triangle me-2"></i>Important Storage Instructions
                        </h5>
                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($feed['storage_conditions'])); ?></p>
                    </div>
                   
                    <?php if ($feed['packaging_info']): ?>
                    <div class="mt-3">
                        <strong><i class="fas fa-box me-2"></i>Packaging:</strong>
                        <?php echo htmlspecialchars($feed['packaging_info']); ?>
                    </div>
                    <?php endif; ?>
                   
                    <?php if ($feed['shelf_life']): ?>
                    <div class="mt-2">
                        <strong><i class="fas fa-calendar-alt me-2"></i>Shelf Life:</strong>
                        <?php echo htmlspecialchars($feed['shelf_life']); ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

            </div>

            <!-- Right Column - Order Section -->
            <div class="col-lg-4">
                <div class="price-section sticky-top" style="top: 100px;">
                    <h4 class="fw-bold mb-3">Current Price</h4>
                    <div class="price">₹<?php echo number_format($feed['uprice'], 2); ?></div>
                    <p class="mb-0">per 50 kg bag</p>
                   
                    <div class="stock-info">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong><?php echo $feed['stock']; ?> bags available</strong>
                    </div>

                    <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer'): ?>
                        <form action="place_order.php" method="POST" class="mt-4">
                            <input type="hidden" name="product_id" value="<?php echo $feed['fid']; ?>">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Quantity (bags)</label>
                                <input type="number" name="quantity" class="form-control form-control-lg"
                                       min="1" max="<?php echo $feed['stock']; ?>" value="1" required>
                            </div>
                            <button type="submit" class="btn btn-order w-100">
                                <i class="fas fa-shopping-cart me-2"></i>Place Order
                            </button>
                        </form>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-order w-100 mt-4">
                            <i class="fas fa-sign-in-alt me-2"></i>Login to Order
                        </a>
                    <?php endif; ?>

                    <div class="mt-4 pt-4 border-top border-light">
                        <h6 class="fw-bold mb-3">Why Choose SENGAM?</h6>
                        <ul class="list-unstyled text-start">
                            <li class="mb-2"><i class="fas fa-check me-2"></i>BIS Certified</li>
                            <li class="mb-2"><i class="fas fa-check me-2"></i>Lab Tested Quality</li>
                            <li class="mb-2"><i class="fas fa-check me-2"></i>Fast Delivery</li>
                            <li class="mb-2"><i class="fas fa-check me-2"></i>Expert Support</li>
                        </ul>
                    </div>
                </div>

                <!-- Contact Card -->
                <div class="info-card mt-4">
                    <h5 class="fw-bold mb-3">
                        <i class="fas fa-phone-alt me-2"></i>Need Help?
                    </h5>
                    <p class="text-muted mb-3">Contact our nutrition experts for guidance</p>
                    <a href="tel:+919344920420" class="btn btn-success w-100 mb-2">
                        <i class="fas fa-phone me-2"></i>Call: +91 93449 20420
                    </a>
                    <a href="mailto:sengamfeeds@gmail.com" class="btn btn-outline-success w-100">
                        <i class="fas fa-envelope me-2"></i>Email Us
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container text-center">
            <p class="mb-0">&copy; 2024 SENGAM FEEDS. All Rights Reserved. | Premium Animal Nutrition</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>