<?php
require 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['id'];
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $profile_pic = null;

    // Handle profile picture upload
    if (!empty($_FILES['profile_pic']['name'])) {
        $ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
        $filename = 'user_' . uniqid() . '.' . $ext;
        $targetPath = 'uploads/' . $filename;
        move_uploaded_file($_FILES['profile_pic']['tmp_name'], $targetPath);
        $profile_pic = $filename;
    }

    // If password is provided, hash it
    if (!empty($password)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        if ($profile_pic) {
            $stmt = $conn->prepare("UPDATE users SET username=?, email=?, password=?, profile_pic=? WHERE id=?");
            $stmt->bind_param("ssssi", $username, $email, $hashedPassword, $profile_pic, $id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET username=?, email=?, password=? WHERE id=?");
            $stmt->bind_param("sssi", $username, $email, $hashedPassword, $id);
        }
    } else {
        if ($profile_pic) {
            $stmt = $conn->prepare("UPDATE users SET username=?, email=?, profile_pic=? WHERE id=?");
            $stmt->bind_param("sssi", $username, $email, $profile_pic, $id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET username=?, email=? WHERE id=?");
            $stmt->bind_param("ssi", $username, $email, $id);
        }
    }

    $stmt->execute();
    header("Location: user_dashboard.php");
    exit;
}
?>
