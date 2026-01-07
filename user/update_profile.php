<?php
session_start();
include 'connection.php';

header('Content-Type: application/json');

if (empty($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Get action and validate
$action = isset($_POST['action']) ? trim($_POST['action']) : '';
if ($action !== 'update_profile') {
    echo json_encode(['success' => false, 'message' => 'Invalid action: ' . $action]);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$dob = isset($_POST['dob']) ? trim($_POST['dob']) : '';
$address = isset($_POST['address']) ? trim($_POST['address']) : '';
$contact = isset($_POST['contact']) ? trim($_POST['contact']) : '';

// Validate inputs
if (empty($name) || empty($dob) || empty($address) || empty($contact)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields: name=' . $name . ', dob=' . $dob . ', address=' . $address . ', contact=' . $contact]);
    exit;
}

// Check if patient record exists, if not create it
$stmt = $conn->prepare("SELECT patient_id FROM patient WHERE user_id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$patient_row = $result->fetch_assoc();
$stmt->close();

if ($patient_row) {
    // Update existing patient record
    $stmt = $conn->prepare("UPDATE patient SET name = ?, Date_of_Birth = ?, address = ?, contact_number = ? WHERE user_id = ?");
    $stmt->bind_param('ssssi', $name, $dob, $address, $contact, $user_id);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Update failed: ' . $stmt->error]);
    }
    $stmt->close();
} else {
    // Create new patient record
    $stmt = $conn->prepare("INSERT INTO patient (user_id, name, Date_of_Birth, address, contact_number) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('issss', $user_id, $name, $dob, $address, $contact);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Profile created successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Creation failed: ' . $stmt->error]);
    }
    $stmt->close();
}
?>
