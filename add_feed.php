<?php
// FILE: feedms/add_feed.php
session_start();
require_once 'db_connect.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fname = trim($_POST['fname']);
    $cat = trim($_POST['cat']);
    $des = trim($_POST['des']);
    $uprice = floatval($_POST['uprice']);
    $stock = intval($_POST['stock']);
    $reorder_level = intval($_POST['reorder_level']);

    if (empty($fname) || empty($cat) || $uprice <= 0) {
        $error_message = "Please fill all required fields correctly.";
    } else {
        $sql = "INSERT INTO feedinventory (fname, cat, des, uprice, stock, reorder_level) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssdii", $fname, $cat, $des, $uprice, $stock, $reorder_level);
        
        if ($stmt->execute()) {
            $success_message = "Feed product added successfully!";
            // Clear form
            $_POST = array();
        } else {
            $error_message = "Error adding product: " . $conn->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Feed - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .form-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
        }

        .form-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .form-header h1 {
            color: #667eea;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 16px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 14px 40px;
            color: white;
            font-weight: 700;
            font-size: 16px;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 20px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }

        .btn-back {
            background: #6c757d;
            color: white;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }

        .btn-back:hover {
            background: #5a6268;
            color: white;
            transform: translateX(-5px);
        }

        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 20px;
        }

        .required {
            color: #dc3545;
        }
    </style>
</head>
<body>

<div class="form-container">
    <a href="production.php" class="btn-back">
        <i class="fas fa-arrow-left"></i> Back to Production
    </a>

    <div class="form-header">
        <h1><i class="fas fa-plus-circle"></i> Add New Feed Product</h1>
        <p class="text-muted">Enter the details of the new feed product</p>
    </div>

    <?php if ($success_message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
        </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="row">
            <div class="col-md-12 mb-3">
                <label class="form-label">
                    Feed Name <span class="required">*</span>
                </label>
                <input type="text" class="form-control" name="fname" 
                       placeholder="e.g., High Protein Cattle Mix" required>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">
                    Category <span class="required">*</span>
                </label>
                <select class="form-select" name="cat" required>
                    <option value="">Select Category</option>
                    <option value="Cattle Feed">Cattle Feed</option>
                    <option value="Poultry Feed">Poultry Feed</option>
                    <option value="Cattle Supplement">Cattle Supplement</option>
                    <option value="Poultry Supplement">Poultry Supplement</option>
                    <option value="Mineral Mix">Mineral Mix</option>
                </select>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">
                    Unit Price (₹) <span class="required">*</span>
                </label>
                <input type="number" class="form-control" name="uprice" 
                       step="0.01" min="0" placeholder="450.00" required>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">
                    Initial Stock (kg)
                </label>
                <input type="number" class="form-control" name="stock" 
                       min="0" value="0" placeholder="500">
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">
                    Reorder Level (kg)
                </label>
                <input type="number" class="form-control" name="reorder_level" 
                       min="0" value="100" placeholder="100">
            </div>

            <div class="col-md-12 mb-3">
                <label class="form-label">
                    Description
                </label>
                <textarea class="form-control" name="des" rows="4" 
                          placeholder="Enter product description, benefits, composition, etc."></textarea>
            </div>
        </div>

        <button type="submit" class="btn-submit">
            <i class="fas fa-save"></i> Add Feed Product
        </button>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php $conn->close(); ?>