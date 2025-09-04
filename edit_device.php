<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get POST data and sanitize
    $device_id = intval($_POST['device_id']);
    $name = trim($_POST['name']);
    $board_id = trim($_POST['board_id']);
    $ip_address = trim($_POST['ip_address']);

    // Validate required fields
    if (empty($device_id) || empty($board_id) || empty($ip_address)) {
        die('Missing required fields.');
    }

    // Prepare image upload variables
    $upload_dir = __DIR__ . '/uploads/';
    $image_name = null;

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $tmp_name = $_FILES['image']['tmp_name'];
        $original_name = basename($_FILES['image']['name']);
        $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

        // Validate extension
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($ext, $allowed_exts)) {
            die('Invalid image format. Allowed: ' . implode(', ', $allowed_exts));
        }

        // Create unique file name
        $image_name = uniqid('device_', true) . '.' . $ext;

        // Move uploaded file
        if (!move_uploaded_file($tmp_name, $upload_dir . $image_name)) {
            die('Failed to upload image.');
        }
    }

    // If new image uploaded, update image column, otherwise keep old image
    if ($image_name) {
        // Update all fields including image
        $sql = "UPDATE iot_devices SET name = ?, board_id = ?, ip_address = ?, image = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssssi', $name, $board_id, $ip_address, $image_name, $device_id);
    } else {
        // Update fields except image
        $sql = "UPDATE iot_devices SET name = ?, board_id = ?, ip_address = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('sssi', $name, $board_id, $ip_address, $device_id);
    }

    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        header('Location: device_dashboard.php?msg=Device+updated+successfully');
        exit;
    } else {
        die('Error updating device: ' . $conn->error);
    }
} else {
    die('Invalid request method.');
}
