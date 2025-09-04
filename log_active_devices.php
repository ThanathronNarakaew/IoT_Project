<?php
require 'config.php';

function isDeviceOnline($ip)
{
    $url = "http://$ip/data"; // or another endpoint
    $context = stream_context_create(['http' => ['timeout' => 1]]);
    return @file_get_contents($url, false, $context) !== false;
}

// Fetch all devices
$sql = "SELECT ip_address FROM iot_devices";
$result = $conn->query($sql);

$onlineCount = 0;

while ($row = $result->fetch_assoc()) {
    if (isDeviceOnline($row['ip_address'])) {
        $onlineCount++;
    }
}

// Insert count with current timestamp
$stmt = $conn->prepare("INSERT INTO device_status_logs (timestamp, online_count) VALUES (NOW(), ?)");
$stmt->bind_param("i", $onlineCount);
$stmt->execute();
$stmt->close();

echo "Logged $onlineCount active devices.";
?>
