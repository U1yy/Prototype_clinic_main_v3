<?php
require_once 'staff_config.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'Patient ID required']);
    exit;
}

$patient_id = (int)$_GET['id'];

// Get patient details
$stmt = $pdo->prepare('SELECT * FROM Patient WHERE patient_id = ?');
$stmt->execute([$patient_id]);
$patient = $stmt->fetch();

if (!$patient) {
    echo json_encode(['error' => 'Patient not found']);
    exit;
}

// Calculate age
$dob = new DateTime($patient['Date_of_Birth']);
$today = new DateTime();
$age = $today->diff($dob)->y;

$patient['age'] = $age;

// Get recent medical records
$stmt = $pdo->prepare('
    SELECT * FROM MedicalRecord 
    WHERE patient_id = ? 
    ORDER BY visit_date DESC 
    LIMIT 5
');
$stmt->execute([$patient_id]);
$patient['records'] = $stmt->fetchAll();

echo json_encode($patient);