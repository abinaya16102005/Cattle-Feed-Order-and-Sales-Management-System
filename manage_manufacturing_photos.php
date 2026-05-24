<?php
// FILE: feedms/manage_manufacturing_photos.php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['username'] ?? 'Admin';
$admin_role = $_SESSION['admin_role'] ?? 'Staff';

// Get all manufacturing photos
$photos_sql = "SELECT mp.*, a.email as uploader_email
               FROM ManufacturingPhotos mp
               LEFT JOIN Admin a ON mp.uploaded_by = a.ad_id
               WHERE mp.is_active = 1
               ORDER BY mp.display_order, mp.step_number";
$photos = $conn->query($photos_sql);

// Handle success/error messages
$message = '';
$message_type = '';
if (isset($_GET['success'])) {
    switch($_GET['success']) {
        case 'uploaded':
            $message = 'Photo uploaded successfully!';
            $message_type = 'success';
            break;
        case 'deleted':
            $message = 'Photo deleted successfully!';
            $message_type = 'success';
            break;
        case 'updated':
            $message = 'Photo updated successfully!';
            $message_type = 'success';
            break;
    }
}
if (isset($_GET['error'])) {
    switch($_GET['error']) {
        case 'upload_failed':
            $message = 'Failed to upload photo. Please try again.';
            $message_type = 'danger';
            break;
        case 'invalid_file':
            $message = 'Invalid file type. Only JPG, JPEG, PNG allowed.';
            $message_type = 'danger';
            break;
        case 'file_too_large':
            $message = 'File size too large. Maximum 5MB allowed.';
            $message_type = 'danger';
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Manufacturing Photos - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
   
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }

        .page-header {
            background: linear-gradient(135deg, #dc3545 0%, #b02a37 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 40px;
            box-shadow: 0 5px 20px rgba(220, 53, 69, 0.3);
        }

        .content-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .photo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .photo-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .photo-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 8px 25px rgba(220, 53, 69, 0.2);
            border-color: #dc3545;
        }

        .photo-card img {
            width: 100%;
            height: 220px;
            object-fit: cover;
        }

        .photo-card-body {
            padding: 20px;
        }

        .step-badge {
            background: linear-gradient(135deg, #dc3545, #b02a37);
            color: white;
            padding: 6px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.85rem;
            display: inline-block;
            margin-bottom: 10px;
        }

        .upload-zone {
            border: 3px dashed #dc3545;
            border-radius: 20px;
            padding: 60px 30px;
            text-align: center;
            background: linear-gradient(135deg, rgba(220, 53, 69, 0.05), rgba(176, 42, 55, 0.05));
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .upload-zone:hover {
            background: linear-gradient(135deg, rgba(220, 53, 69, 0.1), rgba(176, 42, 55, 0.1));
            border-color: #b02a37;
        }

        .upload-zone i {
            font-size: 4rem;
            color: #dc3545;
            margin-bottom: 20px;
        }

        .btn-admin {
            background: linear-gradient(135deg, #dc3545, #b02a37);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 12px;
            font-weight: 700;
            transition: all 0.3s ease;
        }

        .btn-admin:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(220, 53, 69, 0.4);
            color: white;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .action-buttons button {
            flex: 1;
            padding: 8px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .preview-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: 10px;
            margin-top: 15px;
        }

        .modal-header {
            background: linear-gradient(135deg, #dc3545, #b02a37);
            color: white;
            border-radius: 20px 20px 0 0;
        }

        .form-label {
            font-weight: 700;
            color: #212529;
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
        }

        .form-control:focus, .form-select:focus {
            border-color: #dc3545;
            box-shadow: 0 0 0 0.25rem rgba(220, 53, 69, 0.15);
        }

        .navbar {
            background: white !important;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.05);
        }

        .empty-state {
            text-align: center;
            padding: 80px 20px;
        }

        .empty-state i {
            font-size: 5rem;
            color: #e9ecef;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="admin_home.php" style="color: #dc3545; font-size: 1.5rem;">
                <i class="fas fa-shield-alt me-2"></i> SENGAM FEEDS Admin
            </a>
            <div>
                <a href="admin_home.php" class="btn btn-outline-danger me-2">
                    <i class="fas fa-arrow-left me-2"></i> Dashboard
                </a>
                <a href="logout.php" class="btn btn-danger">
                    <i class="fas fa-sign-out-alt me-2"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <h1 class="display-5 fw-bold mb-2">
                <i class="fas fa-camera me-3"></i>Manufacturing Process Photos
            </h1>
            <p class="lead mb-0">Upload and manage photos that customers will see during product details</p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container mb-5">
       
        <!-- Alert Messages -->
        <?php if ($message): ?>
        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
            <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?> me-2"></i>
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Upload Section -->
        <div class="content-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="fw-bold mb-0">
                    <i class="fas fa-cloud-upload-alt me-2"></i>Upload New Photo
                </h3>
                <button class="btn btn-admin" data-bs-toggle="modal" data-bs-target="#uploadModal">
                    <i class="fas fa-plus me-2"></i>Add New Photo
                </button>
            </div>

            <div class="upload-zone" onclick="document.getElementById('uploadModal').click();" data-bs-toggle="modal" data-bs-target="#uploadModal">
                <i class="fas fa-cloud-upload-alt"></i>
                <h4 class="fw-bold mb-2">Click to Upload Manufacturing Photo</h4>
                <p class="text-muted mb-0">Supported formats: JPG, JPEG, PNG (Max 5MB)</p>
            </div>
        </div>

        <!-- Existing Photos -->
        <div class="content-card">
            <h3 class="fw-bold mb-4">
                <i class="fas fa-images me-2"></i>Current Manufacturing Photos
            </h3>

            <?php if ($photos->num_rows > 0): ?>
            <div class="photo-grid">
                <?php while ($photo = $photos->fetch_assoc()): ?>
                <div class="photo-card">
                    <?php
                    $image_path = $photo['photo_path'];
                    if (!file_exists($image_path)) {
                        $image_path = 'images/placeholder.jpg';
                    }
                    ?>
                    <img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($photo['step_name']); ?>">
                    <div class="photo-card-body">
                        <span class="step-badge">Step <?php echo $photo['step_number']; ?></span>
                        <h5 class="fw-bold mt-2 mb-2"><?php echo htmlspecialchars($photo['step_name']); ?></h5>
                        <p class="text-muted small mb-3"><?php echo htmlspecialchars($photo['description']); ?></p>
                        <div class="action-buttons">
                            <button class="btn btn-sm btn-primary" onclick="editPhoto(<?php echo $photo['photo_id']; ?>)">
                                <i class="fas fa-edit me-1"></i>Edit
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="deletePhoto(<?php echo $photo['photo_id']; ?>)">
                                <i class="fas fa-trash me-1"></i>Delete
                            </button>
                        </div>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-clock me-1"></i>
                            <?php echo date('M d, Y', strtotime($photo['upload_date'])); ?>
                        </small>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-image"></i>
                <h4 class="fw-bold text-muted mb-3">No Photos Uploaded Yet</h4>
                <p class="text-muted mb-4">Start by uploading your first manufacturing process photo</p>
                <button class="btn btn-admin" data-bs-toggle="modal" data-bs-target="#uploadModal">
                    <i class="fas fa-plus me-2"></i>Upload First Photo
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Upload Modal -->
    <div class="modal fade" id="uploadModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content" style="border-radius: 20px; overflow: hidden;">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-upload me-2"></i>Upload Manufacturing Photo
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form action="upload_manufacturing_photo.php" method="POST" enctype="multipart/form-data" id="uploadForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-list-ol me-2"></i>Step Number
                                </label>
                                <select class="form-select" name="step_number" required>
                                    <option value="">Select Step</option>
                                    <option value="1">Step 1 - Raw Material Selection</option>
                                    <option value="2">Step 2 - Laboratory Testing</option>
                                    <option value="3">Step 3 - Cleaning & Grading</option>
                                    <option value="4">Step 4 - Grinding Process</option>
                                    <option value="5">Step 5 - Weighing & Batching</option>
                                    <option value="6">Step 6 - Mixing Process</option>
                                    <option value="7">Step 7 - Pelleting Machine</option>
                                    <option value="8">Step 8 - Cooling System</option>
                                    <option value="9">Step 9 - Screening & Quality Check</option>
                                    <option value="10">Step 10 - Packing Unit</option>
                                    <option value="11">Step 11 - Quality Control Lab</option>
                                    <option value="12">Step 12 - Storage Warehouse</option>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-heading me-2"></i>Step Name
                                </label>
                                <input type="text" class="form-control" name="step_name" placeholder="e.g., Grinding Process" required>
                            </div>

                            <div class="col-12 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-align-left me-2"></i>Description
                                </label>
                                <textarea class="form-control" name="description" rows="3" placeholder="Describe what this photo shows..." required></textarea>
                            </div>

                            <div class="col-12 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-image me-2"></i>Photo Upload
                                </label>
                                <input type="file" class="form-control" name="photo" accept="image/jpeg,image/jpg,image/png" required onchange="previewImage(this)">
                                <small class="text-muted">Accepted: JPG, JPEG, PNG | Max size: 5MB</small>
                            </div>

                            <div class="col-12 mb-3">
                                <img id="imagePreview" class="preview-image" style="display: none;">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="fas fa-sort me-2"></i>Display Order
                                </label>
                                <input type="number" class="form-control" name="display_order" value="0" min="0" max="100">
                                <small class="text-muted">Lower numbers appear first</small>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-admin w-100">
                                <i class="fas fa-cloud-upload-alt me-2"></i>Upload Photo
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Preview image before upload
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Delete photo
        function deletePhoto(photoId) {
            if (confirm('Are you sure you want to delete this photo?')) {
                window.location.href = 'delete_manufacturing_photo.php?id=' + photoId;
            }
        }

        // Edit photo (can be expanded)
        function editPhoto(photoId) {
            alert('Edit functionality coming soon! Photo ID: ' + photoId);
            // You can implement edit modal here
        }

        // Auto-dismiss alerts
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>
<?php $conn->close(); ?>