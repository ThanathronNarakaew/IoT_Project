<?php
require 'config.php';

function isDeviceOnline($ip) {
    $url = "http://$ip/data";
    $context = stream_context_create(['http' => ['timeout' => 1]]);
    $result = @file_get_contents($url, false, $context);
    return $result !== false;
}

$sql = "SELECT ip_address FROM iot_devices";
$result = $conn->query($sql);

$onlineCount = 0;
while ($row = $result->fetch_assoc()) {
    if (isDeviceOnline($row['ip_address'])) {
        $onlineCount++;
    }
}

$stmt = $conn->prepare("INSERT INTO device_status_logs (online_count) VALUES (?)");
$stmt->bind_param("i", $onlineCount);
$stmt->execute();
$stmt->close();

echo "Logged online devices: $onlineCount";
?>
