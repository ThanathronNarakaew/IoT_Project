<?php
require 'config.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $conn->prepare("INSERT INTO water_data (name, ph, tds, turbidity, ec) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sdddd", $_POST['name'], $_POST['ph'], $_POST['tds'], $_POST['turbidity'], $_POST['ec']);
    $stmt->execute();
    header("Location: adjustinfo.php");
}
?>
