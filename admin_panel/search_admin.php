<?php
header("Content-Type: application/json");

error_reporting(E_ALL);
ini_set("display_errors", 1);

require "config.php"; // includes $pdo

$query = $_GET["query"] ?? "";

if (trim($query) === "") {
    echo json_encode([]);
    exit;
}

$search = "%$query%";
$results = [];

/* --------------------------
   PATIENT SEARCH
---------------------------- */
$stmt = $pdo->prepare("
    SELECT patient_id, name, address
    FROM Patient
    WHERE name LIKE ? OR address LIKE ?
");
$stmt->execute([$search, $search]);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $results[] = [
        "category"    => "Patient",
        "title"       => $row["name"],
        "description" => "Address: " . $row["address"],
        "link"        => "patients.php?view=" . $row["patient_id"]
    ];
}

/* --------------------------
   STAFF SEARCH
---------------------------- */
$stmt = $pdo->prepare("
    SELECT staff_id, name
    FROM staff
    WHERE name LIKE ?
");
$stmt->execute([$search]);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $results[] = [
        "category"    => "Staff",
        "title"       => $row["name"],
        "description" => "Staff ID: " . $row["staff_id"],
        "link"        => "staff.php?view=" . $row["staff_id"]
    ];
}

/* --------------------------
   APPOINTMENT SEARCH
---------------------------- */
$stmt = $pdo->prepare("
    SELECT a.appointment_id, a.date, a.time, p.name AS patient_name, s.name AS staff_name
    FROM Appointment a
    LEFT JOIN Patient p ON a.patient_id = p.patient_id
    LEFT JOIN staff s ON a.staff_id = s.staff_id
    WHERE a.date LIKE ? OR a.time LIKE ? OR p.name LIKE ? OR s.name LIKE ?
");
$stmt->execute([$search, $search, $search, $search]);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $results[] = [
        "category"    => "Appointment",
        "title"       => "Appointment #" . $row["appointment_id"],
        "description" => "Patient: {$row['patient_name']} | Staff: {$row['staff_name']} | {$row['date']} at {$row['time']}",
        "link"        => "appointments.php?view=" . $row["appointment_id"]
    ];
}

/* --------------------------
   INVENTORY SEARCH
---------------------------- */
$stmt = $pdo->prepare("
    SELECT medicine_name, stock_quantity
    FROM Medical_Inventory
    WHERE medicine_name LIKE ?
");
$stmt->execute([$search]);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $results[] = [
        "category"    => "Inventory",
        "title"       => $row["medicine_name"],
        "description" => "Stock: " . $row["stock_quantity"],
        "link"        => "inventory.php?item=" . urlencode($row["medicine_name"])
    ];
}

/* --------------------------
   MEDICAL RECORD SEARCH
---------------------------- */
$stmt = $pdo->prepare("
    SELECT r.*, 
           p.name AS patient_name,
           s.name AS worker_name
    FROM MedicalRecord r
    LEFT JOIN Patient p ON r.patient_id = p.patient_id
    LEFT JOIN staff s ON r.worker_id = s.staff_id
    WHERE 
        p.name LIKE ? OR
        s.name LIKE ? OR
        r.visit_type LIKE ? OR
        r.visit_date LIKE ? OR
        r.diagnosis LIKE ? OR
        r.treatment LIKE ? OR
        r.notes LIKE ?
");
$stmt->execute([$search, $search, $search, $search, $search, $search, $search]);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {

    $desc = "Patient: {$row['patient_name']} | Worker: {$row['worker_name']} | {$row['visit_date']}";

    $results[] = [
        "category"    => "Medical Record",
        "title"       => "Record #" . $row["record_id"],
        "description" => $desc,
        "link"        => "records.php?view=" . $row["record_id"]
    ];
}

echo json_encode($results);
exit;
?>
