<?php
require 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_name = trim($_POST['name']);
    $image_name = null;

    // Handle image upload
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
        $image_name = uniqid("user_", true) . '.' . strtolower($ext);
        $upload_dir = 'uploads/';
        move_uploaded_file($_FILES['profile_pic']['tmp_name'], $upload_dir . $image_name);
    }

    // Build update query
    if ($image_name && $new_name) {
        $stmt = $conn->prepare("UPDATE users SET username=?, profile_pic=? WHERE id=?");
        $stmt->bind_param("ssi", $new_name, $image_name, $user_id);
        $_SESSION['username'] = $new_name;
    } elseif ($new_name) {
        $stmt = $conn->prepare("UPDATE users SET username=? WHERE id=?");
        $stmt->bind_param("si", $new_name, $user_id);
        $_SESSION['username'] = $new_name;
    } elseif ($image_name) {
        $stmt = $conn->prepare("UPDATE users SET profile_pic=? WHERE id=?");
        $stmt->bind_param("si", $image_name, $user_id);
    }

    if (isset($stmt)) {
        $stmt->execute();
        $stmt->close();
    }

    header("Location: welcome.php");
    exit;
}
?>
