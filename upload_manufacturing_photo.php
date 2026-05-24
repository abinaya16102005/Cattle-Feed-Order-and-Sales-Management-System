<?php
// FILE: feedms/upload_manufacturing_photo.php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $admin_id = $_SESSION['user_id'];
    $step_number = intval($_POST['step_number']);
    $step_name = trim($_POST['step_name']);
    $description = trim($_POST['description']);
    $display_order = intval($_POST['display_order']);

    // Validate inputs
    if (empty($step_name) || empty($description) || $step_number < 1 || $step_number > 12) {
        header("Location: manage_manufacturing_photos.php?error=invalid_data");
        exit();
    }

    // Handle file upload
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $file = $_FILES['photo'];
       
        // Validate file type
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
        $file_type = $file['type'];
       
        if (!in_array($file_type, $allowed_types)) {
            header("Location: manage_manufacturing_photos.php?error=invalid_file");
            exit();
        }

        // Validate file size (5MB max)
        $max_size = 5 * 1024 * 1024; // 5MB in bytes
        if ($file['size'] > $max_size) {
            header("Location: manage_manufacturing_photos.php?error=file_too_large");
            exit();
        }

        // Create upload directory if it doesn't exist
        $upload_dir = 'images/manufacturing/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        // Generate unique filename
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $new_filename = 'step_' . $step_number . '_' . time() . '_' . uniqid() . '.' . $file_extension;
        $upload_path = $upload_dir . $new_filename;

        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $upload_path)) {
           
            // Check if photo for this step already exists
            $check_sql = "SELECT photo_id, photo_path FROM ManufacturingPhotos
                         WHERE step_number = ? AND is_active = 1";
            $stmt = $conn->prepare($check_sql);
            $stmt->bind_param("i", $step_number);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                // Update existing photo
                $existing = $result->fetch_assoc();
               
                // Delete old image file
                if (file_exists($existing['photo_path'])) {
                    unlink($existing['photo_path']);
                }

                // Update database
                $update_sql = "UPDATE ManufacturingPhotos
                              SET step_name = ?, photo_path = ?, description = ?,
                                  uploaded_by = ?, upload_date = NOW(), display_order = ?
                              WHERE photo_id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("sssiii", $step_name, $upload_path, $description,
                                        $admin_id, $display_order, $existing['photo_id']);
               
                if ($update_stmt->execute()) {
                    $update_stmt->close();
                    $stmt->close();
                    $conn->close();
                    header("Location: manage_manufacturing_photos.php?success=updated");
                    exit();
                }
            } else {
                // Insert new photo
                $insert_sql = "INSERT INTO ManufacturingPhotos
                              (step_name, step_number, photo_path, description, uploaded_by, display_order)
                              VALUES (?, ?, ?, ?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_sql);
                $insert_stmt->bind_param("sissii", $step_name, $step_number, $upload_path,
                                        $description, $admin_id, $display_order);
               
                if ($insert_stmt->execute()) {
                    $insert_stmt->close();
                    $stmt->close();
                    $conn->close();
                    header("Location: manage_manufacturing_photos.php?success=uploaded");
                    exit();
                }
            }
           
            // If we get here, database operation failed
            // Delete uploaded file
            unlink($upload_path);
            header("Location: manage_manufacturing_photos.php?error=upload_failed");
            exit();
           
        } else {
            header("Location: manage_manufacturing_photos.php?error=upload_failed");
            exit();
        }
    } else {
        header("Location: manage_manufacturing_photos.php?error=no_file");
        exit();
    }
} else {
    header("Location: manage_manufacturing_photos.php");
    exit();
}
?>