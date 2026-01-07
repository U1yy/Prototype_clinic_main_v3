<?php
// notification_modal.php
// Ensure session is started and username is available
if (!isset($_SESSION['username'])) {
    $_SESSION['username'] = ''; // Fallback if not set
}
$current_user = isset($_SESSION['username']) ? $_SESSION['username'] : '';
?>
<!-- Notification Modal -->
<div id="notificationModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h2>📢 Notifications</h2>
        <div id="notification-list">
            <!-- Notifications will be loaded here -->
            <p>Loading notifications...</p>
        </div>
    </div>
</div>

<script>

// Notification Modal Logic
document.addEventListener('DOMContentLoaded', function () {

    const modal = document.getElementById('notificationModal');
    const bellIcon = document.getElementById('notification-icon');
    const closeBtn = modal?.querySelector('.close');
    const badge = document.getElementById('notification-badge');
    const currentUser = '<?php echo addslashes($current_user); ?>';

    let isOpen = false;

    function loadNotifications() {
        // Use proper path for notification API
        const apiUrl = 'get_notifications.php';
        
        console.log('Loading notifications for user:', currentUser);
        
        fetch(apiUrl + '?user=' + encodeURIComponent(currentUser))
            .then(res => {
                if (!res.ok) {
                    throw new Error(`HTTP error! status: ${res.status}`);
                }
                return res.json();
            })
            .then(data => {
                console.log('Notifications received:', data);
                const list = document.getElementById('notification-list');
                list.innerHTML = '';

                // Handle error response
                if (data.error) {
                    list.innerHTML = `<p style="color: red;">Error: ${data.error}</p>`;
                    badge.textContent = '0';
                    badge.style.display = 'none';
                    return;
                }

                // Update badge count
                const count = Array.isArray(data) ? data.length : 0;
                badge.textContent = count;
                badge.style.display = count > 0 ? 'block' : 'none';

                if (count === 0) {
                    list.innerHTML = '<p style="padding: 10px; text-align: center;">✓ No new notifications</p>';
                    return;
                }

                // Display notifications
                if (Array.isArray(data)) {
                    data.forEach(notif => {
                        const div = document.createElement('div');
                        div.className = 'notification-item';
                        div.dataset.id = notif.id || '';

                        let msg = '';
                        const apptDate = notif.appointment_date || 'Unknown date';
                        const apptTime = notif.time_slot || notif.time || 'Unknown time';
                        const dateOnly = notif.date_sent ? notif.date_sent.split(' ')[0] : 'N/A';

                        if (notif.status === 'Pending') {
                            msg = `⏳ Your appointment on <strong>${apptDate}</strong> at <strong>${apptTime}</strong> is pending approval.`;
                        } else if (notif.status === 'Approved') {
                            msg = `✅ Your appointment on <strong>${apptDate}</strong> at <strong>${apptTime}</strong> has been approved.`;
                        } else if (notif.status === 'Denied') {
                            msg = `❌ Your appointment on <strong>${apptDate}</strong> at <strong>${apptTime}</strong> has been denied.`;
                        } else {
                            msg = notif.message || `📌 Your appointment status: ${notif.status}`;
                        }

                        div.innerHTML = `<p>${msg}<br><small style="color: #999;">Date: ${dateOnly}</small></p>`;
                        list.appendChild(div);
                    });
                }
            })
            .catch(err => {
                console.error('Error loading notifications:', err);
                const list = document.getElementById('notification-list');
                list.innerHTML = `<p style="color: red;">⚠️ Failed to load notifications. Check browser console.</p>`;
                badge.style.display = 'none';
            });
    }

    function markAsRead() {
        const ids = [...document.querySelectorAll('#notification-list [data-id]')]
            .map(el => el.dataset.id)
            .filter(Boolean);

        if (!ids.length) return;

        fetch('mark_read.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ids })
        }).catch(err => console.log('Mark read skipped:', err));
    }

    /* ===== OPEN / CLOSE LOGIC ===== */

    if (bellIcon) {
        bellIcon.addEventListener('click', function (e) {
            e.stopPropagation();

            if (isOpen) {
                modal.style.display = 'none';
                isOpen = false;
                return;
            }

            loadNotifications();
            modal.style.display = 'block';
            isOpen = true;
            markAsRead();
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            modal.style.display = 'none';
            isOpen = false;
        });
    }

    if (modal) {
        modal.addEventListener('click', function (e) {
            e.stopPropagation(); // prevent window click
        });
    }

    document.addEventListener('click', function () {
        if (isOpen) {
            modal.style.display = 'none';
            isOpen = false;
        }
    });

    // Poll every 60 seconds to check for new notifications
    setInterval(loadNotifications, 60000);
    
    // Load on initial page load as well
    loadNotifications();
});

</script>