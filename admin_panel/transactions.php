<?php
require_once 'config.php';
require_once 'activity.php';

$pageTitle = 'Inventory Transactions';

$session_user_id = $_SESSION['user_id'] ?? null;
$session_username = $_SESSION['username'] ?? 'Unknown User';

// Fetch all inventory transactions
$transactionsStmt = $pdo->query("
    SELECT t.*, s.name AS staff_name, m.medicine_name
    FROM Inventory_Transaction t
    LEFT JOIN staff s ON t.staff_id = s.staff_id
    LEFT JOIN Medical_Inventory m ON t.medicine_id = m.medicine_id
    ORDER BY t.transaction_date DESC
");
$transactions = $transactionsStmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<main class="flex-1 p-8 overflow-y-auto">
  <div class="max-w-7xl mx-auto">

    <div class="flex items-center justify-between mb-6">
      <div>
        <h2 class="text-2xl font-bold text-gray-800">Inventory Transactions</h2>
        <p class="text-gray-600 mt-1">View all inventory actions by staff</p>
      </div>
    </div>

    <div class="glass-effect rounded-2xl shadow-xl border border-white overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b-2 border-blue-500">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ID</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Staff</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Medicine</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Type</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Quantity</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Reason</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Date</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <?php if (!empty($transactions)): ?>
              <?php foreach ($transactions as $t): ?>
                <tr class="hover:bg-blue-50 transition-colors">
                  <td class="px-6 py-4 text-sm text-gray-900"><?= h($t['transaction_id']) ?></td>
                  <td class="px-6 py-4 text-sm text-gray-900"><?= h($t['staff_name'] ?? 'Unknown') ?></td>
                  <td class="px-6 py-4 text-sm text-gray-900"><?= h($t['medicine_name'] ?? 'Unknown') ?></td>
                  <td class="px-6 py-4 text-sm text-gray-900"><?= h($t['transaction_type']) ?></td>
                  <td class="px-6 py-4 text-sm text-gray-900"><?= h($t['quantity']) ?></td>
                  <td class="px-6 py-4 text-sm text-gray-900"><?= h($t['reason']) ?></td>
                  <td class="px-6 py-4 text-sm text-gray-900"><?= h($t['transaction_date']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td class="px-6 py-4 text-center text-gray-500" colspan="7">No transactions found.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</main>

<?php include 'includes/footer.php'; ?>
