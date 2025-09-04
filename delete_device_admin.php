<?php
require 'config.php';

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['device_id'])) {
    $device_id = $_POST['device_id'];

    $stmt = $conn->prepare("DELETE FROM iot_devices WHERE id = ?");
    $stmt->bind_param("i", $device_id);

    if ($stmt->execute()) {
        header("Location: device_dashboard.php");
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
}
$conn->close();
?>
