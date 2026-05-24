<?php
// FILE: feedms/update_order_DEBUG.php
// Debug version to see what's wrong

session_start();
require_once 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';

// Debug: Test database connection
echo "<div style='background: #f0f0f0; padding: 20px; margin: 20px; border-radius: 10px;'>";
echo "<h3>🔍 DATABASE DIAGNOSTICS</h3>";

// 1. Check if salesorders table exists
echo "<h4>1. Checking salesorders table...</h4>";
$check_table = $conn->query("SHOW TABLES LIKE 'salesorders'");
if ($check_table && $check_table->num_rows > 0) {
    echo "<p style='color: green;'>✓ salesorders table exists</p>";
    
    // Show structure
    echo "<p><strong>Table Structure:</strong></p>";
    $structure = $conn->query("DESCRIBE salesorders");
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    while ($row = $structure->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>✗ salesorders table does NOT exist!</p>";
    echo "<p>You need to create the salesorders table first.</p>";
}

// 2. Count orders
echo "<h4>2. Counting orders...</h4>";
$count_result = $conn->query("SELECT COUNT(*) as total FROM salesorders");
if ($count_result) {
    $count = $count_result->fetch_assoc()['total'];
    echo "<p style='color: " . ($count > 0 ? 'green' : 'orange') . ";'>";
    echo "Total Orders: <strong>$count</strong></p>";
    
    if ($count == 0) {
        echo "<p style='color: orange;'>⚠ No orders found in database. This is why the page shows 'No Orders Yet'</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Error counting orders: " . $conn->error . "</p>";
}

// 3. Show sample orders
echo "<h4>3. Sample Orders (first 5):</h4>";
$sample = $conn->query("SELECT * FROM salesorders LIMIT 5");
if ($sample && $sample->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr>";
    $fields = $sample->fetch_fields();
    foreach ($fields as $field) {
        echo "<th>" . $field->name . "</th>";
    }
    echo "</tr>";
    
    $sample->data_seek(0);
    while ($row = $sample->fetch_assoc()) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . htmlspecialchars($value) . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No sample orders to display</p>";
}

// 4. Test the JOIN query
echo "<h4>4. Testing JOIN query with customers and products...</h4>";
$join_sql = "SELECT so.ord_id, so.oqty, so.odat, so.tamt, so.status,
             c.cus_id, c.cname, c.ph, c.email,
             fi.fname, fi.cat, fi.uprice
      FROM salesorders so
      LEFT JOIN customers c ON so.cus_id = c.cus_id
      LEFT JOIN feedinventory fi ON so.fid = fi.fid
      LIMIT 5";
$join_result = $conn->query($join_sql);
if ($join_result) {
    if ($join_result->num_rows > 0) {
        echo "<p style='color: green;'>✓ JOIN query works! Found " . $join_result->num_rows . " orders</p>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Order ID</th><th>Customer</th><th>Product</th><th>Qty</th><th>Amount</th><th>Status</th></tr>";
        while ($row = $join_result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['ord_id'] . "</td>";
            echo "<td>" . ($row['cname'] ?? 'N/A') . "</td>";
            echo "<td>" . ($row['fname'] ?? 'N/A') . "</td>";
            echo "<td>" . $row['oqty'] . "</td>";
            echo "<td>₹" . $row['tamt'] . "</td>";
            echo "<td>" . $row['status'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠ JOIN query returned 0 results</p>";
    }
} else {
    echo "<p style='color: red;'>✗ JOIN query failed: " . $conn->error . "</p>";
}

// 5. Check related tables
echo "<h4>5. Checking related tables...</h4>";
$tables = ['customers', 'feedinventory', 'payment'];
foreach ($tables as $table) {
    $result = $conn->query("SELECT COUNT(*) as total FROM $table");
    if ($result) {
        $count = $result->fetch_assoc()['total'];
        echo "<p>$table: <strong>$count</strong> records</p>";
    } else {
        echo "<p style='color: red;'>✗ $table: Error - " . $conn->error . "</p>";
    }
}

echo "<hr>";
echo "<h3>📋 SUMMARY</h3>";
echo "<p>If you see 'Total Orders: 0', that means no customer has placed orders yet.</p>";
echo "<p>To test the system, you need to:</p>";
echo "<ol>";
echo "<li>Log in as a customer</li>";
echo "<li>Browse products</li>";
echo "<li>Place a test order</li>";
echo "<li>Then come back to this admin page</li>";
echo "</ol>";

echo "<hr>";
echo "<a href='update_order.php' style='padding: 10px 20px; background: #155724; color: white; text-decoration: none; border-radius: 5px;'>Go to Normal Update Orders Page</a>";
echo " ";
echo "<a href='admin_home.php' style='padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px;'>Back to Dashboard</a>";
echo "</div>";

$conn->close();
?>