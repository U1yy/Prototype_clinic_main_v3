<?php
require_once 'config.php';
require_once 'activity.php';

$pageTitle = 'Medical Records';

// Logged-in user
$session_user_id = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null;
$session_username = $_SESSION['username'] ?? 'Unknown User';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* CREATE MEDICAL RECORD */
    if (isset($_POST['create_record'])) {
        $stmt = $conn->prepare("
            INSERT INTO MedicalRecord 
            (patient_id, worker_id, visit_date, visit_type, diagnosis, treatment, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "iisssss",
            $_POST['patient_id'],
            $_POST['worker_id'],
            $_POST['visit_date'],
            $_POST['visit_type'],
            $_POST['diagnosis'],
            $_POST['treatment'],
            $_POST['notes']
        );
        $stmt->execute();
        $newId = $stmt->insert_id;

        logActivity($conn, $session_user_id, $session_username, "Create Medical Record", "Medical Record", "Created medical record #$newId for patient ID {$_POST['patient_id']}");
        flash("Medical record added");
        header("Location: records.php");
        exit;
    }

    /* UPDATE MEDICAL RECORD */
    if (isset($_POST['update_record'])) {
        $recordId = intval($_POST['record_id']);

        $stmt = $conn->prepare("SELECT * FROM MedicalRecord WHERE record_id = ?");
        $stmt->bind_param("i", $recordId);
        $stmt->execute();
        $result = $stmt->get_result();
        $old = $result->fetch_assoc();

        $stmt = $conn->prepare("
            UPDATE MedicalRecord SET
                patient_id = ?,
                worker_id = ?,
                visit_date = ?,
                visit_type = ?,
                diagnosis = ?,
                treatment = ?,
                notes = ?
            WHERE record_id = ?
        ");
        $stmt->bind_param(
            "iisssssi",
            $_POST['patient_id'],
            $_POST['worker_id'],
            $_POST['visit_date'],
            $_POST['visit_type'],
            $_POST['diagnosis'],
            $_POST['treatment'],
            $_POST['notes'],
            $recordId
        );
        $stmt->execute();

        $fields = [
            'patient_id' => 'Patient ID',
            'worker_id' => 'Worker ID',
            'visit_date' => 'Visit Date',
            'visit_type' => 'Visit Type',
            'diagnosis' => 'Diagnosis',
            'treatment' => 'Treatment',
            'notes' => 'Notes'
        ];
        $changes = [];
        foreach ($fields as $field => $label) {
            $oldValue = trim($old[$field]);
            $newValue = trim($_POST[$field]);
            if ($oldValue != $newValue) {
                $changes[] = "$label: '$oldValue' → '$newValue'";
            }
        }
        if (!empty($changes)) {
            logActivity($conn, $session_user_id, $session_username, "Update Medical Record", "Medical Record", "Updated medical record #$recordId — " . implode("; ", $changes));
        }

        flash("Medical record updated");
        header("Location: records.php");
        exit;
    }

    /* DELETE MEDICAL RECORD */
    if (isset($_POST['delete_record'])) {
        $recordId = intval($_POST['record_id']);

        $stmt = $conn->prepare("SELECT patient_id, diagnosis FROM MedicalRecord WHERE record_id = ?");
        $stmt->bind_param("i", $recordId);
        $stmt->execute();
        $result = $stmt->get_result();
        $old = $result->fetch_assoc();

        try {
            $stmt = $conn->prepare("DELETE FROM MedicalRecord WHERE record_id = ?");
            $stmt->bind_param("i", $recordId);
            $stmt->execute();

            logActivity($conn, $session_user_id, $session_username, "Delete Medical Record", "Medical Record", "Deleted medical record #$recordId (Patient ID: {$old['patient_id']}, Diagnosis: {$old['diagnosis']})");
            flash("Medical record deleted successfully");
        } catch (Exception $e) {
            flash("Error deleting medical record: " . $e->getMessage());
        }

        header("Location: records.php");
        exit;
    }
}

// Fetch patients and staff
$allPatients = $conn->query("SELECT patient_id, name FROM Patient ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$allStaff = $conn->query("SELECT staff_id, name FROM staff ORDER BY name")->fetch_all(MYSQLI_ASSOC);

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
      <h2 class="text-2xl font-bold text-gray-800">Medical Records</h2>
      <button onclick="document.getElementById('modal-add-record').classList.remove('hidden')" class="btn-primary">
        <i class="fas fa-plus mr-2"></i>New Record
      </button>
    </div>

    <div class="glass-effect rounded-2xl shadow-xl border border-white overflow-auto max-h-[600px]">
      <table class="w-full border-collapse min-w-[1200px]">
        <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b-2 border-blue-500 text-xs">
          <tr>
            <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">ID</th>
            <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Patient</th>
            <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Worker</th>
            <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Visit Date</th>
            <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Type</th>
            <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Diagnosis</th>
            <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Treatment</th>
            <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Notes</th>
            <th class="px-6 py-3 text-left font-semibold uppercase tracking-wider">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php 
            $stmt = $pdo->query("
              SELECT r.*, p.name AS patient_name, s.name AS worker_name
              FROM MedicalRecord r
              LEFT JOIN Patient p ON r.patient_id = p.patient_id
              LEFT JOIN staff s ON r.worker_id = s.staff_id
              ORDER BY r.visit_date DESC
            ");
            while($r = $stmt->fetch()): 
          ?>
          <tr class="hover:bg-blue-50 transition-colors" id="row-<?= $r['record_id'] ?>">
            <td class="px-6 py-4 text-sm"><?= h($r['record_id']) ?></td>
            <td class="px-6 py-4 text-sm font-bold"><?= h($r['patient_name']) ?></td>
            <td class="px-6 py-4 text-sm font-bold"><?= h($r['worker_name']) ?></td>
            <td class="px-6 py-4 text-sm"><?= h($r['visit_date']) ?></td>
            <td class="px-6 py-4 text-sm"><?= h($r['visit_type']) ?></td>
            <td class="px-6 py-4 text-sm max-w-[200px] truncate" title="<?= h($r['diagnosis']) ?>"><?= h($r['diagnosis']) ?></td>
            <td class="px-6 py-4 text-sm max-w-[200px] truncate" title="<?= h($r['treatment']) ?>"><?= h($r['treatment']) ?></td>
            <td class="px-6 py-4 text-sm max-w-[200px] truncate" title="<?= h($r['notes']) ?>"><?= h($r['notes']) ?></td>
            <td class="px-6 py-4 text-sm flex gap-2">
              <!-- buttons -->
              <button type="button" onclick="document.getElementById('modal-view-record-<?= $r['record_id'] ?>').classList.remove('hidden')" class="px-3 py-1.5 bg-green-100 text-green-700 rounded-lg hover:bg-green-200 transition">
                <i class="fas fa-eye mr-1"></i>View
              </button>
              <button type="button" onclick="document.getElementById('modal-edit-record-<?= $r['record_id'] ?>').classList.remove('hidden')" class="px-3 py-1.5 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition">
                <i class="fas fa-edit mr-1"></i>Edit
              </button>
              <button type="button" onclick="confirmDeleteRecord(<?= $r['record_id'] ?>, '<?= h(addslashes($r['patient_name'])) ?>')" class="px-3 py-1.5 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition">
                <i class="fas fa-trash mr-1"></i>Delete
              </button>
            </td>
          </tr>

          <!-- Edit Modal -->
          <div id="modal-edit-record-<?= $r['record_id'] ?>" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
            <div class="w-2/5 bg-white rounded-2xl p-6">
              <h3 class="text-lg font-medium mb-4">Edit Medical Record</h3>
              <form method="post">
                <input type="hidden" name="record_id" value="<?= h($r['record_id']) ?>">
                <label class="block mb-2">Patient
                  <select name="patient_id" class="w-full border rounded p-2" required>
                    <?php foreach($allPatients as $p): ?>
                      <option value="<?= h($p['patient_id']) ?>" <?= $r['patient_id']==$p['patient_id']?'selected':'' ?>><?= h($p['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <label class="block mb-2">Worker
                  <select name="worker_id" class="w-full border rounded p-2" required>
                    <?php foreach($allStaff as $s): ?>
                      <option value="<?= h($s['staff_id']) ?>" <?= $r['worker_id']==$s['staff_id']?'selected':'' ?>><?= h($s['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <label class="block mb-2">Visit Date<input type="date" name="visit_date" class="w-full border rounded p-2" value="<?= h($r['visit_date']) ?>" required></label>
                <label class="block mb-2">Visit Type
                  <select name="visit_type" class="w-full border rounded p-2" required>
                    <option value="Walk-In" <?= $r['visit_type']=='Walk-In'?'selected':'' ?>>Walk-In</option>
                    <option value="Appointment" <?= $r['visit_type']=='Appointment'?'selected':'' ?>>Appointment</option>
                  </select>
                </label>
                <label class="block mb-2">Diagnosis<textarea name="diagnosis" class="w-full border rounded p-2"><?= h($r['diagnosis']) ?></textarea></label>
                <label class="block mb-2">Treatment<textarea name="treatment" class="w-full border rounded p-2"><?= h($r['treatment']) ?></textarea></label>
                <label class="block mb-4">Notes<textarea name="notes" class="w-full border rounded p-2"><?= h($r['notes']) ?></textarea></label>
                <div class="flex justify-end gap-2">
                  <button type="button" onclick="document.getElementById('modal-edit-record-<?= $r['record_id'] ?>').classList.add('hidden')" class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50">Cancel</button>
                  <button name="update_record" class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700"> <i class="fas fa-save mr-2"></i>Update</button>
                </div>
              </form>
            </div>
          </div>

          <!-- View Modal -->
          <div id="modal-view-record-<?= $r['record_id'] ?>" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
            <div class="w-2/5 bg-white rounded-2xl p-6 overflow-y-auto max-h-[80vh] shadow-xl">
              <h3 class="text-xl font-semibold mb-6 text-gray-800">Medical Record Details</h3>

              <div class="grid grid-cols-2 gap-4 text-sm text-gray-700">
                <div class="font-bold">Patient:</div>
                <div><?= h($r['patient_name']) ?></div>

                <div class="font-bold">Worker:</div>
                <div><?= h($r['worker_name']) ?></div>

                <div class="font-bold">Visit Date:</div>
                <div><?= h($r['visit_date']) ?></div>

                <div class="font-bold">Visit Type:</div>
                <div><?= h($r['visit_type']) ?></div>

                <div class="font-bold col-span-2 mt-2">Diagnosis:</div>
                <div class="col-span-2 text-gray-800 whitespace-pre-wrap"><?= nl2br(h($r['diagnosis'])) ?></div>

                <div class="font-bold col-span-2 mt-2">Treatment:</div>
                <div class="col-span-2 text-gray-800 whitespace-pre-wrap"><?= nl2br(h($r['treatment'])) ?></div>

                <div class="font-bold col-span-2 mt-2">Notes:</div>
                <div class="col-span-2 text-gray-800 whitespace-pre-wrap"><?= nl2br(h($r['notes'])) ?></div>
              </div>

              <div class="flex justify-end mt-6">
                <button type="button" onclick="document.getElementById('modal-view-record-<?= $r['record_id'] ?>').classList.add('hidden')" class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50 text-gray-700 font-medium">Close</button>
              </div>
            </div>
          </div>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>

    <!-- Add Modal -->
    <div id="modal-add-record" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
      <div class="w-2/5 bg-white rounded-2xl p-6">
        <h3 class="text-lg font-medium mb-4">New Medical Record</h3>
        <form method="post">
          <label class="block mb-2">Patient
            <select name="patient_id" class="w-full border rounded p-2" required>
              <?php foreach($allPatients as $p): ?>
                <option value="<?= h($p['patient_id']) ?>"><?= h($p['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="block mb-2">Worker
            <select name="worker_id" class="w-full border rounded p-2" required>
              <?php foreach($allStaff as $s): ?>
                <option value="<?= h($s['staff_id']) ?>"><?= h($s['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="block mb-2">Visit Date<input type="date" name="visit_date" class="w-full border rounded p-2" required></label>
          <label class="block mb-2">Visit Type
            <select name="visit_type" class="w-full border rounded p-2" required>
              <option value="Walk-In">Walk-In</option>
              <option value="Appointment">Appointment</option>
            </select>
          </label>
          <label class="block mb-2">Diagnosis<textarea name="diagnosis" class="w-full border rounded p-2"></textarea></label>
          <label class="block mb-2">Treatment<textarea name="treatment" class="w-full border rounded p-2"></textarea></label>
          <label class="block mb-4">Notes<textarea name="notes" class="w-full border rounded p-2"></textarea></label>
          <div class="flex justify-end gap-2">
            <button type="button" onclick="document.getElementById('modal-add-record').classList.add('hidden')" class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50">Cancel</button>
            <button name="create_record" class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700">Create</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Delete Modal -->
    <div id="deleteRecordModal" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
      <div class="bg-white rounded-2xl shadow-xl p-6 w-96 text-center">
        <h3 class="text-lg font-medium mb-4">Confirm Deletion</h3>
        <p class="mb-6 text-gray-600" id="deleteRecordMessage"></p>
        <div class="flex justify-center gap-4">
          <button id="cancelDeleteRecord" class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50">Cancel</button>
          <form method="post" id="confirmDeleteRecordForm">
            <input type="hidden" name="record_id" id="delete_record_id">
            <button type="submit" name="delete_record" class="px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700">Delete</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>

<script>
function confirmDeleteRecord(id, patientName) {
    document.getElementById('delete_record_id').value = id;
    document.getElementById('deleteRecordMessage').textContent = `Are you sure you want to delete the medical record for "${patientName}"?`;
    document.getElementById('deleteRecordModal').classList.remove('hidden');
}

document.getElementById('cancelDeleteRecord').addEventListener('click', function(){
    document.getElementById('deleteRecordModal').classList.add('hidden');
});
</script>

<?php include 'includes/footer.php'; ?>
