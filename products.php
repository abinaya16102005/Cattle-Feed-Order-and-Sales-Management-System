<?php
// FILE: feedms/products.php
// Enhanced product listing with cart functionality

session_start();
require_once 'config.php';

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Get category filter
$category_filter = "";
if (isset($_GET['cat']) && !empty($_GET['cat'])) {
    $category_filter = $_GET['cat'];
}

// Search functionality
$search = "";
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search = trim($_GET['search']);
}

// Build WHERE clause
$where_conditions = [];
$params = [];
$types = "";

if (!empty($category_filter)) {
    $where_conditions[] = "cat LIKE ?";
    $params[] = "%$category_filter%";
    $types .= "s";
}

if (!empty($search)) {
    $search_term = "%$search%";
    $where_conditions[] = "(fname LIKE ? OR des LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

// Only show products with stock > 0
$where_conditions[] = "stock > 0";

$where_clause = "";
if (count($where_conditions) > 0) {
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
}

// Fetch products
$sql = "SELECT fid, fname, cat, des, uprice, stock, product_image FROM feedinventory $where_clause ORDER BY fname ASC";
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Count cart items
$cart_count = array_sum($_SESSION['cart']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Products - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --secondary-gold: #FFD700;
        }

        body {
            /* ✅ Pastel green background - matches all other pages */
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 40%, #e8f5e9 70%, #d5ebd6 100%);
            background-attachment: fixed;
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, #0c3e1b 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 40px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
            position: relative;
        }

        .cart-float {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }

        .cart-btn {
            background: linear-gradient(135deg, #ff6b6b, #ee5a6f);
            color: white;
            padding: 15px 25px;
            border-radius: 50px;
            border: none;
            box-shadow: 0 8px 25px rgba(255, 107, 107, 0.4);
            font-weight: 700;
            transition: all 0.3s;
            position: relative;
        }

        .cart-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(255, 107, 107, 0.5);
            color: white;
        }

        .cart-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--secondary-gold);
            color: #333;
            border-radius: 50%;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            font-size: 0.75rem;
            border: 3px solid white;
        }

        /* ✅ Category nav & search box - white cards with green shadow */
        .category-nav {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.12);
        }

        .category-btn {
            padding: 12px 25px;
            border-radius: 25px;
            border: 2px solid #c8e6c9;
            background: white;
            color: #495057;
            font-weight: 600;
            transition: all 0.3s;
            margin: 5px;
        }

        .category-btn:hover,
        .category-btn.active {
            background: var(--primary-green);
            border-color: var(--primary-green);
            color: white;
            transform: translateY(-2px);
        }

        /* ✅ Product cards - white with green-tinted shadow */
        .product-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            transition: all 0.4s;
            box-shadow: 0 4px 20px rgba(39, 174, 96, 0.1);
            height: 100%;
        }

        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 12px 40px rgba(39, 174, 96, 0.22);
        }

        .product-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
        }

        .no-image {
            width: 100%;
            height: 250px;
            background: linear-gradient(135deg, #f4faf6, #e8f5e9);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
        }

        .product-info { padding: 25px; }

        .category-badge {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .badge-cattle  { background: linear-gradient(135deg, #fff3cd, #ffe69c); color: #856404; }
        .badge-poultry { background: linear-gradient(135deg, #d1ecf1, #bee5eb); color: #0c5460; }

        .price {
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary-green);
            margin: 15px 0;
        }

        .stock-info {
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .in-stock  { background: linear-gradient(135deg, #d4edda, #c3e6cb); color: #155724; }
        .low-stock { background: linear-gradient(135deg, #fff3cd, #ffe69c); color: #856404; }

        .btn-action {
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            width: 100%;
            text-align: center;
            margin-bottom: 8px;
        }

        .btn-cart {
            background: linear-gradient(135deg, #ff6b6b, #ee5a6f);
            color: white;
            border: none;
        }

        .btn-cart:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 107, 107, 0.4);
            color: white;
        }

        .btn-buy {
            background: linear-gradient(135deg, var(--primary-green), #27ae60);
            color: white;
            border: none;
        }

        .btn-buy:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(21, 87, 36, 0.4);
            color: white;
        }

        .btn-ingredients {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            border: none;
        }

        .btn-ingredients:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 123, 255, 0.4);
            color: white;
        }

        .btn-manufacturing {
            background: linear-gradient(135deg, #6f42c1, #5a32a3);
            color: white;
            border: none;
        }

        .btn-manufacturing:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(111, 66, 193, 0.4);
            color: white;
        }

        /* ✅ Search box - white card with green shadow */
        .search-box {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.12);
        }

        .qty-selector {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
        }

        .qty-btn {
            width: 35px;
            height: 35px;
            border: 2px solid #c8e6c9;
            background: white;
            border-radius: 8px;
            font-weight: 700;
            transition: all 0.3s;
        }

        .qty-btn:hover {
            background: var(--primary-green);
            color: white;
            border-color: var(--primary-green);
        }

        .qty-input {
            width: 60px;
            text-align: center;
            border: 2px solid #c8e6c9;
            border-radius: 8px;
            margin: 0 10px;
            font-weight: 600;
        }

        @keyframes addToCart {
            0%   { transform: scale(1); }
            50%  { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        .adding-animation { animation: addToCart 0.3s ease; }

        /* ✅ Scrollbar */
        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: #e8f5e9; }
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #155724, #27ae60);
            border-radius: 10px;
        }
        ::-webkit-scrollbar-thumb:hover { background: #27ae60; }

        /* Footer */
        footer {
            background: linear-gradient(135deg, #111 0%, #1a1a1a 100%);
            position: relative;
        }

        footer::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; height: 5px;
            background: linear-gradient(90deg, #27ae60, #FFD700, #27ae60);
        }

        footer a { transition: all 0.3s ease; position: relative; }

        footer a::after {
            content: '';
            position: absolute;
            bottom: -2px; left: 0;
            width: 0; height: 2px;
            background: var(--secondary-gold);
            transition: width 0.3s ease;
        }

        footer a:hover::after  { width: 100%; }
        footer a:hover         { color: var(--secondary-gold) !important; transform: translateX(5px); }
        footer .fab:hover      { transform: translateY(-5px) scale(1.2); }
    </style>
</head>
<body>

    <!-- Floating Cart Button -->
    <div class="cart-float">
        <a href="cart.php" class="btn cart-btn">
            <i class="fas fa-shopping-cart me-2"></i>Cart
            <?php if ($cart_count > 0): ?>
                <span class="cart-badge"><?php echo $cart_count; ?></span>
            <?php endif; ?>
        </a>
    </div>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="text-center">
                <h1 class="mb-2"><i class="fas fa-boxes me-3"></i>Our Premium Sengam Feed Products</h1>
                <p class="lead mb-0">Scientifically formulated nutrition for optimal livestock health</p>
            </div>
        </div>
    </div>

    <div class="container mb-5">

        <!-- Category Navigation -->
        <div class="category-nav">
            <div class="text-center mb-3">
                <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filter by Category</h5>
            </div>
            <div class="text-center">
                <a href="products.php" class="btn category-btn <?php echo empty($category_filter) ? 'active' : ''; ?>">
                    <i class="fas fa-th me-2"></i>All Products
                </a>
                <a href="products.php?cat=Cattle" class="btn category-btn <?php echo $category_filter === 'Cattle' ? 'active' : ''; ?>">
                    <i class="fas fa-cow me-2"></i>Cattle Feed
                </a>
                <a href="products.php?cat=Poultry" class="btn category-btn <?php echo $category_filter === 'Poultry' ? 'active' : ''; ?>">
                    <i class="fas fa-drumstick-bite me-2"></i>Poultry Feed
                </a>
            </div>
        </div>

        <!-- Search Box -->
        <div class="search-box">
            <form method="GET" action="products.php" class="row g-3 align-items-center">
                <?php if (!empty($category_filter)): ?>
                    <input type="hidden" name="cat" value="<?php echo htmlspecialchars($category_filter); ?>">
                <?php endif; ?>
                <div class="col-md-10">
                    <input type="text" name="search" class="form-control form-control-lg"
                           placeholder="Search products by name or description..."
                           value="<?php echo htmlspecialchars($search); ?>"
                           style="border: 2px solid #c8e6c9; border-radius: 10px;">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-success btn-lg w-100">
                        <i class="fas fa-search me-2"></i>Search
                    </button>
                </div>
            </form>
        </div>

        <!-- Active Filters -->
        <?php if (!empty($category_filter) || !empty($search)): ?>
            <div class="alert alert-info d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Active Filters:</strong>
                    <?php if (!empty($category_filter)): ?>
                        <span class="badge bg-primary ms-2"><?php echo htmlspecialchars($category_filter); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($search)): ?>
                        <span class="badge bg-success ms-2">Search: "<?php echo htmlspecialchars($search); ?>"</span>
                    <?php endif; ?>
                </div>
                <a href="products.php" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-times me-2"></i>Clear All
                </a>
            </div>
        <?php endif; ?>

        <!-- Products Grid -->
        <div class="row g-4">
            <?php
            if ($result->num_rows > 0) {
                while ($product = $result->fetch_assoc()) {
                    $category_class = strpos(strtolower($product['cat']), 'cattle') !== false ? 'badge-cattle' : 'badge-poultry';
                    $stock_class = $product['stock'] > 50 ? 'in-stock' : 'low-stock';
                    $stock_text  = $product['stock'] > 50 ? 'In Stock' : 'Low Stock';

                    echo '<div class="col-lg-4 col-md-6">';
                    echo '<div class="product-card">';

                    // Product Image
                    if (!empty($product['product_image']) && file_exists("uploads/products/" . $product['product_image'])) {
                        echo '<img src="uploads/products/' . htmlspecialchars($product['product_image']) . '" ';
                        echo 'class="product-image" alt="' . htmlspecialchars($product['fname']) . '">';
                    } else {
                        echo '<div class="no-image">';
                        echo '<i class="fas fa-box fa-4x text-muted mb-3"></i>';
                        echo '<p class="text-muted mb-0">No image available</p>';
                        echo '</div>';
                    }

                    echo '<div class="product-info">';
                    echo '<span class="category-badge ' . $category_class . '">';
                    echo '<i class="fas fa-tag me-1"></i>' . htmlspecialchars($product['cat']);
                    echo '</span>';

                    echo '<h4 class="mt-2 mb-3">' . htmlspecialchars($product['fname']) . '</h4>';

                    if (!empty($product['des'])) {
                        echo '<p class="text-muted mb-3">' . htmlspecialchars(substr($product['des'], 0, 100)) . '...</p>';
                    }

                    echo '<div class="price">₹' . number_format($product['uprice'], 2) . '<small class="text-muted" style="font-size:0.4em;"> /kg</small></div>';

                    echo '<div class="stock-info ' . $stock_class . '">';
                    echo '<i class="fas fa-check-circle me-2"></i>' . $stock_text . ' (' . $product['stock'] . ' kg)';
                    echo '</div>';

                    // Quantity Selector
                    echo '<div class="qty-selector">';
                    echo '<button class="qty-btn qty-minus" data-fid="' . $product['fid'] . '">-</button>';
                    echo '<input type="number" class="qty-input" id="qty-' . $product['fid'] . '" value="1" min="1" max="' . $product['stock'] . '">';
                    echo '<button class="qty-btn qty-plus" data-fid="' . $product['fid'] . '" data-max="' . $product['stock'] . '">+</button>';
                    echo '</div>';

                    // Action Buttons
                    echo '<button onclick="addToCart(' . $product['fid'] . ', \'' . htmlspecialchars($product['fname']) . '\')" class="btn-action btn-cart">';
                    echo '<i class="fas fa-cart-plus me-2"></i>Add to Cart';
                    echo '</button>';

                    echo '<a href="buy_now.php?fid=' . $product['fid'] . '" class="btn-action btn-buy">';
                    echo '<i class="fas fa-shopping-cart me-2"></i>Buy Now';
                    echo '</a>';

                    echo '<a href="view_ingredients.php?fid=' . $product['fid'] . '" class="btn-action btn-ingredients">';
                    echo '<i class="fas fa-flask me-2"></i>View Ingredients';
                    echo '</a>';

                    echo '<a href="view_manufacturing.php?fid=' . $product['fid'] . '" class="btn-action btn-manufacturing">';
                    echo '<i class="fas fa-industry me-2"></i>Manufacturing Process';
                    echo '</a>';

                    echo '</div>'; // product-info
                    echo '</div>'; // product-card
                    echo '</div>'; // col
                }
            } else {
                echo '<div class="col-12">';
                echo '<div class="text-center py-5">';
                echo '<i class="fas fa-search fa-5x text-muted mb-4"></i>';
                echo '<h3 class="text-muted">No products found</h3>';
                echo '<p class="text-muted">Try changing your search or filter criteria</p>';
                echo '<a href="products.php" class="btn btn-primary mt-3">';
                echo '<i class="fas fa-arrow-left me-2"></i>View All Products';
                echo '</a>';
                echo '</div>';
                echo '</div>';
            }
            ?>
        </div>

        <!-- Back to Home -->
        <div class="text-center mt-5">
            <a href="index.php" class="btn btn-outline-success btn-lg">
                <i class="fas fa-home me-2"></i>Back to Home
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Quantity Controls
        document.querySelectorAll('.qty-plus').forEach(btn => {
            btn.addEventListener('click', function() {
                const fid = this.dataset.fid;
                const max = parseInt(this.dataset.max);
                const input = document.getElementById('qty-' + fid);
                const current = parseInt(input.value);
                if (current < max) input.value = current + 1;
            });
        });

        document.querySelectorAll('.qty-minus').forEach(btn => {
            btn.addEventListener('click', function() {
                const fid = this.dataset.fid;
                const input = document.getElementById('qty-' + fid);
                const current = parseInt(input.value);
                if (current > 1) input.value = current - 1;
            });
        });

        // Add to Cart
        function addToCart(fid, fname) {
            const qty = parseInt(document.getElementById('qty-' + fid).value);

            fetch('add_to_cart.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'fid=' + fid + '&quantity=' + qty
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const badge = document.querySelector('.cart-badge');
                    if (badge) {
                        badge.textContent = data.cart_count;
                        badge.classList.add('adding-animation');
                        setTimeout(() => badge.classList.remove('adding-animation'), 300);
                    } else {
                        document.querySelector('.cart-btn').innerHTML +=
                            '<span class="cart-badge">' + data.cart_count + '</span>';
                    }
                    alert(qty + ' kg of ' + fname + ' added to cart!');
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(() => alert('Failed to add item to cart'));
        }
    </script>

    <!-- Footer -->
    <footer class="text-white py-5" id="contact">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5 class="fw-bolder mb-3 text-uppercase" style="color: var(--secondary-gold);">
                        <i class="fas fa-leaf me-2"></i> SENGAM FEEDS
                    </h5>
                    <p class="text-white-50">Fostering healthy livestock and supporting farming prosperity through superior, tested nutrition.</p>
                    <div class="mt-4">
                        <a href="#" class="text-warning me-3"><i class="fab fa-facebook-square fa-2x"></i></a>
                        <a href="#" class="text-warning me-3"><i class="fab fa-twitter-square fa-2x"></i></a>
                        <a href="#" class="text-warning"><i class="fab fa-instagram-square fa-2x"></i></a>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <h5 class="mb-3 text-light fw-bold">Quick Links</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#"            class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-2"></i>Home</a></li>
                        <li class="mb-2"><a href="products.php" class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-2"></i>Products Catalog</a></li>
                        <li class="mb-2"><a href="#about"       class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-2"></i>Our Story</a></li>
                        <li class="mb-2"><a href="signup.php"   class="text-white-50 text-decoration-none"><i class="fas fa-chevron-right me-2"></i>Customer Registration</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-4">
                    <h5 class="mb-3 text-light fw-bold">Regional Contact</h5>
                    <ul class="list-unstyled text-white-50">
                        <li class="mb-3">
                            <i class="fas fa-map-marker-alt me-2"></i>
                            192, Maruthur Village,<br>
                            <span class="ms-4">Dharapuram, Tamil Nadu 642206</span>
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-phone me-2"></i>
                            <a href="tel:+919344920420" class="text-white-50 text-decoration-none">+91 93449 20420</a>
                        </li>
                        <li class="mb-3">
                            <i class="fas fa-envelope me-2"></i>
                            <a href="mailto:sengamfeeds@gmail.com" class="text-white-50 text-decoration-none">sengamfeeds@gmail.com</a>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="text-center pt-4 border-top border-secondary mt-3">
                <small class="text-white-50">&copy; 2024 SENGAM FEEDS. All Rights Reserved. | Designed with <i class="fas fa-heart text-danger"></i> for Farmers</small>
            </div>
        </div>
    </footer>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>