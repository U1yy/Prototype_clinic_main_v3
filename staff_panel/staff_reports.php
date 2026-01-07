<?php
require_once 'staff_config.php';

$pageTitle = 'Reports';


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_report'])) {
    $reportMonth = $_POST['report_month']; // e.g., "2025-02"
    $note = trim($_POST['note']);

    // Convert to first and last day of month
    $start_date = date('Y-m-01', strtotime($reportMonth));
    $end_date   = date('Y-m-t', strtotime($reportMonth));

    $selectedMonth = date('Y-m', strtotime($start_date));
    $currentMonth  = date('Y-m');

    // ❌ Prevent future months
    if ($selectedMonth > $currentMonth) {
        flash('You cannot generate a report for a future month.');
        header('Location: staff_reports.php');
        exit;
    }

    // ❌ Prevent duplicate monthly reports
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM Reports 
        WHERE DATE_FORMAT(generate_date, '%Y-%m') = ?
    ");
    $stmt->execute([$selectedMonth]);

    if ($stmt->fetchColumn() > 0) {
        flash('A report for this month already exists.');
        header('Location: staff_reports.php');
        exit;
    }

    // Count unique patients in the month
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT patient_id)
        FROM MedicalRecord
        WHERE visit_date BETWEEN ? AND ?
    ");
    $stmt->execute([$start_date, $end_date]);
    $patientsServed = $stmt->fetchColumn();

    // Insert report
    $stmt = $pdo->prepare("
        INSERT INTO Reports (generated_by, generate_date, patientsserved, note)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([
        $currentStaff['staff_id'],
        $start_date,   // <-- Use the first day of selected month here
        $patientsServed,
        $note
    ]);


    logActivity(
        $pdo,
        $_SESSION['user_id'],
        $currentStaff['name'],
        'Generated',
        'Reports',
        "Monthly Report ($selectedMonth)"
    );

    flash("Report generated successfully for $selectedMonth.");
    header('Location: staff_reports.php');
    exit;
}


/*
|--------------------------------------------------------------------------
| PAGE DATA
|--------------------------------------------------------------------------
*/
$totalReports = $pdo->query('SELECT COUNT(*) FROM Reports')->fetchColumn();
$thisMonthReports = $pdo->query("
    SELECT COUNT(*) 
    FROM Reports 
    WHERE MONTH(generate_date) = MONTH(CURDATE()) 
      AND YEAR(generate_date) = YEAR(CURDATE())
")->fetchColumn();
$totalPatientsServed = $pdo->query('SELECT SUM(patientsserved) FROM Reports')->fetchColumn();

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<main class="flex-1 p-8">
  <div class="max-w-7xl mx-auto">

    <?php if ($m = flash()) : ?>
      <div class="mb-4 p-4 rounded-lg bg-green-50 border border-green-200 text-green-800 flash-message">
        <?= h($m) ?>
      </div>
    <?php endif; ?>

    <div class="flex items-center justify-between mb-6">
      <div>
        <h2 class="text-2xl font-bold text-gray-800">Reports</h2>
        <p class="text-gray-600 mt-1">Generate and view reports</p>
      </div>

      <?php if (true): ?>
        <button onclick="document.getElementById('modal-generate-report').classList.remove('hidden')"
          class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
          <i class="fas fa-plus mr-2"></i>Generate Report
        </button>
      <?php else: ?>
        <button disabled
          class="px-4 py-2 bg-gray-300 text-gray-600 rounded-lg cursor-not-allowed"
          title="You can only generate one report per month">
          <i class="fas fa-lock mr-2"></i>Monthly Limit Reached
        </button>
      <?php endif; ?>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
      <?php
        $totalReports = $pdo->query('SELECT COUNT(*) FROM Reports')->fetchColumn();
        $thisMonthReports = $pdo->query("
          SELECT COUNT(*) 
          FROM Reports 
          WHERE MONTH(generate_date) = MONTH(CURDATE()) 
            AND YEAR(generate_date) = YEAR(CURDATE())
        ")->fetchColumn();
        $totalPatientsServed = $pdo->query('SELECT SUM(patientsserved) FROM Reports')->fetchColumn();
      ?>

      <div class="bg-gradient-to-br from-blue-400 to-blue-500 rounded-xl shadow-lg p-6 text-white">
        <p class="text-blue-100 text-sm font-medium">Total Reports</p>
        <h3 class="text-3xl font-bold mt-1"><?= $totalReports ?></h3>
      </div>

      <div class="bg-gradient-to-br from-purple-400 to-purple-500 rounded-xl shadow-lg p-6 text-white">
        <p class="text-purple-100 text-sm font-medium">This Month</p>
        <h3 class="text-3xl font-bold mt-1"><?= $thisMonthReports ?></h3>
      </div>

      <div class="bg-gradient-to-br from-green-400 to-green-500 rounded-xl shadow-lg p-6 text-white">
        <p class="text-green-100 text-sm font-medium">Total Patients Served</p>
        <h3 class="text-3xl font-bold mt-1"><?= $totalPatientsServed ?></h3>
      </div>
    </div>

    <div class="bg-white rounded-xl shadow overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead class="bg-gray-50 border-b border-gray-200">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Report ID</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Generated By</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patients Served</th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Note</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <?php
              $stmt = $pdo->query('
                SELECT r.*, s.name AS generator
                FROM Reports r
                LEFT JOIN staff s ON r.generated_by = s.staff_id
                ORDER BY r.generate_date DESC
              ');
              while ($r = $stmt->fetch()):
            ?>
              <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 text-sm"><?= h($r['report_id']) ?></td>
                <td class="px-6 py-4 text-sm font-medium"><?= h($r['generator']) ?></td>
                <td class="px-6 py-4 text-sm">
                  <?= date('M d, Y h:i A', strtotime($r['generate_date'])) ?>
                </td>
                <td class="px-6 py-4 text-sm">
                  <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full font-medium">
                    <?= h($r['patientsserved']) ?>
                  </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-600 max-w-xs truncate" title="<?= h($r['note']) ?>">
                  <?= h($r['note']) ?>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</main>

<!-- Generate Report Modal -->
<div id="modal-generate-report" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
  <div class="bg-white rounded-2xl p-6 w-full max-w-md">

    <h3 class="text-xl font-bold mb-4 text-gray-800">Generate Monthly Report</h3>

    <form method="post">

      <!-- Month Selector -->
      <div class="mb-4">
        <label class="block mb-2 font-medium text-gray-700">
          Report Month
        </label>
        <input
          type="month"
          name="report_month"
          required
          class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500"
        >
        <p class="text-sm text-gray-500 mt-1">
          Example: January 2025
        </p>
      </div>

      <div class="mb-4">
        <label class="block mb-2 font-medium text-gray-700">
          Note (Optional)
        </label>
        <textarea
          name="note"
          rows="3"
          class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500"
          placeholder="Add notes for this monthly report..."
        ></textarea>
      </div>

      <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 mb-4">
        <p class="text-sm text-blue-800">
          <i class="fas fa-info-circle mr-1"></i>
          This will automatically count patients served within the selected month.
        </p>
      </div>

      <div class="flex justify-end gap-2">
        <button
          type="button"
          onclick="document.getElementById('modal-generate-report').classList.add('hidden')"
          class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50"
        >
          Cancel
        </button>

        <button
          name="generate_report"
          class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700"
        >
          <i class="fas fa-chart-line mr-2"></i>Generate
        </button>
      </div>

    </form>
  </div>
</div>


<?php include 'includes/footer.php'; ?>
