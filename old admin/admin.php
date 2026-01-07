<?php
$dbHost = "localhost";   
$dbName = "medical_center_db";       
$dbUser = "root";          
$dbPass = "";     

try {
    $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    die('DB Connection failed: ' . htmlspecialchars($e->getMessage()));
}

// Simple router
$page = $_GET['page'] ?? 'dashboard';
$action = $_GET['action'] ?? null;

// Flash messages
function flash($msg = null) {
    if ($msg === null) {
        if (!empty($_SESSION['flash'])) {
            $m = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $m;
        }
        return null;
    }
    $_SESSION['flash'] = $msg;
}

session_start();

// Basic helpers
function h($s){ return htmlspecialchars($s ?? ''); }

// Handle POST actions (create/update/delete) - keep examples for patients, staff, inventory
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['create_patient'])) {
        $stmt = $pdo->prepare('INSERT INTO Patient (user_id, name, Date_of_Birth, address, contact_number) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$_POST['user_id'] ?: null, $_POST['name'], $_POST['dob'], $_POST['address'], $_POST['contact'] ?: null]);
        flash('Patient created');
        header('Location: admin.php?page=patients'); exit;
    }

    // Check if the update form was submitted
    if (isset($_POST['update_patient'])) {
        // Sanitize inputs
        $patient_id = (int)$_POST['patient_id'];
        $name       = trim($_POST['name']);
        $dob        = $_POST['dob'];
        $address    = trim($_POST['address']);
        $contact    = trim($_POST['contact']);

        // Prepare and execute the update query
        $stmt = $pdo->prepare("
            UPDATE Patient 
            SET name = :name, 
                Date_of_Birth = :dob, 
                address = :address, 
                contact_number = :contact
            WHERE patient_id = :patient_id
        ");

        $stmt->execute([
            ':name'       => $name,
            ':dob'        => $dob,
            ':address'    => $address,
            ':contact'    => $contact,
            ':patient_id' => $patient_id
        ]);

        // Optional: set a flash message
        $_SESSION['flash'] = "Patient updated successfully.";

        // Redirect to avoid resubmission
        header("Location: admin.php?page=patients");
        exit;
    }

    if (isset($_POST['delete_patient'])) {
        $stmt = $pdo->prepare('DELETE FROM Patient WHERE patient_id = ?');
        $stmt->execute([$_POST['patient_id']]);
        flash('Patient deleted');
        header('Location: admin.php?page=patients'); exit;
    }

    if (isset($_POST['create_staff'])) {
        $name           = trim($_POST['name']);
        $contact        = trim($_POST['contact'] ?? '');
        $staff_type_id  = (int)$_POST['staff_type_id'];

        if (!$name || !$staff_type_id) {
            flash('Name and Staff Type are required');
            header('Location: admin.php?page=staff'); 
            exit;
        }

        // 1️⃣ Create user account (username + default password)
        $default_password = password_hash('password123', PASSWORD_DEFAULT);
        $role = 'staff'; // assume you have a staff user_type_id in user_type table
        $stmt = $pdo->prepare("SELECT user_type_id FROM user_type WHERE role='staff' LIMIT 1");
        $stmt->execute();
        $user_type_id = $stmt->fetchColumn();

        $stmt = $pdo->prepare("INSERT INTO users (username, password, user_type_id) VALUES (?, ?, ?)");
        $username = strtolower(str_replace(' ', '.', $name)); // simple username
        $stmt->execute([$username, $default_password, $user_type_id]);
        $user_id = $pdo->lastInsertId();

        // 2️⃣ Create staff record linked to user_id
        $stmt = $pdo->prepare("INSERT INTO staff (user_id, staff_type_id, name, contact_number) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $staff_type_id, $name, $contact]);

        flash('Staff created and account generated: Username: ' . $username . ' | Password: password123');
        header('Location: admin.php?page=staff'); 
        exit;
    }


    if (isset($_POST['create_medicine'])) {
        $stmt = $pdo->prepare('INSERT INTO Medical_Inventory (edit_by, medicine_name, stock_quantity) VALUES (?, ?, ?)');
        $stmt->execute([$_POST['edit_by'] ?: null, $_POST['medicine_name'], $_POST['stock_quantity'] ?: 0]);
        flash('Medicine added');
        header('Location: admin.php?page=inventory'); exit;
    }

    if (isset($_POST['create_appointment'])) {
        $stmt = $pdo->prepare('INSERT INTO Appointment (patient_id, staff_id, date, time) VALUES (?, ?, ?, ?)');
        $stmt->execute([$_POST['patient_id'], $_POST['staff_id'], $_POST['date'], $_POST['time']]);
        flash('Appointment created');
        header('Location: admin.php?page=appointments'); exit;
    }
}



$allPatients = $pdo->query('SELECT patient_id, name FROM Patient ORDER BY name LIMIT 500')->fetchAll();
$allStaff = $pdo->query('SELECT staff_id, name FROM staff ORDER BY name LIMIT 500')->fetchAll();

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Panel - Clinic</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css" />
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    .card { @apply bg-white rounded-2xl shadow p-6; }
    .muted { @apply text-sm text-gray-500; }
    /* animation of search */
    @keyframes highlightFlash {
    0%   { background-color: #fef08a; }   
    100% { background-color: transparent; }
    }
    .highlight-row {
        animation: highlightFlash 2s ease-in-out;
    }
  </style>
</head>
<body class="bg-slate-50 text-slate-800">
  <div class="min-h-screen flex">
    <!-- Sidebar -->
    <aside class="w-72 bg-white border-r">
  <div class="p-6 border-b flex flex-col items-center">
    <!-- Logo -->
    <img src="Asset/Img/logo.png" alt="Clinic Logo" class="w-20 h-20 mb-2">
    
    <!-- Title and subtitle -->
    <h1 class="text-xl font-semibold">Clinic Admin</h1>
    <p class="muted">Administrator dashboard</p>
  </div>

  <nav class="p-4 space-y-1">
    <a href="admin.php?page=dashboard" class="block px-3 py-2 rounded-md hover:bg-slate-100 <?= $page === 'dashboard' ? 'bg-slate-100 font-medium' : '' ?>">Dashboard</a>
    <a href="admin.php?page=activity" class="block px-3 py-2 rounded-md hover:bg-slate-100 <?= $page === 'activity' ? 'bg-slate-100 font-medium' : '' ?>">Activity log</a>
    <a href="admin.php?page=patients" class="block px-3 py-2 rounded-md hover:bg-slate-100 <?= $page === 'patients' ? 'bg-slate-100 font-medium' : '' ?>">Patients</a>
    <a href="admin.php?page=staff" class="block px-3 py-2 rounded-md hover:bg-slate-100 <?= $page === 'staff' ? 'bg-slate-100 font-medium' : '' ?>">Staff</a>
    <a href="admin.php?page=inventory" class="block px-3 py-2 rounded-md hover:bg-slate-100 <?= $page === 'inventory' ? 'bg-slate-100 font-medium' : '' ?>">Inventory</a>
    <a href="admin.php?page=appointments" class="block px-3 py-2 rounded-md hover:bg-slate-100 <?= $page === 'appointments' ? 'bg-slate-100 font-medium' : '' ?>">Appointments</a>
    <a href="admin.php?page=records" class="block px-3 py-2 rounded-md hover:bg-slate-100 <?= $page === 'records' ? 'bg-slate-100 font-medium' : '' ?>">Medical Records</a>
    <a href="admin.php?page=reports" class="block px-3 py-2 rounded-md hover:bg-slate-100 <?= $page === 'reports' ? 'bg-slate-100 font-medium' : '' ?>">Reports</a>
    <a href="admin.php?page=notifications" class="block px-3 py-2 rounded-md hover:bg-slate-100 <?= $page === 'notifications' ? 'bg-slate-100 font-medium' : '' ?>">Notifications</a>
    
     <!-- Logout Button -->
    <div class="pt-4">
        <button id="logoutBtn" class="w-full text-left px-3 py-2 rounded-md hover:bg-red-100 text-red-700 font-medium flex items-center gap-2">
            <i class="fas fa-sign-out-alt"></i> Logout
        </button>
    </div>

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

            <!-- JS to control modal -->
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

                // Close modal if user clicks outside
                logoutModal.addEventListener('click', (e) => {
                    if(e.target === logoutModal) logoutModal.classList.add('hidden');
                });
            </script>
        </nav>
    </aside>


 <!-- Main -->
<main class="flex-1 p-8 flex justify-center">
  <div class="p-8 pl-10 pr-10 w-full">
    
    <?php if ($m = flash()) : ?>
      <div class="mb-4 p-4 rounded-lg bg-green-50 border border-green-200 text-green-800"><?= h($m) ?></div>
    <?php endif; ?>

    <?php if ($page === 'dashboard'): ?>
      <div class="grid grid-cols-3 gap-6 justify-items-center">


 <!-- GLOBAL SEARCH BOX -->
<div class="relative w-full mb-6 col-span-3">
    <div class="flex items-center bg-white border rounded-xl shadow-sm px-5 py-4 
                focus-within:ring-2 focus-within:ring-green-600 transition 
                max-w-3xl mx-auto w-full">
        
        <!-- Search Icon -->
        <svg class="w-6 h-6 text-gray-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="m21 21-4.35-4.35m0 0a7.5 7.5 0 1 0-10.607-10.607 7.5 7.5 0 0 0 10.607 10.607z" />
        </svg>

        <!-- Input -->
        <input 
            id="globalSearchInput"
            type="text"
            placeholder="Search anything... (Patients, Staff, Inventory, Appointments)"
            class="w-full bg-transparent focus:outline-none text-lg"
            onkeyup="searchEverything()"
            autocomplete="off"
        >
    </div>

    <!-- Search Results -->
    <div id="searchResults"
        class="absolute left-1/2 -translate-x-1/2 mt-2 max-w-3xl w-full 
               bg-white shadow-2xl rounded-xl hidden max-h-96 overflow-y-auto 
               z-[999] border border-gray-200 animate-fade">
    </div>
</div>

      <!-- Animation -->
      <style>
      @keyframes fadeIn {
          from { opacity: 0; transform: translateY(5px); }
          to { opacity: 1; transform: translateY(0); }
      }
      .animate-fade { animation: fadeIn .15s ease-out; }
      </style>

      <script>
      function highlight(text, query) {
          const regex = new RegExp(`(${query})`, "gi");
          return text.replace(regex, "<span class='bg-yellow-200 font-semibold'>$1</span>");
      }

      function searchEverything() {
          const input = document.getElementById("globalSearchInput");
          const query = input.value.trim();
          const box = document.getElementById("searchResults");

          if (query.length < 2) {
              box.classList.add("hidden");
              box.innerHTML = "";
              return;
          }

          box.innerHTML = `
              <div class="p-4 text-gray-500 text-center animate-pulse">
                  Searching...
              </div>
          `;
          box.classList.remove("hidden");

          fetch("search_admin.php?query=" + encodeURIComponent(query))
              .then(res => res.json())
              .then(data => {
                  box.innerHTML = "";

                  if (!Array.isArray(data) || data.length === 0) {
                      box.innerHTML = `
                          <div class="p-4 text-gray-600 italic text-center">
                              No results found
                          </div>
                      `;
                      return;
                  }

                  data.forEach(item => {
                      const icon = {
                          "Patient": "🧑‍⚕️",
                          "Staff": "👨‍💼",
                          "Inventory": "📦",
                          "Appointment": "📅"
                      }[item.category] || "🔍";

                      box.innerHTML += `
                          <div 
                              onclick="window.location='${item.link}'"
                              class="p-4 border-b hover:bg-gray-50 cursor-pointer transition flex gap-3"
                          >
                              <div class="text-2xl">${icon}</div>
                              <div>
                                  <div class="text-xs font-semibold text-green-700 uppercase">${item.category}</div>
                                  <div class="text-lg font-medium text-gray-900">
                                      ${highlight(item.title, query)}
                                  </div>
                                  <div class="text-sm text-gray-600">
                                      ${highlight(item.description, query)}
                                  </div>
                              </div>
                          </div>
                      `;
                  });
              })
              .catch(() => {
                  box.innerHTML = `
                      <div class="p-4 text-red-600 text-center">
                          Error loading results
                      </div>
                  `;
              });
      }
      </script>

        <!-- Overview Card -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg shadow p-6 w-full">
          <h3 class="text-lg font-medium mb-2 text-blue-800">Overview</h3>
          <p class="text-blue-600 mb-4">Quick stats</p>
          <?php
            $pCount = $pdo->query('SELECT COUNT(*) FROM Patient')->fetchColumn();
            $sCount = $pdo->query('SELECT COUNT(*) FROM staff')->fetchColumn();
            $aCount = $pdo->query('SELECT COUNT(*) FROM Appointment')->fetchColumn();
          ?>
          <div class="grid grid-cols-3 gap-4 text-center">
            <div>
              <div class="text-2xl font-bold text-blue-800"><?= h($pCount) ?></div>
              <div class="text-blue-600">Patients</div>
            </div>
            <div>
              <div class="text-2xl font-bold text-blue-800"><?= h($sCount) ?></div>
              <div class="text-blue-600">Staff</div>
            </div>
            <div>
              <div class="text-2xl font-bold text-blue-800"><?= h($aCount) ?></div>
              <div class="text-blue-600">Appointments</div>
            </div>
          </div>
        </div>

        <!-- Recent Appointments Card -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg shadow p-6 col-span-2 w-full">
          <h3 class="text-lg font-medium mb-2 text-blue-800">Recent Appointments</h3>
          <div class="overflow-x-auto mt-4">
            <table class="w-full table-auto border-collapse">
              <thead class="text-left text-sm text-blue-700 border-b">
                <tr>
                  <th class="pb-2">Patient</th>
                  <th>Staff</th>
                  <th>Date</th>
                  <th>Time</th>
                </tr>
              </thead>
              <tbody class="divide-y">
                <?php
                  $stmt = $pdo->query('SELECT a.appointment_id, a.date, a.time, p.name as patient_name, s.name as staff_name FROM Appointment a LEFT JOIN Patient p ON a.patient_id=p.patient_id LEFT JOIN staff s ON a.staff_id=s.staff_id ORDER BY a.date DESC LIMIT 8');
                  while ($row = $stmt->fetch()) :
                ?>
                  <tr class="hover:bg-blue-100">
                    <td class="py-2"><?= h($row['patient_name']) ?></td>
                    <td><?= h($row['staff_name']) ?></td>
                    <td><?= h($row['date']) ?></td>
                    <td><?= h($row['time']) ?></td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </div>

      <!-- patients page -->
      <?php elseif ($page === 'patients'): ?>
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-2xl font-semibold">Patients</h2>
          <button onclick="document.getElementById('modal-add-patient').classList.remove('hidden')" class="px-4 py-2 rounded bg-green-800 text-white">New Patient</button>
        </div>
        <div class="card overflow-x-auto border border-gray-200 rounded-lg shadow p-4 bg-white">
            <table class="w-full table-auto border-collapse">
                <thead class="text-sm text-gray-600 bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-3 py-2 text-left border-r border-gray-200">Patient ID</th>
                    <th class="px-3 py-2 text-left border-r border-gray-200">User ID</th>
                    <th class="px-3 py-2 text-left border-r border-gray-200">Name</th>
                    <th class="px-3 py-2 text-left border-r border-gray-200">Date Of Birth</th>
                    <th class="px-3 py-2 text-left border-r border-gray-200">Address</th>
                    <th class="px-3 py-2 text-left border-r border-gray-200">Age</th>
                    <th class="px-3 py-2 text-left border-r border-gray-200">Contact</th>
                    <th class="px-3 py-2 text-left border-r border-gray-200">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                <?php
                    $stmt = $pdo->query('SELECT * FROM Patient ORDER BY name');
                    while ($r = $stmt->fetch()) :
                    $dob = new DateTime($r['Date_of_Birth']);
                    $today = new DateTime();
                    $age = $today->diff($dob)->y;
                ?>
                    <tr class="hover:bg-gray-50" id="row-<?= $r['patient_id'] ?>">
                        <td class="px-3 py-2 border-r border-gray-200"><?= h($r['patient_id']) ?></td>
                        <td class="px-3 py-2 border-r border-gray-200"><?= h($r['user_id']) ?></td> 
                        <td class="px-3 py-2 border-r border-gray-200"><?= h($r['name']) ?></td>
                        <td class="px-3 py-2 border-r border-gray-200"><?= h($r['Date_of_Birth']) ?></td>
                        <td class="px-3 py-2 border-r border-gray-200"><?= $age ?></td>
                        <td class="px-3 py-2 border-r border-gray-200"><?= h($r['address']) ?></td>
                        <td class="px-3 py-2 border-r border-gray-200"><?= h($r['contact_number']) ?></td>
                        <td class="px-3 py-2">
                         <!-- Edit button -->
                        <button 
                            type="button"
                            onclick="document.getElementById('modal-edit-patient-<?= $r['patient_id'] ?>').classList.remove('hidden')" 
                            class="px-3 py-1 rounded bg-blue-50 text-blue-700 hover:bg-blue-100 transition"
                        >
                            Edit
                        </button>

                        <!-- Delete button -->
                        <form method="post" class="inline-block" onsubmit="return confirm('Delete patient?')">
                        <input type="hidden" name="patient_id" value="<?= h($r['patient_id']) ?>">
                        <button name="delete_patient" class="px-3 py-1 rounded bg-red-50 text-red-700">Delete</button>
                        </form>
                        </td>
                    </tr>

                    <!-- Edit Patient Modal -->
                    <div id="modal-edit-patient-<?= $r['patient_id'] ?>" class="hidden fixed inset-0 flex items-center justify-center bg-black/50">
                    <div class="w-2/5 bg-white rounded-2xl p-6">
                        <h3 class="text-lg font-medium mb-4">Edit Patient</h3>
                        <form method="post">
                        <input type="hidden" name="patient_id" value="<?= h($r['patient_id']) ?>">
                        <label class="block mb-2">Name<input name="name" class="w-full border rounded p-2" value="<?= h($r['name']) ?>" required></label>
                        <label class="block mb-2">Date of Birth<input type="date" name="dob" class="w-full border rounded p-2" value="<?= h($r['Date_of_Birth']) ?>"></label>
                        <label class="block mb-2">Address<textarea name="address" class="w-full border rounded p-2"><?= h($r['address']) ?></textarea></label>
                        <label class="block mb-4">Contact<input name="contact" class="w-full border rounded p-2" value="<?= h($r['contact_number']) ?>"></label>
                        <div class="flex justify-end gap-2">
                            <button type="button" onclick="document.getElementById('modal-edit-patient-<?= $r['patient_id'] ?>').classList.add('hidden')" class="px-4 py-2 rounded bg-red-500">Cancel</button>
                            <button name="update_patient" class="px-4 py-2 rounded bg-green-800 text-white">Update</button>
                        </div>
                        </form>
                    </div>
                    </div>

                <?php endwhile; ?>
                </tbody>
            </table>
            </div>

                    <!-- Add Patient Modal -->
                  <div id="modal-add-patient" class="hidden fixed inset-0 flex items-center justify-center bg-black/50">
                    <div class="w-2/5 bg-white rounded-2xl p-6">
                      <h3 class="text-lg font-medium mb-4">New Patient</h3>
                      <form method="post">
                        <label class="block mb-2">Name<input name="name" class="w-full border rounded p-2" required></label>
                        <label class="block mb-2">Date of Birth<input type="date" name="dob" class="w-full border rounded p-2"></label>
                        <label class="block mb-2">Address<textarea name="address" class="w-full border rounded p-2"></textarea></label>
                        <label class="block mb-4">Contact<input name="contact" class="w-full border rounded p-2"></label>
                        <div class="flex justify-end gap-2">
                          <button type="button" onclick="document.getElementById('modal-add-patient').classList.add('hidden')" class="px-4 py-2 rounded bg-red-500 ">Cancel</button>
                          <button name="create_patient" class="px-4 py-2 rounded bg-green-800 text-white">Create</button>
                        </div>
                      </form>
                    </div>
                  </div>

            <!-- Staff  -->
        <?php elseif ($page === 'staff'): ?>
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-semibold">Staff</h2>
                <button onclick="document.getElementById('modal-add-staff').classList.remove('hidden')" class="px-4 py-2 rounded bg-green-800 text-white">New Staff</button>
            </div>

            <div class="card overflow-x-auto border border-gray-200 rounded-lg shadow p-4 bg-white">
                <table class="w-full table-auto border-collapse">
                    <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-2 border-r border-gray-200 text-left">ID</th>
                            <th class="px-4 py-2 border-r border-gray-200 text-left">Name</th>
                            <th class="px-3 py-2 text-left border-r border-gray-200">Contact</th>
                            <th class="px-3 py-2 text-left border-r border-gray-200">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $stmt = $pdo->query('SELECT * FROM staff'); 
                        while($r = $stmt->fetch()): 
                        ?>
                        <tr class="hover:bg-gray-50 border-b border-gray-200" id="row-<?= $r['staff_id'] ?>">
                            <td class="px-4 py-2 border-r border-gray-200"><?= h($r['staff_id']) ?></td>
                            <td class="px-4 py-2 border-r border-gray-200"><?= h($r['name']) ?></td>
                            <td class="px-4 py-2"><?= h($r['contact_number']) ?></td>
                            <td class="px-3 py-2">
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

              <!-- Add Staff Modal -->
            <div id="modal-add-staff" class="hidden fixed inset-0 flex items-center justify-center bg-black/50">
              <div class="w-2/5 bg-white rounded-2xl p-6">
                <h3 class="text-lg font-medium mb-4">New Staff</h3>
                <form method="post">
                  <label class="block mb-2">
                    Name
                    <input name="name" class="w-full border rounded p-2" required>
                  </label>
                  <label class="block mb-2">
                    Contact
                    <input name="contact" class="w-full border rounded p-2">
                  </label>
                  <label class="block mb-4">
                    Staff Type
                    <select name="staff_type_id" class="w-full border rounded p-2" required>
                      <option value="">Select staff type</option>
                      <?php
                      // Fetch staff types dynamically
                      $stmt = $pdo->query("SELECT staff_type_id, role FROM staff_position");
                      while ($type = $stmt->fetch()) {
                          echo "<option value=\"{$type['staff_type_id']}\">{$type['role']}</option>";
                      }
                      ?>
                    </select>
                  </label>
                  <div class="flex justify-end gap-2">
                    <button type="button" onclick="document.getElementById('modal-add-staff').classList.add('hidden')" class="px-4 py-2 rounded bg-red-500">Cancel</button>
                    <button name="create_staff" class="px-4 py-2 rounded bg-green-800 text-white">Create</button>
                  </div>
                </form>
              </div>
            </div>


                <!-- inbentoryo -->
        <?php elseif ($page === 'inventory'): ?>
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-semibold">Medical Inventory</h2>
                <button onclick="document.getElementById('modal-add-medicine').classList.remove('hidden')" class="px-4 py-2 rounded bg-green-800 text-white">Add Medicine</button>
            </div>

            <div class="card overflow-x-auto border border-gray-200 rounded-lg shadow p-4 bg-white">
                <table class="w-full table-auto border-collapse">
                    <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-2 border-r border-gray-200 text-left">ID</th>
                            <th class="px-4 py-2 border-r border-gray-200 text-left">Medicine</th>
                            <th class="px-4 py-2 border-r border-gray-200 text-left">Stock</th>
                            <th class="px-4 py-2 text-left">Edited By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $stmt = $pdo->query('SELECT m.*, s.name as editor FROM Medical_Inventory m LEFT JOIN staff s ON m.edit_by = s.staff_id'); 
                        while($r=$stmt->fetch()): 
                        ?>
                        <tr class="hover:bg-gray-50 border-b border-gray-200" id="row-<?= $r['medicine_name'] ?>">
                            <td class="px-4 py-2 border-r border-gray-200"><?= h($r['medicine_id']) ?></td>
                            <td class="px-4 py-2 border-r border-gray-200"><?= h($r['medicine_name']) ?></td>
                            <td class="px-4 py-2 border-r border-gray-200"><?= h($r['stock_quantity']) ?></td>
                            <td class="px-4 py-2"><?= h($r['editor']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <!-- Add Medicine Modal -->
        <div id="modal-add-medicine" class="hidden fixed inset-0 flex items-center justify-center bg-black/50">
          <div class="w-2/5 bg-white rounded-2xl p-6">
            <h3 class="text-lg font-medium mb-4">Add Medicine</h3>
            <form method="post">
              <label class="block mb-2">Name<input name="medicine_name" class="w-full border rounded p-2" required></label>
              <label class="block mb-2">Stock Quantity<input type="number" name="stock_quantity" value="0" class="w-full border rounded p-2"></label>
              <label class="block mb-4">Edited by (staff_id)
                <select name="edit_by" class="w-full border rounded p-2">
                  <option value="">--</option>
                  <?php foreach($allStaff as $st): ?>
                    <option value="<?= h($st['staff_id']) ?>"><?= h($st['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <div class="flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modal-add-medicine').classList.add('hidden')" class="px-4 py-2 rounded bg-red-500">Cancel</button>
                <button name="create_medicine" class="px-4 py-2 rounded bg-green-800 text-white">Add</button>
              </div>
            </form>
          </div>
        </div>

        <!-- Appointments -->
      <?php elseif ($page === 'appointments'): ?>
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-2xl font-semibold">Appointments</h2>
            <button onclick="document.getElementById('modal-add-appointment').classList.remove('hidden')" class="px-4 py-2 rounded bg-green-800 text-white">New Appointment</button>
        </div>

        <div class="card overflow-x-auto border border-gray-200 rounded-lg shadow p-4 bg-white">
            <table class="w-full table-auto border-collapse">
                <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-2 border-r border-gray-200 text-left">ID</th>
                        <th class="px-4 py-2 border-r border-gray-200 text-left">Patient</th>
                        <th class="px-4 py-2 border-r border-gray-200 text-left">Staff</th>
                        <th class="px-4 py-2 border-r border-gray-200 text-left">Date</th>
                        <th class="px-4 py-2 text-left">Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $stmt = $pdo->query('SELECT a.*, p.name as patient_name, s.name as staff_name 
                                        FROM Appointment a 
                                        LEFT JOIN Patient p ON a.patient_id=p.patient_id 
                                        LEFT JOIN staff s ON a.staff_id=s.staff_id 
                                        ORDER BY a.date DESC'); 
                    while($r=$stmt->fetch()): 
                    ?>
                    <tr class="hover:bg-gray-50 border-b border-gray-200" id="row-<?= $r['appointment_id'] ?>">
                        <td class="px-4 py-2 border-r border-gray-200"><?= h($r['appointment_id']) ?></td>
                        <td class="px-4 py-2 border-r border-gray-200"><?= h($r['patient_name']) ?></td>
                        <td class="px-4 py-2 border-r border-gray-200"><?= h($r['staff_name']) ?></td>
                        <td class="px-4 py-2 border-r border-gray-200"><?= h($r['date']) ?></td>
                        <td class="px-4 py-2"><?= h($r['time']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Add Appointment Modal -->
        <div id="modal-add-appointment" class="hidden fixed inset-0 flex items-center justify-center bg-black/50">
          <div class="w-2/5 bg-white rounded-2xl p-6">
            <h3 class="text-lg font-medium mb-4">New Appointment</h3>
            <form method="post">
              <label class="block mb-2">Patient
                <select name="patient_id" required class="w-full border rounded p-2">
                  <?php foreach($allPatients as $p): ?>
                    <option value="<?= h($p['patient_id']) ?>"><?= h($p['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label class="block mb-2">Staff
                <select name="staff_id" required class="w-full border rounded p-2">
                  <?php foreach($allStaff as $s): ?>
                    <option value="<?= h($s['staff_id']) ?>"><?= h($s['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label class="block mb-2">Date<input type="date" name="date" class="w-full border rounded p-2" required></label>
              <label class="block mb-4">Time<input type="time" name="time" class="w-full border rounded p-2" required></label>
              <div class="flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modal-add-appointment').classList.add('hidden')" class="px-4 py-2 rounded bg-red-500">Cancel</button>
                <button name="create_appointment" class="px-4 py-2 rounded bg-green-800 text-white">Create</button>
              </div>
            </form>
          </div>
        </div>

        <!-- Medical Records -->
        <?php elseif ($page === 'records'): ?>
        <h2 class="text-2xl font-semibold mb-4">Medical Records</h2>
        <div class="card overflow-x-auto border border-gray-200 rounded-lg shadow p-4 bg-white">
            <table class="w-full min-w-[1200px] table-auto border-collapse">
                <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-2 border-r">ID</th>
                        <th class="px-4 py-2 border-r text-left">Patient</th>
                        <th class="px-4 py-2 border-r text-left">Worker</th>
                        <th class="px-4 py-2 border-r text-left">Visit Date</th>
                        <th class="px-4 py-2 border-r text-left">Type</th>
                        <th class="px-4 py-2 border-r text-left">Diagnosis</th>
                        <th class="px-4 py-2 border-r text-left">Treatment</th>
                        <th class="px-4 py-2 text-left">Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $stmt = $pdo->query("
                        SELECT r.*, 
                              p.name AS patient_name, 
                              s.name AS worker_name
                        FROM MedicalRecord r
                        LEFT JOIN Patient p ON r.patient_id = p.patient_id
                        LEFT JOIN staff s ON r.worker_id = s.staff_id
                        ORDER BY r.visit_date DESC
                    ");
                    while($r = $stmt->fetch()):
                    ?>
                    <tr class="hover:bg-gray-50 border-b border-gray-200" id="row-<?= $r['record_id'] ?>">
                        <td class="px-4 py-2 border-r"><?= h($r['record_id']) ?></td>
                        <td class="px-4 py-2 border-r"><?= h($r['patient_name']) ?></td>
                        <td class="px-4 py-2 border-r"><?= h($r['worker_name']) ?></td>
                        <td class="px-4 py-2 border-r"><?= h($r['visit_date']) ?></td>
                        <td class="px-4 py-2 border-r"><?= h($r['visit_type']) ?></td>

                        <!-- Diagnosis -->
                        <td class="px-4 py-2 border-r max-w-[250px] truncate" title="<?= h($r['diagnosis']) ?>">
                            <?= h($r['diagnosis']) ?>
                        </td>

                        <!-- Treatment -->
                        <td class="px-4 py-2 border-r max-w-[250px] truncate" title="<?= h($r['treatment']) ?>">
                            <?= h($r['treatment']) ?>
                        </td>

                        <!-- Notes -->
                        <td class="px-4 py-2 max-w-[250px] truncate" title="<?= h($r['notes']) ?>">
                            <?= h($r['notes']) ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
         <!-- Reports -->
      <?php elseif ($page === 'reports'): ?>
        <h2 class="text-2xl font-semibold mb-4">Reports</h2>
        <div class="card overflow-x-auto border border-gray-200 rounded-lg shadow p-4 bg-white">
          <table class="w-full min-w-[1200px] table-auto border-collapse">
            <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
                <tr>
                    <th class="px-4 py-2 border-r">ID</th>
                    <th class="px-4 py-2 border-r text-left">Generated By</th>
                    <th class="px-4 py-2 border-r text-left">Date</th>
                    <th class="px-4 py-2 border-r text-left">Patients Served</th>
                </tr>
            </thead>
            <tbody class="divide-y">
              <?php $stmt = $pdo->query('SELECT r.*, s.name as generator FROM Reports r LEFT JOIN staff s ON r.generated_by=s.staff_id ORDER BY r.generate_date DESC'); while($r=$stmt->fetch()): ?>
                <tr>
                  <td class="px-4 py-2 border-r"><?= h($r['report_id']) ?></td>
                  <td class="px-4 py-2 border-r"><?= h($r['generator']) ?></td>
                  <td class="px-4 py-2 border-r"><?= h($r['generate_date']) ?></td>
                  <td class="px-4 py-2 border-r"><?= h($r['patientsserved']) ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>

        <!-- notifs -->
      <?php elseif ($page === 'notifications'): ?>
        <h2 class="text-2xl font-semibold mb-4">Notifications</h2>
        <div class="card overflow-x-auto border border-gray-200 rounded-lg shadow p-4 bg-white">
          <table class="w-full table-auto border-collapse">
            <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
                <tr>
                    <th class="px-4 py-2 border-r">ID</th>
                    <th class="px-4 py-2 border-r text-left">Appointment</th>
                    <th class="px-4 py-2 border-r text-left">Message</th>
                    <th class="px-4 py-2 border-r text-left">Date Sent</th>
                    <th class="px-4 py-2 border-r text-left">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y">
              <?php $stmt = $pdo->query('SELECT n.*, a.date as apt_date FROM Notification n LEFT JOIN Appointment a ON n.appointment_id = a.appointment_id ORDER BY n.date_sent DESC'); while($r=$stmt->fetch()): ?>
                <tr>
                  <td class="py-2"><?= h($r['notification_id']) ?></td>
                  <td class="px-4 py-2 border-r"><?= h($r['appointment_id']) ?> / <?= h($r['apt_date']) ?></td>
                  <td class="px-4 py-2 border-r"><?= h($r['message']) ?></td>
                  <td class="px-4 py-2 border-r"><?= h($r['date_sent']) ?></td>
                  <td class="px-4 py-2 border-r"><?= h($r['status']) ?></td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>

        <!-- activity log -->
        <?php elseif ($page === 'activity'): ?>
        <div class="card p-4 border rounded-lg shadow bg-white">
          <h2 class="text-xl font-semibold mb-4">Activity Log</h2>

          <table class="w-full table-auto border-collapse border border-gray-200">
              <thead class="bg-gray-100">
                  <tr>
                      <th class="border p-2">Username</th>
                      <th class="border p-2">Action</th>
                      <th class="border p-2">Module</th>
                      <th class="border p-2">Details</th>
                      <th class="border p-2">Timestamp</th>
                  </tr>
              </thead>
              <tbody>
                  <?php 
                  // Load activity logs directly from table
                  $stmt = $pdo->query("
                      SELECT username, action, module, details, timestamp 
                      FROM activity_log 
                      ORDER BY timestamp DESC
                  ");

                  while($log = $stmt->fetch()):
                  ?>
                  <tr class="border-b hover:bg-gray-50">
                      <td class="px-4 py-2 border-r"><?= htmlspecialchars($log['username']) ?></td>
                      <td class="px-4 py-2 border-r"><?= htmlspecialchars($log['action']) ?></td>
                      <td class="px-4 py-2 border-r"><?= htmlspecialchars($log['module']) ?></td>
                      <td class="px-4 py-2 border-r"><?= htmlspecialchars($log['details']) ?></td>
                      <td class="px-4 py-2 border-r"><?= $log['timestamp'] ?></td>
                  </tr>
                  <?php endwhile; ?>
              </tbody>
          </table>
        </div>

      <?php else: ?>
        <div class="card">Unknown page</div>
      <?php endif; ?>

    </main>
  </div>

  <script>
    // simple escape hatch to close modals with ESC
    window.addEventListener('keydown', (e)=>{ if(e.key==='Escape') document.querySelectorAll('.hidden:not([id])'); });
    
    // animation of search
    document.addEventListener("DOMContentLoaded", () => {
    const urlParams = new URLSearchParams(window.location.search);
    const highlightId = urlParams.get("view") || urlParams.get("item");

    if (highlightId) {
        const row = document.getElementById("row-" + highlightId);
        if (row) {
            row.classList.add("highlight-row");

            // Scroll to row smoothly
            row.scrollIntoView({ behavior: "smooth", block: "center" });
        }
    }
  });
  </script>
</body>
</html>
