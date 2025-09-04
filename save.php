<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "testdb";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Read raw POST once
$rawPost = file_get_contents('php://input');
file_put_contents("debug_log.txt", "Raw POST: ".$rawPost."\n", FILE_APPEND);

$data = json_decode($rawPost, true);

if($data === null) {
    echo json_encode(["status"=>"error","message"=>"No JSON received or invalid JSON"]);
    exit;
}

if(array_key_exists('device',$data) &&
   array_key_exists('timestamp',$data) &&
   array_key_exists('ph',$data) &&
   array_key_exists('tds',$data) &&
   array_key_exists('turbidity',$data) &&
   array_key_exists('ec',$data)){

    $stmt = $conn->prepare("INSERT INTO sensor_log (device, timestamp, ph, tds, turbidity, ec) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssdddd", $data['device'], $data['timestamp'], $data['ph'], $data['tds'], $data['turbidity'], $data['ec']);
    $stmt->execute();
    $stmt->close();

    echo json_encode(["status"=>"success"]);
} else {
    echo json_encode(["status"=>"error","message"=>"Incomplete data"]);
}

$conn->close();
?>
