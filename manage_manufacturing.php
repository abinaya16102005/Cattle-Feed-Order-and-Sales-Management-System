<?php
// FILE: feedms/manage_manufacturing.php
// FIXED - Enhanced admin page to manage manufacturing processes

session_start();
require_once 'config.php';

// Check admin login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';

// Handle Add Step
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_step'])) {
    $fid = (int)$_POST['fid'];
    $feed_stage = $_POST['feed_stage'];
    $step_no = (int)$_POST['step_no'];
    $title = trim($_POST['step_title']);
    $desc = trim($_POST['step_description']);
    $duration = !empty($_POST['duration_minutes']) ? (int)$_POST['duration_minutes'] : null;
    $temp = !empty($_POST['temperature']) ? trim($_POST['temperature']) : null;
    $machine = !empty($_POST['machine_used']) ? trim($_POST['machine_used']) : null;
    $safety = !empty($_POST['safety_notes']) ? trim($_POST['safety_notes']) : null;
    $quality = !empty($_POST['quality_checkpoints']) ? trim($_POST['quality_checkpoints']) : null;
    
    // Handle image upload
    $image = null;
    if (isset($_FILES['process_image']) && $_FILES['process_image']['error'] === 0) {
        $upload_dir = "uploads/process/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $ext = strtolower(pathinfo($_FILES['process_image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $image = 'process_' . time() . '_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['process_image']['tmp_name'], $upload_dir . $image);
        }
    }
    
    if (!empty($title) && !empty($desc)) {
        $sql = "INSERT INTO manufacturing_process (fid, feed_stage, step_no, step_title, step_description, duration_minutes, temperature, machine_used, process_image, safety_notes, quality_checkpoints) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        // FIXED: 11 placeholders = i s i s s i s s s s s
        // fid=int, feed_stage=str, step_no=int, title=str, desc=str, duration=int, temp=str, machine=str, image=str, safety=str, quality=str
        $stmt->bind_param("isississsss", $fid, $feed_stage, $step_no, $title, $desc, $duration, $temp, $machine, $image, $safety, $quality);
        
        if ($stmt->execute()) {
            $_SESSION['success_msg'] = "Manufacturing step added successfully!";
        } else {
            $_SESSION['error_msg'] = "Error adding step: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $_SESSION['error_msg'] = "Title and description are required!";
    }
    header("Location: manage_manufacturing.php");
    exit();
}

// Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_step'])) {
    $process_id = (int)$_POST['process_id'];
    $fid = (int)$_POST['edit_fid'];
    $feed_stage = $_POST['edit_feed_stage'];
    $step_no = (int)$_POST['edit_step_no'];
    $title = trim($_POST['edit_title']);
    $desc = trim($_POST['edit_desc']);
    $duration = !empty($_POST['edit_duration']) ? (int)$_POST['edit_duration'] : null;
    $temp = !empty($_POST['edit_temp']) ? trim($_POST['edit_temp']) : null;
    $machine = !empty($_POST['edit_machine']) ? trim($_POST['edit_machine']) : null;
    $safety = !empty($_POST['edit_safety']) ? trim($_POST['edit_safety']) : null;
    $quality = !empty($_POST['edit_quality']) ? trim($_POST['edit_quality']) : null;
    
    // Handle image
    $image = $_POST['existing_image'];
    if (isset($_FILES['edit_image']) && $_FILES['edit_image']['error'] === 0) {
        $upload_dir = "uploads/process/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $ext = strtolower(pathinfo($_FILES['edit_image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            if (!empty($image) && file_exists($upload_dir . $image)) {
                unlink($upload_dir . $image);
            }
            $image = 'process_' . time() . '_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['edit_image']['tmp_name'], $upload_dir . $image);
        }
    }
    
    $sql = "UPDATE manufacturing_process SET fid=?, feed_stage=?, step_no=?, step_title=?, step_description=?, duration_minutes=?, temperature=?, machine_used=?, process_image=?, safety_notes=?, quality_checkpoints=? WHERE process_id=?";
    $stmt = $conn->prepare($sql);
    
    // FIXED: 12 placeholders = i s i s s i s s s s s i
    // 11 updates + 1 WHERE = 12 total
    $stmt->bind_param("isississsssi", $fid, $feed_stage, $step_no, $title, $desc, $duration, $temp, $machine, $image, $safety, $quality, $process_id);
    
    if ($stmt->execute()) {
        $_SESSION['success_msg'] = "Manufacturing step updated successfully!";
    } else {
        $_SESSION['error_msg'] = "Update failed: " . $stmt->error;
    }
    $stmt->close();
    header("Location: manage_manufacturing.php");
    exit();
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Get and delete image
    $img_sql = "SELECT process_image FROM manufacturing_process WHERE process_id = ?";
    $stmt = $conn->prepare($img_sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    if (!empty($row['process_image']) && file_exists("uploads/process/" . $row['process_image'])) {
        unlink("uploads/process/" . $row['process_image']);
    }
    
    // Delete record
    $sql = "DELETE FROM manufacturing_process WHERE process_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $_SESSION['success_msg'] = "Manufacturing step deleted successfully!";
    } else {
        $_SESSION['error_msg'] = "Cannot delete: Step may be referenced!";
    }
    $stmt->close();
    header("Location: manage_manufacturing.php");
    exit();
}

