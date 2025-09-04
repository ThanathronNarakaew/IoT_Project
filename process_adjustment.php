<?php
require 'config.php';

// Set a default response type
header('Content-Type: application/json');

// 1. Get and validate POST data
$board_id = $_POST['board_id'] ?? null;
$water_id = $_POST['water_id'] ?? null;

if (!$board_id || !$water_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing board_id or water_id.']);
    exit;
}

try {
    // 2. Fetch all necessary data from the database in one go for efficiency
    
    // Get Target Water Data
    $stmt = $conn->prepare("SELECT ph, tds, turbidity, ec FROM water_data WHERE id = ?");
    $stmt->bind_param("i", $water_id);
    $stmt->execute();
    $target_data = $stmt->get_result()->fetch_assoc();

    // Get the Latest Sensor Log for the device
    $stmt = $conn->prepare("SELECT ph, tds, turbidity, ec FROM sensor_log WHERE device = ? ORDER BY timestamp DESC LIMIT 1");
    $stmt->bind_param("s", $board_id);
    $stmt->execute();
    $current_data = $stmt->get_result()->fetch_assoc();

    // Get the IP Address of the IoT device
    $stmt = $conn->prepare("SELECT ip_address FROM iot_devices WHERE board_id = ?");
    $stmt->bind_param("s", $board_id);
    $stmt->execute();
    $device = $stmt->get_result()->fetch_assoc();

    // 3. Check if we found all the required data
    if (!$target_data || !$current_data || !$device || empty($device['ip_address'])) {
        throw new Exception('Could not retrieve all required data. Check if the device has an IP, a sensor log, and if the water profile exists.');
    }

    $ip_address = $device['ip_address'];
    $results = [];

    // 4. Compare current values with target values and send commands
    $parameters = ['ph', 'tds', 'turbidity', 'ec'];
@file_get_contents("http://{$ip_address}/newcycle", false, stream_context_create(['http' => ['timeout' => 2]]));
    foreach ($parameters as $param) {
        $current_value = (float)($current_data[$param] ?? 0);
        $target_value = (float)($target_data[$param] ?? 0);

        // A small threshold to prevent tiny, unnecessary adjustments
        $threshold = 0.1 * $target_value; // e.g., 10% tolerance
        
        // The Arduino's logic handles whether to dose up or down.
        // We just need to send the final target value if it's outside the tolerance range.
        if (abs($current_value - $target_value) > $threshold) {
            
            $url = "http://{$ip_address}/adjust?param={$param}&target={$target_value}";

            // Use file_get_contents with a timeout for sending the command
            $context = stream_context_create(['http' => ['timeout' => 5]]); // 5-second timeout
            $response = @file_get_contents($url, false, $context);
            
            if ($response !== false) {
                $results[$param] = "Command sent to device. Target: {$target_value}. Response: {$response}";
            } else {
                $results[$param] = "Failed to send command for {$param}. The device might be offline.";
            }
        } else {
            $results[$param] = "{$param} value ({$current_value}) is within the target range of {$target_value}. No adjustment needed.";
        }
    }

    // 5. Return a success response with details of the operations
    echo json_encode(['status' => 'success', 'details' => $results]);

} catch (Exception $e) {
    // Return a structured error response
    http_response_code(500); // Internal Server Error
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

$stmt->close();
$conn->close();
?>
