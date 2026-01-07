<?php
include 'connection.php';
session_start();
date_default_timezone_set('Asia/Manila');

// CHECK: User must be logged in
if (empty($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit;
}

$user_id = intval($_SESSION['user_id']);

// CHECK: User must have a patient profile (load if exists)
$stmt = $conn->prepare("SELECT patient_id, name, address, contact_number FROM patient WHERE user_id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$patient_row = $result->fetch_assoc();
$stmt->close();

if ($patient_row) {
    $_SESSION['patient_id'] = intval($patient_row['patient_id']);
}

// ------------------------------------------
// HANDLE APPOINTMENT SUBMISSION
// ------------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $category = $_POST["category"] ?? '';
    $date = $_POST["date"] ?? '';
    $time = $_POST["time"] ?? '';
    
    // Validate inputs
    if (empty($date) || empty($time)) {
        echo "<script>alert('⚠️ Please select a date and time.'); window.location.href='appointment.php';</script>";
        exit;
    }
    
    // Get the patient_id for THIS logged-in user
    $patient_id = null;
    $stmt = $conn->prepare("SELECT patient_id FROM patient WHERE user_id = ? LIMIT 1");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $patient_id = intval($row['patient_id']);
        $_SESSION['patient_id'] = $patient_id;
    }
    $stmt->close();
    
    if (empty($patient_id)) {
        echo "<script>
            alert('❌ Patient profile not found in the system.\\n\\nPlease ensure your profile is created. Contact the clinic if you need assistance.');
            window.location.href='account.php';
        </script>";
        exit;
    }
    
    $time_sql = date('H:i:s', strtotime($time));
    
    // Prevent booking in the past
    if (strtotime("$date $time_sql") <= time()) {
        echo "<script>alert('⚠️ Cannot book in the past.'); window.location.href='appointment.php';</script>";
        exit;
    }
    
    $staff_id = 1;
    $status = 'Pending';
    
    // Check if THIS USER already has a pending appointment (for rescheduling)
    $stmt = $conn->prepare("SELECT appointment_id, date, time, status FROM appointment WHERE patient_id = ? AND status = 'Pending' ORDER BY date DESC LIMIT 1");
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $existing_user_appointment = $result->fetch_assoc();
    $stmt->close();
    
    if ($existing_user_appointment) {
        // Reschedule the existing pending appointment
        $stmt = $conn->prepare("UPDATE appointment SET date = ?, time = ? WHERE appointment_id = ?");
        $stmt->bind_param("ssi", $date, $time_sql, $existing_user_appointment['appointment_id']);
        $stmt->execute();
        $stmt->close();
        echo "<script>alert('✅ Appointment rescheduled successfully!'); window.location.href='appointment.php';</script>";
        exit;
    }
    
    // Check if this SPECIFIC TIME SLOT is available (not booked by anyone)
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM appointment WHERE date = ? AND time = ?");
    $stmt->bind_param('ss', $date, $time_sql);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    if (intval($row['cnt'] ?? 0) > 0) {
        echo "<script>alert('⚠️ This time slot is already booked. Please choose another time.'); window.location.href='appointment.php';</script>";
        exit;
    }
    
    // Insert new appointment
    $stmt = $conn->prepare("INSERT INTO appointment (patient_id, staff_id, date, time, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $patient_id, $staff_id, $date, $time_sql, $status);
    if ($stmt->execute()) {
        echo "<script>alert('✅ Appointment booked successfully! Status: Pending'); window.location.href='appointment.php';</script>";
    } else {
        echo "<script>alert('❌ Error booking appointment. Please try again.'); window.location.href='appointment.php';</script>";
    }
    $stmt->close();
    exit;
}

// ------------------------------------------
// AJAX HANDLER FOR AVAILABLE TIMES
// ------------------------------------------
if (isset($_GET['action']) && $_GET['action'] === 'get_available_times') {
    $date = $_GET['date'] ?? date('Y-m-d');
    // Validate date format
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false) {
        echo json_encode([]);
        exit;
    }
    $all_slots = ["08:00:00","09:00:00","10:00:00","11:00:00","12:00:00","13:30:00","14:30:00","15:30:00","16:30:00","17:30:00"];
    $stmt = $conn->prepare("SELECT time FROM appointment WHERE date = ?");
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $result = $stmt->get_result();
    $booked = [];
    while ($row = $result->fetch_assoc()) {
        $booked[] = $row['time'];
    }
    $stmt->close();
    $current_time = time();
    $is_today = ($date === date('Y-m-d'));
    $time_slots = [];
    foreach ($all_slots as $slot) {
        $slot_time = strtotime("$date $slot");
        $is_past = $is_today && ($slot_time <= $current_time); // <= for exact second precision
        $is_booked = in_array($slot, $booked);
        $time_slots[] = [
            'time' => date("h:i:sa", strtotime($slot)),
            'value' => $slot,
            'available' => !$is_past && !$is_booked
        ];
    }
    echo json_encode($time_slots);
    exit;
}

