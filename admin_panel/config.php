<?php
// --------------------------------------------------------
// config.php - Central database configuration & connection
// --------------------------------------------------------

// Database credentials
$dbHost = "localhost";
$dbName = "medical_center_db";
$dbUser = "root";
$dbPass = "";

// -----------------------
// MySQLi connection
// -----------------------
$conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);

if ($conn->connect_error) {
    die("MySQLi Connection Failed: " . $conn->connect_error);
}

// -----------------------
// PDO connection
// -----------------------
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
} catch (PDOException $e) {
    die("PDO Connection Failed: " . $e->getMessage());
}

// -----------------------
// Ensure session is active
// -----------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// -----------------------
// Helper functions
// -----------------------
function h($s) {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

function flash($msg = null) {
    if ($msg === null) {
        if (!empty($_SESSION["flash"])) {
            $m = $_SESSION["flash"];
            unset($_SESSION["flash"]);
            return $m;
        }
        return null;
    }
    $_SESSION["flash"] = $msg;
}

// -----------------------
// Preload dropdown data
// -----------------------
try {
    $allPatients = $pdo->query("SELECT patient_id, name FROM Patient ORDER BY name LIMIT 500")->fetchAll();
    $allStaff = $pdo->query("SELECT staff_id, name FROM staff ORDER BY name LIMIT 500")->fetchAll();
} catch (Exception $e) {
    $allPatients = [];
    $allStaff = [];
}

// Include activity logger
require_once __DIR__ . "/activity.php";
