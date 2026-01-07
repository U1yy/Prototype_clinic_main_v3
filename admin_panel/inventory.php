<?php
require_once 'config.php';
require_once 'activity.php';

$pageTitle = 'Inventory Transactions';
$session_user_id = $_SESSION['user_id'] ?? null;
$session_username = $_SESSION['username'] ?? 'Unknown User';

// -------------------------
// Handle Update Medicine
// -------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_medicine'])) {
    $medicine_id = (int)($_POST['medicine_id'] ?? 0);
    $medicine_name = trim($_POST['medicine_name'] ?? '');
    $stock_quantity = (int)($_POST['stock_quantity'] ?? 0);

    if ($medicine_id > 0 && $medicine_name !== '') {
        $stmt = $pdo->prepare("UPDATE Medical_Inventory SET medicine_name = ?, stock_quantity = ?, edit_by = ? WHERE medicine_id = ?");
        $stmt->execute([$medicine_name, $stock_quantity, $session_user_id, $medicine_id]);

        // Temporary MySQLi connection for activity logging
        $mysqli = new mysqli('localhost', 'root', '', 'medical_center_db');
        logActivity($mysqli, $session_user_id, $session_username, 'Update', 'Medical_Inventory', "Updated Medicine ID: $medicine_id | Name: $medicine_name | Stock: $stock_quantity");
        $mysqli->close();

        flash('Medicine updated successfully.');
    } else {
        flash('Invalid medicine data.');
    }

    header('Location: inventory.php');
    exit;
}

// -------------------------
// Handle Add Medicine
// -------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_medicine'])) {
    $medicine_name = trim($_POST['medicine_name'] ?? '');
    $stock_quantity = (int)($_POST['stock_quantity'] ?? 0);

    if ($medicine_name !== '') {
        $stmt = $pdo->prepare("INSERT INTO Medical_Inventory (medicine_name, stock_quantity, edit_by) VALUES (?, ?, ?)");
        $stmt->execute([$medicine_name, $stock_quantity, $session_user_id]);
        $new_id = $pdo->lastInsertId();

        $mysqli = new mysqli('localhost', 'root', '', 'medical_center_db');
        logActivity($mysqli, $session_user_id, $session_username, 'Create', 'Medical_Inventory', "Added Medicine ID: $new_id | Name: $medicine_name | Stock: $stock_quantity");
        $mysqli->close();

        flash('New medicine added successfully.');
    } else {
        flash('Medicine name cannot be empty.');
    }

    header('Location: inventory.php');
    exit;
}

// -------------------------
// Handle Delete Medicine
// -------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_medicine'])) {
    $medicine_id = (int)($_POST['medicine_id'] ?? 0);

    if ($medicine_id > 0) {
        $stmt = $pdo->prepare("DELETE FROM Medical_Inventory WHERE medicine_id = ?");
        $stmt->execute([$medicine_id]);

        $mysqli = new mysqli('localhost', 'root', '', 'medical_center_db');
        logActivity($mysqli, $session_user_id, $session_username, 'Delete', 'Medical_Inventory', "Deleted Medicine ID: $medicine_id");
        $mysqli->close();

        flash('Medicine deleted successfully.');
    } else {
        flash('Invalid medicine ID.');
    }

    header('Location: inventory.php');
    exit;
}

