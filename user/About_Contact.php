<?php
// About & Contact Page
session_start(); // Add this to access $_SESSION
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About & Contact - Healthcare Clinic System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="about_contact_style.css">
    <link rel="stylesheet" href="Homepage_style.css">
    <link rel="stylesheet" href="notification_style.css">
</head>
<body>

<header>
    <div class="headertop">
        <div class="brand">
            <a href="Homepage.php"><img src="Asset/Img/Logo.png" alt="Logo" class="logo"></a>
            <div class="title"><h1>FULL NAME OF THE BARANGAY CENTER</h1></div>
        </div>
        <div class="item4">
            <nav class="navbar">
                <a href="Homepage.php">Health Services</a>
                <a href="About_Contact.php#about">About Us</a>
                <a href="Appointment.php" id="appointment-link">Appointment</a>
                <a href="About_Contact.php#contact">Contact Us</a>
            </nav>
            <!-- Notification Icon -->
            <div class="notification-icon" id="notification-icon">
                <i class="fa-solid fa-bell"></i>
                <span class="badge" id="notification-badge">0</span> <!-- Update dynamically via JS/AJAX -->
            </div>
            <!-- Burger Icon -->
            <div class="burger">
                <i class="fa-solid fa-bars"></i>
                <!-- Mobile / Desktop Menu -->
                <div class="mobile-menu">
                    <!-- Desktop Profile + Logout -->
                    <div class="desktop-menu-items">
                        <a href="Account.php">My Profile</a>
                        <a href="../login/logout.php">Logout</a>
                    </div>

                    <!-- Mobile Menu Items -->
                    <div class="mobile-menu-items">
                        <a href="Homepage.php">Health Services</a>
                        <a href="About_Contact.php#about">About Us</a>
                        <a href="Appointment.php" id="appointment-link-mobile">Appointment</a>
                        <a href="About_Contact.php#contact">Contact Us</a>
                        <a href="Account.php">My Profile</a>
                        <a href="../login/logout.php">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<?php include 'Notification.php'; ?>

<div class="page-wrapper">

    <section id="about" class="fade-up">
        <h2 class="fade-up fade-delay-1">About Our System</h2>
        <p>This system is built for a healthcare service clinic to manage medical appointments and screening processes efficiently.</p>
        <p>Developed by: Clarence Jay Montage, John Benidict Paller, Angelo Matavia, James Carlo Pesigan, Kristine Nayve</p>
        <p>Version: 2.0.0</p>
        <p>Last Updated: December 2025</p>

        <div class="image-placeholder">Insert Clinic Image Here</div>
        <div class="image-placeholder">Insert Team Image Here</div>
    </section>

    <section id="contact" class="fade-up fade-delay-1">
        <h2>Contact Us</h2>
        <p>If you have any questions or need support, feel free to reach out.</p>

        <form method="post">
            <label>Name</label>
            <input type="text" required>

            <label>Email</label>
            <input type="email" required>

            <label>Message</label>
            <textarea rows="5" required></textarea>

            <button type="submit">Send Message</button>
        </form>
    </section>

</div>

<!-- JS -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const burger = document.querySelector('.burger');
    const mobileMenu = document.querySelector('.mobile-menu');
    const modal = document.getElementById('notificationModal');
    const bellIcon = document.getElementById('notification-icon');
    const closeBtn = document.querySelector('.modal .close');

    const toggleMenu = function(e) {
        e.stopPropagation();
        mobileMenu.style.display = mobileMenu.style.display === 'flex' ? 'none' : 'flex';
    };

    // Add click event for both mobile AND desktop
    burger.addEventListener('click', toggleMenu);

    // Close menu if clicked outside
    document.addEventListener('click', function(e){
        if (!burger.contains(e.target) && !mobileMenu.contains(e.target)) {
            mobileMenu.style.display = 'none';
        }
    });

    if (bellIcon && modal && closeBtn) {
        // Open modal on bell click
        bellIcon.addEventListener('click', function() {
            modal.style.display = 'block';
            // TODO: Fetch notifications via AJAX and populate #notification-list
            // Example: fetch('/api/notifications.php?user=' + '<?php echo $_SESSION["username"]; ?>')
            // .then(response => response.json())
            // .then(data => {
            //     // Populate list and update badge
            //     document.getElementById('notification-badge').textContent = data.length;
            // });
        });

        // Close modal on close button
        closeBtn.addEventListener('click', function() {
            modal.style.display = 'none';
        });

        // Close modal if clicked outside
        window.addEventListener('click', function(event) {
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        });

        // Optional: Auto-show modal on load if notifications exist (requires backend check)
        // For now, it's click-based. Add PHP/JS to check on load if needed.
    }

// Simulate account confirmation status (optional, can remove if always asking)
let accountConfirmed = false; // this will always trigger confirm popup if false

// Desktop appointment link
document.getElementById('appointment-link').addEventListener('click', function(e){
    e.preventDefault(); // stop default redirect

    let proceed = confirm("Do you have account confirmed?");
    if(proceed){
        // User clicked Yes → go to Appointment.php
        window.location.href = "Appointment.php";
    } else {
        // User clicked No → go to confirm_account.php
        window.location.href = "confirm_account.php";
    }
});

// Mobile appointment link
document.getElementById('appointment-link-mobile').addEventListener('click', function(e){
    e.preventDefault(); // stop default redirect

    let proceed = confirm("Do you have account confirmed?");
    if(proceed){
        window.location.href = "Appointment.php";
    } else {
        window.location.href = "confirm_account.php";
    }
});
});
</script>
</body>
</html>