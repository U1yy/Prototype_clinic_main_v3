<?php
require_once 'config.php';
require_once 'activity.php';

$pageTitle = 'Appointments';

// Logged-in user
$session_user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null;
$session_username = $_SESSION['username'] ?? 'Unknown User';

// Fetch dropdown data
$allPatients = $pdo->query('SELECT patient_id, name FROM Patient ORDER BY name')->fetchAll();
$allStaff    = $pdo->query('SELECT staff_id, name FROM staff ORDER BY name')->fetchAll();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* CREATE APPOINTMENT */
    if (isset($_POST['create_appointment'])) {
        $stmt = $pdo->prepare("
            INSERT INTO Appointment (patient_id, staff_id, date, time, status)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_POST['patient_id'],
            $_POST['staff_id'],
            $_POST['date'],
            $_POST['time'],
            'Pending'
        ]);

        logActivity(
            $conn,
            $session_user_id,
            $session_username,
            "Create Appointment",
            "Appointments",
            "Created appointment for patient #{$_POST['patient_id']} with staff #{$_POST['staff_id']} on {$_POST['date']} at {$_POST['time']}"
        );

        flash('Appointment created');
        header('Location: appointments.php');
        exit;
    }

    /* UPDATE APPOINTMENT */
    if (isset($_POST['update_appointment'])) {
        $id = (int)$_POST['appointment_id'];
        $oldStmt = $pdo->prepare("SELECT patient_id, staff_id, date, time, status FROM Appointment WHERE appointment_id = ?");
        $oldStmt->execute([$id]);
        $old = $oldStmt->fetch(PDO::FETCH_ASSOC);

        if (!$old) {
            flash("Appointment not found.");
            header("Location: appointments.php");
            exit;
        }

        $new = [
            'patient_id' => $_POST['patient_id'],
            'staff_id'   => $_POST['staff_id'],
            'date'       => $_POST['date'],
            'time'       => $_POST['time'],
            'status'     => $_POST['status']
        ];

        $changes = [];
        foreach ($new as $field => $value) {
            if ($old[$field] != $value) {
                $changes[] = ucfirst(str_replace('_', ' ', $field)) . ": {$old[$field]} → {$value}";
            }
        }

        $stmt = $pdo->prepare("
            UPDATE Appointment
            SET patient_id = ?, staff_id = ?, date = ?, time = ?, status = ?
            WHERE appointment_id = ?
        ");
        $stmt->execute([$new['patient_id'], $new['staff_id'], $new['date'], $new['time'], $new['status'], $id]);

        $logMessage = empty($changes)
            ? "Updated appointment #$id (no changes detected)"
            : "Updated appointment #$id — " . implode(" | ", $changes);

        logActivity($conn, $session_user_id, $session_username, "Update Appointment", "Appointments", $logMessage);

        flash('Appointment updated');
        header('Location: appointments.php');
        exit;
    }

    /* DELETE APPOINTMENT */
    if (isset($_POST['delete_appointment'])) {
        $id = (int)$_POST['appointment_id'];

        // Get info for logging
        $old = $pdo->prepare("SELECT patient_id, staff_id, date, time FROM Appointment WHERE appointment_id = ?");
        $old->execute([$id]);
        $row = $old->fetch(PDO::FETCH_ASSOC);

        $summary = $row
            ? "Patient #{$row['patient_id']} | Staff #{$row['staff_id']} | {$row['date']} at {$row['time']}"
            : "Unknown details";

        try {
            $stmt = $pdo->prepare("DELETE FROM Appointment WHERE appointment_id = ?");
            $stmt->execute([$id]);

            logActivity($conn, $session_user_id, $session_username, "Delete Appointment", "Appointments", "Deleted appointment #$id ($summary)");
            flash('Appointment deleted successfully');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                flash("Cannot delete appointment #$id because it has related records.");
            } else {
                flash("Error deleting appointment: " . $e->getMessage());
            }
        }

        header('Location: appointments.php');
        exit;
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<main class="flex-1 p-8 overflow-y-auto">
  <div class="max-w-7xl mx-auto">
    
    <?php if ($m = flash()) : ?>
      <div class="mb-6 glass-effect rounded-2xl p-4 border-l-4 border-green-500 flex items-center gap-3 animate-fade shadow-lg">
        <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
          <i class="fas fa-check-circle text-green-600 text-xl"></i>
        </div>
        <p class="text-green-800 font-medium flex-1"><?= h($m) ?></p>
      </div>
    <?php endif; ?>

    <div class="flex items-center justify-between mb-6">
      <div>
        <h2 class="text-2xl font-bold text-gray-800">Appointments</h2>
        <p class="text-gray-600 mt-1">Manage Appointments and Regulate requests</p>
      </div>
      <button onclick="document.getElementById('modal-add-appointment').classList.remove('hidden')" class="btn-primary">
        <i class="fas fa-calendar-plus mr-2"></i>New Appointment
      </button>
    </div>

    <!-- Table with scroll -->
    <div class="glass-effect rounded-2xl shadow-xl border border-white overflow-auto max-h-[600px]">
      <table class="w-full border-collapse min-w-[800px]">
        <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b-2 border-blue-500">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ID</th>
            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Patient</th>
            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Staff</th>
            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Date</th>
            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Time</th>
            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $stmt = $pdo->query('SELECT a.*, p.name as patient_name, s.name as staff_name 
                                FROM Appointment a 
                                LEFT JOIN Patient p ON a.patient_id=p.patient_id 
                                LEFT JOIN staff s ON a.staff_id=s.staff_id 
                                ORDER BY a.date DESC'); 
          while ($r = $stmt->fetch()):
          ?>
          <tr class="hover:bg-blue-50 transition-colors" id="row-<?= $r['appointment_id'] ?>">
            <td class="px-6 py-4"><?= h($r['appointment_id']) ?></td>
            <td class="px-6 py-4 font-bold"><?= h($r['patient_name']) ?></td>
            <td class="px-6 py-4 font-bold"><?= h($r['staff_name']) ?></td>
            <td class="px-6 py-4"><?= h($r['date']) ?></td>
            <td class="px-6 py-4"><?= h($r['time']) ?></td>
            <td class="px-6 py-4"><?= h($r['status']) ?></td>
            <td class="px-6 py-4 flex gap-2">
              <button type="button" onclick="document.getElementById('modal-edit-appointment-<?= $r['appointment_id'] ?>').classList.remove('hidden')" class="px-3 py-1.5 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition">
                <i class="fas fa-edit mr-1"></i>Edit
              </button>
              <button type="button" onclick="confirmDeleteAppointment(<?= $r['appointment_id'] ?>, '<?= h(addslashes($r['patient_name'])) ?>')" class="px-3 py-1.5 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition">
                <i class="fas fa-trash mr-1"></i>Delete
              </button>
            </td>
          </tr>

          <!-- Edit Modal -->
          <div id="modal-edit-appointment-<?= $r['appointment_id'] ?>" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
            <div class="w-2/5 bg-white rounded-2xl p-6">
              <h3 class="text-lg font-medium mb-4">Edit Appointment</h3>
              <form method="post">
                <input type="hidden" name="appointment_id" value="<?= h($r['appointment_id']) ?>">
                <label class="block mb-2">Patient
                  <select name="patient_id" class="w-full border rounded p-2" required>
                    <?php foreach ($allPatients as $p): ?>
                      <option value="<?= h($p['patient_id']) ?>" <?= $p['patient_id'] == $r['patient_id'] ? 'selected' : '' ?>><?= h($p['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <label class="block mb-2">Staff
                  <select name="staff_id" class="w-full border rounded p-2" required>
                    <?php foreach ($allStaff as $s): ?>
                      <option value="<?= h($s['staff_id']) ?>" <?= $s['staff_id'] == $r['staff_id'] ? 'selected' : '' ?>><?= h($s['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <label class="block mb-2">Date<input type="date" name="date" class="w-full border rounded p-2" value="<?= h($r['date']) ?>" required></label>
                <label class="block mb-2">Time<input type="time" name="time" class="w-full border rounded p-2" value="<?= h($r['time']) ?>" required></label>
                <label class="block mb-4">Status
                  <select name="status" class="w-full border rounded p-2" required>
                    <?php foreach(['Pending','Approved','Rejected'] as $status): ?>
                      <option value="<?= $status ?>" <?= $r['status']==$status?'selected':'' ?>><?= $status ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <div class="flex justify-end gap-2">
                  <button type="button" onclick="document.getElementById('modal-edit-appointment-<?= $r['appointment_id'] ?>').classList.add('hidden')" class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50">Cancel</button>
                  <button name="update_appointment" class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700"><i class="fas fa-save mr-2"></i>Update</button>
                </div>
              </form>
            </div>
          </div>

          <?php endwhile; ?>
        </tbody>
      </table>
    </div>

    <!-- Add Modal -->
    <div id="modal-add-appointment" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
      <div class="w-2/5 bg-white rounded-2xl p-6">
        <h3 class="text-lg font-medium mb-4">New Appointment</h3>
        <form method="post">
          <label class="block mb-2">Patient
            <select name="patient_id" class="w-full border rounded p-2" required>
              <?php foreach($allPatients as $p): ?>
                <option value="<?= h($p['patient_id']) ?>"><?= h($p['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="block mb-2">Staff
            <select name="staff_id" class="w-full border rounded p-2" required>
              <?php foreach($allStaff as $s): ?>
                <option value="<?= h($s['staff_id']) ?>"><?= h($s['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="block mb-2">Date<input type="date" name="date" class="w-full border rounded p-2" required></label>
          <label class="block mb-4">Time<input type="time" name="time" class="w-full border rounded p-2" required></label>
          <div class="flex justify-end gap-2">
            <button type="button" onclick="document.getElementById('modal-add-appointment').classList.add('hidden')" class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50">Cancel</button>
            <button name="create_appointment" class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700"><i class="fas fa-save mr-2"></i>Create</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Delete Modal -->
    <div id="deleteAppointmentModal" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
      <div class="bg-white rounded-2xl shadow-xl p-6 w-96 text-center">
        <h3 class="text-lg font-medium mb-4">Confirm Deletion</h3>
        <p class="mb-6 text-gray-600" id="deleteAppointmentMessage"></p>
        <div class="flex justify-center gap-4">
          <button id="cancelDeleteAppointment" class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50"s>Cancel</button>
          <form method="post" id="confirmDeleteAppointmentForm">
            <input type="hidden" name="appointment_id" id="delete_appointment_id">
            <button type="submit" name="delete_appointment" class="px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700">Delete</button>
          </form>
        </div>
      </div>
    </div>

  </div>
</main>

<script>
function confirmDeleteAppointment(id, patientName) {
    document.getElementById('delete_appointment_id').value = id;
    document.getElementById('deleteAppointmentMessage').textContent = `Are you sure you want to delete appointment for "${patientName}"?`;
    document.getElementById('deleteAppointmentModal').classList.remove('hidden');
}

document.getElementById('cancelDeleteAppointment').addEventListener('click', function(){
    document.getElementById('deleteAppointmentModal').classList.add('hidden');
});
</script>

<?php include 'includes/footer.php'; ?>
