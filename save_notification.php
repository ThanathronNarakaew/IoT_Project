<?php
require 'config.php';

$action = $_POST['action'] ?? '';
$water_id = $_POST['water_id'] ?? null;
$board_id = $_POST['board_id'] ?? null;
$water_amount_ml = $_POST['water_amount_ml'] ?? null; // <-- new field

if ($action === "start") {
    // Build message including ml if provided
    $message = "Adjustment started";

    $stmt = $conn->prepare("
        INSERT INTO notifications (type, water_id, board_id, message, water_amount_ml)
        VALUES ('start', ?, ?, ?, ?)
    ");
    $stmt->bind_param("issi", $water_id, $board_id, $message, $water_amount_ml);
// ↑ int, string, string, int

    $stmt->execute();
    $stmt->close();

    echo "start saved";

} elseif ($action === "stop") {
    $stmt = $conn->prepare("
        INSERT INTO notifications (type, message)
        VALUES ('stop', 'Adjustment stopped')
    ");
    $stmt->execute();
    $stmt->close();

    echo "stop saved";
}
?>
