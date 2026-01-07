<?php
require_once 'staff_config.php';

$pageTitle = 'Appointments';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  
  if (isset($_POST['approve_appointment'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    
    // Update appointment status
    $stmt = $pdo->prepare('UPDATE Appointment SET status = "Approved" WHERE appointment_id = ?');
    $stmt->execute([$appointment_id]);
    
    // Create notification
    $stmt = $pdo->prepare('INSERT INTO Notification (appointment_id, message, date_sent, status) VALUES (?, ?, NOW(), "Unread")');
    $stmt->execute([$appointment_id, 'Your appointment has been approved']);
    
    // Log activity
    logActivity($pdo, $_SESSION['user_id'], $currentStaff['name'], 'Approved', 'Appointments', "Appointment ID: $appointment_id");
    
    flash('Appointment approved and notification sent');
    header('Location: staff_appointments.php');
    exit;
  }

  if (isset($_POST['reject_appointment'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    
    // Update appointment status
    $stmt = $pdo->prepare('UPDATE Appointment SET status = "Rejected" WHERE appointment_id = ?');
    $stmt->execute([$appointment_id]);
    
    // Create notification
    $stmt = $pdo->prepare('INSERT INTO Notification (appointment_id, message, date_sent, status) VALUES (?, ?, NOW(), "Unread")');
    $stmt->execute([$appointment_id, 'Your appointment has been rejected. Please contact us for rescheduling.']);
    
    // Log activity
    logActivity($pdo, $_SESSION['user_id'], $currentStaff['name'], 'Rejected', 'Appointments', "Appointment ID: $appointment_id");
    
    flash('Appointment rejected and notification sent');
    header('Location: staff_appointments.php');
    exit;
  }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<main class="flex-1 p-8">
  <div class="max-w-7xl mx-auto">
    
    <?php if ($m = flash()) : ?>
      <div class="mb-4 p-4 rounded-lg bg-green-50 border border-green-200 text-green-800 flash-message"><?= h($m) ?></div>
    <?php endif; ?>

    <div class="flex items-center justify-between mb-6">
      <div>
        <h2 class="text-2xl font-bold text-gray-800">Appointments</h2>
        <p class="text-gray-600 mt-1">Manage and approve patient appointments</p>
      </div>
    </div>

    <!-- Filter Tabs -->
    <div class="mb-6 flex gap-2">
      <button onclick="filterTable('all')" class="filter-btn active px-4 py-2 rounded-lg bg-green-600 text-white font-medium">
        All
      </button>
      <button onclick="filterTable('Pending')" class="filter-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300">
        Pending
      </button>
      <button onclick="filterTable('Approved')" class="filter-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300">
        Approved
      </button>
      <button onclick="filterTable('Rejected')" class="filter-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300">
        Rejected
      </button>
    </div>

    <div class="bg-white rounded-xl shadow overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <?php 
              $stmt = $pdo->prepare("
                SELECT a.*, p.name as patient_name, p.contact_number 
                FROM Appointment a
                LEFT JOIN Patient p ON a.patient_id = p.patient_id
                WHERE a.staff_id = ?
                ORDER BY a.date DESC, a.time DESC
            ");
            $stmt->execute([$currentStaff['staff_id']]);
            while($r = $stmt->fetch()):
            ?>
              <tr class="hover:bg-gray-50 appointment-row" data-status="<?= h($r['status']) ?>" id="row-<?= $r['appointment_id'] ?>">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= h($r['appointment_id']) ?></td>
                <td class="px-6 py-4">
                  <div class="text-sm font-medium text-gray-900"><?= h($r['patient_name']) ?></div>
                  <div class="text-sm text-gray-500"><?= h($r['contact_number']) ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  <?= date('M d, Y', strtotime($r['date'])) ?>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  <?= date('h:i A', strtotime($r['time'])) ?>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span class="status-badge status-<?= strtolower($r['status']) ?>">
                    <?= h($r['status']) ?>
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                  <?php if ($r['status'] === 'Pending'): ?>
                    <form method="post" class="inline-flex gap-2">
                      <input type="hidden" name="appointment_id" value="<?= h($r['appointment_id']) ?>">
                      <button name="approve_appointment" class="px-3 py-1 bg-green-600 text-white rounded hover:bg-green-700 transition">
                        <i class="fas fa-check mr-1"></i>Approve
                      </button>
                      <button name="reject_appointment" onclick="return confirm('Reject this appointment?')" class="px-3 py-1 bg-red-600 text-white rounded hover:bg-red-700 transition">
                        <i class="fas fa-times mr-1"></i>Reject
                      </button>
                    </form>
                  <?php else: ?>
                    <span class="text-gray-400">No actions</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</main>

<script>
function filterTable(status) {
  const rows = document.querySelectorAll('.appointment-row');
  const buttons = document.querySelectorAll('.filter-btn');
  
  // Update button styles
  buttons.forEach(btn => {
    btn.classList.remove('bg-green-600', 'text-white');
    btn.classList.add('bg-gray-200', 'text-gray-700');
  });
  event.target.classList.remove('bg-gray-200', 'text-gray-700');
  event.target.classList.add('bg-green-600', 'text-white');
  
  // Filter rows
  rows.forEach(row => {
    if (status === 'all' || row.dataset.status === status) {
      row.style.display = '';
    } else {
      row.style.display = 'none';
    }
  });
}
</script>

<?php include 'includes/footer.php'; ?>