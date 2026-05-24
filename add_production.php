<?php
session_start();
require 'config.php';

// Access control
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin','staff'])) {
    header("Location: unauthorized.php");
    exit();
}

$message = "";

// Fetch feed list
$feeds = $conn->query("
    SELECT fid, fname, stock 
    FROM feedinventory 
    ORDER BY fname ASC
");

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fid = intval($_POST['fid']);
    $quantity = intval($_POST['quantity']);

    if ($fid > 0 && $quantity > 0) {

        // Update stock (production consumes stock)
        $update = $conn->prepare("
            UPDATE feedinventory 
            SET stock = stock - ? 
            WHERE fid = ? AND stock >= ?
        ");
        $update->bind_param("iii", $quantity, $fid, $quantity);
        $update->execute();

        if ($update->affected_rows > 0) {
            $message = "✅ Production updated successfully";
        } else {
            $message = "❌ Not enough stock";
        }
        $update->close();
    } else {
        $message = "❌ Invalid input";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Production</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 30px;
        }
        .card {
            max-width: 500px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        h2 {
            text-align: center;
            margin-bottom: 20px;
        }
        label {
            font-weight: bold;
        }
        select, input {
            width: 100%;
            padding: 10px;
            margin-top: 6px;
            margin-bottom: 15px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        button {
            width: 100%;
            padding: 12px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
        }
        button:hover {
            background: #218838;
        }
        .msg {
            text-align: center;
            margin-bottom: 15px;
            font-weight: bold;
        }
        .back {
            display: block;
            text-align: center;
            margin-top: 15px;
            text-decoration: none;
            color: #667eea;
        }
    </style>
</head>
<body>

<div class="card">
    <h2>Add Production</h2>

    <?php if ($message): ?>
        <div class="msg"><?= $message; ?></div>
    <?php endif; ?>

    <form method="post">
        <label>Select Feed</label>
        <select name="fid" required>
            <option value="">-- Select Feed --</option>
            <?php while ($row = $feeds->fetch_assoc()): ?>
                <option value="<?= $row['fid']; ?>">
                    <?= htmlspecialchars($row['fname']); ?> (Stock: <?= $row['stock']; ?>)
                </option>
            <?php endwhile; ?>
        </select>

        <label>Production Quantity</label>
        <input type="number" name="quantity" min="1" required>

        <button type="submit">Save Production</button>
    </form>

    <a href="production.php" class="back">⬅ Back to Production Dashboard</a>
</div>

</body>
</html>

<?php $conn->close(); ?>
