<?php
// FILE: feedms/view_manufacturing.php
// Display step-by-step manufacturing process

session_start();
require_once 'config.php';

// Get product ID (using 'fid' parameter)
if (!isset($_GET['fid'])) {
    $_SESSION['error_msg'] = "Product ID is required.";
    header("Location: products.php");
    exit();
}

$fid = (int)$_GET['fid'];

// Fetch product details from feedinventory table
$product_sql = "SELECT fid, fname, cat, des, uprice, stock, product_image FROM feedinventory WHERE fid = ?";
$stmt = $conn->prepare($product_sql);
$stmt->bind_param("i", $fid);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['error_msg'] = "Product not found.";
    header("Location: products.php");
    exit();
}

$product = $result->fetch_assoc();
$stmt->close();

// Fetch manufacturing process steps
$process_sql = "SELECT 
                    process_id,
                    step_no,
                    step_title,
                    step_description,
                    duration_minutes,
                    temperature,
                    machine_used,
                    process_image,
                    safety_notes,
                    quality_checkpoints
                FROM manufacturing_process
                WHERE fid = ?
                ORDER BY step_no ASC";

$stmt = $conn->prepare($process_sql);
$stmt->bind_param("i", $fid);
$stmt->execute();
$process_result = $stmt->get_result();

$process_steps = [];
$total_duration = 0;
$quality_checkpoints_count = 0;

if ($process_result) {
    while ($row = $process_result->fetch_assoc()) {
        $process_steps[] = $row;
        if (!empty($row['duration_minutes'])) {
            $total_duration += $row['duration_minutes'];
        }
        if (!empty($row['quality_checkpoints'])) {
            $quality_checkpoints_count++;
        }
    }
}
$stmt->close();