// Fetch products for dropdown
$products_sql = "SELECT fid, fname, cat FROM feedinventory ORDER BY cat, fname";
$products = $conn->query($products_sql);

// Search and filter
$search = isset($_GET['search']) ? trim($_GET['search']) : "";
$fid_filter = isset($_GET['fid']) ? (int)$_GET['fid'] : 0;
$stage_filter = isset($_GET['stage']) ? $_GET['stage'] : "";

$where = ["1=1"];
$params = [];
$types = "";

if (!empty($search)) {
    $where[] = "(mp.step_title LIKE ? OR mp.step_description LIKE ? OR fi.fname LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "sss";
}

if ($fid_filter > 0) {
    $where[] = "mp.fid = ?";
    $params[] = $fid_filter;
    $types .= "i";
}

if (!empty($stage_filter)) {
    $where[] = "mp.feed_stage = ?";
    $params[] = $stage_filter;
    $types .= "s";
}

$where_sql = "WHERE " . implode(" AND ", $where);

$sql = "SELECT mp.*, fi.fname, fi.cat 
        FROM manufacturing_process mp 
        JOIN feedinventory fi ON mp.fid = fi.fid 
        $where_sql 
        ORDER BY fi.fname, mp.step_no";
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Statistics
$stats_sql = "SELECT 
                COUNT(*) as total_steps,
                COUNT(DISTINCT mp.fid) as products_with_process,
                (SELECT COUNT(*) FROM feedinventory) as total_products
              FROM manufacturing_process mp";
