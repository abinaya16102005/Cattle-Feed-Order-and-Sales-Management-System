<?php
// FILE: feedms/process_order.php
// Enhanced Order Processing with Comprehensive Error Handling
session_start();
require_once 'db_connect.php';

// Error logging function
function logError($message) {
    error_log(date('[Y-m-d H:i:s] ') . $message . PHP_EOL, 3, 'order_errors.log');
}

// Validate session
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    logError("Unauthorized order attempt - No valid session");
    header("Location: customer_login.php?error=unauthorized");
    exit();
}

// Check if POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    logError("Invalid request method: " . $_SERVER['REQUEST_METHOD']);
    header("Location: products.php?error=invalid_request");
    exit();
}

// Start transaction for data integrity
$conn->begin_transaction();

try {
    // Sanitize and validate input data
    $customer_id = intval($_SESSION['user_id']);
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 0;
    $customer_phone = isset($_POST['customer_phone']) ? trim($_POST['customer_phone']) : '';
    $customer_email = isset($_POST['customer_email']) ? trim($_POST['customer_email']) : '';
    $delivery_address = isset($_POST['delivery_address']) ? trim($_POST['delivery_address']) : '';
    $payment_method = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : '';
    $total_amount = isset($_POST['total_amount']) ? floatval($_POST['total_amount']) : 0;

    // Validation checks
    $errors = [];

    if ($product_id <= 0) {
        $errors[] = "Invalid product selected";
    }

    if ($quantity <= 0) {
        $errors[] = "Invalid quantity";
    }

    if (empty($customer_phone) || !preg_match('/^[0-9]{10}$/', $customer_phone)) {
        $errors[] = "Invalid phone number. Must be 10 digits";
    }

    if (empty($customer_email) || !filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address";
    }

    if (empty($delivery_address) || strlen($delivery_address) < 10) {
        $errors[] = "Please provide a complete delivery address";
    }

    if (empty($payment_method) || !in_array($payment_method, ['Cash', 'UPI', 'Online', 'Card'])) {
        $errors[] = "Please select a valid payment method";
    }

    if ($total_amount <= 0) {
        $errors[] = "Invalid order amount";
    }

    // If validation errors exist, redirect back
    if (!empty($errors)) {
        logError("Validation errors: " . implode(", ", $errors));
        $conn->rollback();
        header("Location: buy_now.php?id=" . $product_id . "&error=" . urlencode(implode(", ", $errors)));
        exit();
    }

    // Get product details with row locking to prevent race conditions
    $product_sql = "SELECT fid, fname, cat, uprice, stock FROM feedinventory WHERE fid = ? FOR UPDATE";
    $stmt = $conn->prepare($product_sql);
    
    if (!$stmt) {
        throw new Exception("Database prepare error: " . $conn->error);
    }

    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("Product not found: ID " . $product_id);
    }

    $product = $result->fetch_assoc();
    $stmt->close();

    // Verify stock availability
    if ($product['stock'] < $quantity) {
        $conn->rollback();
        logError("Insufficient stock - Product: {$product['fname']}, Available: {$product['stock']}, Requested: {$quantity}");
        header("Location: buy_now.php?id=" . $product_id . "&error=insufficient_stock&available=" . $product['stock']);
        exit();
    }

    // Verify calculated amount matches
    $calculated_total = $product['uprice'] * $quantity;
    $tolerance = 0.01; // Allow 1 cent tolerance for rounding
    
    if (abs($calculated_total - $total_amount) > $tolerance && abs($calculated_total - ($total_amount / 0.95)) > $tolerance && abs($calculated_total - ($total_amount / 0.90)) > $tolerance) {
        // Check if it matches with 5% or 10% loyalty discount
        logError("Amount mismatch - Calculated: {$calculated_total}, Received: {$total_amount}");
        // Continue anyway but log the discrepancy
        $total_amount = $calculated_total; // Use calculated amount for safety
    }

    // Insert order into salesorders table
    $order_sql = "INSERT INTO salesorders (cus_id, fid, oqty, odat, tamt, status) 
                  VALUES (?, ?, ?, NOW(), ?, 'Pending')";
    $stmt = $conn->prepare($order_sql);
    
    if (!$stmt) {
        throw new Exception("Order prepare error: " . $conn->error);
    }

    $stmt->bind_param("iiid", $customer_id, $product_id, $quantity, $total_amount);
    
    if (!$stmt->execute()) {
        throw new Exception("Order insert error: " . $stmt->error);
    }

    $order_id = $conn->insert_id;
    $stmt->close();

    // Update stock - decrease by ordered quantity
    $update_stock_sql = "UPDATE feedinventory SET stock = stock - ? WHERE fid = ?";
    $stmt = $conn->prepare($update_stock_sql);
    
    if (!$stmt) {
        throw new Exception("Stock update prepare error: " . $conn->error);
    }

    $stmt->bind_param("ii", $quantity, $product_id);
    
    if (!$stmt->execute()) {
        throw new Exception("Stock update error: " . $stmt->error);
    }
    
    $stmt->close();

    // Insert payment record
    $payment_status = ($payment_method === 'Cash') ? 'Pending' : 'Pending';
    $payment_sql = "INSERT INTO payment (ord_id, pdat, amt, method, pstatus) 
                    VALUES (?, NOW(), ?, ?, ?)";
    $stmt = $conn->prepare($payment_sql);
    
    if (!$stmt) {
        throw new Exception("Payment prepare error: " . $conn->error);
    }

    $stmt->bind_param("idss", $order_id, $total_amount, $payment_method, $payment_status);
    
    if (!$stmt->execute()) {
        throw new Exception("Payment insert error: " . $stmt->error);
    }
    
    $stmt->close();

    // Update customer contact information if changed
    $update_customer_sql = "UPDATE customers SET ph = ?, email = ?, `add` = ? WHERE cus_id = ?";
    $stmt = $conn->prepare($update_customer_sql);
    
    if ($stmt) {
        $stmt->bind_param("sssi", $customer_phone, $customer_email, $delivery_address, $customer_id);
        $stmt->execute();
        $stmt->close();
    }

    // Commit transaction
    $conn->commit();

    // Log successful order
    logError("SUCCESS - Order #{$order_id} created - Customer: {$customer_id}, Product: {$product['fname']}, Qty: {$quantity}, Amount: ₹{$total_amount}");

    // Send confirmation email (optional - implement if needed)
    // sendOrderConfirmationEmail($customer_email, $order_id, $product, $quantity, $total_amount);

    // Redirect to success page
    header("Location: order_success.php?order_id=" . $order_id);
    exit();

} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    
    // Log the error
    logError("EXCEPTION - " . $e->getMessage());
    
    // Redirect with error message
    $error_msg = "Order processing failed. Please try again.";
    if (isset($product_id)) {
        header("Location: buy_now.php?id=" . $product_id . "&error=" . urlencode($error_msg));
    } else {
        header("Location: products.php?error=" . urlencode($error_msg));
    }
    exit();
    
} finally {
    // Close database connection
    if (isset($stmt) && $stmt) {
        $stmt->close();
    }
    $conn->close();
}

// Function to send order confirmation email (optional implementation)
function sendOrderConfirmationEmail($email, $order_id, $product, $quantity, $total) {
    // Implement email sending logic here using PHPMailer or mail()
    // This is a placeholder for future implementation
    
    $subject = "Order Confirmation - SENGAM FEEDS #" . $order_id;
    $message = "Thank you for your order!\n\n";
    $message .= "Order ID: #" . $order_id . "\n";
    $message .= "Product: " . $product['fname'] . "\n";
    $message .= "Quantity: " . $quantity . " units\n";
    $message .= "Total Amount: ₹" . number_format($total, 2) . "\n\n";
    $message .= "We will contact you shortly for delivery confirmation.\n\n";
    $message .= "Best regards,\nSENGAM FEEDS Team";
    
    // Uncomment to send email
    // mail($email, $subject, $message);
    
    return true;
}
?>