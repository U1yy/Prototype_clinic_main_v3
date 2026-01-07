<?php
// get_notifications.php - Fetch unread notifications for a user
header('Content-Type: application/json');
error_reporting(E_ALL);

session_start();
include 'connection.php'; // Your DB connection file

try {
    $user = $_GET['user'] ?? '';

    if (!$user) {
        http_response_code(400);
        echo json_encode(['error' => 'Username is required']);
        exit;
    }

    // Get patient_id from username
    $patient_id = 0;
    $stmt = $conn->prepare('SELECT p.patient_id FROM patient p 
                          JOIN users u ON p.user_id = u.user_id 
                          WHERE u.username = ? LIMIT 1');
    
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }

    $stmt->bind_param('s', $user);
    
    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }

    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $patient_id = intval($row['patient_id']);
    }
    $stmt->close();

    if (!$patient_id) {
        // No patient found for this user - return empty array (normal case for new users)
        echo json_encode([]);
        exit;
    }

    // Fetch unread notifications for this patient
    $notifications = [];
    
    // Query: Get appointment status notifications
    $stmt = $conn->prepare('
        SELECT 
            a.appointment_id as id,
            a.status,
            a.date as appointment_date,
            a.time as time_slot,
            DATE_FORMAT(a.date, "%Y-%m-%d") as date_sent
        FROM appointment a
        WHERE a.patient_id = ?
        ORDER BY a.date DESC, a.time DESC
        LIMIT 10
    ');

    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }

    $stmt->bind_param('i', $patient_id);

    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }

    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
    $stmt->close();

    // Return notifications as JSON
    echo json_encode($notifications);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
    exit;
}
?>