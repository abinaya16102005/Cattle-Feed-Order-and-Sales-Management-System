<?php
// FILE: feedms/delete_manufacturing_photo.php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: admin_login.php?error=unauthorized");
    exit();
}

if (isset($_GET['id'])) {
    $photo_id = intval($_GET['id']);

    // Get photo details
    $sql = "SELECT photo_path FROM ManufacturingPhotos WHERE photo_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $photo_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $photo = $result->fetch_assoc();
       
        // Delete file from server
        if (file_exists($photo['photo_path'])) {
            unlink($photo['photo_path']);
        }

        // Soft delete - mark as inactive instead of deleting from database
        $delete_sql = "UPDATE ManufacturingPhotos SET is_active = 0 WHERE photo_id = ?";
        $delete_stmt = $conn->prepare($delete_sql);
        $delete_stmt->bind_param("i", $photo_id);
       
        if ($delete_stmt->execute()) {
            $delete_stmt->close();
            $stmt->close();
            $conn->close();
            header("Location: manage_manufacturing_photos.php?success=deleted");
            exit();
        }
    }

    $stmt->close();
    $conn->close();
    header("Location: manage_manufacturing_photos.php?error=delete_failed");
    exit();
} else {
    header("Location: manage_manufacturing_photos.php");
    exit();
}
?>