$stats = $conn->query($stats_sql)->fetch_assoc();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Manufacturing - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --primary-green: #155724;
            --success-green: #28a745;
            --warning-orange: #ff9800;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Inter', sans-serif;
            background: #f4f6f9;
            min-height: 100vh;
        }
        
        .header {
            background: linear-gradient(135deg, var(--primary-green) 0%, #0d4a1f 100%);
            color: white;
            padding: 25px 0;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }
        
        .header h2 {
            margin: 0;
            font-weight: 800;
        }
        
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            border-top: 4px solid var(--primary-green);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 900;
            color: var(--primary-green);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .main-container {
            display: grid;
            grid-template-columns: 450px 1fr;
            gap: 30px;
            margin: 30px 0;
        }
        
        .add-panel {
            background: var(--primary-green);
            color: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(21, 87, 36, 0.3);
            height: fit-content;
            position: sticky;
            top: 20px;
            max-height: calc(100vh - 40px);
            overflow-y: auto;
        }
        
        .add-panel h4 {
            font-weight: 800;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .add-panel .form-label {
            color: rgba(255,255,255,0.9);
            font-weight: 600;
            font-size: 0.85rem;
            margin-bottom: 8px;
        }
        
        .add-panel .form-control,
        .add-panel .form-select {
            border-radius: 8px;
            border: 2px solid rgba(255,255,255,0.3);
            padding: 10px 15px;
            background: rgba(255,255,255,0.1);
            color: white;
            margin-bottom: 15px;
        }
        
        .add-panel .form-control::placeholder {
            color: rgba(255,255,255,0.5);
        }
        
        .add-panel .form-control:focus,
        .add-panel .form-select:focus {
            background: rgba(255,255,255,0.15);
            border-color: rgba(255,255,255,0.6);
            color: white;
            box-shadow: none;
        }
        
        .add-panel .form-select option {
            background: var(--primary-green);
            color: white;
        }
        
        .add-panel textarea {
            resize: vertical;
        }
        
        .btn-add {
            width: 100%;
            padding: 12px;
            background: white;
            color: var(--primary-green);
            border: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .btn-add:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .inventory-panel {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        
        .inventory-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .inventory-header h4 {
            font-weight: 800;
            color: #212529;
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0;
        }
        
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .filter-tab {
            padding: 8px 20px;
            border-radius: 20px;
            border: 2px solid #e9ecef;
            background: white;
            color: #6c757d;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s;
        }
        
        .filter-tab:hover,
        .filter-tab.active {
            background: var(--primary-green);
            border-color: var(--primary-green);
            color: white;
        }
        
        .search-box {
            position: relative;
            margin-bottom: 25px;
        }
        
        .search-box input {
            width: 100%;
            padding: 12px 50px 12px 20px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 0.95rem;
        }
        
        .search-box button {
            position: absolute;
            right: 5px;
            top: 5px;
            bottom: 5px;
            padding: 0 20px;
            background: var(--primary-green);
            color: white;
            border: none;
            border-radius: 8px;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 8px;
        }
        
        thead th {
            background: #f8f9fa;
            padding: 15px;
            font-weight: 700;
            color: #495057;
            text-transform: uppercase;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            border: none;
        }
        
        tbody tr {
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        
        tbody tr:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        tbody td {
            padding: 15px;
            border: none;
            vertical-align: middle;
        }
        
        tbody tr td:first-child {
            border-top-left-radius: 8px;
            border-bottom-left-radius: 8px;
        }
        
        tbody tr td:last-child {
            border-top-right-radius: 8px;
            border-bottom-right-radius: 8px;
        }
        
        .step-badge {
            width: 35px;
            height: 35px;
            background: linear-gradient(135deg, var(--primary-green), #27ae60);
            color: white;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }
        
        .img-thumb {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #e9ecef;
        }
        
        .action-btn {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 5px;
            transition: all 0.3s;
        }
        
        .btn-edit {
            background: #ffc107;
            color: #856404;
        }
        
        .btn-edit:hover {
            background: #e0a800;
            transform: translateY(-2px);
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        
        .btn-delete:hover {
            background: #c82333;
            transform: translateY(-2px);
        }
        
        .modal-content {
            border: none;
            border-radius: 15px;
            overflow: hidden;
        }
        
        .modal-header {
            background: var(--primary-green);
            color: white;
            border: none;
            padding: 20px 30px;
        }
        
        .modal-body {
            padding: 30px;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
        }
        
        .product-group-header {
            background: #f8f9fa;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 700;
            color: #495057;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>

    <!-- Header -->
    <div class="header">
        <div class="container-fluid px-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2><i class="fas fa-industry me-2"></i>Manufacturing Process Management</h2>
                    <small class="opacity-75">Admin: <?php echo htmlspecialchars($admin_name); ?></small>
                </div>
                <div>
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

    <div class="container-fluid px-4">
        
        <!-- Alerts -->
        <?php if (isset($_SESSION['success_msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show mt-3">
                <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success_msg']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success_msg']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_msg'])): ?>
            <div class="alert alert-danger alert-dismissible fade show mt-3">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $_SESSION['error_msg']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error_msg']); ?>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_steps']; ?></div>
                <div class="stat-label">Total Process Steps</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #28a745;"><?php echo $stats['products_with_process']; ?></div>
                <div class="stat-label">Products with Process</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #ffc107;"><?php echo $stats['total_products'] - $stats['products_with_process']; ?></div>
                <div class="stat-label">Pending Products</div>
            </div>
        </div>

        <!-- Main Container -->
        <div class="main-container">
            
            <!-- Add Panel -->
            <div class="add-panel">
                <h4>
                    <i class="fas fa-plus-circle"></i>
                    Add Process Step
                </h4>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Select Product *</label>
                        <select name="fid" class="form-select" required>
                            <option value="">-- Select Product --</option>
                            <?php
                            $products->data_seek(0);
                            while ($p = $products->fetch_assoc()):
                            ?>
                                <option value="<?php echo $p['fid']; ?>">
                                    <?php echo htmlspecialchars($p['fname']); ?> (<?php echo htmlspecialchars($p['cat']); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Feed Stage *</label>
                            <select name="feed_stage" class="form-select" required>
                                <option value="">Select</option>
                                <option value="Cattle">Cattle</option>
                                <option value="Poultry">Poultry</option>
                            </select>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Step Number *</label>
                            <input type="number" name="step_no" class="form-control" min="1" required placeholder="1">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Step Title *</label>
                        <input type="text" name="step_title" class="form-control" required placeholder="e.g., Raw Material Reception">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description *</label>
                        <textarea name="step_description" class="form-control" rows="3" required placeholder="Detailed description of this step..."></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Duration (min)</label>
                            <input type="number" name="duration_minutes" class="form-control" placeholder="30">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Temperature</label>
                            <input type="text" name="temperature" class="form-control" placeholder="e.g., 80°C">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Machine/Equipment Used</label>
                        <input type="text" name="machine_used" class="form-control" placeholder="e.g., Hammer Mill">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Safety Notes</label>
                        <textarea name="safety_notes" class="form-control" rows="2" placeholder="Safety precautions..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Quality Checkpoints</label>
                        <textarea name="quality_checkpoints" class="form-control" rows="2" placeholder="Quality control measures..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Process Image</label>
                        <input type="file" name="process_image" class="form-control" accept="image/*">
                        <small class="text-white-50 d-block mt-1">JPG, PNG, GIF, WebP (Max 5MB)</small>
                    </div>
                    
                    <button type="submit" name="add_step" class="btn-add">
                        <i class="fas fa-plus me-2"></i>Add Process Step
                    </button>
                </form>
            </div>

            <!-- Inventory Panel -->
            <div class="inventory-panel">
                <div class="inventory-header">
                    <h4>
                        <i class="fas fa-list"></i>
                        Process Inventory
                    </h4>
                </div>
                
                <!-- Filter Tabs -->
                <div class="filter-tabs">
                    <a href="manage_manufacturing.php" class="filter-tab <?php echo empty($stage_filter) && $fid_filter == 0 ? 'active' : ''; ?>">
                        All Stages
                    </a>
                    <a href="?stage=Cattle" class="filter-tab <?php echo $stage_filter === 'Cattle' ? 'active' : ''; ?>">
                        Cattle
                    </a>
                    <a href="?stage=Poultry" class="filter-tab <?php echo $stage_filter === 'Poultry' ? 'active' : ''; ?>">
                        Poultry
                    </a>
                </div>
                
                <!-- Search & Product Filter -->
                <form method="GET" class="row g-3 mb-4">
                    <div class="col-md-6">
                        <input type="text" name="search" class="form-control" placeholder="Search steps..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-4">
                        <select name="fid" class="form-select">
                            <option value="0">All Products</option>
                            <?php
                            $products->data_seek(0);
                            while ($p = $products->fetch_assoc()):
                                $sel = ($fid_filter == $p['fid']) ? 'selected' : '';
                            ?>
                                <option value="<?php echo $p['fid']; ?>" <?php echo $sel; ?>>
                                    <?php echo htmlspecialchars($p['fname']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </form>
                
                <!-- Table -->
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Step</th>
                                <th>Product</th>
                                <th>Title</th>
                                <th>Duration</th>
                                <th>Image</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php 
                                $current_product = '';
                                while ($row = $result->fetch_assoc()): 
                                    // Show product header
                                    if ($current_product !== $row['fname']):
                                        $current_product = $row['fname'];
                                ?>
                                    <tr>
                                        <td colspan="6" class="product-group-header">
                                            <i class="fas fa-box me-2"></i><?php echo htmlspecialchars($row['fname']); ?>
                                            <span class="badge bg-info ms-2"><?php echo htmlspecialchars($row['cat']); ?></span>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                
                                    <tr>
                                        <td>
                                            <span class="step-badge"><?php echo $row['step_no']; ?></span>
                                        </td>
                                        <td>
                                            <small class="text-muted"><?php echo htmlspecialchars($row['fname']); ?></small>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($row['step_title']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars(substr($row['step_description'], 0, 40)); ?>...</small>
                                        </td>
                                        <td>
                                            <?php if ($row['duration_minutes']): ?>
                                                <strong><?php echo $row['duration_minutes']; ?></strong> min
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($row['process_image']) && file_exists("uploads/process/" . $row['process_image'])): ?>
                                                <img src="uploads/process/<?php echo htmlspecialchars($row['process_image']); ?>" class="img-thumb" alt="Process">
                                            <?php else: ?>
                                                <i class="fas fa-image fa-2x text-muted"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="action-btn btn-edit" data-bs-toggle="modal" data-bs-target="#editModal" onclick='editRow(<?php echo json_encode($row); ?>)'>
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="?delete=<?php echo $row['process_id']; ?>" class="action-btn btn-delete" onclick="return confirm('Delete this step?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                                        <h5 class="text-muted">No process steps found</h5>
                                        <p class="text-muted">Start by adding manufacturing steps</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Manufacturing Step</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="process_id" id="edit_id">
                        <input type="hidden" name="existing_image" id="edit_existing_img">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Product *</label>
                                <select name="edit_fid" id="edit_fid" class="form-select" required>
                                    <?php
                                    $products->data_seek(0);
                                    while ($p = $products->fetch_assoc()):
                                    ?>
                                        <option value="<?php echo $p['fid']; ?>">
                                            <?php echo htmlspecialchars($p['fname']); ?> (<?php echo htmlspecialchars($p['cat']); ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Feed Stage *</label>
                                <select name="edit_feed_stage" id="edit_feed_stage" class="form-select" required>
                                    <option value="Cattle">Cattle</option>
                                    <option value="Poultry">Poultry</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Step No *</label>
                                <input type="number" name="edit_step_no" id="edit_step_no" class="form-control" required>
                            </div>
                            <div class="col-md-9">
                                <label class="form-label">Title *</label>
                                <input type="text" name="edit_title" id="edit_title" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Duration (min)</label>
                                <input type="number" name="edit_duration" id="edit_duration" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Temperature</label>
                                <input type="text" name="edit_temp" id="edit_temp" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Machine/Equipment</label>
                                <input type="text" name="edit_machine" id="edit_machine" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description *</label>
                                <textarea name="edit_desc" id="edit_desc" class="form-control" rows="3" required></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Safety Notes</label>
                                <textarea name="edit_safety" id="edit_safety" class="form-control" rows="2"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Quality Checkpoints</label>
                                <textarea name="edit_quality" id="edit_quality" class="form-control" rows="2"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Process Image</label>
                                <input type="file" name="edit_image" class="form-control" accept="image/*">
                                <div id="currentImg" class="mt-2"></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_step" class="btn btn-success">
                            <i class="fas fa-save me-2"></i>Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editRow(data) {
            document.getElementById('edit_id').value = data.process_id;
            document.getElementById('edit_fid').value = data.fid;
            document.getElementById('edit_feed_stage').value = data.feed_stage || 'Cattle';
            document.getElementById('edit_step_no').value = data.step_no;
            document.getElementById('edit_title').value = data.step_title;
            document.getElementById('edit_desc').value = data.step_description || '';
            document.getElementById('edit_duration').value = data.duration_minutes || '';
            document.getElementById('edit_temp').value = data.temperature || '';
            document.getElementById('edit_machine').value = data.machine_used || '';
            document.getElementById('edit_safety').value = data.safety_notes || '';
            document.getElementById('edit_quality').value = data.quality_checkpoints || '';
            document.getElementById('edit_existing_img').value = data.process_image || '';
            
            const imgDiv = document.getElementById('currentImg');
            if (data.process_image) {
                imgDiv.innerHTML = '<small class="text-muted d-block mb-2">Current Image:</small><img src="uploads/process/' + data.process_image + '" style="max-width:200px; border-radius:8px;">';
            } else {
                imgDiv.innerHTML = '<small class="text-muted">No image uploaded</small>';
            }
        }
    </script>
</body>
</html>
<?php $stmt->close(); $conn->close(); ?>