// Step icons mapping
$step_icons = [
    1  => 'fa-truck-loading',
    2  => 'fa-flask',
    3  => 'fa-broom',
    4  => 'fa-blender',
    5  => 'fa-weight-hanging',
    6  => 'fa-blender-phone',
    7  => 'fa-industry',
    8  => 'fa-snowflake',
    9  => 'fa-microscope',
    10 => 'fa-box',
    11 => 'fa-warehouse',
    12 => 'fa-shipping-fast'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manufacturing Process - <?php echo htmlspecialchars($product['fname']); ?> - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green:  #155724;
            --primary-light:  #27ae60;
            --secondary-gold: #FFD700;
            --pastel-start:   #c8e6c9;
            --pastel-mid:     #a5d6a7;
            --pastel-end:     #b2dfdb;
        }

        /* ✅ Pastel Green background */
        body {
            background: linear-gradient(135deg, var(--pastel-start) 0%, var(--pastel-mid) 50%, var(--pastel-end) 100%);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, #0c3e1b 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 40px;
            box-shadow: 0 8px 30px rgba(21, 87, 36, 0.35);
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
            border: 4px solid var(--primary-green);
            box-shadow: 0 4px 15px rgba(21, 87, 36, 0.2);
        }

        .no-product-image {
            width: 150px;
            height: 150px;
            background: linear-gradient(135deg, #f1f8e9, #dcedc8);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            border: 4px solid #a5d6a7;
        }

        .process-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 4px 25px rgba(21, 87, 36, 0.12);
        }

        .section-title {
            color: var(--primary-green);
            font-weight: 800;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 4px solid var(--secondary-gold);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        /* Timeline */
        .timeline {
            position: relative;
            padding: 20px 0;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 50px;
            top: 0;
            bottom: 0;
            width: 4px;
            background: linear-gradient(180deg, var(--primary-green), var(--primary-light));
        }

        .process-step {
            position: relative;
            padding-left: 130px;
            margin-bottom: 50px;
            transition: all 0.3s;
        }

        .process-step:hover {
            transform: translateX(10px);
        }

        .step-number {
            position: absolute;
            left: 15px;
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            font-size: 1.8rem;
            box-shadow: 0 6px 20px rgba(21, 87, 36, 0.4);
            z-index: 2;
            border: 5px solid white;
        }

        /* ✅ Step card uses soft green background */
        .step-content {
            background: linear-gradient(135deg, #f9fdf9, #f1f8e9);
            border-radius: 15px;
            padding: 30px;
            border-left: 6px solid var(--primary-green);
            box-shadow: 0 4px 15px rgba(21, 87, 36, 0.08);
            position: relative;
        }

        .quality-checkpoint-badge {
            position: absolute;
            top: -15px;
            right: 20px;
            background: var(--secondary-gold);
            color: var(--primary-green);
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.9rem;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
        }

        .step-title {
            color: var(--primary-green);
            font-weight: 800;
            font-size: 1.5rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .step-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
        }

        .step-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }

        .meta-item {
            background: white;
            padding: 15px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            border: 2px solid #c8e6c9;
        }

        .meta-icon {
            width: 40px;
            height: 40px;
            background: var(--primary-green);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .step-description {
            color: #495057;
            line-height: 1.9;
            font-size: 1.05rem;
            text-align: justify;
            margin: 20px 0;
        }

        .process-image-container {
            position: relative;
            margin-top: 25px;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(21, 87, 36, 0.15);
        }

        .process-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            transition: transform 0.3s;
        }

        .process-image:hover {
            transform: scale(1.05);
        }

        /* ✅ No-image placeholder uses pastel green */
        .no-process-image {
            width: 100%;
            height: 300px;
            background: linear-gradient(135deg, #e8f5e9, #dcedc8);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border-radius: 15px;
            margin-top: 20px;
        }

        .image-caption {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
            color: white;
            padding: 20px;
            font-weight: 600;
        }

        /* ✅ Summary card uses primary green */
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

        .stat-box {
            text-align: center;
            padding: 20px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 15px;
            margin-bottom: 15px;
            backdrop-filter: blur(10px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 900;
            display: block;
            color: var(--secondary-gold);
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.95;
            margin-top: 5px;
        }

        .quality-alert {
            background: rgba(255, 255, 255, 0.2);
            padding: 20px;
            border-radius: 12px;
            margin-top: 20px;
        }

        .safety-notes {
            background: linear-gradient(135deg, #fff3cd, #ffe69c);
            border-left: 5px solid #ffc107;
            padding: 15px 20px;
            border-radius: 10px;
            margin: 15px 0;
        }

        .checkpoint-list {
            background: linear-gradient(135deg, #d4edda, #c3e6cb);
            border-left: 5px solid #28a745;
            padding: 15px 20px;
            border-radius: 10px;
            margin: 15px 0;
        }

        /* ✅ Quality assurance info alert — green toned */
        .alert-info-green {
            background: linear-gradient(135deg, #e8f5e9, #dcedc8);
            border-left: 5px solid var(--primary-green);
            color: #1b5e20;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
        }

        @media (max-width: 768px) {
            .timeline::before { left: 30px; }
            .process-step     { padding-left: 100px; }
            .step-number      { left: 0; width: 60px; height: 60px; font-size: 1.4rem; }
            .process-image    { height: 250px; }
        }
    </style>
</head>
<body>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1 class="mb-2">
                        <i class="fas fa-industry me-3"></i>Manufacturing Process
                    </h1>
                    <p class="mb-0 opacity-75">Step-by-step production workflow with quality controls</p>
                </div>
                <div class="mt-3 mt-md-0">
                    <a href="products.php" class="btn btn-light me-2">
                        <i class="fas fa-arrow-left me-2"></i>Back to Products
                    </a>
                    <a href="view_ingredients.php?fid=<?php echo $fid; ?>" class="btn btn-outline-light">
                        <i class="fas fa-leaf me-2"></i>View Ingredients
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
                        <div class="no-product-image">
                            <i class="fas fa-box fa-3x text-muted mb-2"></i>
                            <small class="text-muted">No Image</small>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-7">
                    <span class="badge bg-success mb-2" style="font-size: 0.9rem;">
                        <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($product['cat']); ?>
                    </span>
                    <h3 class="mb-2 fw-bold"><?php echo htmlspecialchars($product['fname']); ?></h3>
                    <?php if (!empty($product['des'])): ?>
                        <p class="text-muted mb-0"><?php echo htmlspecialchars(substr($product['des'], 0, 150)); ?>...</p>
                    <?php endif; ?>
                </div>
                <div class="col-md-3 text-center">
                    <h2 class="mb-0" style="color: var(--primary-green);">₹<?php echo number_format($product['uprice'], 2); ?></h2>
                    <small class="text-muted">per kg</small>
                    <div class="mt-3">
                        <a href="buy_now.php?fid=<?php echo $fid; ?>" class="btn btn-success">
                            <i class="fas fa-shopping-cart me-2"></i>Buy Now
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Manufacturing Process Steps -->
            <div class="col-lg-8 mb-4">
                <div class="process-container">
                    <h3 class="section-title">
                        <i class="fas fa-cogs"></i>
                        <span>Production Workflow</span>
                    </h3>

                    <?php if (count($process_steps) > 0): ?>
                        <div class="alert-info-green">
                            <i class="fas fa-shield-alt fa-2x float-start me-3"></i>
                            <strong>Quality Assurance:</strong> Every manufacturing step follows strict SENGAM quality protocols, FSSAI guidelines, and international feed safety standards to ensure premium product quality.
                        </div>

                        <div class="timeline">
                            <?php foreach ($process_steps as $index => $step):
                                $step_no = $step['step_no'];
                                $icon    = isset($step_icons[$step_no]) ? $step_icons[$step_no] : 'fa-cog';
                                $has_quality_checkpoint = !empty($step['quality_checkpoints']);
                            ?>
                                <div class="process-step">
                                    <div class="step-number"><?php echo $step_no; ?></div>

                                    <div class="step-content">

                                        <?php if ($has_quality_checkpoint): ?>
                                            <div class="quality-checkpoint-badge">
                                                <i class="fas fa-check-circle me-2"></i>Quality Checkpoint
                                            </div>
                                        <?php endif; ?>

                                        <h4 class="step-title">
                                            <div class="step-icon">
                                                <i class="fas <?php echo $icon; ?>"></i>
                                            </div>
                                            <span><?php echo htmlspecialchars($step['step_title']); ?></span>
                                        </h4>

                                        <!-- Step Metadata -->
                                        <div class="step-meta">
                                            <?php if (!empty($step['duration_minutes'])): ?>
                                                <div class="meta-item">
                                                    <div class="meta-icon"><i class="fas fa-clock"></i></div>
                                                    <div>
                                                        <strong>Duration:</strong><br>
                                                        <small><?php echo $step['duration_minutes']; ?> minutes (<?php echo number_format($step['duration_minutes'] / 60, 1); ?> hrs)</small>
                                                    </div>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($step['temperature'])): ?>
                                                <div class="meta-item">
                                                    <div class="meta-icon"><i class="fas fa-temperature-high"></i></div>
                                                    <div>
                                                        <strong>Temperature:</strong><br>
                                                        <small><?php echo htmlspecialchars($step['temperature']); ?></small>
                                                    </div>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($step['machine_used'])): ?>
                                                <div class="meta-item">
                                                    <div class="meta-icon"><i class="fas fa-cogs"></i></div>
                                                    <div>
                                                        <strong>Equipment:</strong><br>
                                                        <small><?php echo htmlspecialchars($step['machine_used']); ?></small>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Step Description -->
                                        <p class="step-description">
                                            <?php echo nl2br(htmlspecialchars($step['step_description'])); ?>
                                        </p>

                                        <!-- Safety Notes -->
                                        <?php if (!empty($step['safety_notes'])): ?>
                                            <div class="safety-notes">
                                                <strong><i class="fas fa-exclamation-triangle me-2"></i>Safety Notes:</strong><br>
                                                <small><?php echo htmlspecialchars($step['safety_notes']); ?></small>
                                            </div>
                                        <?php endif; ?>

                                        <!-- Quality Checkpoints -->
                                        <?php if (!empty($step['quality_checkpoints'])): ?>
                                            <div class="checkpoint-list">
                                                <strong><i class="fas fa-check-double me-2"></i>Quality Checkpoints:</strong><br>
                                                <small><?php echo htmlspecialchars($step['quality_checkpoints']); ?></small>
                                            </div>
                                        <?php endif; ?>

                                        <!-- Process Image -->
                                        <?php if (!empty($step['process_image']) && file_exists("uploads/process/" . $step['process_image'])): ?>
                                            <div class="process-image-container">
                                                <img src="uploads/process/<?php echo htmlspecialchars($step['process_image']); ?>"
                                                     class="process-image"
                                                     alt="<?php echo htmlspecialchars($step['step_title']); ?>">
                                                <div class="image-caption">
                                                    <i class="fas fa-camera me-2"></i>
                                                    <?php echo htmlspecialchars($step['step_title']); ?>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="no-process-image">
                                                <i class="fas fa-industry fa-4x text-muted mb-3"></i>
                                                <p class="text-muted mb-0"><strong>Process Image Coming Soon</strong></p>
                                                <small class="text-muted">Step <?php echo $step_no; ?>: <?php echo htmlspecialchars($step['step_title']); ?></small>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Completion Message -->
                        <div class="alert alert-success mt-4">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-check-circle fa-3x me-3"></i>
                                <div>
                                    <strong style="font-size: 1.2rem;">Manufacturing Process Complete!</strong><br>
                                    The finished product undergoes final quality testing and is ready for safe delivery to customers.
                                </div>
                            </div>
                        </div>

                    <?php else: ?>
                        <div class="alert alert-warning text-center py-5">
                            <i class="fas fa-info-circle fa-4x mb-3"></i>
                            <h4>Manufacturing Process Information Not Available</h4>
                            <p class="mb-0">Detailed production workflow for this product will be added soon. Please contact our team for more information.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Summary Sidebar -->
            <div class="col-lg-4">
                <div class="summary-card">
                    <h4 class="mb-4 text-white text-center">
                        <i class="fas fa-chart-line me-2"></i>Process Overview
                    </h4>

                    <div class="stat-box">
                        <span class="stat-number"><?php echo count($process_steps); ?></span>
                        <span class="stat-label">Production Steps</span>
                    </div>

                    <div class="stat-box">
                        <span class="stat-number">
                            <?php echo $total_duration > 0 ? number_format($total_duration / 60, 1) : '—'; ?>
                        </span>
                        <span class="stat-label">Total Hours</span>
                    </div>

                    <div class="stat-box">
                        <span class="stat-number"><?php echo $quality_checkpoints_count; ?></span>
                        <span class="stat-label">Quality Checks</span>
                    </div>

                    <div class="quality-alert">
                        <i class="fas fa-certificate fa-3x mb-3 d-block" style="color: var(--secondary-gold);"></i>
                        <strong style="font-size: 1.1rem;">ISO Certified</strong><br>
                        <small class="opacity-90">Meets international quality standards</small>
                    </div>

                    <hr class="bg-white opacity-25 my-4">

                    <h5 class="text-white mb-3">Key Stages:</h5>
                    <ul class="list-unstyled text-white opacity-90">
                        <li class="mb-2"><i class="fas fa-check me-2"></i>Raw Material Inspection</li>
                        <li class="mb-2"><i class="fas fa-check me-2"></i>Laboratory Testing</li>
                        <li class="mb-2"><i class="fas fa-check me-2"></i>Cleaning & Processing</li>
                        <li class="mb-2"><i class="fas fa-check me-2"></i>Mixing & Blending</li>
                        <li class="mb-2"><i class="fas fa-check me-2"></i>Quality Assurance</li>
                        <li class="mb-2"><i class="fas fa-check me-2"></i>Packaging & Storage</li>
                    </ul>
                </div>

                <!-- Action Buttons -->
                <div class="d-grid gap-2">
                    <a href="view_ingredients.php?fid=<?php echo $fid; ?>" class="btn btn-info btn-lg">
                        <i class="fas fa-leaf me-2"></i>View Ingredients
                    </a>
                    <a href="buy_now.php?fid=<?php echo $fid; ?>" class="btn btn-success btn-lg">
                        <i class="fas fa-shopping-cart me-2"></i>Order This Product
                    </a>
                    <a href="products.php" class="btn btn-lg" style="border: 2px solid var(--primary-green); color: var(--primary-green);">
                        <i class="fas fa-th me-2"></i>Browse Products
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>