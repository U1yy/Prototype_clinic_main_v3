<?php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>

<aside class="w-72 bg-white border-r shadow-sm min-h-screen flex flex-col">
  
  <!-- Logo + Header -->
  <div class="p-6 border-b bg-gradient-to-b from-blue-50 to-white">
    <div class="flex flex-col items-center">
      <div class="w-20 h-20 rounded-full overflow-hidden shadow">
        <img src="Includes/Logo.png" alt="Clinic Logo" class="w-full h-full object-cover">
      </div>
      
      <h1 class="text-xl font-bold mt-3 tracking-wide text-green-700">Clinic Admin</h1>
      <p class="text-sm text-gray-500">Administrator Dashboard</p>
    </div>
  </div>

  <!-- Navigation -->
  <nav class="flex-1 p-4 space-y-1">

    <?php  
      $menu = [
        "dashboard"     => ["Dashboard", "fa-solid fa-chart-line"],
        "activity_log"  => ["Activity Log", "fa-solid fa-clipboard-list"],
        "patients"      => ["Patients", "fa-solid fa-users"],
        "staff"         => ["Staff", "fa-solid fa-user-nurse"],
        "inventory"     => ["Inventory", "fa-solid fa-boxes-stacked"],
        "transactions"  => ["Transactions", "fa-solid fa-cart-plus"],
        "appointments"  => ["Appointments", "fa-solid fa-calendar-check"],
        "records"       => ["Medical Records", "fa-solid fa-file-medical"],
        "reports"       => ["Reports", "fa-solid fa-chart-bar"],
        "notifications" => ["Notifications", "fa-solid fa-bell"],
      ];

      foreach ($menu as $file => $item) {
        $isActive = ($currentPage === $file);
        echo '
        <a href="'.$file.'.php"
          class="flex items-center gap-3 px-3 py-2 rounded-md transition-all 
          '.($isActive 
            ? 'bg-green-100 text-green-700 font-medium' 
            : 'text-gray-700 hover:bg-gray-100').'
          ">
          <i class="'.$item[1].' w-5"></i>
          '.$item[0].'
        </a>';
      }
    ?>

    <!-- Logout -->
    <div class="pt-4 mt-4 border-t">
      <button id="logoutBtn" 
        class="w-full flex items-center gap-3 px-3 py-2 rounded-md 
               hover:bg-red-50 text-red-600 transition font-medium">
        <i class="fa-solid fa-right-from-bracket"></i>
        Logout
      </button>
    </div>
  </nav>
</aside>

<!-- Logout Modal -->
<div id="logoutModal" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
  <div class="bg-white rounded-xl shadow-xl p-6 w-96 text-center">
    <h3 class="text-lg font-semibold mb-3">Confirm Logout</h3>
    <p class="text-gray-600 mb-6">Are you sure you want to logout?</p>

    <div class="flex justify-center gap-4">
      <button id="cancelLogout" class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-100">
        Cancel
      </button>
      <a href="logout.php" class="px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700">
        Logout
      </a>
    </div>
  </div>
</div>

<!-- Logout Modal Script -->
<script>
  const logoutBtn = document.getElementById('logoutBtn');
  const logoutModal = document.getElementById('logoutModal');
  const cancelBtn = document.getElementById('cancelLogout');

  logoutBtn.onclick = () => logoutModal.classList.remove('hidden');
  cancelBtn.onclick = () => logoutModal.classList.add('hidden');

  logoutModal.onclick = (e) => {
    if (e.target === logoutModal) logoutModal.classList.add('hidden');
  };
</script>
