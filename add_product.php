<?php
session_start();
include "config.php";

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin','staff'])) {
    header("Location: unauthorized.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name  = $_POST['pname'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];

    $imgName = $_FILES['image']['name'];
    $tmp     = $_FILES['image']['tmp_name'];

    $newName = time().'_'.$imgName;
    move_uploaded_file($tmp, "uploads/products/".$newName);

    $stmt = $conn->prepare(
        "INSERT INTO products (product_name, price, stock, product_image)
         VALUES (?,?,?,?)"
    );
    $stmt->bind_param("siis", $name, $price, $stock, $newName);
    $stmt->execute();

    header("Location: manage_products.php");
    exit();
}
?>

<form method="post" enctype="multipart/form-data">
    Product Name
    <input type="text" name="pname" required>

    Price
    <input type="number" name="price" required>

    Stock
    <input type="number" name="stock" required>

    Image
    <input type="file" name="image" required>

    <button>Add Product</button>
</form>
