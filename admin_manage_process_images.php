<?php
// FILE: feedms/admin_manage_process_images.php
// Admin interface to upload and manage manufacturing process images

session_start();
require_once 'config.php';

// Check if admin is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';

// Handle image upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_image'])) {
    $process_id = (int)$_POST['process_id'];
    $fid = (int)$_POST['fid'];
    $step_no = (int)$_POST['step_no'];
    
    // Check if file was uploaded
    if (isset($_FILES['process_image']) && $_FILES['process_image']['error'] === 0) {
        $file = $_FILES['process_image'];
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        // Validate file type
        if (!in_array($file['type'], $allowed_types)) {
            $_SESSION['error_msg'] = "Only JPG and PNG images are allowed.";
        }
        // Validate file size
        elseif ($file['size'] > $max_size) {
            $_SESSION['error_msg'] = "File size must be less than 5MB.";
        }
        else {
            // Create upload directory if not exists
            $upload_dir = 'uploads/process/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'fid' . $fid . '_step' . $step_no . '_' . time() . '.' . $extension;
            $filepath = $upload_dir . $filename;
            
            // Move uploaded file
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Update database
                $update_sql = "UPDATE manufacturing_process SET process_image = ? WHERE process_id = ?";
                $stmt = $conn->prepare($update_sql);
                $stmt->bind_param("si", $filename, $process_id);
                
                if ($stmt->execute()) {
                    $_SESSION['success_msg'] = "Image uploaded successfully!";
                } else {
                    $_SESSION['error_msg'] = "Failed to update database.";
                    // Delete uploaded file
                    unlink($filepath);
                }
                $stmt->close();
            } else {
                $_SESSION['error_msg'] = "Failed to upload image.";
            }
        }
    } else {
        $_SESSION['error_msg'] = "Please select an image file.";
    }
    
    header("Location: admin_manage_process_images.php?fid=" . $fid);
    exit();
}

