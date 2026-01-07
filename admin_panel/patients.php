<?php
require_once __DIR__ . "/config.php";

$pageTitle = 'Patients';

$session_user_id = $_SESSION['user_id'] ?? null;
$session_username = $_SESSION['username'] ?? 'Unknown User';

/* ===========================
      HANDLE POST ACTIONS
   =========================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  /* CREATE PATIENT */
  if (isset($_POST['create_patient'])) {
      $stmt = $pdo->prepare("
          INSERT INTO Patient (user_id, name, Date_of_Birth, address, contact_number)
          VALUES (?, ?, ?, ?, ?)
      ");
      $stmt->execute([
          $_POST['user_id'] ?: null,
          $_POST['name'],
          $_POST['dob'],
          $_POST['address'],
          $_POST['contact'] ?: null
      ]);

      logActivity($conn, (int)$session_user_id, $session_username, "Create Patient", "Patients",
          "Created patient: " . $_POST['name']
      );

      flash("Patient created");
      header("Location: patients.php");
      exit;
  }

  /* UPDATE PATIENT */
  if (isset($_POST['update_patient'])) {
      $patient_id = (int)$_POST['patient_id'];

      // Clean new values
      $name    = trim($_POST['name']);
      $dob     = $_POST['dob'];
      $address = trim($_POST['address']);
      $contact = trim($_POST['contact']);

      // Fetch old values
      $old = $pdo->prepare("SELECT name, Date_of_Birth, address, contact_number FROM Patient WHERE patient_id = ?");
      $old->execute([$patient_id]);
      $old = $old->fetch(PDO::FETCH_ASSOC);

      if (!$old) {
          flash("Error: Patient record not found.");
          header("Location: patients.php");
          exit;
      }

      $changes = [];
      if (trim($old['name']) !== $name)          $changes[] = "Name: {$old['name']} → $name";
      if ($old['Date_of_Birth'] !== $dob)        $changes[] = "DOB: {$old['Date_of_Birth']} → $dob";
      if (trim($old['address']) !== $address)    $changes[] = "Address: {$old['address']} → $address";
      if (trim($old['contact_number']) !== $contact) $changes[] = "Contact: {$old['contact_number']} → $contact";

      // Update query
      $stmt = $pdo->prepare("
          UPDATE Patient
          SET name = ?, Date_of_Birth = ?, address = ?, contact_number = ?
          WHERE patient_id = ?
      ");
      $stmt->execute([$name, $dob, $address, $contact, $patient_id]);

      // Log
      $logMessage = empty($changes)
          ? "Updated patient #$patient_id (no changes detected)"
          : "Updated patient #$patient_id — " . implode(" | ", $changes);

      logActivity($conn, (int)$session_user_id, $session_username, "Update Patient", "Patients", $logMessage);

      flash("Patient updated successfully");
      header("Location: patients.php");
      exit;
  }

  /* ===========================
        DELETE PATIENT
    =========================== */
  if (isset($_POST['delete_patient'])) {
      $patient_id = (int)$_POST['patient_id'];

      // Get patient name for logs
      $old = $pdo->prepare("SELECT name FROM Patient WHERE patient_id = ?");
      $old->execute([$patient_id]);
      $deleted_name = $old->fetchColumn();

      try {
          $stmt = $pdo->prepare("DELETE FROM Patient WHERE patient_id = ?");
          $stmt->execute([$patient_id]);

          logActivity($conn, (int)$session_user_id, $session_username, "Delete Patient", "Patients",
              "Deleted patient #$patient_id ($deleted_name)"
          );

          flash("Patient deleted successfully");
      } catch (PDOException $e) {
          // Check for foreign key constraint error
          if ($e->getCode() === '23000') { // Integrity constraint violation
              flash("Cannot delete patient '$deleted_name' because there are related records (appointments or medical records).");
          } else {
              flash("Error deleting patient: " . $e->getMessage());
          }
      }

      header("Location: patients.php");
      exit;
  }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<!-- MAIN PAGE -->
<main class="flex-1 p-8 overflow-y-auto">
  <div class="max-w-7xl mx-auto">

    <!-- Flash Message -->
    <?php if ($m = flash()) : ?>
      <div class="mb-6 glass-effect rounded-2xl p-4 border-l-4 border-green-500 flex items-center gap-3 animate-fade shadow-lg">
        <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
          <i class="fas fa-check-circle text-green-600 text-xl"></i>
        </div>
        <p class="text-green-800 font-medium flex-1"><?= h($m) ?></p>
      </div>
    <?php endif; ?>

    <!-- Page Header -->
    <div class="flex items-center justify-between mb-6">
      <div>
        <h2 class="text-2xl font-bold text-gray-800">Patients</h2>
        <p class="text-gray-600 mt-1">Manage patient information and records</p>
      </div>
      <button onclick="document.getElementById('modal-add-patient').classList.remove('hidden')" class="btn-primary">
        <i class="fas fa-plus mr-2"></i> New Patient
      </button>
    </div>

    <!-- Patient Table -->
    <div class="glass-effect rounded-2xl shadow-xl border border-white overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b-2 border-blue-500">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ID</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">User ID</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Name</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Birthdate</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Age</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Address</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Contact</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <?php
              $stmt = $pdo->query("SELECT * FROM Patient ORDER BY name");
              while ($r = $stmt->fetch()):
                $dob = new DateTime($r['Date_of_Birth']);
                $age = (new DateTime())->diff($dob)->y;
            ?>
            <tr class="hover:bg-blue-50 transition-colors" id="row-<?= $r['patient_id'] ?>">
              <td class="px-6 py-4 text-sm text-gray-900"><?= h($r['patient_id']) ?></td>
              <td class="px-6 py-4 text-sm text-gray-900"><?= h($r['user_id']) ?></td>
              <td class="px-6 py-4 text-sm font-bold text-gray-900"><?= h($r['name']) ?></td>
              <td class="px-6 py-4 text-sm text-gray-900"><?= h($r['Date_of_Birth']) ?></td>
              <td class="px-6 py-4 text-sm text-gray-900"><?= $age ?></td>
              <td class="px-6 py-4 text-sm text-gray-900"><?= h($r['address']) ?></td>
              <td class="px-6 py-4 text-sm text-gray-900"><?= h($r['contact_number']) ?></td>
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium flex gap-2">
                <button type="button" onclick="document.getElementById('modal-edit-<?= $r['patient_id'] ?>').classList.remove('hidden')" class="px-3 py-1.5 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition">
                  <i class="fas fa-edit mr-1"></i>Edit
                </button>
                <form method="post" class="inline-block" onsubmit="return confirm('Delete this patient?')">
                  <input type="hidden" name="patient_id" value="<?= h($r['patient_id']) ?>">
                  <button type="button" onclick="confirmDeletePatient(<?= h($r['patient_id']) ?>)" 
                    class="px-3 py-1.5 bg-red-100 text-red-700 rounded-lg hover:bg-blue-200 transition">
                    <i class="fas fa-trash"></i> Delete
                  </button>
                </form>
              </td>
            </tr>

            <!-- Edit Patient Modal -->
            <div id="modal-edit-<?= $r['patient_id'] ?>" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
              <div class="bg-white rounded-2xl p-6 w-full max-w-md">
                <h3 class="text-xl font-bold mb-4 text-gray-800">Edit Patient</h3>
                <form method="post">
                  <input type="hidden" name="patient_id" value="<?= h($r['patient_id']) ?>">

                  <div class="mb-4">
                    <label class="block mb-2 font-medium text-gray-700">Name</label>
                    <input type="text" name="name" value="<?= h($r['name']) ?>" required
                      class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500">
                  </div>

                  <div class="mb-4">
                    <label class="block mb-2 font-medium text-gray-700">Birthdate</label>
                    <input type="date" name="dob" value="<?= h($r['Date_of_Birth']) ?>"
                      class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500">
                  </div>

                  <div class="mb-4">
                    <label class="block mb-2 font-medium text-gray-700">Contact</label>
                    <input type="text" name="contact" value="<?= h($r['contact_number']) ?>"
                      class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500">
                  </div>

                  <div class="mb-4">
                    <label class="block mb-2 font-medium text-gray-700">Address</label>
                    <textarea name="address" rows="2" class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500"><?= h($r['address']) ?></textarea>
                  </div>

                  <div class="flex justify-end gap-2 mt-6">
                    <button type="button" onclick="document.getElementById('modal-edit-<?= $r['patient_id'] ?>').classList.add('hidden')"
                      class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50">Cancel</button>

                    <button name="update_patient" class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700">
                      <i class="fas fa-save mr-2"></i>Update
                    </button>
                  </div>
                </form>
              </div>
            </div>

            <!-- Delete Patient Modal -->
            <div id="deletePatientModal" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
              <div class="bg-white rounded-2xl shadow-xl p-6 w-96 text-center">
                <h3 class="text-lg font-medium mb-4">Confirm Deletion</h3>
                <p class="mb-6 text-gray-600">Are you sure you want to delete this patient? This action cannot be undone.</p>
                <div class="flex justify-center gap-4">
                  <button id="cancelDeletePatient" class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-100">
                    Cancel
                  </button>
                  <form method="post" class="inline-block" id="confirmDeletePatientForm">
                    <input type="hidden" name="patient_id" id="delete_patient_id">
                    <button type="submit" name="delete_patient" class="px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700">
                      Delete
                    </button>
                  </form>
                </div>
              </div>
            </div>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>

<!-- Add Patient Modal -->
<div id="modal-add-patient" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
  <div class="bg-white rounded-2xl p-6 w-full max-w-md">
    <h3 class="text-xl font-bold mb-4 text-gray-800">New Patient</h3>
    <form method="post">
      
      <div class="mb-4">
        <label class="block mb-2 font-medium text-gray-700">Name</label>
        <input type="text" name="name" required class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500">
      </div>

      <div class="mb-4">
        <label class="block mb-2 font-medium text-gray-700">Birthdate</label>
        <input type="date" name="dob" class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500">
      </div>

      <div class="mb-4">
        <label class="block mb-2 font-medium text-gray-700">Contact</label>
        <input type="text" name="contact" class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500">
      </div>

      <div class="mb-4">
        <label class="block mb-2 font-medium text-gray-700">Address</label>
        <textarea name="address" rows="2" class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500"></textarea>
      </div>

      <div class="flex justify-end gap-2 mt-6">
        <button type="button" onclick="document.getElementById('modal-add-patient').classList.add('hidden')"
          class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50">Cancel</button>

        <button name="create_patient" class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700">
          <i class="fas fa-save mr-2"></i>Save Patient
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function confirmDeletePatient(patientId) {
  // Set the patient_id in the hidden input
  document.getElementById('delete_patient_id').value = patientId;
  // Show modal
  document.getElementById('deletePatientModal').classList.remove('hidden');
}

// Close modal when cancel button is clicked
document.getElementById('cancelDeletePatient').addEventListener('click', function() {
  document.getElementById('deletePatientModal').classList.add('hidden');
});
</script>


<?php include 'includes/footer.php'; ?>
