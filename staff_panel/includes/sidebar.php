<?php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>

<aside class="w-72 bg-white border-r">
  <div class="p-6 border-b flex flex-col items-center">
    <img src="includes/staff.png" alt="Clinic Logo" class="w-20 h-20 mb-2">
    <h1 class="text-xl font-semibold">Clinic Staff</h1>
    <p class="muted">Staff dashboard</p>
    <div class="mt-3 text-center">
      <p class="font-medium text-green-700"><?= h($currentStaff['name']) ?></p>
      <p class="text-xs text-gray-500">Staff ID: <?= h($currentStaff['staff_id']) ?></p>
    </div>
  </div>

  <nav class="p-4 space-y-1">
    <a href="staff_dashboard.php" class="block px-3 py-2 rounded-md hover:bg-slate-100 <?= $currentPage === 'staff_dashboard' ? 'bg-slate-100 font-medium' : '' ?>">
      <i class="fas fa-home w-5"></i> Dashboard
    </a>
    <a href="staff_appointments.php" class="block px-3 py-2 rounded-md hover:bg-slate-100 <?= $currentPage === 'staff_appointments' ? 'bg-slate-100 font-medium' : '' ?>">
      <i class="fas fa-calendar-check w-5"></i> Appointments
    </a>
    <a href="staff_patients.php" class="block px-3 py-2 rounded-md hover:bg-slate-100 <?= $currentPage === 'staff_patients' ? 'bg-slate-100 font-medium' : '' ?>">
      <i class="fas fa-users w-5"></i> Patients
    </a>
    <a href="staff_records.php" class="block px-3 py-2 rounded-md hover:bg-slate-100 <?= $currentPage === 'staff_records' ? 'bg-slate-100 font-medium' : '' ?>">
      <i class="fas fa-file-medical w-5"></i> Medical Records
    </a>
    <a href="staff_inventory.php" class="block px-3 py-2 rounded-md hover:bg-slate-100 <?= $currentPage === 'staff_inventory' ? 'bg-slate-100 font-medium' : '' ?>">
      <i class="fas fa-pills w-5"></i> Inventory
    </a>
    <a href="staff_reports.php" class="block px-3 py-2 rounded-md hover:bg-slate-100 <?= $currentPage === 'staff_reports' ? 'bg-slate-100 font-medium' : '' ?>">
      <i class="fas fa-chart-bar w-5"></i> Reports
    </a>
    <a href="staff_notifications.php" class="block px-3 py-2 rounded-md hover:bg-slate-100 <?= $currentPage === 'staff_notifications' ? 'bg-slate-100 font-medium' : '' ?>">
      <i class="fas fa-bell w-5"></i> Notifications
    </a>
    <div class="pt-4">
      <button id="logoutBtn" class="w-full text-left px-3 py-2 rounded-md hover:bg-red-100 text-red-700 font-medium flex items-center gap-2">
        <i class="fas fa-sign-out-alt"></i> Logout
      </button>
    </div>
  </nav>
</aside>

<!-- Logout Modal -->
<div id="logoutModal" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
  <div class="bg-white rounded-2xl shadow-xl p-6 w-96 text-center">
    <h3 class="text-lg font-medium mb-4">Confirm Logout</h3>
    <p class="mb-6 text-gray-600">Are you sure you want to logout?</p>
    <div class="flex justify-center gap-4">
      <button id="cancelLogout" class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-100">Cancel</button>
      <a href="logout.php" class="px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700">Logout</a>
    </div>
  </div>
</div>

<script>
  const logoutBtn = document.getElementById('logoutBtn');
  const logoutModal = document.getElementById('logoutModal');
  const cancelBtn = document.getElementById('cancelLogout');

  logoutBtn.addEventListener('click', () => {
    logoutModal.classList.remove('hidden');
  });

  cancelBtn.addEventListener('click', () => {
    logoutModal.classList.add('hidden');
  });

  logoutModal.addEventListener('click', (e) => {
    if(e.target === logoutModal) logoutModal.classList.add('hidden');
  });
</script>