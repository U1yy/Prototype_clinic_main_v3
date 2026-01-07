<?php
include 'connection.php';
$data = json_decode(file_get_contents('php://input'), true);
$date = $data['date'] ?? '';

$response = ['unavailable'=>[]];
if ($date) {
    $stmt = $conn->prepare("SELECT time FROM appointment WHERE date=?");
    $stmt->bind_param("s",$date);
    $stmt->execute();
    $res = $stmt->get_result();
    while($row = $res->fetch_assoc()){
        $response['unavailable'][] = $row['time'];
    }
    $stmt->close();
}
header('Content-Type: application/json');
echo json_encode($response);
