<?php
// FILE: feedms/add_to_cart.php
// Handle adding items to cart via AJAX

session_start();
require_once 'config.php';

// Set JSON header
header('Content-Type: application/json');

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get product ID and quantity
$fid = isset($_POST['fid']) ? (int)$_POST['fid'] : 0;
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

// Validate inputs
if ($fid <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
    exit();
}

if ($quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid quantity']);
    exit();
}

// Fetch product details to verify it exists and has sufficient stock
$sql = "SELECT fid, fname, uprice, stock FROM feedinventory WHERE fid = ? AND stock > 0";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $fid);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'Product not found or out of stock']);
    $stmt->close();
    $conn->close();
    exit();
}

$product = $result->fetch_assoc();
$stmt->close();

// Check if adding this quantity would exceed stock
$current_cart_qty = isset($_SESSION['cart'][$fid]) ? $_SESSION['cart'][$fid] : 0;
$new_total_qty = $current_cart_qty + $quantity;

if ($new_total_qty > $product['stock']) {
    echo json_encode([
        'success' => false, 
        'message' => 'Cannot add ' . $quantity . ' kg. Only ' . ($product['stock'] - $current_cart_qty) . ' kg available.'
    ]);
    $conn->close();
    exit();
}

// Add to cart
if (isset($_SESSION['cart'][$fid])) {
    $_SESSION['cart'][$fid] += $quantity;
} else {
    $_SESSION['cart'][$fid] = $quantity;
}

// Calculate total cart items
$cart_count = array_sum($_SESSION['cart']);

// Return success response
echo json_encode([
    'success' => true,
    'message' => 'Product added to cart successfully',
    'cart_count' => $cart_count,
    'product_name' => $product['fname'],
    'quantity_added' => $quantity,
    'cart_total_qty' => $_SESSION['cart'][$fid]
]);

$conn->close();
?>