// ------------------------------------------
// FETCH USER'S APPOINTMENTS FOR STATUS DISPLAY
// ------------------------------------------
$patient_id = $_SESSION['patient_id'] ?? null;
if (!$patient_id && !empty($_SESSION['user_id'])) {
    $user_id = intval($_SESSION['user_id']);
    $stmt = $conn->prepare("SELECT patient_id FROM patient WHERE user_id = ? LIMIT 1");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) $patient_id = intval($row['patient_id']);
    $stmt->close();
}
$appointments = [];
if ($patient_id) {
    $stmt = $conn->prepare("SELECT appointment_id, date, time, status FROM appointment WHERE patient_id = ? ORDER BY date DESC, time DESC");
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $appointments[] = $row;
    }
    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Barangay Health Center Appointment</title>
    <link rel="stylesheet" href="Homepage_style.css">
    <link rel="stylesheet" href="Category_style.css">
    <link rel="stylesheet" href="Calandar_Time_style.css">
    <link rel="stylesheet" href="appointment_style.css">
    <link rel="stylesheet" href="notification_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>


<header>
    <div class="headertop">
        <div class="brand">
            <a href="Homepage.php"><img src="Asset/Img/Logo.png" alt="Logo" class="logo"></a>
            <div class="title"><h1>FULL NAME OF THE BARANGAY CENTER</h1></div>
        </div>
        <div class="item4">
            <nav class="navbar">
                <a href="Homepage.php">Health Services</a>
                <a href="About_Contact.php#about">About Us</a>
                <a href="Appointment.php">Appointment</a>
                <a href="About_Contact.php#contact">Contact Us</a>
            </nav>
            <!-- Notification Icon -->
            <div class="notification-icon" id="notification-icon">
                <i class="fa-solid fa-bell"></i>
                <span class="badge" id="notification-badge">0</span> <!-- Update dynamically via JS/AJAX -->
            </div>
            <!-- Burger Icon -->
            <div class="burger"><i class="fa-solid fa-bars"></i>
                <!-- Mobile / Desktop Menu -->
                <div class="mobile-menu">
                    <!-- Desktop Profile + Logout -->
                    <div class="desktop-menu-items">
                        <a href="Account.php">My Profile</a>
                        <a href="../login/logout.php">Logout</a>
                    </div>

                    <!-- Mobile Menu Items -->
                    <div class="mobile-menu-items">
                        <a href="Homepage.php">Health Services</a>
                        <a href="About_Contact.php#about">About Us</a>
                        <a href="Appointment.php" id="appointment-link-mobile">Appointment</a>
                        <a href="About_Contact.php#contact">Contact Us</a>
                        <a href="Account.php">My Profile</a>
                        <a href="../login/logout.php">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Include the Notification Modal -->
<?php include 'Notification.php'; ?>

<br><br>

<!-- PROFILE STATUS CHECK -->
<div style="max-width: 1200px; margin: 0 auto; padding: 0 20px;">
    <?php if ($patient_row): ?>
        <div style="background-color: #d4edda; border: 1px solid #c3e6cb; border-radius: 8px; padding: 15px; margin-bottom: 20px; color: #155724;">
            <strong>✅ Profile Complete:</strong> Your profile is saved in the system. You can book appointments.
        </div>
    <?php else: ?>
        <div style="background-color: #f8d7da; border: 1px solid #f5c6cb; border-radius: 8px; padding: 15px; margin-bottom: 20px; color: #721c24;">
            <strong>⚠️ Profile Not Found:</strong> Please complete your profile in the <a href="account.php" style="color: #721c24; text-decoration: underline;"><strong>Account Settings</strong></a> before booking an appointment.
        </div>
    <?php endif; ?>
</div>

