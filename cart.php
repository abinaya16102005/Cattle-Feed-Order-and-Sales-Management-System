<?php
// FILE: feedms/cart.php
session_start();
require_once 'config.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {

        // ✅ FIX: Update quantities
        if ($_POST['action'] === 'update' && isset($_POST['quantities'])) {
            foreach ($_POST['quantities'] as $fid => $qty) {
                $fid = (int)$fid;
                $qty = (int)$qty;
                if ($qty > 0) {
                    $_SESSION['cart'][$fid] = $qty;
                } else {
                    unset($_SESSION['cart'][$fid]);
                }
            }
            $_SESSION['success_message'] = 'Cart updated successfully!';

        // Remove single item
        } elseif ($_POST['action'] === 'remove' && isset($_POST['fid'])) {
            $fid = (int)$_POST['fid'];
            unset($_SESSION['cart'][$fid]);
            $_SESSION['success_message'] = 'Item removed from cart!';

        // Clear all
        } elseif ($_POST['action'] === 'clear') {
            $_SESSION['cart'] = [];
            $_SESSION['success_message'] = 'Cart cleared!';
        }
    }
    header("Location: cart.php");
    exit();
}

// Fetch cart items from DB
$cart_items   = [];
$subtotal_amt = 0;

if (!empty($_SESSION['cart'])) {
    $fids         = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($fids), '?'));

    $sql  = "SELECT fid, fname, cat, uprice, stock, product_image FROM feedinventory WHERE fid IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($fids)), ...$fids);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $fid      = $row['fid'];
        $quantity = $_SESSION['cart'][$fid];
        $subtotal = $row['uprice'] * $quantity;
        $subtotal_amt += $subtotal;

        $cart_items[] = [
            'fid'           => $fid,
            'fname'         => $row['fname'],
            'cat'           => $row['cat'],
            'uprice'        => $row['uprice'],
            'stock'         => $row['stock'],
            'product_image' => $row['product_image'],
            'quantity'      => $quantity,
            'subtotal'      => $subtotal
        ];
    }
    $stmt->close();
}

// ✅ FIX: Proper tax & total calculation
$tax_rate    = 0.05; // 5% GST
$tax_amount  = $subtotal_amt * $tax_rate;
$total_amount = $subtotal_amt + $tax_amount;
$cart_count  = array_sum($_SESSION['cart']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --primary-light: #27ae60;
            --secondary-gold: #FFD700;
        }

        body {
            background: linear-gradient(135deg, #c8e6c9 0%, #dcedc8 40%, #e8f5e9 70%, #d5ebd6 100%);
            background-attachment: fixed;
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--primary-light) 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 40px;
            box-shadow: 0 8px 25px rgba(21, 87, 36, 0.35);
        }

        .cart-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 4px 25px rgba(39, 174, 96, 0.12);
        }

        .cart-item {
            background: linear-gradient(135deg, #f8f9fa, #f4faf6);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
            border-left: 5px solid var(--primary-light);
        }

        .cart-item:hover {
            transform: translateX(5px);
            box-shadow: 0 6px 20px rgba(39, 174, 96, 0.15);
        }

        .product-image-small {
            width: 100px; height: 100px;
            object-fit: cover;
            border-radius: 12px;
            border: 3px solid #fff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .no-image-small {
            width: 100px; height: 100px;
            background: #e8f5e9;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            border: 3px solid #fff;
        }

        .qty-control { display: flex; align-items: center; gap: 10px; }

        .qty-btn {
            width: 40px; height: 40px;
            border: 2px solid #c8e6c9;
            background: white;
            border-radius: 10px;
            font-weight: 700; font-size: 1.2rem;
            transition: all 0.3s; cursor: pointer;
        }

        .qty-btn:hover {
            background: var(--primary-green);
            color: white;
            border-color: var(--primary-green);
        }

        .qty-input {
            width: 70px; text-align: center;
            border: 2px solid #c8e6c9;
            border-radius: 10px;
            font-weight: 600; font-size: 1.1rem; padding: 8px;
        }

        .price-text   { font-size: 1.5rem; font-weight: 800; color: var(--primary-green); }
        .subtotal-text { font-size: 1.3rem; font-weight: 700; color: var(--primary-light); }

        /* ✅ FIX: Remove button is now a standalone button, not inside nested form */
        .btn-remove {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white; border: none;
            padding: 10px 15px; border-radius: 10px;
            font-weight: 600; transition: all 0.3s; cursor: pointer;
        }

        .btn-remove:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(220, 53, 69, 0.4);
            color: white;
        }

        .summary-card {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            color: white; border-radius: 20px; padding: 30px;
            box-shadow: 0 8px 25px rgba(21, 87, 36, 0.35);
            position: sticky; top: 20px;
        }

        .summary-row {
            display: flex; justify-content: space-between;
            padding: 15px 0;
            border-bottom: 2px solid rgba(255,255,255,0.2);
        }

        .total-row {
            font-size: 1.8rem; font-weight: 900;
            border-bottom: none; padding-top: 20px;
            color: var(--secondary-gold);
        }

        .tax-row { color: rgba(255,255,255,0.85); }

        .btn-checkout {
            background: var(--secondary-gold); color: #333;
            font-weight: 800; font-size: 1.2rem; padding: 15px;
            border-radius: 15px; border: none; width: 100%;
            margin-top: 20px; transition: all 0.3s;
            display: block; text-align: center; text-decoration: none;
        }

        .btn-checkout:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(255, 215, 0, 0.5);
            color: #000;
        }

        .empty-cart { text-align: center; padding: 80px 20px; }

        .stock-warning {
            background: linear-gradient(135deg, #fff3cd, #ffe69c);
            color: #856404; padding: 8px 15px; border-radius: 20px;
            font-size: 0.85rem; font-weight: 600;
            display: inline-block; margin-top: 10px;
        }

        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: #e8f5e9; }
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary-green), var(--primary-light));
            border-radius: 10px;
        }
    </style>