// -------------------------
// Handle Inventory Transactions (IN, OUT, ADJUSTMENT)
// -------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_transaction'])) {
    $medicine_id = (int)($_POST['medicine_id'] ?? 0);
    $transaction_type = $_POST['transaction_type'] ?? '';
    $quantity = (int)($_POST['quantity'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');

    if ($medicine_id <= 0 || $quantity <= 0 || $transaction_type === '') {
        flash('Invalid transaction data.');
        header('Location: inventory.php');
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Fetch current stock
        $currentStock = (int)$pdo->query("SELECT stock_quantity FROM Medical_Inventory WHERE medicine_id = $medicine_id")->fetchColumn();

        // Calculate new stock based on type
        if ($transaction_type === 'ADJUSTMENT') {
            $newStock = $quantity; // Strict adjustment
        } elseif ($transaction_type === 'IN') {
            $newStock = $currentStock + $quantity;
        } elseif ($transaction_type === 'OUT') {
            $newStock = max(0, $currentStock - $quantity);
        }

        // Insert transaction
        $stmt = $pdo->prepare("INSERT INTO Inventory_Transaction (medicine_id, staff_id, transaction_type, quantity, reason) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$medicine_id, $session_user_id, $transaction_type, $quantity, $reason]);

        // Update stock
        $update = $pdo->prepare("UPDATE Medical_Inventory SET stock_quantity = ?, edit_by = ? WHERE medicine_id = ?");
        $update->execute([$newStock, $session_user_id, $medicine_id]);

        $pdo->commit();

        // Log activity using MySQLi
        $mysqli = new mysqli('localhost', 'root', '', 'medical_center_db');
        logActivity($mysqli, $session_user_id, $session_username, 'Inventory Transaction', 'Medical_Inventory', "Medicine ID: $medicine_id | Type: $transaction_type | Qty: $quantity | New Stock: $newStock");
        $mysqli->close();

        flash('Transaction recorded and stock updated successfully.');
    } catch (Exception $e) {
        $pdo->rollBack();
        flash('Error: ' . $e->getMessage());
    }

    header('Location: inventory.php');
    exit;
}

// -------------------------
// Fetch data for display
// -------------------------
$transactions = $pdo->query("
    SELECT t.*, s.name AS staff_name, m.medicine_name
    FROM Inventory_Transaction t
    LEFT JOIN staff s ON t.staff_id = s.staff_id
    LEFT JOIN Medical_Inventory m ON t.medicine_id = m.medicine_id
    ORDER BY t.transaction_date DESC
")->fetchAll(PDO::FETCH_ASSOC);

$medicines = $pdo->query("SELECT medicine_id, medicine_name FROM Medical_Inventory ORDER BY medicine_name")->fetchAll(PDO::FETCH_ASSOC);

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

    <div class="flex items-center justify-between mb-6">
      <div>
        <h2 class="text-2xl font-bold text-gray-800">Medical Inventory</h2>
        <p class="text-gray-600 mt-1">Manage medicines and stock levels</p>
      </div>
      <button onclick="document.getElementById('modal-add-medicine').classList.remove('hidden')" class="btn-primary">
        <i class="fas fa-plus mr-2"></i>Add Medicine
      </button>
    </div>

    <!-- Low Stock Alert -->
    <?php 
      $lowStockItems = $pdo->query('SELECT * FROM Medical_Inventory WHERE stock_quantity < 10 ORDER BY stock_quantity ASC')->fetchAll();
      if (!empty($lowStockItems)):
    ?>
      <div class="mb-6 glass-effect rounded-2xl p-4 border-l-4 border-red-500 shadow-lg">
        <div class="flex items-start">
          <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center mr-3">
            <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
          </div>
          <div class="flex-1">
            <h3 class="text-red-800 font-bold mb-2">Low Stock Alert</h3>
            <p class="text-red-700 text-sm mb-2"><?= count($lowStockItems) ?> item(s) below minimum stock level:</p>
            <div class="space-y-1">
              <?php foreach(array_slice($lowStockItems, 0, 3) as $item): ?>
                <p class="text-red-600 text-sm">• <?= h($item['medicine_name']) ?>: <?= h($item['stock_quantity']) ?> units</p>
              <?php endforeach; ?>
              <?php if (count($lowStockItems) > 3): ?>
                <p class="text-red-600 text-sm">• And <?= count($lowStockItems) - 3 ?> more...</p>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <div class="glass-effect rounded-2xl shadow-xl border border-white overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b-2 border-blue-500">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ID</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Medicine</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Stock</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Edited By</th>
              <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <?php 
              $stmt = $pdo->query('SELECT m.*, u.username AS editor_name FROM Medical_Inventory m LEFT JOIN users u ON m.edit_by = u.user_id ORDER BY m.medicine_name'); 
              while ($r = $stmt->fetch(PDO::FETCH_ASSOC)): 
            ?>
            <tr class="hover:bg-blue-50 transition-colors" id="row-<?= $r['medicine_id'] ?>">
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= h($r['medicine_id']) ?></td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="flex items-center gap-3">
                  <span class="text-sm font-bold text-gray-900"><?= h($r['medicine_name']) ?></span>
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span class="text-sm font-bold <?= $r['stock_quantity'] < 10 ? 'text-red-600' : 'text-gray-900' ?>">
                  <?= h($r['stock_quantity']) ?> units
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <?php if ($r['stock_quantity'] < 10): ?>
                  <span class="px-3 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                    <i class="fas fa-exclamation-circle"></i> Critical
                  </span>
                <?php elseif ($r['stock_quantity'] < 30): ?>
                  <span class="px-3 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                    <i class="fas fa-exclamation-triangle"></i> Low
                  </span>
                <?php else: ?>
                  <span class="px-3 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                    <i class="fas fa-check-circle"></i> Good
                  </span>
                <?php endif; ?>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?= h($r['editor_name']) ?></td>
              <td class="px-6 py-4 whitespace-nowrap text-sm font-medium flex gap-2">
                <button type="button" onclick="document.getElementById('modal-edit-medicine-<?= $r['medicine_id'] ?>').classList.remove('hidden')" class="px-3 py-1.5 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition">
                  <i class="fas fa-edit mr-1"></i>Edit
                </button>
                <form method="post" class="inline-block" onsubmit="return confirm('Delete this medicine?')">
                  <input type="hidden" name="medicine_id" value="<?= h($r['medicine_id']) ?>">
                  <button type="button" onclick="openDeleteMedicineModal(<?= $r['medicine_id'] ?>, '<?= h($r['medicine_name']) ?>')" 
                    class="px-3 py-1.5 bg-red-100 text-red-700 rounded-lg hover:bg-red-200 transition">
                    <i class="fas fa-trash mr-1"></i>Delete
                  </button>
                </form>
              </td>
            </tr>

            <!-- Edit Modal -->
            <div id="modal-edit-medicine-<?= $r['medicine_id'] ?>" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
              <div class="bg-white rounded-2xl p-6 w-full max-w-md">
                <h3 class="text-xl font-bold mb-4 text-gray-800">Edit Medicine</h3>
                <form method="post">
                  <input type="hidden" name="medicine_id" value="<?= h($r['medicine_id']) ?>">

                  <div class="mb-4">
                    <label class="block mb-2 font-medium text-gray-700">Medicine Name</label>
                    <input name="medicine_name" value="<?= h($r['medicine_name']) ?>" required
                      class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500">
                  </div>

                  <div class="mb-4">
                    <label class="block mb-2 font-medium text-gray-700">Stock Quantity</label>
                    <input type="number" name="stock_quantity" value="<?= h($r['stock_quantity']) ?>"
                      class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500">
                  </div>

                  <div class="flex justify-end gap-2 mt-6">
                    <button type="button" onclick="document.getElementById('modal-edit-medicine-<?= $r['medicine_id'] ?>').classList.add('hidden')"
                      class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50">Cancel</button>
                    <button name="update_medicine" class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700">
                      <i class="fas fa-save mr-2"></i>Update
                    </button>
                  </div>
                </form>
              </div>
            </div>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Add Medicine Modal -->
    <div id="modal-add-medicine" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
      <div class="bg-white rounded-2xl p-6 w-full max-w-md">
        <h3 class="text-xl font-bold mb-4 text-gray-800">Add Medicine</h3>
        <form method="post">
          <div class="mb-4">
            <label class="block mb-2 font-medium text-gray-700">Medicine Name</label>
            <input name="medicine_name" class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500" required>
          </div>

          <div class="mb-4">
            <label class="block mb-2 font-medium text-gray-700">Stock Quantity</label>
            <input type="number" name="stock_quantity" value="0" class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-green-500">
          </div>

          <div class="flex justify-end gap-2 mt-6">
            <button type="button" onclick="document.getElementById('modal-add-medicine').classList.add('hidden')"
              class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50">Cancel</button>
            <button name="create_medicine" class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700">Add Medicine</button>
          </div>
        </form>
      </div>
    </div>

    <!-- Delete Medicine Modal -->
    <div id="deleteMedicineModal" class="hidden fixed inset-0 flex items-center justify-center bg-black/50 z-50">
      <div class="bg-white rounded-2xl shadow-xl p-6 w-96 text-center">
        <h3 class="text-lg font-medium mb-4">Confirm Deletion</h3>
        <p class="mb-6 text-gray-600" id="deleteMedicineMessage">Are you sure you want to delete this medicine? This action cannot be undone.</p>
        <div class="flex justify-center gap-4">
          <button id="cancelDeleteMedicine" class="px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-100">Cancel</button>
          <form method="post" id="confirmDeleteMedicineForm">
            <input type="hidden" name="medicine_id" id="delete_medicine_id">
            <button type="submit" name="delete_medicine" class="px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700">Delete</button>
          </form>
        </div>
      </div>
    </div>

  </div>
</main>

<script>
function openDeleteMedicineModal(id, name) {
  document.getElementById('delete_medicine_id').value = id;
  document.getElementById('deleteMedicineMessage').textContent = `Are you sure you want to delete "${name}"? This action cannot be undone.`;
  document.getElementById('deleteMedicineModal').classList.remove('hidden');
}

document.getElementById('cancelDeleteMedicine').addEventListener('click', function() {
  document.getElementById('deleteMedicineModal').classList.add('hidden');
});
</script>


<?php include 'includes/footer.php'; ?>