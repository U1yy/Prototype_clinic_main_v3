<?php
require_once 'config.php';

$pageTitle = 'Notifications';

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

    <h2 class="text-2xl font-bold text-gray-800 mb-6">Notifications</h2>

    <div class="glass-effect rounded-2xl shadow-xl border border-white overflow-auto max-h-[600px]">
      <table class="w-full border-collapse text-sm min-w-[1000px]">
        <thead class="bg-gradient-to-r from-gray-50 to-gray-100 border-b-2 border-blue-500">
          <tr>
            <th class="px-6 py-3 text-left font-semibold text-gray-600 uppercase tracking-wider">ID</th>
            <th class="px-6 py-3 text-left font-semibold text-gray-600 uppercase tracking-wider">Appointment</th>
            <th class="px-6 py-3 text-left font-semibold text-gray-600 uppercase tracking-wider">Message</th>
            <th class="px-6 py-3 text-left font-semibold text-gray-600 uppercase tracking-wider">Date Sent</th>
            <th class="px-6 py-3 text-left font-semibold text-gray-600 uppercase tracking-wider">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php 
            $stmt = $pdo->query('SELECT n.*, a.date as apt_date FROM Notification n LEFT JOIN Appointment a ON n.appointment_id = a.appointment_id ORDER BY n.date_sent DESC'); 
            while($r=$stmt->fetch()): 
          ?>
          <tr class="hover:bg-blue-50 transition-colors">
            <td class="px-6 py-4"><?= h($r['notification_id']) ?></td>
            <td class="px-6 py-4"><?= h($r['appointment_id']) ?> / <?= h($r['apt_date']) ?></td>
            <td class="px-6 py-4 max-w-[250px] truncate" title="<?= h($r['message']) ?>"><?= h($r['message']) ?></td>
            <td class="px-6 py-4"><?= h($r['date_sent']) ?></td>
            <td class="px-6 py-4"><?= h($r['status']) ?></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>

  </div>
</main>


<?php include 'includes/footer.php'; ?>