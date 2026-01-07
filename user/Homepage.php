<?php
session_start();

// Redirect to login if user not logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Barangay Health Center</title>
    <link rel="stylesheet" href="Homepage_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="notification_style.css">
</head>
<body>

<!-- HEADER -->
<header>
    <div class="headertop">
        <div class="brand">
            <a href="Homepage.php">
                <img src="Asset/Img/Logo.png" alt="Barangay Logo" class="logo">
            </a>
            <div class="title">
                <h1>FULL NAME OF THE BARANGAY CENTER</h1>
            </div>
        </div>
        
        <div class="item4">
            <div class="nav-and-logout">
                <!-- Desktop Navigation -->
                <nav class="navbar">
                    <a href="Homepage.php">Health Services</a>
                    <a href="About_Contact.php#about">About Us</a>

                    <!-- Appointment link using JS -->
                    <a href="Appointment.php" id="appointment-link">Appointment</a>

                    <a href="About_Contact.php#contact">Contact Us</a>
                </nav>
            </div>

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

<!-- Include the Notification Modal -->
<?php include 'Notification.php'; ?>

<!-- CONTENT -->
<main>
    <section class="info">
        <h2>BRIEF INFORMATION<br>ABOUT THE<br> CENTER???</h2>
    </section>

    <section class="core-services">
        <h2>CORE HEALTH SERVICES</h2>
        <div class="services-container">

            <div class="service-box">
                <div class="icon-circle"><i class="fas fa-stethoscope"></i></div>
                <h3>General Consultation</h3>
                <p>
                    We provide free medical check-ups, basic diagnosis, and initial treatment 
                    to ensure every resident receives timely and reliable healthcare support.
                </p>
            </div>

            <div class="service-box">
                <div class="icon-circle"><i class="fas fa-syringe"></i></div>
                <h3>Immunization Program</h3>
                <p>
                    Regular vaccinations for infants, children, adults, and senior citizens 
                    to protect the community from preventable diseases.
                </p>
            </div>

            <div class="service-box">
                <div class="icon-circle"><i class="fas fa-heartbeat"></i></div>
                <h3>Wellness Screening</h3>
                <p>
                    Blood pressure checks, heart rate monitoring, blood sugar testing, and 
                    health risk assessments to help track your overall wellness.
                </p>
            </div>

            <div class="service-box">
                <div class="icon-circle"><i class="fas fa-user-nurse"></i></div>
                <h3>Maternal & Child Care</h3>
                <p>
                    Prenatal and postnatal check-ups, child growth monitoring, nutrition 
                    counseling, and guidance for new mothers and families.
                </p>
            </div>

            <div class="service-box">
                <div class="icon-circle"><i class="fas fa-notes-medical"></i></div>
                <h3>Health Plans & Community Programs</h3>
                <p>
                    Organized health plans focusing on disease prevention, family wellness, 
                    health education, nutrition awareness, emergency readiness, and 
                    programs promoting overall community health.
                </p>
            </div>

            <div class="service-box">
                <div class="icon-circle"><i class="fas fa-ambulance"></i></div>
                <h3>Emergency First Aid</h3>
                <p>
                    Immediate response and stabilization for minor injuries, accidents, and 
                    urgent medical needs before referral to higher medical facilities.
                </p>
            </div>

        </div>
    </section>  
</main>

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
});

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
</script>

</body>
</html>