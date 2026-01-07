<?php
require_once 'config.php';
date_default_timezone_set('Asia/Manila');
$pageTitle = 'Dashboard';

// Get statistics
$pCount = $pdo->query('SELECT COUNT(*) FROM Patient')->fetchColumn();
$sCount = $pdo->query('SELECT COUNT(*) FROM staff')->fetchColumn();
$aCount = $pdo->query('SELECT COUNT(*) FROM Appointment')->fetchColumn();
$lowStockCount = $pdo->query('SELECT COUNT(*) FROM Medical_Inventory WHERE stock_quantity < 10')->fetchColumn();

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

    <!-- Welcome Header -->
    <div class="mb-8 glass-effect rounded-3xl p-8 shadow-xl border border-white">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-4xl font-bold mb-2">
            <span class="bg-gradient-to-r from-blue-600 to-yellow-600 bg-clip-text text-transparent">
              Administrator Dashboard
            </span>
          </h1>
          <p class="text-gray-600 flex items-center gap-2">
            <i class="fas fa-calendar-day text-blue-500"></i>
            <?= date('l, F j, Y') ?> • 
            <i class="fas fa-clock text-blue-500"></i>
            <?= date('g:i A') ?>
          </p>
        </div>
        <div class="hidden md:block">
          <div class="w-24 h-24 medical-gradient rounded-full flex items-center justify-center shadow-2xl">
            <img src="Includes/bacoor.png" alt="bacoor Logo" class="w-full h-full object-cover">
          </div>
        </div>
      </div>
    </div>

    <?php include 'includes/search.php'; ?>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
      
      <!-- Total Patients -->
      <div class="medical-gradient rounded-2xl shadow-xl p-6 text-blue-700 bg-blue-300 stat-card animate-fade">
        <div class="flex items-start justify-between mb-4">
          <div>
            <p class="text-blue-700 text-sm font-semibold uppercase tracking-wide">Total</p>
            <h3 class="text-5xl font-bold mt-2"><?= h($pCount) ?></h3>
          </div>
          <div class="w-14 h-14 bg-white bg-opacity-20 rounded-2xl flex items-center justify-center">
            <i class="fas fa-users text-3xl"></i>
          </div>
        </div>
        <p class="text-blue-700 text-sm">Registered Patients</p>
        <div class="mt-3 h-1 bg-white bg-opacity-20 rounded-full overflow-hidden">
          <div class="h-full bg-white rounded-full" style="width: 75%"></div>
        </div>
      </div>

      <!-- Total Staff -->
      <div class="medical-gradient-2 rounded-2xl shadow-xl p-6 text-green-700 bg-green-300 stat-card animate-fade" style="animation-delay: 0.1s">
        <div class="flex items-start justify-between mb-4">
          <div>
            <p class="text-green-700 text-sm font-semibold uppercase tracking-wide">Total</p>
            <h3 class="text-5xl font-bold mt-2"><?= h($sCount) ?></h3>
          </div>
          <div class="w-14 h-14 bg-white bg-opacity-20 rounded-2xl flex items-center justify-center">
            <i class="fas fa-user-md text-3xl"></i>
          </div>
        </div>
        <p class="text-green-700 text-sm">Staff Members</p>
        <div class="mt-3 h-1 bg-white bg-opacity-20 rounded-full overflow-hidden">
          <div class="h-full bg-white rounded-full" style="width: 60%"></div>
        </div>
      </div>

      <!-- Total Appointments -->
      <div class="medical-gradient-3 rounded-2xl shadow-xl p-6 text-purple-700 bg-purple-300 stat-card animate-fade" style="animation-delay: 0.2s">
        <div class="flex items-start justify-between mb-4">
          <div>
            <p class="text-purple-700 text-sm font-semibold uppercase tracking-wide">Total</p>
            <h3 class="text-5xl font-bold mt-2"><?= h($aCount) ?></h3>
          </div>
          <div class="w-14 h-14 bg-white bg-opacity-20 rounded-2xl flex items-center justify-center">
            <i class="fas fa-calendar-check text-3xl"></i>
          </div>
        </div>
        <p class="text-purple-700 text-sm">Appointments</p>
        <div class="mt-3 h-1 bg-white bg-opacity-20 rounded-full overflow-hidden">
          <div class="h-full bg-white rounded-full" style="width: 85%"></div>
        </div>
      </div>

      <!-- Low Stock Alert -->
      <div class="relative group overflow-visible medical-gradient-4 rounded-2xl shadow-xl p-6 text-yellow-700 bg-yellow-300 stat-card animate-fade cursor-pointer"
          style="animation-delay: 0.3s">

        <!-- Tooltip -->
        <div class="absolute bottom-full left-1/2 -translate-x-1/2 mb-3
                    opacity-0 group-hover:opacity-100
                    pointer-events-none
                    transition-opacity duration-200
                    bg-gray-900 text-white text-sm rounded-lg px-4 py-3
                    shadow-2xl z-[9999] w-56">

          <p class="font-semibold mb-1">Stock Levels</p>
          <ul class="text-xs space-y-1">
            <li>🔴 Low: &lt; 10</li>
          </ul>

          <!-- Arrow -->
          <div class="absolute top-full left-1/2 -translate-x-1/2
                      w-3 h-3 bg-gray-900 rotate-45"></div>
        </div>

        <!-- Card Content -->
        <div class="flex items-start justify-between mb-4">
          <div>
            <p class="text-orange-700 text-sm font-semibold uppercase tracking-wide">
              Low Stock
            </p>
            <h3 class="text-5xl font-bold mt-2"><?= h($lowStockCount) ?></h3>
          </div>
          <div class="w-14 h-14 bg-white bg-opacity-20 rounded-2xl flex items-center justify-center">
            <i class="fas fa-exclamation-triangle text-3xl"></i>
          </div>
        </div>

        <p class="text-orange-700 text-sm">Items Need Restocking</p>

        <div class="mt-3 h-1 bg-white bg-opacity-20 rounded-full overflow-hidden">
          <div class="h-full bg-white rounded-full"
              style="width: <?= min(($lowStockCount / 20) * 100, 100) ?>%">
          </div>
        </div>
      </div>
  </div>

    <!-- Recent Appointments -->
    <div class="glass-effect rounded-2xl shadow-xl p-6 border border-white">
      <div class="flex items-center justify-between mb-6">
        <h3 class="text-xl font-bold text-gray-800 flex items-center gap-2">
          <div class="w-10 h-10 medical-gradient rounded-xl flex items-center justify-center">
            <i class="fas fa-calendar-check text-white"></i>
          </div>
          Recent Appointments
        </h3>
        <a href="appointments.php" class="text-blue-600 hover:text-blue-700 font-semibold flex items-center gap-2 transition-all hover:gap-3">
          View All <i class="fas fa-arrow-right"></i>
        </a>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full table-auto">
          <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b-2 border-blue-500">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Patient</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Staff</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Date</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Time</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <?php
              $stmt = $pdo->query('SELECT a.appointment_id, a.date, a.time, p.name as patient_name, s.name as staff_name FROM Appointment a LEFT JOIN Patient p ON a.patient_id=p.patient_id LEFT JOIN staff s ON a.staff_id=s.staff_id ORDER BY a.date DESC LIMIT 8');
              while ($row = $stmt->fetch()) :
            ?>
              <tr class="hover:bg-blue-50 transition-colors">
                <td class="px-6 py-4">
                  <div class="flex items-center gap-3">
                    <span class="font-medium text-gray-800"><?= h($row['patient_name']) ?></span>
                  </div>
                </td>
                <td class="px-6 py-4 text-gray-700"><?= h($row['staff_name']) ?></td>
                <td class="px-6 py-4 text-gray-700">
                  <span class="flex items-center gap-1">
                    <i class="far fa-calendar text-blue-500"></i>
                    <?= date('M d, Y', strtotime($row['date'])) ?>
                  </span>
                </td>
                <td class="px-6 py-4 text-gray-700">
                  <span class="flex items-center gap-1">
                    <i class="far fa-clock text-purple-500"></i>
                    <?= date('h:i A', strtotime($row['time'])) ?>
                  </span>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</main>

<?php include 'includes/footer.php'; ?>