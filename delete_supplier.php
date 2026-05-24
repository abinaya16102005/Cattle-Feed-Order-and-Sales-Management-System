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

// Check if supplier has related records (optional - add your own checks)
// Example: Check if supplier has products
$check_query = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE sup_id = ?");
if ($check_query) {
    $check_query->bind_param("i", $supplier_id);
    $check_query->execute();
    $check_result = $check_query->get_result();
    $related_count = $check_result->fetch_assoc()['count'];
    $check_query->close();
} else {
    $related_count = 0;
}

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_delete'])) {
    
    // If there are related records, you might want to prevent deletion
    // Uncomment the following block if you want to enforce this:
    /*
    if ($related_count > 0) {
        $error = "Cannot delete supplier. There are $related_count products associated with this supplier.";
    } else {
    */
    
    $delete_stmt = $conn->prepare("DELETE FROM supplier WHERE sup_id = ?");
    $delete_stmt->bind_param("i", $supplier_id);
    
    if ($delete_stmt->execute()) {
        $delete_stmt->close();
        $conn->close();
        // Redirect with success message
        header("Location: manage_suppliers.php?deleted=1");
        exit();
    } else {
        $error = "Error deleting supplier: " . $conn->error;
    }
    $delete_stmt->close();
    
    // } // End of related records check
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Supplier - Inventory System</title>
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
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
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

        .warning-icon {
            font-size: 64px;
            margin: 20px 0;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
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

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border-left: 4px solid #ffc107;
        }

        .alert i {
            font-size: 20px;
        }

        .supplier-details {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            margin: 25px 0;
            border-left: 4px solid #dc3545;
        }

        .supplier-details h3 {
            color: #333;
            margin-bottom: 20px;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .detail-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #dee2e6;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            font-weight: 600;
            color: #495057;
            min-width: 120px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .detail-label i {
            color: #dc3545;
            width: 20px;
        }

        .detail-value {
            color: #212529;
            flex: 1;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .warning-box {
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 10px;
            padding: 20px;
            margin: 25px 0;
        }

        .warning-box h4 {
            color: #856404;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .warning-box ul {
            margin-left: 25px;
            color: #856404;
        }

        .warning-box li {
            margin: 8px 0;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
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

        .btn-danger {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(220, 53, 69, 0.4);
        }

        .btn-danger:active {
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

        @media (max-width: 768px) {
            .container {
                margin: 10px;
            }

            .content {
                padding: 25px;
            }

            .form-actions {
                flex-direction: column-reverse;
            }

            .btn {
                width: 100%;
            }

            .detail-row {
                flex-direction: column;
                gap: 5px;
            }

            .detail-label {
                min-width: auto;
            }
        }

        .related-info {
            background: #e7f3ff;
            border-left: 4px solid #0066cc;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
        }

        .related-info strong {
            color: #0066cc;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <div class="warning-icon">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <h2>
            Delete Supplier
        </h2>
        <p>This action cannot be undone</p>
    </div>

    <div class="content">
        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <div class="supplier-details">
            <h3>
                <i class="fas fa-info-circle"></i>
                Supplier Information
            </h3>
            
            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-hashtag"></i>
                    ID:
                </div>
                <div class="detail-value">
                    <strong><?= htmlspecialchars($supplier['sup_id']); ?></strong>
                </div>
            </div>

            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-user"></i>
                    Name:
                </div>
                <div class="detail-value">
                    <?= htmlspecialchars($supplier['sname']); ?>
                </div>
            </div>

            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-phone"></i>
                    Phone:
                </div>
                <div class="detail-value">
                    <?= htmlspecialchars($supplier['sph']); ?>
                </div>
            </div>

            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-envelope"></i>
                    Email:
                </div>
                <div class="detail-value">
                    <?= htmlspecialchars($supplier['semail']); ?>
                </div>
            </div>

            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-map-marker-alt"></i>
                    Address:
                </div>
                <div class="detail-value">
                    <?= htmlspecialchars($supplier['sadd']); ?>
                </div>
            </div>

            <div class="detail-row">
                <div class="detail-label">
                    <i class="fas fa-toggle-on"></i>
                    Status:
                </div>
                <div class="detail-value">
                    <?php if ($supplier['is_active'] == 1): ?>
                        <span class="status-badge status-active">
                            <i class="fas fa-check-circle"></i> Active
                        </span>
                    <?php else: ?>
                        <span class="status-badge status-inactive">
                            <i class="fas fa-times-circle"></i> Inactive
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($related_count > 0): ?>
            <div class="related-info">
                <i class="fas fa-link"></i>
                <strong>Note:</strong> This supplier has <?= $related_count; ?> related product(s) in the system.
            </div>
        <?php endif; ?>

        <div class="warning-box">
            <h4>
                <i class="fas fa-exclamation-triangle"></i>
                Warning
            </h4>
            <ul>
                <li>This will permanently delete the supplier from the system</li>
                <li>All supplier information will be lost</li>
                <li>This action cannot be reversed</li>
                <?php if ($related_count > 0): ?>
                    <li><strong>Related products may be affected</strong></li>
                <?php endif; ?>
            </ul>
        </div>

        <form method="POST" action="" id="deleteForm">
            <div class="form-actions">
                <a href="manage_suppliers.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Cancel
                </a>
                <button type="submit" name="confirm_delete" class="btn btn-danger" id="deleteBtn">
                    <i class="fas fa-trash"></i>
                    Delete Supplier
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Confirmation before deletion
    document.getElementById('deleteForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const supplierName = "<?= htmlspecialchars($supplier['sname'], ENT_QUOTES); ?>";
        const relatedCount = <?= $related_count; ?>;
        
        let confirmMessage = `Are you absolutely sure you want to delete "${supplierName}"?\n\nThis action cannot be undone.`;
        
        if (relatedCount > 0) {
            confirmMessage += `\n\nWarning: This supplier has ${relatedCount} related product(s).`;
        }
        
        if (confirm(confirmMessage)) {
            // Double confirmation for extra safety
            if (confirm("Final confirmation: Click OK to permanently delete this supplier.")) {
                this.submit();
            }
        }
    });

    // Visual feedback on button
    document.getElementById('deleteBtn').addEventListener('mouseenter', function() {
        this.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Confirm Delete';
    });

    document.getElementById('deleteBtn').addEventListener('mouseleave', function() {
        this.innerHTML = '<i class="fas fa-trash"></i> Delete Supplier';
    });
</script>

</body>
</html>

<?php
$conn->close();
?>