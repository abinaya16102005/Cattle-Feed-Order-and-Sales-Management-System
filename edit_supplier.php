<?php
session_start();
include "config.php";

// Staff / Admin access only
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin','staff'])) {
    header("Location: unauthorized.php");
    exit();
}

$error = '';
$success = '';
$supplier = null;

// Get supplier ID from URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: manage_suppliers.php");
    exit();
}

$supplier_id = intval($_GET['id']);

// Fetch supplier details
$stmt = $conn->prepare("SELECT * FROM supplier WHERE sup_id = ?");
$stmt->bind_param("i", $supplier_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: manage_suppliers.php");
    exit();
}

$supplier = $result->fetch_assoc();
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize and validate inputs
    $name = trim($_POST['sname']);
    $phone = trim($_POST['sph']);
    $email = trim($_POST['semail']);
    $address = trim($_POST['sadd']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Validation
    if (empty($name)) {
        $error = "Supplier name is required.";
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (!empty($phone) && !preg_match("/^[0-9\-\+\(\)\s]+$/", $phone)) {
        $error = "Invalid phone number format.";
    } else {
        // Check for duplicate email (excluding current supplier)
        if (!empty($email)) {
            $check_stmt = $conn->prepare("SELECT sup_id FROM supplier WHERE semail = ? AND sup_id != ?");
            $check_stmt->bind_param("si", $email, $supplier_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                $error = "A supplier with this email already exists.";
            }
            $check_stmt->close();
        }

        // If no errors, update the supplier
        if (empty($error)) {
            $update_stmt = $conn->prepare(
                "UPDATE supplier SET sname = ?, sph = ?, semail = ?, sadd = ?, is_active = ? WHERE sup_id = ?"
            );
            $update_stmt->bind_param("ssssii", $name, $phone, $email, $address, $is_active, $supplier_id);
            
            if ($update_stmt->execute()) {
                $success = "Supplier updated successfully!";
                // Refresh supplier data
                $stmt = $conn->prepare("SELECT * FROM supplier WHERE sup_id = ?");
                $stmt->bind_param("i", $supplier_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $supplier = $result->fetch_assoc();
                $stmt->close();
                
                // Redirect after 2 seconds
                header("refresh:2;url=manage_suppliers.php");
            } else {
                $error = "Error updating supplier: " . $conn->error;
            }
            $update_stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Supplier - Inventory System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .container {
            width: 100%;
            max-width: 600px;
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h2 {
            font-size: 28px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .header p {
            opacity: 0.9;
            font-size: 14px;
        }

        .supplier-id {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 13px;
            margin-top: 10px;
        }

        .content {
            padding: 40px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert i {
            font-size: 20px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }

        .form-group label .required {
            color: #dc3545;
            margin-left: 3px;
        }

        .form-group label i {
            margin-right: 5px;
            color: #ff9800;
            width: 20px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-control:focus {
            outline: none;
            border-color: #ff9800;
            box-shadow: 0 0 0 4px rgba(255, 152, 0, 0.1);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
            accent-color: #ff9800;
        }

        .checkbox-group label {
            margin: 0;
            cursor: pointer;
            user-select: none;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 35px;
            padding-top: 25px;
            border-top: 2px solid #f0f0f0;
        }

        .btn {
            flex: 1;
            padding: 14px 25px;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255, 152, 0, 0.4);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(108, 117, 125, 0.3);
        }

        .helper-text {
            font-size: 12px;
            color: #6c757d;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .helper-text i {
            font-size: 11px;
        }

        @media (max-width: 768px) {
            .container {
                margin: 10px;
            }

            .content {
                padding: 25px;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }

        .form-control:invalid:not(:placeholder-shown) {
            border-color: #dc3545;
        }

        .form-control:valid:not(:placeholder-shown) {
            border-color: #28a745;
        }

        .btn-primary:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h2>
            <i class="fas fa-edit"></i>
            Edit Supplier
        </h2>
        <p>Update supplier information</p>
        <div class="supplier-id">
            <i class="fas fa-hashtag"></i> Supplier ID: <?= htmlspecialchars($supplier['sup_id']); ?>
        </div>
    </div>

    <div class="content">
        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?= htmlspecialchars($success); ?> Redirecting...</span>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="supplierForm">
            <div class="form-group">
                <label>
                    <i class="fas fa-user"></i>
                    Supplier Name<span class="required">*</span>
                </label>
                <input type="text" 
                       name="sname" 
                       class="form-control" 
                       placeholder="Enter supplier name"
                       required
                       maxlength="100"
                       value="<?= htmlspecialchars($supplier['sname']); ?>">
                <div class="helper-text">
                    <i class="fas fa-info-circle"></i>
                    Full business or contact name
                </div>
            </div>

            <div class="form-group">
                <label>
                    <i class="fas fa-phone"></i>
                    Phone Number
                </label>
                <input type="tel" 
                       name="sph" 
                       class="form-control" 
                       placeholder="Enter phone number (e.g., +1-234-567-8900)"
                       maxlength="20"
                       pattern="[0-9\-\+\(\)\s]+"
                       value="<?= htmlspecialchars($supplier['sph']); ?>">
                <div class="helper-text">
                    <i class="fas fa-info-circle"></i>
                    Include country code if international
                </div>
            </div>

            <div class="form-group">
                <label>
                    <i class="fas fa-envelope"></i>
                    Email Address
                </label>
                <input type="email" 
                       name="semail" 
                       class="form-control" 
                       placeholder="supplier@example.com"
                       maxlength="100"
                       value="<?= htmlspecialchars($supplier['semail']); ?>">
                <div class="helper-text">
                    <i class="fas fa-info-circle"></i>
                    Primary contact email for this supplier
                </div>
            </div>

            <div class="form-group">
                <label>
                    <i class="fas fa-map-marker-alt"></i>
                    Address
                </label>
                <textarea name="sadd" 
                          class="form-control" 
                          placeholder="Enter complete address including city, state, and postal code"
                          maxlength="500"><?= htmlspecialchars($supplier['sadd']); ?></textarea>
                <div class="helper-text">
                    <i class="fas fa-info-circle"></i>
                    Complete business address
                </div>
            </div>

            <div class="checkbox-group">
                <input type="checkbox" 
                       name="is_active" 
                       id="is_active" 
                       <?= $supplier['is_active'] == 1 ? 'checked' : ''; ?>>
                <label for="is_active">
                    <i class="fas fa-check-circle"></i>
                    Active Supplier
                </label>
            </div>

            <div class="form-actions">
                <a href="manage_suppliers.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i>
                    Cancel
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    Update Supplier
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Form validation enhancement
    document.getElementById('supplierForm').addEventListener('submit', function(e) {
        const phone = document.querySelector('input[name="sph"]').value;
        const email = document.querySelector('input[name="semail"]').value;
        
        // At least one contact method required
        if (!phone && !email) {
            e.preventDefault();
            alert('Please provide at least a phone number or email address.');
            return false;
        }
    });

    // Auto-format phone number
    document.querySelector('input[name="sph"]').addEventListener('input', function(e) {
        let value = e.target.value.replace(/[^\d\+\-\(\)\s]/g, '');
        e.target.value = value;
    });
</script>

</body>
</html>

<?php
$conn->close();
?>