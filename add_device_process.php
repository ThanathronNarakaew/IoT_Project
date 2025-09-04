<?php
include 'config.php';

$board_id = $_POST['board_id'];
$name = $_POST['name'];
$ip_address = $_POST['ip_address'];
$user_email = $_SESSION['email'];


$image_filename = null;

// Handle file upload
if (isset($_FILES['device_image']) && $_FILES['device_image']['error'] === UPLOAD_ERR_OK) {
    $fileTmpPath = $_FILES['device_image']['tmp_name'];
    $fileName = basename($_FILES['device_image']['name']);
    $fileSize = $_FILES['device_image']['size'];
    $fileType = $_FILES['device_image']['type'];
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    // Allow only specific extensions
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (in_array($fileExt, $allowedExts)) {
        $newFileName = uniqid('device_', true) . '.' . $fileExt;
        $uploadDir = 'uploads/';
        $destPath = $uploadDir . $newFileName;

        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true); // Ensure upload directory exists
        }

        if (move_uploaded_file($fileTmpPath, $destPath)) {
            $image_filename = $newFileName;
        } else {
            echo "❌ Failed to move uploaded file.";
            exit;
        }
    } else {
        echo "❌ Invalid file type.";
        exit;
    }
}

// Insert into database
$sql = "INSERT INTO iot_devices (board_id, name, ip_address, image, user_email) VALUES (?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sssss", $board_id, $name, $ip_address, $image_filename, $user_email);

if ($stmt->execute()) {
    header("Location: welcome.php"); // redirect to dashboard or wherever
    exit;
} else {
    echo "❌ Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
