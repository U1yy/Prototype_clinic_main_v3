<?php
require_once 'staff_config.php';

$pageTitle = 'Activity Log';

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
        <h2 class="text-2xl font-bold text-gray-800">Activity Log</h2>
        <p class="text-gray-600 mt-1">View system activity logs</p>
      </div>
    </div>

    <!-- Filter by Module -->
    <div class="mb-6 flex gap-2 flex-wrap">
      <button onclick="filterByModule('all')" class="module-btn active px-4 py-2 rounded-lg bg-green-600 text-white font-medium text-sm">
        All Activities
      </button>
      <button onclick="filterByModule('Appointments')" class="module-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 text-sm">
        Appointments
      </button>
      <button onclick="filterByModule('Medical Records')" class="module-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 text-sm">
        Medical Records
      </button>
      <button onclick="filterByModule('Inventory')" class="module-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 text-sm">
        Inventory
      </button>
      <button onclick="filterByModule('Reports')" class="module-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300 text-sm">
        Reports
      </button>
    </div>

    <div class="bg-white rounded-xl shadow overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Timestamp</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Module</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Details</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <?php 
              $stmt = $pdo->query("
                SELECT * FROM activity_log 
                ORDER BY timestamp DESC 
                LIMIT 100
              ");

              while($log = $stmt->fetch()):
                // Determine icon based on action
                $iconClass = 'fa-info-circle text-blue-500';
                if (strpos($log['action'], 'Create') !== false || strpos($log['action'], 'Add') !== false) {
                  $iconClass = 'fa-plus-circle text-green-500';
                } elseif (strpos($log['action'], 'Update') !== false || strpos($log['action'], 'Edit') !== false) {
                  $iconClass = 'fa-edit text-blue-500';
                } elseif (strpos($log['action'], 'Delete') !== false) {
                  $iconClass = 'fa-trash text-red-500';
                } elseif (strpos($log['action'], 'Approve') !== false) {
                  $iconClass = 'fa-check-circle text-green-500';
                } elseif (strpos($log['action'], 'Reject') !== false) {
                  $iconClass = 'fa-times-circle text-red-500';
                } elseif (strpos($log['action'], 'Generate') !== false) {
                  $iconClass = 'fa-file-alt text-purple-500';
                }
            ?>
              <tr class="hover:bg-gray-50 activity-row" data-module="<?= h($log['module']) ?>">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  <?= date('M d, Y h:i A', strtotime($log['timestamp'])) ?>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="flex items-center">
                    <div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center mr-2">
                      <i class="fas fa-user text-green-600 text-xs"></i>
                    </div>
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
                  <span class="px-2 py-1 text-xs font-medium rounded-full 
                    <?php 
                      $module = $log['module'];
                      if ($module === 'Appointments') echo 'bg-blue-100 text-blue-800';
                      elseif ($module === 'Medical Records') echo 'bg-purple-100 text-purple-800';
                      elseif ($module === 'Inventory') echo 'bg-orange-100 text-orange-800';
                      elseif ($module === 'Reports') echo 'bg-green-100 text-green-800';
                      else echo 'bg-gray-100 text-gray-800';
                    ?>">
                    <?= h($log['module']) ?>
                  </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-600 max-w-md truncate" title="<?= h($log['details']) ?>">
                  <?= h($log['details']) ?>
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
    if (module === 'all' || row.dataset.module === module) {
      row.style.display = '';
    } else {
      row.style.display = 'none';
    }
  });
}
</script>

<?php include 'includes/footer.php'; ?>