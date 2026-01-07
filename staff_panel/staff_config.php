<?php
// staff_config.php - Configuration for staff panel

// ----------------------------------------------
// DATABASE CONFIG
// ----------------------------------------------
$dbHost = "localhost";
$dbName = "medical_center_db";
$dbUser = "root";
$dbPass = "";

try {
    $pdo = new PDO(
        "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (Exception $e) {
    die("DB Connection failed: " . htmlspecialchars($e->getMessage()));
}


// ----------------------------------------------
// SESSION + STAFF AUTH CHECK
// ----------------------------------------------
session_start();

/*
    Your login system should set:
    $_SESSION['user_id'];
    $_SESSION['role'];  // 'Resident', 'staff', 'admin'
*/

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'staff') {
    header('Location: login.php');
    exit;
}


// ----------------------------------------------
// FETCH CURRENT STAFF RECORD
// ----------------------------------------------
$stmt = $pdo->prepare("SELECT * FROM staff WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$currentStaff = $stmt->fetch();

if (!$currentStaff) {
    session_destroy();
    header("Location: login.php");
    exit;
}


// ----------------------------------------------
// HELPER FUNCTIONS
// ----------------------------------------------
function h($s) {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

function flash($msg = null) {
    if ($msg === null) {
        if (!empty($_SESSION['flash'])) {
            $m = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $m;
        }
        return null;
    }
    $_SESSION['flash'] = $msg;
}


// ----------------------------------------------
// ACTIVITY LOGGING
// ----------------------------------------------
function logActivity($pdo, $user_id, $username, $action, $module, $details = '') {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_log (user_id, username, action, module, details, timestamp)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$user_id, $username, $action, $module, $details]);
    } catch (Exception $e) {
        error_log("Activity log error: " . $e->getMessage());
    }
}


// ----------------------------------------------
// LOAD PATIENT LISTS FOR DROPDOWNS
// ----------------------------------------------
$allPatients = $pdo->query("
    SELECT patient_id, name 
    FROM Patient 
    ORDER BY name 
    LIMIT 500
")->fetchAll();

?>