</head>
<body>

<!-- Page Header -->
<div class="page-header">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h1 class="mb-2"><i class="fas fa-shopping-cart me-3"></i>Your Shopping Cart</h1>
                <p class="mb-0 opacity-75"><?php echo $cart_count; ?> item(s) in your cart</p>
            </div>
            <div class="mt-3 mt-md-0">
                <a href="products.php" class="btn btn-light">
                    <i class="fas fa-arrow-left me-2"></i>Continue Shopping
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container mb-5">

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (empty($cart_items)): ?>
        <div class="cart-container">
            <div class="empty-cart">
                <i class="fas fa-shopping-cart fa-6x text-muted mb-4"></i>
                <h2 class="text-muted mb-3">Your Cart is Empty</h2>
                <p class="text-muted mb-4">Looks like you haven't added any products yet.</p>
                <a href="products.php" class="btn btn-success btn-lg">
                    <i class="fas fa-boxes me-2"></i>Browse Products
                </a>
            </div>
        </div>

    <?php else: ?>
        <div class="row">

            <!-- ✅ FIX: Single form wraps ALL cart items — no nested forms -->
            <div class="col-lg-8 mb-4">
                <div class="cart-container">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3><i class="fas fa-list me-2"></i>Cart Items</h3>
                        <!-- Clear cart is a separate standalone form (outside the update form) -->
                    </div>

                    <!-- ✅ MAIN UPDATE FORM — contains all quantity inputs -->
                    <form method="POST" id="cartUpdateForm">
                        <input type="hidden" name="action" value="update">

                        <?php foreach ($cart_items as $item): ?>
                            <div class="cart-item">
                                <div class="row align-items-center">

                                    <!-- Image -->
                                    <div class="col-md-2 text-center mb-3 mb-md-0">
                                        <?php if (!empty($item['product_image']) && file_exists("uploads/products/" . $item['product_image'])): ?>
                                            <img src="uploads/products/<?php echo htmlspecialchars($item['product_image']); ?>"
                                                 class="product-image-small"
                                                 alt="<?php echo htmlspecialchars($item['fname']); ?>">
                                        <?php else: ?>
                                            <div class="no-image-small">
                                                <i class="fas fa-box fa-2x text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Product Info -->
                                    <div class="col-md-4 mb-3 mb-md-0">
                                        <h5 class="mb-2"><?php echo htmlspecialchars($item['fname']); ?></h5>
                                        <span class="badge bg-success"><?php echo htmlspecialchars($item['cat']); ?></span>
                                        <div class="price-text mt-2">₹<?php echo number_format($item['uprice'], 2); ?>/kg</div>
                                        <?php if ($item['quantity'] > $item['stock']): ?>
                                            <div class="stock-warning">
                                                <i class="fas fa-exclamation-triangle me-1"></i>
                                                Only <?php echo $item['stock']; ?> kg available
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Quantity -->
                                    <div class="col-md-3 mb-3 mb-md-0">
                                        <label class="form-label fw-bold">Quantity (kg)</label>
                                        <div class="qty-control">
                                            <button type="button" class="qty-btn qty-minus"
                                                    data-fid="<?php echo $item['fid']; ?>">−</button>
                                            <input type="number"
                                                   name="quantities[<?php echo $item['fid']; ?>]"
                                                   id="qty-<?php echo $item['fid']; ?>"
                                                   class="qty-input"
                                                   value="<?php echo $item['quantity']; ?>"
                                                   min="1"
                                                   max="<?php echo $item['stock']; ?>">
                                            <button type="button" class="qty-btn qty-plus"
                                                    data-fid="<?php echo $item['fid']; ?>"
                                                    data-max="<?php echo $item['stock']; ?>">+</button>
                                        </div>
                                    </div>

                                    <!-- Subtotal -->
                                    <div class="col-md-2 mb-3 mb-md-0">
                                        <label class="form-label fw-bold">Subtotal</label>
                                        <div class="subtotal-text">
                                            ₹<?php echo number_format($item['subtotal'], 2); ?>
                                        </div>
                                    </div>

                                    <!-- ✅ FIX: Remove uses a button that submits a hidden mini-form via JS
                                         — avoids nested <form> tags which break HTML -->
                                    <div class="col-md-1 text-center">
                                        <button type="button"
                                                class="btn-remove"
                                                onclick="removeItem(<?php echo $item['fid']; ?>)"
                                                title="Remove item">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>

                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="d-flex justify-content-between align-items-center mt-4 flex-wrap gap-2">
                            <!-- ✅ Clear cart button — submits its own hidden form via JS -->
                            <button type="button" class="btn btn-outline-danger"
                                    onclick="clearCart()">
                                <i class="fas fa-trash me-2"></i>Clear Cart
                            </button>

                            <!-- ✅ Update Cart — submits the main form correctly -->
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="fas fa-sync me-2"></i>Update Cart
                            </button>
                        </div>
                    </form><!-- END main update form -->

                    <!-- ✅ Hidden remove form (outside main form, triggered via JS) -->
                    <form method="POST" id="removeForm" style="display:none;">
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="fid" id="removeFid" value="">
                    </form>

                    <!-- ✅ Hidden clear form (outside main form, triggered via JS) -->
                    <form method="POST" id="clearForm" style="display:none;">
                        <input type="hidden" name="action" value="clear">
                    </form>

                </div>
            </div>

            <!-- Order Summary -->
            <div class="col-lg-4">
                <div class="summary-card">
                    <h4 class="text-white mb-4 text-center">
                        <i class="fas fa-receipt me-2"></i>Order Summary
                    </h4>

                    <div class="summary-row">
                        <span>Total Items:</span>
                        <strong><?php echo $cart_count; ?> kg</strong>
                    </div>

                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <strong>₹<?php echo number_format($subtotal_amt, 2); ?></strong>
                    </div>

                    <!-- ✅ FIX: Tax properly calculated at 5% GST -->
                    <div class="summary-row tax-row">
                        <span>GST (5%):</span>
                        <strong>₹<?php echo number_format($tax_amount, 2); ?></strong>
                    </div>

                    <div class="summary-row">
                        <span>Delivery:</span>
                        <strong>FREE</strong>
                    </div>

                    <div class="summary-row total-row">
                        <span>Total:</span>
                        <strong>₹<?php echo number_format($total_amount, 2); ?></strong>
                    </div>

                    <a href="checkout.php" class="btn-checkout">
                        <i class="fas fa-lock me-2"></i>Proceed to Checkout
                    </a>

                    <div class="text-center mt-3">
                        <small class="opacity-75">
                            <i class="fas fa-shield-alt me-1"></i>
                            Secure Payment Gateway
                        </small>
                    </div>
                </div>

                <div class="text-center mt-3">
                    <a href="products.php" class="btn btn-success btn-lg w-100">
                        <i class="fas fa-plus-circle me-2"></i>Add More Products
                    </a>
                </div>
            </div>

        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // ✅ FIX: Remove item — submits hidden remove form (no nested form needed)
    function removeItem(fid) {
        if (!confirm('Remove this item from cart?')) return;
        document.getElementById('removeFid').value = fid;
        document.getElementById('removeForm').submit();
    }

    // ✅ FIX: Clear cart — submits hidden clear form
    function clearCart() {
        if (!confirm('Clear all items from cart?')) return;
        document.getElementById('clearForm').submit();
    }

    // Quantity + button
    document.querySelectorAll('.qty-plus').forEach(btn => {
        btn.addEventListener('click', function () {
            const fid   = this.dataset.fid;
            const max   = parseInt(this.dataset.max);
            const input = document.getElementById('qty-' + fid);
            const val   = parseInt(input.value);
            if (val < max) input.value = val + 1;
        });
    });

    // Quantity - button
    document.querySelectorAll('.qty-minus').forEach(btn => {
        btn.addEventListener('click', function () {
            const input = document.getElementById('qty-' + this.dataset.fid);
            const val   = parseInt(input.value);
            if (val > 1) input.value = val - 1;
        });
    });

    // Block Enter key in qty inputs (prevents accidental form submit)
    document.querySelectorAll('.qty-input').forEach(input => {
        input.addEventListener('keypress', e => {
            if (e.key === 'Enter') e.preventDefault();
        });
    });
</script>
</body>
</html>
<?php $conn->close(); ?>