<form method="POST" id="appointmentForm">
    <div class="grid-content">
        <div class="grid-item item-container3">
            <?php include __DIR__ . '/Category_appointment.php'; ?>
            <!-- New div for date and time session -->
            <div class="date-time-session">
                <label for="date-input">Select Date:</label>
                <input type="date" id="date-input" name="date" min="<?php echo date('Y-m-d'); ?>" required>
                <label for="time-select">Select Time:</label>
                <select id="time-select" name="time" required>
                    <option value="">-- Please select a date first --</option>
                </select>
            </div>
            <button type="submit" class="submit-btn">Submit Appointment</button>
        </div>
    </div>
</form>

<!-- UI Component: Display Appointment Statuses -->
<?php if ($patient_id && !empty($appointments)): ?>
    <div class="appointment-status">
        <h2>My Appointments</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($appointments as $appt): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($appt['date']); ?></td>
                        <td><?php echo date('h:i:sa', strtotime($appt['time'])); ?></td>
                        <td><?php echo htmlspecialchars($appt['status']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php elseif ($patient_id): ?>
    <div class="appointment-status">
        <h2>My Appointments</h2>
        <p>No appointments found.</p>
    </div>
<?php endif; ?>

<script>
// Burger menu toggle
document.addEventListener('DOMContentLoaded', function () {
    const burger = document.querySelector('.burger');
    const mobileMenu = document.querySelector('.mobile-menu');
    const modal = document.getElementById('notificationModal');
    const bellIcon = document.getElementById('notification-icon');
    const closeBtn = document.querySelector('.modal .close');

    const toggleMenu = function(e) {
        e.stopPropagation();
        mobileMenu.style.display = mobileMenu.style.display === 'flex' ? 'none' : 'flex';
    };

    // Add click event for both mobile AND desktop
    burger.addEventListener('click', toggleMenu);

    // Close menu if clicked outside
    document.addEventListener('click', function(e){
        if (!burger.contains(e.target) && !mobileMenu.contains(e.target)) {
            mobileMenu.style.display = 'none';
        }
    });

    if (bellIcon && modal && closeBtn) {
        // Open modal on bell click
        bellIcon.addEventListener('click', function() {
            modal.style.display = 'block';
            // TODO: Fetch notifications via AJAX and populate #notification-list
            // Example: fetch('/api/notifications.php?user=' + '<?php echo $_SESSION["username"]; ?>')
            // .then(response => response.json())
            // .then(data => {
            //     // Populate list and update badge
            //     document.getElementById('notification-badge').textContent = data.length;
            // });
        });

        // Close modal on close button
        closeBtn.addEventListener('click', function() {
            modal.style.display = 'none';
        });

        // Close modal if clicked outside
        window.addEventListener('click', function(event) {
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });

        // Optional: Auto-show modal on load if notifications exist (requires backend check)
        // For now, it's click-based. Add PHP/JS to check on load if needed.
    }

    // Dynamic time slots
    const dateInput = document.getElementById('date-input');
    const timeSelect = document.getElementById('time-select');

    function updateTimes() {
        const date = dateInput.value;
        if (!date) {
            timeSelect.innerHTML = '<option value="">-- Please select a date --</option>';
            return;
        }
        fetch(`appointment.php?action=get_available_times&date=${encodeURIComponent(date)}`)
            .then(res => {
                if (!res.ok) {
                    throw new Error('Network response was not ok ' + res.statusText);
                }
                return res.json();
            })
            .then(slots => {
                timeSelect.innerHTML = '';
                const defaultOption = document.createElement('option');
                defaultOption.value = '';
                defaultOption.text = '-- Select a time --';
                timeSelect.add(defaultOption);
                let hasAvailable = false;
                slots.forEach(slot => {
                    if (slot.available) {
                        hasAvailable = true;
                        const option = document.createElement('option');
                        option.value = slot.value;
                        option.text = slot.time;
                        timeSelect.add(option);
                    }
                });
                if (!hasAvailable) {
                    const noOption = document.createElement('option');
                    noOption.value = '';
                    noOption.text = '-- No available times --';
                    timeSelect.add(noOption);
                }
            })
            .catch(error => {
                console.error('Error fetching times:', error);
                timeSelect.innerHTML = '<option value="">-- Error loading times --</option>';
            });
    }

    dateInput.addEventListener('change', updateTimes);
    // Initial load if date is pre-set
    if (dateInput.value) updateTimes();
});
</script>

</body>
</html>