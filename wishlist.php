<?php
// FILE: feedms/wishlist.php
require_once 'config.php';
requireCustomer();

// Handle add to wishlist
if (isset($_GET['add']) && is_numeric($_GET['add'])) {
    addToWishlist(intval($_GET['add']));
    header("Location: wishlist.php?success=added");
    exit();
}

// Handle remove from wishlist
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
    removeFromWishlist(intval($_GET['remove']));
    header("Location: wishlist.php?success=removed");
    exit();
}

// Handle move to cart
if (isset($_POST['move_to_cart']) && isset($_POST['product_id'])) {
    $product_id = intval($_POST['product_id']);
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
    
    addToCart($product_id, $quantity);
    removeFromWishlist($product_id);
    header("Location: cart.php?success=added");
    exit();
}

// Get wishlist items
$wishlist_items = [];
if (isset($_SESSION['wishlist']) && !empty($_SESSION['wishlist'])) {
    foreach ($_SESSION['wishlist'] as $product_id) {
        $product = getProductDetails($product_id);
        if ($product) {
            $wishlist_items[] = $product;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }

        .wishlist-container {
            max-width: 1200px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .page-header {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            padding: 40px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(231, 76, 60, 0.3);
        }

        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }

        .wishlist-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            position: relative;
            border: 2px solid transparent;
        }

        .wishlist-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
            border-color: #e74c3c;
        }

        .product-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 3rem;
            color: white;
        }

        .product-name {
            font-size: 1.2rem;
            font-weight: 800;
            color: #212529;
            margin-bottom: 10px;
            text-align: center;
        }

        .product-category {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 700;
            display: inline-block;
            margin-bottom: 15px;
        }

        .product-price {
            font-size: 1.8rem;
            font-weight: 900;
            color: #e74c3c;
            text-align: center;
            margin: 15px 0;
        }

        .stock-badge {
            background: linear-gradient(135deg, #27ae60, #229954);
            color: white;
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 700;
            display: inline-block;
        }

        .remove-btn {
            position: absolute;
            top: 15px;
            right: 15px;
            width: 35px;
            height: 35px;
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .remove-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
        }

        .btn-add-cart {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #27ae60, #229954);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            margin-top: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-add-cart:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(39, 174, 96, 0.4);
        }

        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        }

        .empty-state i {
            font-size: 6rem;
            color: #e9ecef;
            margin-bottom: 30px;
        }

        .quantity-selector {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin: 15px 0;
        }

        .quantity-btn {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 2px solid #e74c3c;
            background: white;
            color: #e74c3c;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .quantity-btn:hover {
            background: #e74c3c;
            color: white;
        }

        .quantity-input {
            width: 60px;
            text-align: center;
            font-weight: 700;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 5px;
        }
    </style>
</head>
<body>

    <div class="wishlist-container">
        <!-- Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="display-5 fw-bold mb-2">
                        <i class="fas fa-heart me-3"></i>My Wishlist
                    </h1>
                    <p class="lead mb-0"><?php echo count($wishlist_items); ?> items saved for later</p>
                </div>
                <a href="customer_home.php" class="btn btn-light btn-lg">
                    <i class="fas fa-arrow-left me-2"></i> Dashboard
                </a>
            </div>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?php
                    if ($_GET['success'] == 'added') echo 'Item added to wishlist!';
                    if ($_GET['success'] == 'removed') echo 'Item removed from wishlist!';
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (empty($wishlist_items)): ?>
            <div class="empty-state">
                <i class="fas fa-heart-broken"></i>
                <h3 class="fw-bold text-muted mb-3">Your Wishlist is Empty</h3>
                <p class="text-muted mb-4">Save items you love to buy them later!</p>
                <a href="products.php" class="btn btn-danger btn-lg">
                    <i class="fas fa-shopping-bag me-2"></i> Browse Products
                </a>
            </div>
        <?php else: ?>
            <div class="wishlist-grid">
                <?php foreach ($wishlist_items as $item): ?>
                    <div class="wishlist-card">
                        <a href="wishlist.php?remove=<?php echo $item['fid']; ?>" 
                           class="remove-btn" 
                           onclick="return confirm('Remove from wishlist?')"
                           title="Remove">
                            <i class="fas fa-times"></i>
                        </a>

                        <div class="product-icon">
                            <i class="fas <?php echo strpos($item['cat'], 'Cattle') !== false ? 'fa-cow' : 'fa-feather-alt'; ?>"></i>
                        </div>

                        <div class="text-center">
                            <h5 class="product-name"><?php echo htmlspecialchars($item['fname']); ?></h5>
                            <span class="product-category"><?php echo htmlspecialchars($item['cat']); ?></span>

                            <?php if (!empty($item['des'])): ?>
                                <p class="text-muted small mt-2">
                                    <?php echo htmlspecialchars(substr($item['des'], 0, 80)) . '...'; ?>
                                </p>
                            <?php endif; ?>

                            <div class="product-price"><?php echo formatCurrency($item['uprice']); ?></div>

                            <span class="stock-badge">
                                <i class="fas fa-check-circle me-1"></i> <?php echo $item['stock']; ?> in stock
                            </span>

                            <form method="POST">
                                <input type="hidden" name="product_id" value="<?php echo $item['fid']; ?>">
                                
                                <div class="quantity-selector">
                                    <button type="button" class="quantity-btn" 
                                            onclick="changeQty(<?php echo $item['fid']; ?>, -1)">-</button>
                                    <input type="number" name="quantity" 
                                           id="qty_<?php echo $item['fid']; ?>" 
                                           class="quantity-input" value="1" 
                                           min="1" max="<?php echo $item['stock']; ?>" readonly>
                                    <button type="button" class="quantity-btn" 
                                            onclick="changeQty(<?php echo $item['fid']; ?>, 1)">+</button>
                                </div>

                                <button type="submit" name="move_to_cart" class="btn-add-cart">
                                    <i class="fas fa-shopping-cart me-2"></i> Add to Cart
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="text-center mt-5">
                <a href="products.php" class="btn btn-outline-danger btn-lg">
                    <i class="fas fa-plus me-2"></i> Add More Items
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function changeQty(productId, change) {
            const input = document.getElementById('qty_' + productId);
            let newValue = parseInt(input.value) + change;
            const max = parseInt(input.max);
            
            if (newValue < 1) newValue = 1;
            if (newValue > max) {
                alert('Maximum stock available: ' + max);
                newValue = max;
            }
            
            input.value = newValue;
        }
    </script>
</body>
</html>