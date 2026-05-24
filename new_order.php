<?php
session_start();
require_once "db_connect.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer') {
    header("Location: customer_login.php");
    exit();
}

$cus_id = $_SESSION['user_id'];

/* Get product id */
if (!isset($_GET['fid'])) {
    die("Product not selected");
}

$fid = intval($_GET['fid']);

/* Fetch product */
$sql = "SELECT fid, fname, uprice, stock FROM feedinventory WHERE fid = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $fid);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    die("Invalid product");
}

/* Place order */
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $qty = intval($_POST['qty']);
    $pay_mode = $_POST['pay_mode'];

    if ($qty <= 0 || $qty > $product['stock']) {
        $error = "Invalid quantity";
    } else {

        $total = $qty * $product['uprice'];

        // Insert order
        $ins = $conn->prepare(
            "INSERT INTO orders (cus_id, pay_mode, status, total_amount)
             VALUES (?, ?, 'Placed', ?)"
        );
        $ins->bind_param("isd", $cus_id, $pay_mode, $total);

        if ($ins->execute()) {

            // Reduce stock
            $upd = $conn->prepare(
                "UPDATE feedinventory SET stock = stock - ? WHERE fid = ?"
            );
            $upd->bind_param("ii", $qty, $fid);
            $upd->execute();

            header("Location: my_orders.php?success=1");
            exit();
        } else {
            $error = "Order failed";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>New Order</title>
</head>
<body>

<h2>Buy Now</h2>

<?php if (isset($error)) echo "<p style='color:red'>$error</p>"; ?>

<form method="POST">

    <p><b>Product:</b> <?php echo htmlspecialchars($product['fname']); ?></p>
    <p><b>Price:</b> ₹<?php echo $product['uprice']; ?></p>
    <p><b>Available:</b> <?php echo $product['stock']; ?></p>

    <label>Quantity</label><br>
    <input type="number" name="qty" min="1" max="<?php echo $product['stock']; ?>" required><br><br>

    <label>Payment Mode</label><br>
    <select name="pay_mode" required>
        <option value="">-- Select --</option>
        <option value="Cash on Delivery">Cash on Delivery</option>
        <option value="GPay">GPay</option>
        <option value="Net Banking">Net Banking</option>
    </select><br><br>

    <button type="submit">Place Order</button>

</form>

<br>
<a href="customer_home.php">⬅ Back</a>

</body>
</html>
