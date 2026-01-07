<?php
require_once 'staff_config.php';

$pageTitle = 'Notifications';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  
  if (isset($_POST['mark_read'])) {
    $notification_id = (int)$_POST['notification_id'];

    // Check if the notification belongs to the staff
    $check = $pdo->prepare("
        SELECT a.staff_id 
        FROM Notification n 
        LEFT JOIN Appointment a ON n.appointment_id = a.appointment_id
        WHERE n.notification_id = ?
    ");
    $check->execute([$notification_id]);
    $owner = $check->fetchColumn();

    if ($owner != $currentStaff['staff_id']) {
        flash("You cannot modify another staff's notification.");
        header('Location: staff_notifications.php');
        exit;
    }

    $stmt = $pdo->prepare('UPDATE Notification SET status = "Read" WHERE notification_id = ?');
    $stmt->execute([$notification_id]);
    
    flash('Notification marked as read');
    header('Location: staff_notifications.php');
    exit;
  }
  if (isset($_POST['mark_all_read'])) {
    $stmt = $pdo->prepare("
        UPDATE Notification n
        LEFT JOIN Appointment a ON n.appointment_id = a.appointment_id
        SET n.status = 'Read'
        WHERE n.status = 'Unread' AND a.staff_id = ?
    ");
    $stmt->execute([$currentStaff['staff_id']]);

    flash('All notifications marked as read');
    header('Location: staff_notifications.php');
    exit;
  }
}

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
        <h2 class="text-2xl font-bold text-gray-800">Notifications</h2>
        <p class="text-gray-600 mt-1">View appointment notifications</p>
      </div>
      <form method="post">
        <button name="mark_all_read" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
          <i class="fas fa-check-double mr-2"></i>Mark All Read
        </button>
      </form>
    </div>

    <!-- Filter Tabs -->
    <div class="mb-6 flex gap-2">
      <button onclick="filterNotifications('all')" class="filter-btn active px-4 py-2 rounded-lg bg-green-600 text-white font-medium">
        All
      </button>
      <button onclick="filterNotifications('Unread')" class="filter-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300">
        Unread
      </button>
      <button onclick="filterNotifications('Read')" class="filter-btn px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-gray-300">
        Read
      </button>
    </div>

    <div class="space-y-3">
      <?php 
        $stmt = $pdo->prepare("
          SELECT n.*, a.date as apt_date, a.time as apt_time, p.name as patient_name 
          FROM Notification n
          LEFT JOIN Appointment a ON n.appointment_id = a.appointment_id
          LEFT JOIN Patient p ON a.patient_id = p.patient_id
          WHERE a.staff_id = ?
          ORDER BY n.date_sent DESC
        ");

        $stmt->execute([$currentStaff['staff_id']]);
        $notifications = $stmt->fetchAll();

        if (empty($notifications)):
      ?>
        <div class="bg-white rounded-xl shadow p-12 text-center">
          <i class="fas fa-bell-slash text-6xl text-gray-300 mb-4"></i>
          <h3 class="text-xl font-medium text-gray-600 mb-2">No Notifications</h3>
          <p class="text-gray-500">You don't have any notifications yet.</p>
        </div>
      <?php else: ?>
        <?php foreach($notifications as $n): ?>
          <div class="notification-item bg-white rounded-xl shadow hover:shadow-md transition p-4 <?= $n['status'] === 'Unread' ? 'border-l-4 border-green-500' : '' ?>" data-status="<?= h($n['status']) ?>">
            <div class="flex items-start justify-between">
              <div class="flex-1">
                <div class="flex items-center gap-2 mb-2">
                  <?php if ($n['status'] === 'Unread'): ?>
                    <span class="w-2 h-2 bg-green-500 rounded-full"></span>
                  <?php endif; ?>
                  <span class="text-xs font-medium text-gray-500">
                    <?= date('M d, Y h:i A', strtotime($n['date_sent'])) ?>
                  </span>
                  <?php if ($n['status'] === 'Unread'): ?>
                    <span class="px-2 py-0.5 bg-green-100 text-green-800 text-xs rounded-full font-medium">New</span>
                  <?php endif; ?>
                </div>
                
                <p class="text-gray-900 font-medium mb-1"><?= h($n['message']) ?></p>
                
                <?php if ($n['patient_name']): ?>
                  <div class="flex items-center gap-4 text-sm text-gray-600">
                    <span><i class="fas fa-user mr-1"></i><?= h($n['patient_name']) ?></span>
                    <?php if ($n['apt_date']): ?>
                      <span><i class="far fa-calendar mr-1"></i><?= date('M d, Y', strtotime($n['apt_date'])) ?></span>
                      <span><i class="far fa-clock mr-1"></i><?= date('h:i A', strtotime($n['apt_time'])) ?></span>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </div>
              
              <?php if ($n['status'] === 'Unread'): ?>
                <form method="post">
                  <input type="hidden" name="notification_id" value="<?= h($n['notification_id']) ?>">
                  <button name="mark_read" class="px-3 py-1 text-sm bg-green-100 text-green-700 rounded hover:bg-green-200 transition">
                    <i class="fas fa-check mr-1"></i>Mark Read
                  </button>
                </form>
              <?php else: ?>
                <span class="text-gray-400 text-sm"><i class="fas fa-check-circle mr-1"></i>Read</span>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

  </div>
</main>

<script>
function filterNotifications(status) {
  const items = document.querySelectorAll('.notification-item');
  const buttons = document.querySelectorAll('.filter-btn');
  
  // Update button styles
  buttons.forEach(btn => {
    btn.classList.remove('bg-green-600', 'text-white');
    btn.classList.add('bg-gray-200', 'text-gray-700');
  });
  event.target.classList.remove('bg-gray-200', 'text-gray-700');
  event.target.classList.add('bg-green-600', 'text-white');
  
  // Filter items
  items.forEach(item => {
    if (status === 'all' || item.dataset.status === status) {
      item.style.display = '';
    } else {
      item.style.display = 'none';
    }
  });
}
</script>

<?php include 'includes/footer.php'; ?>