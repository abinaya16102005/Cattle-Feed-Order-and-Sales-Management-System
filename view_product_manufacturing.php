<?php
// FILE: feedms/view_product_manufacturing.php
// Display complete product details with ingredients and manufacturing process

session_start();
require_once 'config.php';

// Get product ID from URL
if (!isset($_GET['fid'])) {
    header("Location: products.php");
    exit();
}

$fid = (int)$_GET['fid'];

// Fetch product details
$product_sql = "SELECT * FROM feedinventory WHERE fid = ?";
$stmt = $conn->prepare($product_sql);
$stmt->bind_param("i", $fid);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    header("Location: products.php");
    exit();
}

// Fetch ingredients for this product
$ingredients_sql = "SELECT i.*, pi.quantity, pi.percentage, pi.purpose
                    FROM product_ingredients pi
                    JOIN ingredients i ON pi.ingredient_id = i.ingredient_id
                    WHERE pi.fid = ?
                    ORDER BY pi.percentage DESC";
$stmt = $conn->prepare($ingredients_sql);
$stmt->bind_param("i", $fid);
$stmt->execute();
$ingredients_result = $stmt->get_result();
$stmt->close();

// Fetch manufacturing process steps
$process_sql = "SELECT * FROM manufacturing_process 
                WHERE fid = ? 
                ORDER BY step_no ASC";
