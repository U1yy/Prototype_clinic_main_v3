<?php
require_once 'config.php';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Delete a single log entry
    if (isset($_POST['delete_log'])) {
        $log_id = (int)($_POST['log_id'] ?? 0);

        if ($log_id) {
            $stmt = $pdo->prepare("SELECT * FROM activity_log WHERE user_id = ?");
            $stmt->execute([$log_id]);
            $log = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($log) {
                $delete = $pdo->prepare("DELETE FROM activity_log WHERE user_id = ?");
                $delete->execute([$log_id]);
                flash("Log entry deleted successfully.");
            } else {
                flash("Log entry not found.");
            }
        } else {
            flash("Invalid log ID.");
        }

        header('Location: activity_log.php');
        exit;
    }

    // Optional: Delete all logs
    if (isset($_POST['delete_all_logs'])) {
        $pdo->exec("DELETE FROM activity_log");
        flash("All activity logs have been deleted.");
        header('Location: activity_log.php');
        exit;
    }
}

$pageTitle = 'Activity Log';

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
        <h2 class="text-2xl font-bold text-gray-800">Activity Log</h2>
        <p class="text-gray-600 mt-1">View system activity logs</p>
      </div>
      <form method="post" style="display:inline;">
        <button type="submit" name="delete_all_logs" onclick="return confirm('Are you sure you want to delete all activity logs?')" class="px-3 py-1.5 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition">
          <i class="fas fa-trash mr-2"></i>Clear All Logs
        </button>
      </form>
    </div>

    <!-- Filter by Module -->
    <div class="mb-6 flex gap-2 flex-wrap">
      <button onclick="filterByModule('all')" class="module-btn active px-4 py-2 rounded-lg bg-green-600 text-white font-medium text-sm">
        All Activities
      </button>
      <button onclick="filterByModule('Patients')" class="module-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 text-sm">
        Patients
      </button>
      <button onclick="filterByModule('Staff')" class="module-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 text-sm">
        Staff
      </button>
      <button onclick="filterByModule('Appointments')" class="module-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 text-sm">
        Appointments
      </button>
      <button onclick="filterByModule('Inventory')" class="module-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 text-sm">
        Inventory
      </button>
      <button onclick="filterByModule('Medical Record')" class="module-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 text-sm">
        Medical Records
      </button>
    </div>

    <!-- Scrollable Activity Table -->
    <div class="glass-effect rounded-2xl shadow-xl border border-white overflow-hidden" style="max-height:600px; overflow-y:auto;">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b-2 border-blue-500 sticky top-0 z-10">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Timestamp</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">User</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Action</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Module</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Details</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Delete</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <?php 
              $stmt = $pdo->query("SELECT user_id, username, action, module, details, timestamp FROM activity_log ORDER BY timestamp DESC LIMIT 100");
              while($log = $stmt->fetch()):
                $iconClass = 'fa-info-circle text-blue-500';
                if (strpos($log['action'], 'Create') !== false || strpos($log['action'], 'Add') !== false) $iconClass = 'fa-plus-circle text-green-500';
                elseif (strpos($log['action'], 'Update') !== false || strpos($log['action'], 'Edit') !== false) $iconClass = 'fa-edit text-blue-500';
                elseif (strpos($log['action'], 'Delete') !== false) $iconClass = 'fa-trash text-red-500';
            ?>
              <tr class="hover:bg-blue-50 transition-colors activity-row" data-module="<?= h($log['module']) ?>">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  <?= date('M d, Y h:i A', strtotime($log['timestamp'])) ?>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="flex items-center">
                      <span class="text-white text-xs font-bold"><?= strtoupper(substr($log['username'], 0, 2)) ?></span>
                    <span class="text-sm font-medium text-gray-900"><?= h($log['username']) ?></span>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span class="flex items-center text-sm">
                    <i class="fas <?= $iconClass ?> mr-2"></i>
                    <?= h($log['action']) ?>
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span class="px-3 py-1 text-xs font-semibold rounded-full 
                    <?php 
                      $module = $log['module'];
                      if ($module === 'Patients') echo 'bg-blue-100 text-blue-800';
                      elseif ($module === 'Staff') echo 'bg-green-100 text-green-800';
                      elseif ($module === 'Appointments') echo 'bg-purple-100 text-purple-800';
                      elseif ($module === 'Inventory') echo 'bg-orange-100 text-orange-800';
                      elseif ($module === 'Medical Record') echo 'bg-red-100 text-red-800';
                      else echo 'bg-gray-100 text-gray-800';
                    ?>">
                    <?= h($log['module']) ?>
                  </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-600 max-w-md truncate" title="<?= h($log['details']) ?>">
                  <?= h($log['details']) ?>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                  <button onclick="confirmDeleteLog(<?= $log['user_id'] ?>)" class="px-3 py-1.5 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition">
                    <i class="fas fa-trash mr-1"></i>Delete
                  </button>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="mt-4 text-center text-sm text-gray-500">
      Showing last 100 activities
    </div>

  </div>
</main>

<!-- Delete Log Modal -->
<div id="deleteLogModal" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
  <div class="bg-white rounded-2xl shadow-xl p-6 w-96 text-center">
    <h3 class="text-lg font-medium mb-4">Confirm Deletion</h3>
    <p class="mb-6 text-gray-600" id="deleteLogMessage"></p>
    <div class="flex justify-center gap-4">
      <button id="cancelDeleteLog" class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-100">Cancel</button>
      <form method="post" id="confirmDeleteLogForm">
        <input type="hidden" name="log_id" id="delete_log_id">
        <button type="submit" name="delete_log" class="px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700">Delete</button>
      </form>
    </div>
  </div>
</div>

<script>
function filterByModule(module) {
  const rows = document.querySelectorAll('.activity-row');
  const buttons = document.querySelectorAll('.module-btn');
  
  // Update button styles
  buttons.forEach(btn => {
    btn.classList.remove('bg-green-600', 'text-white');
    btn.classList.add('bg-gray-200', 'text-gray-700');
  });
  event.target.classList.remove('bg-gray-200', 'text-gray-700');
  event.target.classList.add('bg-green-600', 'text-white');
  
  // Filter rows
  rows.forEach(row => {
    row.style.display = (module === 'all' || row.dataset.module === module) ? '' : 'none';
  });
}

// Delete Log Modal
function confirmDeleteLog(logId) {
  document.getElementById('delete_log_id').value = logId;
  document.getElementById('deleteLogMessage').textContent = `Are you sure you want to delete this log entry?`;
  document.getElementById('deleteLogModal').classList.remove('hidden');
}
document.getElementById('cancelDeleteLog').addEventListener('click', function() {
  document.getElementById('deleteLogModal').classList.add('hidden');
});
</script>


<?php include 'includes/footer.php'; ?>