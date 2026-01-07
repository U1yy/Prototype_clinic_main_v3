<?php
// test_notifications.php - Debug script to test notification system
session_start();
include 'connection.php';

echo "<h2>Notification System Diagnostic</h2>";

// 1. Check if session is active
echo "<h3>1. Session Status:</h3>";
if (isset($_SESSION['username'])) {
    echo "✅ Username in session: " . htmlspecialchars($_SESSION['username']) . "<br>";
} else {
    echo "❌ No username in session. Please login first.<br>";
    exit;
}

// 2. Check if user exists in database
echo "<h3>2. User Database Check:</h3>";
$username = $_SESSION['username'];
$stmt = $conn->prepare("SELECT user_id, username FROM users WHERE username = ? LIMIT 1");
$stmt->bind_param('s', $username);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    echo "✅ User found in database: " . htmlspecialchars($row['username']) . " (ID: " . $row['user_id'] . ")<br>";
    $user_id = $row['user_id'];
} else {
    echo "❌ User not found in database<br>";
    exit;
}
$stmt->close();

// 3. Check if patient record exists
echo "<h3>3. Patient Record Check:</h3>";
$stmt = $conn->prepare("SELECT patient_id, user_id FROM patient WHERE user_id = ? LIMIT 1");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    echo "✅ Patient record found: " . $row['patient_id'] . "<br>";
    $patient_id = $row['patient_id'];
} else {
    echo "❌ No patient record found for this user<br>";
    echo "👉 Please complete your profile first (Account.php)<br>";
    exit;
}
$stmt->close();

// 4. Check appointments for this patient
echo "<h3>4. Appointments for Patient:</h3>";
$stmt = $conn->prepare("SELECT appointment_id, date, time, status FROM appointment WHERE patient_id = ? ORDER BY date DESC LIMIT 5");
$stmt->bind_param('i', $patient_id);
$stmt->execute();
$result = $stmt->get_result();
$count = 0;
while ($row = $result->fetch_assoc()) {
    echo "  • Appointment " . $row['appointment_id'] . ": " . $row['date'] . " at " . $row['time'] . " - Status: " . $row['status'] . "<br>";
    $count++;
}
if ($count === 0) {
    echo "❌ No appointments found. Book an appointment first.<br>";
} else {
    echo "✅ Found " . $count . " appointments<br>";
}
$stmt->close();

// 5. Test the get_notifications.php API
echo "<h3>5. API Test (get_notifications.php):</h3>";
$test_url = "get_notifications.php?user=" . urlencode($username);
echo "Testing: " . htmlspecialchars($test_url) . "<br>";
$response = @file_get_contents($test_url);
if ($response === false) {
    echo "❌ Failed to fetch API response<br>";
} else {
    echo "✅ API Response received:<br>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
}

// 6. Summary
echo "<h3>Summary:</h3>";
echo "To verify notifications are working:<br>";
echo "1. Open browser Developer Tools (F12)<br>";
echo "2. Go to Console tab<br>";
echo "3. Look for 'Notifications received:' messages<br>";
echo "4. Check for any error messages<br>";
echo "5. Visit your notification page and click the bell icon<br>";
?>
<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    h2, h3 { color: #333; }
    pre { background: #f5f5f5; padding: 10px; border-radius: 4px; overflow: auto; }
</style>
