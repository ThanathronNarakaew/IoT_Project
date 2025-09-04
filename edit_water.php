<?php
require 'config.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $conn->prepare("UPDATE water_data SET name=?, ph=?, tds=?, turbidity=?, ec=? WHERE id=?");
    $stmt->bind_param("sddddi", $_POST['name'], $_POST['ph'], $_POST['tds'], $_POST['turbidity'], $_POST['ec'], $_POST['id']);
    $stmt->execute();
    header("Location: adjustinfo.php");
}
?>
