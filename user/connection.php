<?php
$host = "localhost";
$dbname = "medical_center_db";
$dbUser = "root";
$dbPass = "";

// MySQLi connection
$conn = new mysqli($host, $dbUser, $dbPass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// PDO connection
$dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
} catch (PDOException $e) {
    die("PDO Connection failed: " . $e->getMessage());
}
?>

