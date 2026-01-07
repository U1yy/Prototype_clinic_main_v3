<?php
require_once 'staff_config.php';

$pageTitle = 'Inventory';

/*
|----------------------------------------------------------------------
| HANDLE INVENTORY TRANSACTION (STRICT & SAFE)
|---------------------------------------------------------------------- 
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_transaction'])) {

    $medicine_id = (int)($_POST['medicine_id'] ?? 0);
    $transaction_type = $_POST['transaction_type'] ?? '';
    $quantity = (int)($_POST['quantity'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');

    // Validate input
    if ($medicine_id <= 0 || $quantity <= 0 || $transaction_type === '') {
        flash('Invalid transaction data.');
        header('Location: staff_inventory.php');
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Insert transaction
        $stmt = $pdo->prepare("
            INSERT INTO Inventory_Transaction
            (medicine_id, staff_id, transaction_type, quantity, reason)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $medicine_id,
            $currentStaff['staff_id'],
            $transaction_type,
            $quantity,
            $reason
        ]);

        // Update stock based on transaction type
        if ($transaction_type === 'IN') {
            $update = $pdo->prepare("
                UPDATE Medical_Inventory
                SET stock_quantity = stock_quantity + ?
                WHERE medicine_id = ?
            ");
            $update->execute([$quantity, $medicine_id]);
        }
        elseif ($transaction_type === 'OUT') {
            // Prevent negative stock
            $currentStock = $pdo->query("SELECT stock_quantity FROM Medical_Inventory WHERE medicine_id = $medicine_id")->fetchColumn();
            if ($currentStock < $quantity) {
                throw new Exception("Cannot remove more than current stock ($currentStock units).");
            }
            $update = $pdo->prepare("
                UPDATE Medical_Inventory
                SET stock_quantity = stock_quantity - ?
                WHERE medicine_id = ?
            ");
            $update->execute([$quantity, $medicine_id]);
        }
        elseif ($transaction_type === 'ADJUSTMENT') {
            // Strict adjustment: set stock directly
            $update = $pdo->prepare("
                UPDATE Medical_Inventory
                SET stock_quantity = ?
                WHERE medicine_id = ?
            ");
            $update->execute([$quantity, $medicine_id]);
        }

        $pdo->commit();

        // Log activity
        logActivity(
            $pdo,
            $_SESSION['user_id'],
            $currentStaff['name'],
            'Inventory Transaction',
            'Inventory',
            "Medicine ID: $medicine_id | Type: $transaction_type | Qty: $quantity"
        );

        flash('Inventory transaction recorded successfully.');
    } catch (Exception $e) {
        $pdo->rollBack();
        flash('Error: ' . $e->getMessage());
    }

    header('Location: staff_inventory.php');
    exit;
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<main class="flex-1 p-8">
  <div class="max-w-7xl mx-auto">

    <?php if ($m = flash()) : ?>
      <div class="mb-4 p-4 rounded-lg bg-green-50 border border-green-200 text-green-800">
        <?= h($m) ?>
      </div>
    <?php endif; ?>

    <div class="mb-6">
      <h2 class="text-2xl font-bold text-gray-800">Medical Inventory</h2>
      <p class="text-gray-600 mt-1">Stock is based on initial quantity + transactions</p>
    </div>

    <!-- SEARCH -->
    <div class="mb-6">
      <input
        type="text"
        id="searchInput"
        placeholder="Search medicine..."
        class="w-full px-4 py-3 border rounded-lg"
        onkeyup="searchMedicine()"
      >
    </div>

    <?php
    $stmt = $pdo->query("
        SELECT 
            m.medicine_id,
            m.medicine_name,
            m.stock_quantity AS current_stock
        FROM Medical_Inventory m
        ORDER BY m.medicine_name
    ");
    ?>

    <div class="bg-white rounded-xl shadow overflow-hidden">
      <table class="w-full">
        <thead class="bg-gray-50 border-b">
          <tr>
            <th class="px-6 py-3 text-left text-xs text-gray-500">ID</th>
            <th class="px-6 py-3 text-left text-xs text-gray-500">Medicine</th>
            <th class="px-6 py-3 text-left text-xs text-gray-500">Current Stock</th>
            <th class="px-6 py-3 text-left text-xs text-gray-500">Status</th>
            <th class="px-6 py-3 text-left text-xs text-gray-500">Action</th>
          </tr>
        </thead>

        <tbody class="divide-y" id="inventoryTable">
          <?php while ($r = $stmt->fetch()): ?>
            <tr class="medicine-row hover:bg-gray-50">
              <td class="px-6 py-4 text-sm"><?= h($r['medicine_id']) ?></td>
              <td class="px-6 py-4 font-medium"><?= h($r['medicine_name']) ?></td>

              <td class="px-6 py-4 font-bold <?= $r['current_stock'] < 10 ? 'text-red-600' : '' ?>">
                <?= h($r['current_stock']) ?> units
              </td>

              <td class="px-6 py-4">
                <?php if ($r['current_stock'] < 10): ?>
                  <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">Low</span>
                <?php elseif ($r['current_stock'] < 30): ?>
                  <span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">Medium</span>
                <?php else: ?>
                  <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">Good</span>
                <?php endif; ?>
              </td>

              <td class="px-6 py-4">
                <button
                  onclick="openTransactionModal(
                    <?= $r['medicine_id'] ?>,
                    '<?= h($r['medicine_name']) ?>',
                    <?= $r['current_stock'] ?>
                  )"
                  class="text-green-600 hover:text-green-900"
                >
                  <i class="fas fa-plus-circle"></i> Add Transaction
                </button>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>


  <?php
    $txStmt = $pdo->query("
      SELECT 
        t.transaction_id,
        m.medicine_name,
        t.transaction_type,
        t.quantity,
        t.reason,
        t.transaction_date,
        s.name AS staff_name
      FROM Inventory_Transaction t
      JOIN Medical_Inventory m ON t.medicine_id = m.medicine_id
      JOIN staff s ON t.staff_id = s.staff_id
      ORDER BY t.transaction_date DESC
    ");
    ?>

  <!-- transactions -->
   <div class="mt-10">
    <h3 class="text-xl font-bold text-gray-800 mb-4">
      Inventory Transactions
    </h3>

    <div class="bg-white rounded-xl shadow overflow-hidden">
      <table class="w-full">
        <thead class="bg-gray-50 border-b">
          <tr>
            <th class="px-6 py-3 text-left text-xs text-gray-500">Date</th>
            <th class="px-6 py-3 text-left text-xs text-gray-500">Medicine</th>
            <th class="px-6 py-3 text-left text-xs text-gray-500">Type</th>
            <th class="px-6 py-3 text-left text-xs text-gray-500">Qty</th>
            <th class="px-6 py-3 text-left text-xs text-gray-500">Staff</th>
            <th class="px-6 py-3 text-left text-xs text-gray-500">Reason</th>
          </tr>
        </thead>

        <tbody class="divide-y">
          <?php while ($t = $txStmt->fetch()): ?>
            <tr class="hover:bg-gray-50">
              <td class="px-6 py-4 text-sm">
                <?= date('M d, Y h:i A', strtotime($t['transaction_date'])) ?>
              </td>

              <td class="px-6 py-4 font-medium">
                <?= h($t['medicine_name']) ?>
              </td>

              <td class="px-6 py-4">
                <?php if ($t['transaction_type'] === 'IN'): ?>
                  <span class="px-2 py-1 text-xs rounded bg-green-100 text-green-800">IN</span>
                <?php elseif ($t['transaction_type'] === 'OUT'): ?>
                  <span class="px-2 py-1 text-xs rounded bg-red-100 text-red-800">OUT</span>
                <?php else: ?>
                  <span class="px-2 py-1 text-xs rounded bg-yellow-100 text-yellow-800">ADJUST</span>
                <?php endif; ?>
              </td>

              <td class="px-6 py-4 font-bold">
                <?= h($t['quantity']) ?>
              </td>

              <td class="px-6 py-4 text-sm">
                <?= h($t['staff_name']) ?>
              </td>

              <td class="px-6 py-4 text-sm text-gray-600">
                <?= h($t['reason']) ?>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

<!-- TRANSACTION MODAL -->
<div id="transactionModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
  <div class="bg-white rounded-xl p-6 w-full max-w-md">
    <h3 class="text-xl font-bold mb-4">Inventory Transaction</h3>

    <form method="post">
      <input type="hidden" name="medicine_id" id="tm_id">

      <div class="mb-3">
        <label class="font-medium">Medicine</label>
        <input id="tm_name" readonly class="w-full p-2 border rounded bg-gray-100">
      </div>

      <div class="mb-3">
        <label class="font-medium">Current Stock</label>
        <input id="tm_stock" readonly class="w-full p-2 border rounded bg-gray-100">
      </div>

      <div class="mb-3">
        <label class="font-medium">Transaction Type</label>
        <select name="transaction_type" required class="w-full p-2 border rounded">
          <option value="IN">Stock In</option>
          <option value="OUT">Stock Out</option>
          <option value="ADJUSTMENT">Adjustment</option>
        </select>
      </div>

      <div class="mb-3">
        <label class="font-medium">Quantity</label>
        <input type="number" name="quantity" min="1" required class="w-full p-2 border rounded">
      </div>

      <div class="mb-3">
        <label class="font-medium">Reason</label>
        <textarea name="reason" class="w-full p-2 border rounded"></textarea>
      </div>

      <div class="flex justify-end gap-2">
        <button type="button" onclick="closeTransactionModal()" class="border px-4 py-2 rounded">
          Cancel
        </button>
        <button name="add_transaction" class="bg-green-600 text-white px-4 py-2 rounded">
          Save
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function searchMedicine() {
  const input = document.getElementById('searchInput').value.toLowerCase();
  document.querySelectorAll('.medicine-row').forEach(row => {
    row.style.display = row.textContent.toLowerCase().includes(input) ? '' : 'none';
  });
}

function openTransactionModal(id, name, stock) {
  document.getElementById('tm_id').value = id;
  document.getElementById('tm_name').value = name;
  document.getElementById('tm_stock').value = stock + ' units';
  document.getElementById('transactionModal').classList.remove('hidden');
}

function closeTransactionModal() {
  document.getElementById('transactionModal').classList.add('hidden');
}
</script>

<?php include 'includes/footer.php'; ?>