$stmt = $conn->prepare($process_sql);
$stmt->bind_param("i", $fid);
$stmt->execute();
$process_result = $stmt->get_result();
$stmt->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['fname']); ?> - Manufacturing Process</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --secondary-gold: #FFD700;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e8eef3 100%);
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, #0c3e1b 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        
        .product-hero {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.1);
            margin-bottom: 40px;
        }
        
        .product-image {
            width: 100%;
            max-width: 400px;
            height: 400px;
            object-fit: cover;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }
        
        .section-title {
            color: var(--primary-green);
            font-weight: 800;
            font-size: 2rem;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 4px solid var(--secondary-gold);
            display: inline-block;
        }
        
        .ingredient-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            transition: all 0.3s;
            border-left: 5px solid var(--primary-green);
        }
        
        .ingredient-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .percentage-badge {
            background: linear-gradient(135deg, var(--secondary-gold), #ffd700);
            color: var(--primary-green);
            padding: 8px 20px;
            border-radius: 25px;
            font-weight: 700;
            font-size: 1.1rem;
        }
        
        .step-card {
            background: white;
            border-radius: 20px;
            padding: 35px;
            margin-bottom: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            position: relative;
            border-left: 6px solid var(--primary-green);
        }
        
        .step-number {
            position: absolute;
            top: -15px;
            left: 30px;
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary-green), #27ae60);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.5rem;
            box-shadow: 0 4px 15px rgba(21, 87, 36, 0.4);
        }
        
        .step-title {
            margin-left: 70px;
            color: var(--primary-green);
            font-weight: 700;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }
        
        .process-image {
            width: 100%;
            max-width: 500px;
            height: 350px;
            object-fit: cover;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            margin: 20px 0;
        }
        
        .info-box {
            background: #f8f9fa;
            padding: 15px 20px;
            border-radius: 12px;
            margin: 10px 0;
            border-left: 4px solid #17a2b8;
        }
        
        .safety-box {
            background: #fff3cd;
            border-left-color: #ffc107;
        }
        
        .quality-box {
            background: #d4edda;
            border-left-color: #28a745;
        }
        
        .chart-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            margin-bottom: 40px;
        }
        
        .timeline {
            position: relative;
            padding-left: 50px;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 20px;
            top: 0;
            bottom: 0;
            width: 4px;
            background: linear-gradient(180deg, var(--primary-green), #27ae60);
        }
    </style>
</head>
<body>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1 class="mb-2"><?php echo htmlspecialchars($product['fname']); ?></h1>
                    <p class="mb-0 opacity-75">Complete Manufacturing Process & Ingredients</p>
                </div>
                <div class="mt-3 mt-md-0">
                    <a href="products.php" class="btn btn-light btn-lg">
                        <i class="fas fa-arrow-left me-2"></i>Back to Products
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container mb-5">
        
        <!-- Product Overview -->
        <div class="product-hero">
            <div class="row align-items-center">
                <div class="col-md-5 text-center mb-4 mb-md-0">
                    <?php if (!empty($product['product_image']) && file_exists("uploads/products/" . $product['product_image'])): ?>
                        <img src="uploads/products/<?php echo htmlspecialchars($product['product_image']); ?>" 
                             class="product-image" 
                             alt="<?php echo htmlspecialchars($product['fname']); ?>">
                    <?php else: ?>
                        <div class="product-image d-flex align-items-center justify-content-center bg-light">
                            <i class="fas fa-box fa-5x text-muted"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-7">
                    <span class="badge bg-success px-4 py-2 mb-3" style="font-size: 1.1rem;">
                        <i class="fas fa-tag me-2"></i><?php echo htmlspecialchars($product['cat']); ?>
                    </span>
                    <h2 class="mb-3"><?php echo htmlspecialchars($product['fname']); ?></h2>
                    <p class="lead text-muted mb-4"><?php echo nl2br(htmlspecialchars($product['des'])); ?></p>
                    
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="info-box">
                                <small class="text-muted d-block">Price per Unit</small>
                                <h4 class="mb-0 text-success">₹<?php echo number_format($product['uprice'], 2); ?></h4>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="info-box">
                                <small class="text-muted d-block">Available Stock</small>
                                <h4 class="mb-0 text-primary"><?php echo $product['stock']; ?> units</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ingredients Section -->
        <div class="mb-5">
            <h2 class="section-title"><i class="fas fa-seedling me-3"></i>Ingredients Composition</h2>
            
            <?php if ($ingredients_result->num_rows > 0): ?>
                <div class="row">
                    <?php 
                    $total_percentage = 0;
                    while ($ingredient = $ingredients_result->fetch_assoc()): 
                        $total_percentage += $ingredient['percentage'];
                    ?>
                        <div class="col-lg-6 mb-3">
                            <div class="ingredient-card">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h5 class="mb-1 fw-bold"><?php echo htmlspecialchars($ingredient['ingredient_name']); ?></h5>
                                        <small class="text-muted">
                                            <i class="fas fa-flask me-1"></i>
                                            <?php echo htmlspecialchars($ingredient['ingredient_type']); ?>
                                        </small>
                                    </div>
                                    <span class="percentage-badge"><?php echo number_format($ingredient['percentage'], 2); ?>%</span>
                                </div>
                                
                                <p class="mb-2 text-muted"><small><?php echo htmlspecialchars($ingredient['description']); ?></small></p>
                                
                                <div class="d-flex justify-content-between mt-3">
                                    <span class="text-muted">
                                        <i class="fas fa-weight me-1"></i>
                                        <?php echo number_format($ingredient['quantity'], 2); ?> <?php echo $ingredient['unit_measure']; ?>/100kg
                                    </span>
                                    <?php if (!empty($ingredient['purpose'])): ?>
                                        <span class="text-success">
                                            <i class="fas fa-bullseye me-1"></i>
                                            <?php echo htmlspecialchars($ingredient['purpose']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Total Formulation:</strong> <?php echo number_format($total_percentage, 2); ?>%
                    (Remaining percentage may include water, binding agents, or processing aids)
                </div>
            <?php else: ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    No ingredient information available for this product.
                </div>
            <?php endif; ?>
        </div>

        <!-- Manufacturing Process Section -->
        <div class="mb-5">
            <h2 class="section-title"><i class="fas fa-industry me-3"></i>Manufacturing Process</h2>
            
            <?php if ($process_result->num_rows > 0): ?>
                <div class="timeline">
                    <?php while ($step = $process_result->fetch_assoc()): ?>
                        <div class="step-card">
                            <div class="step-number"><?php echo $step['step_no']; ?></div>
                            
                            <h3 class="step-title"><?php echo htmlspecialchars($step['step_title']); ?></h3>
                            
                            <p class="text-muted mb-3"><?php echo nl2br(htmlspecialchars($step['step_description'])); ?></p>
                            
                            <div class="row g-3 mb-3">
                                <?php if (!empty($step['machine_used'])): ?>
                                    <div class="col-md-4">
                                        <div class="info-box">
                                            <small class="text-muted"><i class="fas fa-cogs me-1"></i>Machine Used</small>
                                            <p class="mb-0 fw-bold"><?php echo htmlspecialchars($step['machine_used']); ?></p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($step['duration_minutes'])): ?>
                                    <div class="col-md-4">
                                        <div class="info-box">
                                            <small class="text-muted"><i class="fas fa-clock me-1"></i>Duration</small>
                                            <p class="mb-0 fw-bold"><?php echo $step['duration_minutes']; ?> minutes</p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($step['temperature'])): ?>
                                    <div class="col-md-4">
                                        <div class="info-box">
                                            <small class="text-muted"><i class="fas fa-thermometer-half me-1"></i>Temperature</small>
                                            <p class="mb-0 fw-bold"><?php echo htmlspecialchars($step['temperature']); ?></p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (!empty($step['process_image']) && file_exists("uploads/process/" . $step['process_image'])): ?>
                                <div class="text-center mb-3">
                                    <img src="uploads/process/<?php echo htmlspecialchars($step['process_image']); ?>" 
                                         class="process-image" 
                                         alt="<?php echo htmlspecialchars($step['step_title']); ?>">
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($step['safety_notes'])): ?>
                                <div class="info-box safety-box">
                                    <strong><i class="fas fa-exclamation-triangle me-2"></i>Safety Notes:</strong>
                                    <p class="mb-0 mt-2"><?php echo nl2br(htmlspecialchars($step['safety_notes'])); ?></p>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($step['quality_checkpoints'])): ?>
                                <div class="info-box quality-box">
                                    <strong><i class="fas fa-check-circle me-2"></i>Quality Checkpoints:</strong>
                                    <p class="mb-0 mt-2"><?php echo nl2br(htmlspecialchars($step['quality_checkpoints'])); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Manufacturing process information is not available for this product.
                </div>
            <?php endif; ?>
        </div>

        <!-- Download/Print Options -->
        <div class="text-center">
            <button onclick="window.print()" class="btn btn-success btn-lg me-3">
                <i class="fas fa-print me-2"></i>Print This Page
            </button>
            <a href="products.php" class="btn btn-outline-primary btn-lg">
                <i class="fas fa-arrow-left me-2"></i>Back to Products
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>