<?php
// FILE: feedms/product_details.php
// Detailed product page with ingredients and manufacturing process

session_start();
require_once 'config.php';

// Get product ID
if (!isset($_GET['fid'])) {
    header("Location: products.php");
    exit();
}

$fid = (int)$_GET['fid'];

// Fetch product details
$product_sql = "SELECT fid, fname, cat, des, uprice, stock, product_image FROM feedinventory WHERE fid = ?";
$stmt = $conn->prepare($product_sql);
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
$ingredients_sql = "SELECT i.ingredient_name, i.ingredient_type, i.description, 
                           pi.percentage, pi.quantity_per_kg
                    FROM product_ingredients pi
                    JOIN ingredients i ON pi.ingredient_id = i.ingredient_id
                    WHERE pi.fid = ?
                    ORDER BY pi.percentage DESC";
$stmt = $conn->prepare($ingredients_sql);
$stmt->bind_param("i", $fid);
$stmt->execute();
$ingredients_result = $stmt->get_result();
$stmt->close();

// Fetch manufacturing process
$process_sql = "SELECT step_no, step_title, step_description, duration_minutes, process_image
                FROM manufacturing_process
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
    <title><?php echo htmlspecialchars($product['fname']); ?> - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --secondary-gold: #FFD700;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e8eef3 100%);
            font-family: 'Inter', sans-serif;
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, #0c3e1b 100%);
            color: white;
            padding: 30px 0;
            margin-bottom: 40px;
        }
        
        .product-main {
            background: white;
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.1);
        }
        
        .product-image-large {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 15px;
        }
        
        .no-image-large {
            width: 100%;
            height: 400px;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
        }
        
        .section-card {
            background: white;
            border-radius: 20px;
            padding: 35px;
            margin-bottom: 30px;
            box-shadow: 0 4px 25px rgba(0,0,0,0.1);
        }
        
        .section-title {
            color: var(--primary-green);
            font-weight: 800;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 4px solid var(--secondary-gold);
        }
        
        .ingredient-card {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 5px solid var(--primary-green);
            transition: all 0.3s;
        }
        
        .ingredient-card:hover {
            transform: translateX(10px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .ingredient-type {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 10px;
        }
        
        .type-grain { background: #fff3cd; color: #856404; }
        .type-protein { background: #f8d7da; color: #721c24; }
        .type-mineral { background: #d1ecf1; color: #0c5460; }
        .type-vitamin { background: #d4edda; color: #155724; }
        .type-additive { background: #e2e3e5; color: #383d41; }
        
        .percentage-bar {
            height: 8px;
            background: linear-gradient(90deg, var(--primary-green), #27ae60);
            border-radius: 10px;
            margin-top: 10px;
        }
        
        .process-step {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            position: relative;
            transition: all 0.3s;
        }
        
        .process-step:hover {
            border-color: var(--primary-green);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .step-number {
            position: absolute;
            top: -15px;
            left: 25px;
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, var(--primary-green), #27ae60);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .step-title {
            color: var(--primary-green);
            font-weight: 700;
            font-size: 1.3rem;
            margin-top: 10px;
            margin-bottom: 15px;
        }
        
        .step-duration {
            display: inline-block;
            padding: 6px 15px;
            background: linear-gradient(135deg, #fff3cd, #ffe69c);
            color: #856404;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 15px;
        }
        
        .process-image {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-radius: 12px;
            margin-top: 15px;
        }
        
        .buy-section {
            background: linear-gradient(135deg, var(--primary-green), #27ae60);
            color: white;
            border-radius: 20px;
            padding: 30px;
            position: sticky;
            top: 20px;
        }
        
        .btn-buy-large {
            background: white;
            color: var(--primary-green);
            border: none;
            padding: 15px 30px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 1.2rem;
            width: 100%;
            transition: all 0.3s;
        }
        
        .btn-buy-large:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
        }
    </style>
</head>
<body>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h2 class="mb-0"><?php echo htmlspecialchars($product['fname']); ?></h2>
                    <small class="opacity-75"><?php echo htmlspecialchars($product['cat']); ?></small>
                </div>
                <div class="mt-3 mt-md-0">
                    <a href="products.php" class="btn btn-light">
                        <i class="fas fa-arrow-left me-2"></i>Back to Products
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container mb-5">
        <div class="row">
            
            <!-- Left Column: Product Info, Ingredients, Manufacturing -->
            <div class="col-lg-8">
                
                <!-- Product Main Info -->
                <div class="product-main">
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <?php if (!empty($product['product_image']) && file_exists("uploads/products/" . $product['product_image'])): ?>
                                <img src="uploads/products/<?php echo htmlspecialchars($product['product_image']); ?>" 
                                     class="product-image-large" 
                                     alt="<?php echo htmlspecialchars($product['fname']); ?>">
                            <?php else: ?>
                                <div class="no-image-large">
                                    <i class="fas fa-box fa-5x text-muted mb-3"></i>
                                    <p class="text-muted">No image available</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <span class="badge bg-success mb-3" style="font-size: 1rem;">
                                <?php echo htmlspecialchars($product['cat']); ?>
                            </span>
                            <h3 class="mb-3"><?php echo htmlspecialchars($product['fname']); ?></h3>
                            
                            <?php if (!empty($product['des'])): ?>
                                <p class="text-muted mb-4"><?php echo nl2br(htmlspecialchars($product['des'])); ?></p>
                            <?php endif; ?>
                            
                            <div class="mb-3">
                                <h2 class="text-success mb-0">₹<?php echo number_format($product['uprice'], 2); ?></h2>
                                <small class="text-muted">per kilogram</small>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="fas fa-warehouse me-2"></i>
                                <strong>Stock Available:</strong> <?php echo $product['stock']; ?> kg
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ingredients Section -->
                <div class="section-card">
                    <h3 class="section-title">
                        <i class="fas fa-flask me-3"></i>Ingredients & Composition
                    </h3>
                    
                    <?php if ($ingredients_result->num_rows > 0): ?>
                        <?php while ($ingredient = $ingredients_result->fetch_assoc()): ?>
                            <?php 
                            $type_class = 'type-' . strtolower($ingredient['ingredient_type']);
                            ?>
                            <div class="ingredient-card">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="flex-grow-1">
                                        <h5 class="mb-1">
                                            <?php echo htmlspecialchars($ingredient['ingredient_name']); ?>
                                            <span class="ingredient-type <?php echo $type_class; ?>">
                                                <?php echo htmlspecialchars($ingredient['ingredient_type']); ?>
                                            </span>
                                        </h5>
                                        <?php if (!empty($ingredient['description'])): ?>
                                            <p class="text-muted mb-2 small"><?php echo htmlspecialchars($ingredient['description']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-end ms-3">
                                        <h4 class="mb-0 text-success"><?php echo number_format($ingredient['percentage'], 2); ?>%</h4>
                                        <small class="text-muted"><?php echo number_format($ingredient['quantity_per_kg'], 1); ?>g/kg</small>
                                    </div>
                                </div>
                                <div class="percentage-bar" style="width: <?php echo $ingredient['percentage']; ?>%;"></div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-info-circle me-2"></i>
                            Ingredient information not available for this product.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Manufacturing Process Section -->
                <div class="section-card">
                    <h3 class="section-title">
                        <i class="fas fa-industry me-3"></i>Manufacturing Process
                    </h3>
                    
                    <div class="alert alert-info mb-4">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Quality Assurance:</strong> Every step follows strict SENGAM quality standards and food safety protocols.
                    </div>
                    
                    <?php if ($process_result->num_rows > 0): ?>
                        <?php while ($step = $process_result->fetch_assoc()): ?>
                            <div class="process-step">
                                <div class="step-number"><?php echo $step['step_no']; ?></div>
                                
                                <h4 class="step-title"><?php echo htmlspecialchars($step['step_title']); ?></h4>
                                
                                <?php if (!empty($step['duration_minutes'])): ?>
                                    <div class="step-duration">
                                        <i class="fas fa-clock me-2"></i>
                                        Duration: <?php echo $step['duration_minutes']; ?> minutes
                                    </div>
                                <?php endif; ?>
                                
                                <p class="text-muted mb-3" style="line-height: 1.8;">
                                    <?php echo nl2br(htmlspecialchars($step['step_description'])); ?>
                                </p>
                                
                                <?php if (!empty($step['process_image']) && file_exists("uploads/process/" . $step['process_image'])): ?>
                                    <img src="uploads/process/<?php echo htmlspecialchars($step['process_image']); ?>" 
                                         class="process-image" 
                                         alt="<?php echo htmlspecialchars($step['step_title']); ?>">
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-info-circle me-2"></i>
                            Manufacturing process information not available for this product.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Right Column: Buy Section -->
            <div class="col-lg-4">
                <div class="buy-section">
                    <h4 class="text-white mb-4">
                        <i class="fas fa-shopping-cart me-2"></i>Order Now
                    </h4>
                    
                    <div class="mb-4">
                        <h2 class="text-white">₹<?php echo number_format($product['uprice'], 2); ?></h2>
                        <p class="mb-0 opacity-75">Price per kilogram</p>
                    </div>
                    
                    <div class="bg-white bg-opacity-25 rounded p-3 mb-4">
                        <div class="d-flex justify-content-between text-white mb-2">
                            <span>Category:</span>
                            <strong><?php echo htmlspecialchars($product['cat']); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between text-white">
                            <span>Available Stock:</span>
                            <strong><?php echo $product['stock']; ?> kg</strong>
                        </div>
                    </div>
                    
                    <a href="buy_now.php?fid=<?php echo $product['fid']; ?>" class="btn btn-buy-large mb-3">
                        <i class="fas fa-bolt me-2"></i>Buy Now
                    </a>
                    
                    <div class="text-center">
                        <small class="text-white opacity-75">
                            <i class="fas fa-shield-alt me-1"></i>
                            100% Quality Guaranteed
                        </small>
                    </div>
                    
                    <hr class="bg-white opacity-25 my-4">
                    
                    <h5 class="text-white mb-3">Why Choose SENGAM?</h5>
                    <ul class="list-unstyled text-white opacity-90">
                        <li class="mb-2"><i class="fas fa-check-circle me-2"></i>Lab-tested ingredients</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2"></i>Scientific formulation</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2"></i>Free delivery</li>
                        <li class="mb-2"><i class="fas fa-check-circle me-2"></i>Expert support 24/7</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>