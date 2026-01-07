<?php
require_once 'config.php';
require_once 'activity.php';

$pageTitle = 'Staff';
$session_user_id = $_SESSION['user_id'] ?? null;
$session_username = $_SESSION['username'] ?? 'Unknown User';

/* ===========================
      HANDLE POST ACTIONS
   =========================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* CREATE STAFF */
    if (isset($_POST['create_staff'])) {
        $name = trim($_POST['name']);
        $contact = trim($_POST['contact'] ?? '');
        $staff_type_id = (int)$_POST['staff_type_id'];

        if (!$name || !$staff_type_id) {
            flash('Name and Staff Type are required');
            header('Location: staff.php');
            exit;
        }

        $default_password = password_hash('password123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("SELECT user_type_id FROM user_type WHERE role='staff' LIMIT 1");
        $stmt->execute();
        $user_type_id = $stmt->fetchColumn();

        $username = strtolower(str_replace(' ', '.', $name));

        $stmt = $pdo->prepare("INSERT INTO users (username, password, user_type_id) VALUES (?, ?, ?)");
        $stmt->execute([$username, $default_password, $user_type_id]);
        $user_id = $pdo->lastInsertId();

        $stmt = $pdo->prepare("INSERT INTO staff (user_id, staff_type_id, name, contact_number) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $staff_type_id, $name, $contact]);

        logActivity($conn, $session_user_id, $session_username, "Create Staff", "Staff", 
            "Created staff: $name (Username: $username, Contact: $contact, Staff Type ID: $staff_type_id)"
        );

        flash("Staff created & account generated: Username: $username | Password: password123");
        header('Location: staff.php');
        exit;
    }

    /* UPDATE STAFF */
    if (isset($_POST['update_staff'])) {
        $staff_id = (int)$_POST['staff_id'];
        $name = trim($_POST['name']);
        $contact = trim($_POST['contact']);
        $staff_type_id = (int)$_POST['staff_type_id'];

        $stmt = $pdo->prepare("SELECT name, contact_number, staff_type_id FROM staff WHERE staff_id = ?");
        $stmt->execute([$staff_id]);
        $old = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("UPDATE staff SET name = ?, contact_number = ?, staff_type_id = ? WHERE staff_id = ?");
        $stmt->execute([$name, $contact, $staff_type_id, $staff_id]);

        $changes = [];
        if ($old['name'] !== $name) $changes[] = "Name: {$old['name']} → $name";
        if (trim($old['contact_number']) !== $contact) $changes[] = "Contact: {$old['contact_number']} → $contact";
        if ($old['staff_type_id'] != $staff_type_id) $changes[] = "Staff Type ID: {$old['staff_type_id']} → $staff_type_id";

        if (!empty($changes)) {
            logActivity($conn, $session_user_id, $session_username, "Update Staff", "Staff",
                "Updated staff #$staff_id — " . implode("; ", $changes)
            );
        }

        flash('Staff updated successfully');
        header('Location: staff.php');
        exit;
    }
    /* DELETE STAFF */
    if (isset($_POST['delete_staff'])) {
        $staff_id = (int)$_POST['staff_id'];

        // Fetch staff info including user_id
        $stmt = $pdo->prepare("SELECT name, contact_number, staff_type_id, user_id FROM staff WHERE staff_id = ?");
        $stmt->execute([$staff_id]);
        $old = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$old) {
            flash("Staff not found.");
            header('Location: staff.php');
            exit;
        }

        try {
            // Start transaction to avoid orphaned data
            $pdo->beginTransaction();

            // Delete staff
            $stmt = $pdo->prepare("DELETE FROM staff WHERE staff_id = ?");
            $stmt->execute([$staff_id]);

            // Delete corresponding user
            $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->execute([$old['user_id']]);

            $pdo->commit();

            logActivity($conn, $session_user_id, $session_username, "Delete Staff", "Staff",
                "Deleted staff #$staff_id — Name: {$old['name']}, Contact: {$old['contact_number']}, Staff Type ID: {$old['staff_type_id']}, Username: user_id {$old['user_id']}"
            );

            flash('Staff and account deleted successfully');
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '23000') {
                flash("Cannot delete staff '{$old['name']}' because there are related records (appointments, medical records, etc.)");
            } else {
                flash("Error deleting staff: " . $e->getMessage());
            }
        }

        header('Location: staff.php');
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

    <!-- Page Header -->
    <div class="flex items-center justify-between mb-6">
      <div>
        <h2 class="text-2xl font-bold text-gray-800">Staff Management</h2>
        <p class="text-gray-600 mt-1">Manage medical staff and their roles</p>
      </div>
      <button onclick="document.getElementById('modal-add-staff').classList.remove('hidden')" class="btn-primary">
        <i class="fas fa-user-plus mr-2"></i>New Staff
      </button>
    </div>

    <!-- Staff Table -->
    <div class="glass-effect rounded-2xl shadow-xl border border-white overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b-2 border-blue-500">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ID</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Staff Member</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Role</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Contact</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <?php
              $stmt = $pdo->query('SELECT s.*, sp.role FROM staff s LEFT JOIN staff_position sp USING(staff_type_id)');
              while($r = $stmt->fetch()):
            ?>
            <tr class="hover:bg-blue-50 transition-colors" id="row-<?= $r['staff_id'] ?>">
              <td class="px-6 py-4 text-sm text-gray-900"><?= h($r['staff_id']) ?></td>
              <td class="px-6 py-4 font-bold text-sm text-gray-900"><?= h($r['name']) ?></td>
              <td class="px-6 py-4 text-sm">
                <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">
                  <?= h($r['role']) ?>
                </span>
              </td>
              <td class="px-6 py-4 text-sm text-gray-900"><?= h($r['contact_number']) ?></td>
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium flex gap-2">
                <button type="button" onclick="document.getElementById('modal-edit-staff-<?= $r['staff_id'] ?>').classList.remove('hidden')" class="px-3 py-1.5 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition">
                  <i class="fas fa-edit mr-1"></i>Edit
                </button>
                <button type="button" onclick="confirmDeleteStaff(<?= $r['staff_id'] ?>, '<?= h(addslashes($r['name'])) ?>')" class="px-3 py-1.5 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition">
                  <i class="fas fa-trash mr-1"></i>Delete
                </button>
              </td>
            </tr>

            <!-- Edit Staff Modal -->
            <div id="modal-edit-staff-<?= $r['staff_id'] ?>" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
              <div class="bg-white rounded-2xl p-6 w-full max-w-md">
                <h3 class="text-xl font-bold mb-4 text-gray-800">Edit Staff</h3>
                <form method="post">
                  <input type="hidden" name="staff_id" value="<?= h($r['staff_id']) ?>">

                  <div class="mb-4">
                    <label class="block mb-2 font-medium text-gray-700">Name</label>
                    <input type="text" name="name" value="<?= h($r['name']) ?>" required
                      class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500">
                  </div>

                  <div class="mb-4">
                    <label class="block mb-2 font-medium text-gray-700">Contact</label>
                    <input type="text" name="contact" value="<?= h($r['contact_number']) ?>"
                      class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500">
                  </div>

                  <div class="mb-4">
                    <label class="block mb-2 font-medium text-gray-700">Staff Type</label>
                    <select name="staff_type_id" class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500">
                      <?php
                        $types = $pdo->query("SELECT staff_type_id, role FROM staff_position")->fetchAll();
                        foreach ($types as $type) {
                          $sel = $type['staff_type_id'] == $r['staff_type_id'] ? "selected" : "";
                          echo "<option value='{$type['staff_type_id']}' $sel>{$type['role']}</option>";
                        }
                      ?>
                    </select>
                  </div>

                  <div class="flex justify-end gap-2 mt-6">
                    <button type="button" onclick="document.getElementById('modal-edit-staff-<?= $r['staff_id'] ?>').classList.add('hidden')"
                      class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50">Cancel</button>
                    <button name="update_staff" class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700">
                      <i class="fas fa-save mr-2"></i>Update
                    </button>
                  </div>
                </form>
              </div>
            </div>

            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Add Staff Modal -->
    <div id="modal-add-staff" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
      <div class="bg-white rounded-2xl p-6 w-full max-w-md">
        <h3 class="text-xl font-bold mb-4 text-gray-800">New Staff Member</h3>
        <form method="post">
          <div class="mb-4">
            <label class="block mb-2 font-medium text-gray-700">Name</label>
            <input name="name" class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500" required>
          </div>

          <div class="mb-4">
            <label class="block mb-2 font-medium text-gray-700">Contact</label>
            <input name="contact" class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500">
          </div>

          <div class="mb-4">
            <label class="block mb-2 font-medium text-gray-700">Staff Type</label>
            <select name="staff_type_id" class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500" required>
              <option value="">Select staff type</option>
              <?php
                $stmt = $pdo->query("SELECT staff_type_id, role FROM staff_position");
                while ($type = $stmt->fetch()) {
                  echo "<option value=\"{$type['staff_type_id']}\">{$type['role']}</option>";
                }
              ?>
            </select>
          </div>

          <div class="flex justify-end gap-2 mt-6">
            <button type="button" onclick="document.getElementById('modal-add-staff').classList.add('hidden')"
              class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50">Cancel</button>
            <button name="create_staff" class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700">Create Staff</button>
          </div>
        </form>
      </div>
    </div>


    <!-- Delete Staff Modal -->
    <div id="deleteStaffModal" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
      <div class="bg-white rounded-2xl shadow-xl p-6 w-96 text-center">
        <h3 class="text-lg font-medium mb-4">Confirm Deletion</h3>
        <p class="mb-6 text-gray-600" id="deleteStaffMessage"></p>
        <div class="flex justify-center gap-4">
          <button id="cancelDeleteStaff" class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-100">Cancel</button>
          <form method="post" id="confirmDeleteStaffForm">
            <input type="hidden" name="staff_id" id="delete_staff_id">
            <button type="submit" name="delete_staff" class="px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700">Delete</button>
          </form>
        </div>
      </div>
    </div>

  </div>
</main>

<script>
function confirmDeleteStaff(staffId, staffName) {
    document.getElementById('delete_staff_id').value = staffId;
    document.getElementById('deleteStaffMessage').textContent = `Are you sure you want to delete staff "${staffName}"? This action cannot be undone.`;
    document.getElementById('deleteStaffModal').classList.remove('hidden');
}
document.getElementById('cancelDeleteStaff').addEventListener('click', function() {
    document.getElementById('deleteStaffModal').classList.add('hidden');
});
</script>

<?php include 'includes/footer.php'; ?>
