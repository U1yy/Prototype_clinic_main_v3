<?php
require_once 'staff_config.php';

$pageTitle = 'Medical Records';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  
  if (isset($_POST['create_record'])) {
    $patient_id = (int)$_POST['patient_id'];
    $visit_date = $_POST['visit_date'];
    $visit_type = $_POST['visit_type'];
    $diagnosis = trim($_POST['diagnosis']);
    $treatment = trim($_POST['treatment']);
    $notes = trim($_POST['notes']);
    
    $stmt = $pdo->prepare('
      INSERT INTO MedicalRecord (patient_id, worker_id, visit_date, visit_type, diagnosis, treatment, notes) 
      VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([$patient_id, $currentStaff['staff_id'], $visit_date, $visit_type, $diagnosis, $treatment, $notes]);
    
    logActivity($pdo, $_SESSION['user_id'], $currentStaff['name'], 'Created', 'Medical Records', "Patient ID: $patient_id");
    
    flash('Medical record added successfully');
    header('Location: staff_records.php');
    exit;
  }

  if (isset($_POST['update_record'])) {
    $record_id = (int)$_POST['record_id'];
    $diagnosis = trim($_POST['diagnosis']);
    $treatment = trim($_POST['treatment']);
    $notes = trim($_POST['notes']);
    
    $stmt = $pdo->prepare('
      UPDATE MedicalRecord 
      SET diagnosis = ?, treatment = ?, notes = ? 
      WHERE record_id = ?
    ');
    $stmt->execute([$diagnosis, $treatment, $notes, $record_id]);
    
    logActivity($pdo, $_SESSION['user_id'], $currentStaff['name'], 'Updated', 'Medical Records', "Record ID: $record_id");
    
    flash('Medical record updated successfully');
    header('Location: staff_records.php');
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
        <h2 class="text-2xl font-bold text-gray-800">Medical Records</h2>
        <p class="text-gray-600 mt-1">Add and manage patient medical records</p>
      </div>
      <button onclick="document.getElementById('modal-add-record').classList.remove('hidden')" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
        <i class="fas fa-plus mr-2"></i>Add Record
      </button>
    </div>

    <div class="bg-white rounded-xl shadow overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Patient</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Visit Date</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Diagnosis</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Treatment</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <?php 
              $stmt = $pdo->query("
                SELECT r.*, p.name AS patient_name 
                FROM MedicalRecord r
                LEFT JOIN Patient p ON r.patient_id = p.patient_id
                ORDER BY r.visit_date DESC
              ");
              while($r = $stmt->fetch()):
            ?>
              <tr class="hover:bg-gray-50" id="row-<?= $r['record_id'] ?>">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= h($r['record_id']) ?></td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= h($r['patient_name']) ?></td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= date('M d, Y', strtotime($r['visit_date'])) ?></td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span class="px-2 py-1 text-xs font-medium rounded-full <?= $r['visit_type'] === 'Appointment' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' ?>">
                    <?= h($r['visit_type']) ?>
                  </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-900 max-w-xs truncate" title="<?= h($r['diagnosis']) ?>">
                  <?= h($r['diagnosis']) ?>
                </td>
                <td class="px-6 py-4 text-sm text-gray-900 max-w-xs truncate" title="<?= h($r['treatment']) ?>">
                  <?= h($r['treatment']) ?>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium flex gap-2">
                  <button onclick="document.getElementById('modal-edit-<?= $r['record_id'] ?>').classList.remove('hidden')" class="text-blue-600 hover:text-blue-900">
                    <i class="fas fa-edit"></i> Edit
                  </button>
                  <button onclick="document.getElementById('modal-view-<?= $r['record_id'] ?>').classList.remove('hidden')" class="text-green-600 hover:text-green-900">
                    <i class="fas fa-eye"></i> View
                  </button>
                </td>
              </tr>

              <!-- Edit Record Modal -->
              <div id="modal-edit-<?= $r['record_id'] ?>" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
                <div class="bg-white rounded-2xl p-6 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                  <h3 class="text-xl font-bold mb-4 text-gray-800">Edit Medical Record</h3>
                  <form method="post">
                    <input type="hidden" name="record_id" value="<?= h($r['record_id']) ?>">
                    <div class="grid grid-cols-2 gap-4">
                      <div>
                        <label class="block mb-2 font-medium">Diagnosis</label>
                        <textarea name="diagnosis" rows="3" class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500"><?= h($r['diagnosis']) ?></textarea>
                      </div>
                      <div>
                        <label class="block mb-2 font-medium">Treatment</label>
                        <textarea name="treatment" rows="3" class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500"><?= h($r['treatment']) ?></textarea>
                      </div>
                      <div class="col-span-2">
                        <label class="block mb-2 font-medium">Notes</label>
                        <textarea name="notes" rows="2" class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500"><?= h($r['notes']) ?></textarea>
                      </div>
                    </div>
                    <div class="flex justify-end gap-2 mt-6">
                      <button type="button" onclick="document.getElementById('modal-edit-<?= $r['record_id'] ?>').classList.add('hidden')" class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50">Cancel</button>
                      <button name="update_record" class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700">Update Record</button>
                    </div>
                  </form>
                </div>
              </div>

              <!-- View Record Modal -->
              <div id="modal-view-<?= $r['record_id'] ?>" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
                <div class="bg-white rounded-2xl p-6 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                  <h3 class="text-xl font-bold mb-4 text-gray-800">View Medical Record</h3>
                  <div class="grid grid-cols-2 gap-4">
                    <div>
                      <p class="font-medium text-gray-700">Patient:</p>
                      <p class="text-gray-900"><?= h($r['patient_name']) ?></p>
                    </div>
                    <div>
                      <p class="font-medium text-gray-700">Visit Date:</p>
                      <p class="text-gray-900"><?= date('M d, Y', strtotime($r['visit_date'])) ?></p>
                    </div>
                    <div>
                      <p class="font-medium text-gray-700">Visit Type:</p>
                      <p class="text-gray-900"><?= h($r['visit_type']) ?></p>
                    </div>
                    <div>
                      <p class="font-medium text-gray-700">Diagnosis:</p>
                      <p class="text-gray-900"><?= h($r['diagnosis']) ?></p>
                    </div>
                    <div>
                      <p class="font-medium text-gray-700">Treatment:</p>
                      <p class="text-gray-900"><?= h($r['treatment']) ?></p>
                    </div>
                    <div class="col-span-2">
                      <p class="font-medium text-gray-700">Notes:</p>
                      <p class="text-gray-900"><?= h($r['notes']) ?></p>
                    </div>
                  </div>
                  <div class="flex justify-end mt-6">
                    <button type="button" onclick="document.getElementById('modal-view-<?= $r['record_id'] ?>').classList.add('hidden')" class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50">Close</button>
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

<!-- Add Record Modal -->
<div id="modal-add-record" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
  <div class="bg-white rounded-2xl p-6 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
    <h3 class="text-xl font-bold mb-4 text-gray-800">Add Medical Record</h3>
    <form method="post">
      <div class="grid grid-cols-2 gap-4">
        <div class="col-span-2">
          <label class="block mb-2 font-medium">Patient</label>
          <select name="patient_id" required class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500">
            <option value="">Select Patient</option>
            <?php foreach($allPatients as $p): ?>
              <option value="<?= h($p['patient_id']) ?>"><?= h($p['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        
        <div>
          <label class="block mb-2 font-medium">Visit Date</label>
          <input type="date" name="visit_date" required class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500" value="<?= date('Y-m-d') ?>">
        </div>
        
        <div>
          <label class="block mb-2 font-medium">Visit Type</label>
          <select name="visit_type" required class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500">
            <option value="Walk-In">Walk-In</option>
            <option value="Appointment">Appointment</option>
          </select>
        </div>
        
        <div class="col-span-2">
          <label class="block mb-2 font-medium">Diagnosis</label>
          <textarea name="diagnosis" required rows="3" class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500" placeholder="Enter diagnosis..."></textarea>
        </div>
        
        <div class="col-span-2">
          <label class="block mb-2 font-medium">Treatment</label>
          <textarea name="treatment" required rows="3" class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500" placeholder="Enter treatment plan..."></textarea>
        </div>
        
        <div class="col-span-2">
          <label class="block mb-2 font-medium">Notes</label>
          <textarea name="notes" rows="2" class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500" placeholder="Additional notes (optional)"></textarea>
        </div>
      </div>
      
      <div class="flex justify-end gap-2 mt-6">
        <button type="button" onclick="document.getElementById('modal-add-record').classList.add('hidden')" class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50">Cancel</button>
        <button name="create_record" class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700">Save Record</button>
      </div>
    </form>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
