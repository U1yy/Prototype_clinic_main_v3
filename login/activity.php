<?php
// activity.php
// Reusable logging function for activity_log table

/**
 * Log an activity to activity_log.
 *
 * @param mysqli $conn      mysqli connection
 * @param int    $user_id   user id (must exist in users table)
 * @param string $username  username of the user
 * @param string $action    short action label (e.g. "Login Success")
 * @param string $module    module name (e.g. "Authentication", "Patients")
 * @param string $details   longer details / JSON / diff
 * @return void
 */
function logActivity($conn, $user_id, $username, $action, $module, $details = '') {
    // Only log if user_id is valid
    if (empty($user_id) || !is_int($user_id) || $user_id <= 0) {
        return; // skip logging for unknown users
    }

    // Normalize inputs
    $username = (string) ($username ?? '');
    $action   = (string) ($action ?? '');
    $module   = (string) ($module ?? '');
    $details  = (string) ($details ?? '');

    $stmt = $conn->prepare("
        INSERT INTO activity_log (user_id, username, action, module, details) 
        VALUES (?, ?, ?, ?, ?)
    ");

    if (!$stmt) {
        // Optionally log prepare error to a file
        error_log("logActivity prepare failed: " . $conn->error);
        return;
    }

    $stmt->bind_param("issss", $user_id, $username, $action, $module, $details);
    $stmt->execute();
    $stmt->close();
}
?>
