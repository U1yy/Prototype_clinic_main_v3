<?php
require_once 'staff_config.php';

$pageTitle = 'Patients';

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
        <h2 class="text-2xl font-bold text-gray-800">Patients</h2>
        <p class="text-gray-600 mt-1">View patient information (Read-only)</p>
      </div>
    </div>

    <!-- Search Box -->
    <div class="mb-6">
      <div class="relative">
        <input 
          type="text" 
          id="searchInput"
          placeholder="Search by name, contact, or address..." 
          class="w-full px-4 py-3 pl-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
          onkeyup="searchPatients()"
        >
        <i class="fas fa-search absolute left-4 top-4 text-gray-400"></i>
      </div>
    </div>

    <div class="bg-white rounded-xl shadow overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date of Birth</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Age</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Address</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200" id="patientTable">
            <?php
              $stmt = $pdo->query('SELECT * FROM Patient ORDER BY name');
              while ($r = $stmt->fetch()) :
              $dob = new DateTime($r['Date_of_Birth']);
              $today = new DateTime();
              $age = $today->diff($dob)->y;
            ?>
              <tr class="hover:bg-gray-50 patient-row" id="row-<?= $r['patient_id'] ?>">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= h($r['patient_id']) ?></td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm font-medium text-gray-900"><?= h($r['name']) ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= h($r['Date_of_Birth']) ?></td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= $age ?> years</td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= h($r['contact_number']) ?></td>
                <td class="px-6 py-4 text-sm text-gray-900 max-w-xs truncate"><?= h($r['address']) ?></td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                  <button onclick="viewPatient(<?= $r['patient_id'] ?>)" class="text-green-600 hover:text-green-900">
                    <i class="fas fa-eye mr-1"></i>View Details
                  </button>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</main>

<!-- View Patient Modal -->
<div id="modal-view-patient" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
  <div class="bg-white rounded-2xl p-6 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
    <div class="flex items-center justify-between mb-4">
      <h3 class="text-xl font-bold text-gray-800">Patient Details</h3>
      <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
        <i class="fas fa-times text-xl"></i>
      </button>
    </div>
    <div id="patientDetails" class="space-y-4">
      <!-- Content loaded via JavaScript -->
    </div>
  </div>
</div>

<script>
function searchPatients() {
  const input = document.getElementById('searchInput').value.toLowerCase();
  const rows = document.querySelectorAll('.patient-row');
  
  rows.forEach(row => {
    const text = row.textContent.toLowerCase();
    row.style.display = text.includes(input) ? '' : 'none';
  });
}

function viewPatient(patientId) {
  fetch(`staff_get_patient.php?id=${patientId}`)
    .then(res => res.json())
    .then(data => {
      if (data.error) {
        alert(data.error);
        return;
      }
      
      document.getElementById('patientDetails').innerHTML = `
        <div class="grid grid-cols-2 gap-4">
          <div class="col-span-2 bg-green-50 p-4 rounded-lg">
            <h4 class="font-semibold text-green-800 text-lg">${data.name}</h4>
            <p class="text-green-600 text-sm">Patient ID: ${data.patient_id}</p>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-600">Date of Birth</label>
            <p class="text-gray-900">${data.Date_of_Birth}</p>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-600">Age</label>
            <p class="text-gray-900">${data.age} years</p>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-600">Contact Number</label>
            <p class="text-gray-900">${data.contact_number || 'N/A'}</p>
          </div>
          
          <div class="col-span-2">
            <label class="block text-sm font-medium text-gray-600">Address</label>
            <p class="text-gray-900">${data.address || 'N/A'}</p>
          </div>

          <div class="col-span-2 bg-gray-50 p-4 rounded-lg">
            <h5 class="font-semibold text-gray-800 mb-2">Recent Medical Records</h5>
            <div id="recentRecords"></div>
          </div>
        </div>
      `;
      
      // Load recent records
      if (data.records && data.records.length > 0) {
        let recordsHtml = '<div class="space-y-2">';
        data.records.forEach(record => {
          recordsHtml += `
            <div class="border-l-4 border-green-500 pl-3 py-1">
              <p class="text-sm font-medium">${record.visit_date} - ${record.visit_type}</p>
              <p class="text-xs text-gray-600">${record.diagnosis}</p>
            </div>
          `;
        });
        recordsHtml += '</div>';
        document.getElementById('recentRecords').innerHTML = recordsHtml;
      } else {
        document.getElementById('recentRecords').innerHTML = '<p class="text-sm text-gray-500">No medical records found</p>';
      }
      
      document.getElementById('modal-view-patient').classList.remove('hidden');
    })
    .catch(err => {
      alert('Error loading patient details');
      console.error(err);
    });
}

function closeModal() {
  document.getElementById('modal-view-patient').classList.add('hidden');
}
</script>

<?php include 'includes/footer.php'; ?>