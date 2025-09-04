<?php
require 'config.php';

$q = $_GET['q'] ?? '';

// prepare statement
$stmt = $conn->prepare("SELECT * FROM water_data WHERE name LIKE ? LIMIT 10");
$like = "%$q%";
$stmt->bind_param("s", $like);
$stmt->execute();

$result = $stmt->get_result();
$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

echo json_encode($rows);
?>
