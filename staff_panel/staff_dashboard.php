<?php
require_once 'staff_config.php';

$pageTitle = 'Dashboard';

// Get statistics
$pendingCount = $pdo->query("SELECT COUNT(*) FROM Appointment WHERE status='Pending'")->fetchColumn();
$approvedToday = $pdo->query("SELECT COUNT(*) FROM Appointment WHERE status='Approved' AND date = CURDATE()")->fetchColumn();
$patientsTotal = $pdo->query('SELECT COUNT(*) FROM Patient')->fetchColumn();
$lowStockCount = $pdo->query('SELECT COUNT(*) FROM Medical_Inventory WHERE stock_quantity < 10')->fetchColumn();

// Get recent appointments
$recentAppointments = $pdo->query("
    SELECT a.*, p.name as patient_name 
    FROM Appointment a 
    LEFT JOIN Patient p ON a.patient_id = p.patient_id 
    WHERE a.staff_id = {$currentStaff['staff_id']}
    ORDER BY a.date DESC, a.time DESC 
    LIMIT 5
")->fetchAll();

// Get unread notifications
$unreadNotifs = $pdo->query("SELECT COUNT(*) FROM Notification WHERE status='Unread'")->fetchColumn();

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<main class="flex-1 p-8">
  <div class="max-w-7xl mx-auto">
    
    <?php if ($m = flash()) : ?>
      <div class="mb-4 p-4 rounded-lg bg-green-50 border border-green-200 text-green-800 flash-message transition-opacity"><?= h($m) ?></div>
    <?php endif; ?>

    <div class="mb-6">
      <h1 class="text-3xl font-bold text-gray-800">Welcome, <?= h($currentStaff['name']) ?>!</h1>
      <p class="text-gray-600 mt-1">Here's what's happening today</p>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
      
      <!-- Pending Appointments -->
      <div class="bg-gradient-to-br from-yellow-400 to-yellow-500 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-yellow-100 text-sm font-medium">Pending</p>
            <h3 class="text-3xl font-bold mt-1"><?= $pendingCount ?></h3>
            <p class="text-yellow-100 text-xs mt-1">Appointments</p>
          </div>
          <div class="bg-yellow-600 bg-opacity-30 rounded-full p-3">
            <i class="fas fa-clock text-2xl"></i>
          </div>
        </div>
      </div>

      <!-- Today's Approved -->
      <div class="bg-gradient-to-br from-green-400 to-green-500 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-green-100 text-sm font-medium">Today</p>
            <h3 class="text-3xl font-bold mt-1"><?= $approvedToday ?></h3>
            <p class="text-green-100 text-xs mt-1">Approved</p>
          </div>
          <div class="bg-green-600 bg-opacity-30 rounded-full p-3">
            <i class="fas fa-check-circle text-2xl"></i>
          </div>
        </div>
      </div>

      <!-- Total Patients -->
      <div class="bg-gradient-to-br from-blue-400 to-blue-500 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-blue-100 text-sm font-medium">Total</p>
            <h3 class="text-3xl font-bold mt-1"><?= $patientsTotal ?></h3>
            <p class="text-blue-100 text-xs mt-1">Patients</p>
          </div>
          <div class="bg-blue-600 bg-opacity-30 rounded-full p-3">
            <i class="fas fa-users text-2xl"></i>
          </div>
        </div>
      </div>

      <!-- Low Stock Alert -->
      <div class="bg-gradient-to-br from-red-400 to-red-500 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-red-100 text-sm font-medium">Low Stock</p>
            <h3 class="text-3xl font-bold mt-1"><?= $lowStockCount ?></h3>
            <p class="text-red-100 text-xs mt-1">Items</p>
          </div>
          <div class="bg-red-600 bg-opacity-30 rounded-full p-3">
            <i class="fas fa-exclamation-triangle text-2xl"></i>
          </div>
        </div>
      </div>

    </div>

    <!-- Recent Activity -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      
      <!-- Recent Appointments -->
      <div class="bg-white rounded-xl shadow p-6">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-lg font-semibold text-gray-800">Recent Appointments</h3>
          <a href="staff_appointments.php" class="text-green-600 hover:text-green-700 text-sm font-medium">View All →</a>
        </div>
        <div class="space-y-3">
          <?php if (empty($recentAppointments)): ?>
            <p class="text-gray-500 text-center py-4">No appointments yet</p>
          <?php else: ?>
            <?php foreach($recentAppointments as $apt): ?>
              <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                <div class="flex-1">
                  <p class="font-medium text-gray-800"><?= h($apt['patient_name']) ?></p>
                  <p class="text-sm text-gray-600">
                    <i class="far fa-calendar mr-1"></i><?= h($apt['date']) ?> 
                    <i class="far fa-clock ml-2 mr-1"></i><?= h($apt['time']) ?>
                  </p>
                </div>
                <span class="status-badge status-<?= strtolower($apt['status']) ?>">
                  <?= h($apt['status']) ?>
                </span>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="bg-white rounded-xl shadow p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Quick Actions</h3>
        <div class="grid grid-cols-2 gap-3">
          
          <a href="staff_appointments.php" class="flex flex-col items-center justify-center p-4 bg-green-50 hover:bg-green-100 rounded-lg transition group">
            <i class="fas fa-calendar-check text-3xl text-green-600 mb-2 group-hover:scale-110 transition-transform"></i>
            <span class="text-sm font-medium text-gray-700">Manage Appointments</span>
          </a>

          <a href="staff_records.php?action=add" class="flex flex-col items-center justify-center p-4 bg-blue-50 hover:bg-blue-100 rounded-lg transition group">
            <i class="fas fa-file-medical-alt text-3xl text-blue-600 mb-2 group-hover:scale-110 transition-transform"></i>
            <span class="text-sm font-medium text-gray-700">Add Record</span>
          </a>

          <a href="staff_inventory.php" class="flex flex-col items-center justify-center p-4 bg-purple-50 hover:bg-purple-100 rounded-lg transition group">
            <i class="fas fa-pills text-3xl text-purple-600 mb-2 group-hover:scale-110 transition-transform"></i>
            <span class="text-sm font-medium text-gray-700">Update Stock</span>
          </a>

          <a href="staff_reports.php" class="flex flex-col items-center justify-center p-4 bg-orange-50 hover:bg-orange-100 rounded-lg transition group">
            <i class="fas fa-chart-line text-3xl text-orange-600 mb-2 group-hover:scale-110 transition-transform"></i>
            <span class="text-sm font-medium text-gray-700">Generate Report</span>
          </a>

        </div>
      </div>

    </div>

    <!-- Notifications Banner -->
    <?php if ($unreadNotifs > 0): ?>
      <div class="mt-6 bg-blue-50 border-l-4 border-blue-500 p-4 rounded-r-lg">
        <div class="flex items-center">
          <i class="fas fa-bell text-blue-500 text-xl mr-3"></i>
          <div class="flex-1">
            <p class="text-blue-800 font-medium">You have <?= $unreadNotifs ?> unread notification<?= $unreadNotifs > 1 ? 's' : '' ?></p>
            <p class="text-blue-600 text-sm">Check your notifications to stay updated</p>
          </div>
          <a href="staff_notifications.php" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition">
            View
          </a>
        </div>
      </div>
    <?php endif; ?>

  </div>
</main>

<?php include 'includes/footer.php'; ?>