// Handle image deletion
if (isset($_GET['delete_image'])) {
    $process_id = (int)$_GET['delete_image'];
    $fid = (int)$_GET['fid'];
    
    // Get current image filename
    $get_image_sql = "SELECT process_image FROM manufacturing_process WHERE process_id = ?";
    $stmt = $conn->prepare($get_image_sql);
    $stmt->bind_param("i", $process_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    if ($row && !empty($row['process_image'])) {
        $image_path = 'uploads/process/' . $row['process_image'];
        
        // Delete file from server
        if (file_exists($image_path)) {
            unlink($image_path);
        }
        
        // Update database
        $update_sql = "UPDATE manufacturing_process SET process_image = NULL WHERE process_id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("i", $process_id);
        
        if ($stmt->execute()) {
            $_SESSION['success_msg'] = "Image deleted successfully!";
        } else {
            $_SESSION['error_msg'] = "Failed to delete image from database.";
        }
        $stmt->close();
    }
    
    header("Location: admin_manage_process_images.php?fid=" . $fid);
    exit();
}

// Get list of products for selection
$products_sql = "SELECT fid, fname, cat FROM feedinventory ORDER BY fname";
$products_result = $conn->query($products_sql);

// Get selected product's manufacturing steps
$selected_fid = isset($_GET['fid']) ? (int)$_GET['fid'] : 0;
$steps = [];
$product_name = '';

if ($selected_fid > 0) {
    // Get product name
    $product_sql = "SELECT fname FROM feedinventory WHERE fid = ?";
    $stmt = $conn->prepare($product_sql);
    $stmt->bind_param("i", $selected_fid);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $product_name = $result->fetch_assoc()['fname'];
    }
    $stmt->close();
    
    // Get manufacturing steps
    $steps_sql = "SELECT process_id, step_no, step_title, process_image 
                  FROM manufacturing_process 
                  WHERE fid = ? 
                  ORDER BY step_no";
    $stmt = $conn->prepare($steps_sql);
    $stmt->bind_param("i", $selected_fid);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $steps[] = $row;
    }
    $stmt->close();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Process Images - SENGAM FEEDS Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --secondary-gold: #FFD700;
        }
        
        body {
            background-color: #f4f6f9;
            font-family: 'Inter', sans-serif;
        }
        
        .admin-header {
            background: linear-gradient(135deg, var(--primary-green) 0%, #0c3e1b 100%);
            color: white;
            padding: 25px 0;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .content-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .step-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 5px solid var(--primary-green);
        }
        
        .step-number {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary-green), #27ae60);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.3rem;
        }
        
        .image-preview {
            width: 100%;
            max-width: 400px;
            height: 250px;
            object-fit: cover;
            border-radius: 12px;
            border: 3px solid #dee2e6;
            margin-top: 15px;
        }
        
        .no-image-box {
            width: 100%;
            max-width: 400px;
            height: 250px;
            background: linear-gradient(135deg, #e9ecef, #dee2e6);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            border: 3px dashed #adb5bd;
            margin-top: 15px;
        }
        
        .upload-btn {
            background: linear-gradient(135deg, var(--primary-green), #27ae60);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 600;
        }
        
        .upload-btn:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(21, 87, 36, 0.3);
        }
    </style>
</head>
<body>

    <!-- Admin Header -->
    <div class="admin-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h2 class="mb-1">
                        <i class="fas fa-images me-2"></i>Manage Process Images
                    </h2>
                    <small class="opacity-75">Upload images for manufacturing process steps</small>
                </div>
                <div class="mt-3 mt-md-0">
                    <a href="admin_home.php" class="btn btn-light me-2">
                        <i class="fas fa-arrow-left me-2"></i>Dashboard
                    </a>
                    <a href="logout.php" class="btn btn-danger">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container mb-5">
        
        <!-- Display Messages -->
        <?php
        if (isset($_SESSION['success_msg'])) {
            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
            echo '<i class="fas fa-check-circle me-2"></i>' . $_SESSION['success_msg'];
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
            echo '</div>';
            unset($_SESSION['success_msg']);
        }
        
        if (isset($_SESSION['error_msg'])) {
            echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
            echo '<i class="fas fa-exclamation-circle me-2"></i>' . $_SESSION['error_msg'];
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
            echo '</div>';
            unset($_SESSION['error_msg']);
        }
        ?>

        <!-- Product Selection -->
        <div class="content-card">
            <h4 class="mb-4"><i class="fas fa-box me-2 text-success"></i>Select Product</h4>
            <form method="GET" class="row g-3">
                <div class="col-md-10">
                    <select name="fid" class="form-select form-select-lg" required onchange="this.form.submit()">
                        <option value="">-- Select a Product --</option>
                        <?php while ($product = $products_result->fetch_assoc()): ?>
                            <option value="<?php echo $product['fid']; ?>" 
                                    <?php echo ($selected_fid == $product['fid']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($product['fname']); ?> (<?php echo htmlspecialchars($product['cat']); ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-success btn-lg w-100">
                        <i class="fas fa-search"></i> View
                    </button>
                </div>
            </form>
        </div>

        <?php if ($selected_fid > 0 && count($steps) > 0): ?>
            
            <div class="content-card">
                <h4 class="mb-4">
                    <i class="fas fa-industry me-2 text-primary"></i>
                    Manufacturing Steps for: <strong><?php echo htmlspecialchars($product_name); ?></strong>
                </h4>
                
                <p class="text-muted mb-4">
                    <i class="fas fa-info-circle me-2"></i>
                    Upload images for each manufacturing step. Recommended size: 1200x800 pixels. Max file size: 5MB.
                </p>
                
                <?php foreach ($steps as $step): ?>
                    <div class="step-card">
                        <div class="row align-items-center">
                            <div class="col-md-1 text-center">
                                <div class="step-number">
                                    <?php echo $step['step_no']; ?>
                                </div>
                            </div>
                            
                            <div class="col-md-5">
                                <h5 class="mb-2"><?php echo htmlspecialchars($step['step_title']); ?></h5>
                                <small class="text-muted">Step <?php echo $step['step_no']; ?> of <?php echo count($steps); ?></small>
                            </div>
                            
                            <div class="col-md-6">
                                <?php if (!empty($step['process_image']) && file_exists('uploads/process/' . $step['process_image'])): ?>
                                    <!-- Image exists -->
                                    <div class="text-center">
                                        <img src="uploads/process/<?php echo htmlspecialchars($step['process_image']); ?>" 
                                             class="image-preview" 
                                             alt="<?php echo htmlspecialchars($step['step_title']); ?>">
                                        <div class="mt-3">
                                            <span class="badge bg-success me-2">
                                                <i class="fas fa-check-circle me-1"></i>Image Uploaded
                                            </span>
                                            <a href="?delete_image=<?php echo $step['process_id']; ?>&fid=<?php echo $selected_fid; ?>" 
                                               class="btn btn-sm btn-danger"
                                               onclick="return confirm('Delete this image?')">
                                                <i class="fas fa-trash me-1"></i>Delete
                                            </a>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <!-- No image -->
                                    <div class="no-image-box">
                                        <i class="fas fa-image fa-4x text-muted mb-3"></i>
                                        <p class="text-muted mb-0">No image uploaded</p>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Upload Form -->
                                <form method="POST" enctype="multipart/form-data" class="mt-3">
                                    <input type="hidden" name="process_id" value="<?php echo $step['process_id']; ?>">
                                    <input type="hidden" name="fid" value="<?php echo $selected_fid; ?>">
                                    <input type="hidden" name="step_no" value="<?php echo $step['step_no']; ?>">
                                    
                                    <div class="input-group">
                                        <input type="file" name="process_image" class="form-control" accept="image/jpeg,image/jpg,image/png" required>
                                        <button type="submit" name="upload_image" class="upload-btn">
                                            <i class="fas fa-upload me-2"></i>Upload
                                        </button>
                                    </div>
                                    <small class="text-muted">JPG or PNG, max 5MB</small>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
        <?php elseif ($selected_fid > 0 && count($steps) === 0): ?>
            
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle me-2"></i>
                No manufacturing process steps found for this product. Please add steps first.
            </div>
            
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>