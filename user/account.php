<?php
// account.php - Profile View Page
session_start();
include 'connection.php';

// Check if user is logged in
if (empty($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit;
}

$user_id = intval($_SESSION['user_id']);

// Fetch patient profile from database
$patient = null;
$stmt = $conn->prepare("SELECT patient_id, name, Date_of_Birth, address, contact_number FROM patient WHERE user_id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $patient = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Profile</title>
    <link rel="stylesheet" href="account_style.css">
    <!-- Bootstrap CSS for modal support -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <main class="glass-effect container my-5">
        <div id="profile-view" class="profile-container">
            <!-- Back Button -->
            <a href="homepage.php" class="back-btn mb-4">Back to Homepage</a>

            <!-- Profile Header -->
            <div class="profile-header">
                <div class="profile-picture">
                    <img id="profile-pic" src="Asset/Img/default_profile.png" alt="Profile Picture">
                </div>
                <div class="profile-info">
                    <h1 id="profile-name"><?php echo htmlspecialchars($patient['name'] ?? 'Not Set'); ?></h1>
                    <p id="profile-dob" class="profile-detail">Date of Birth: <?php echo htmlspecialchars($patient['Date_of_Birth'] ?? 'Not Set'); ?></p>
                    <p id="profile-address" class="profile-detail">Address: <?php echo htmlspecialchars($patient['address'] ?? 'Not Set'); ?></p>
                    <p id="profile-contact" class="profile-detail">Contact: <?php echo htmlspecialchars($patient['contact_number'] ?? 'Not Set'); ?></p>
                </div>
                <button class="btn btn-primary edit-btn" data-bs-toggle="modal" data-bs-target="#editModal">Edit Profile</button>
            </div>

            <!-- Medical-related sections (placeholders) -->
            <div class="profile-sections">
                <div class="section">
                    <h2>Medical History</h2>
                    <p>No medical history available yet. Add functionality if needed.</p>
                </div>
                <div class="section">
                    <h2>Appointments</h2>
                    <p>No upcoming appointments. Schedule one via the dashboard.</p>
                </div>
                <div class="section">
                    <h2>Prescriptions</h2>
                    <p>No active prescriptions. Consult your doctor for details.</p>
                </div>
            </div>
        </div>
    </main>

    <!-- Edit Profile Modal (from confirm_account.php, adapted) -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content glass-effect">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Edit Patient Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Profile image preview -->
                    <div class="profile-preview">
                        <img id="preview-img" src="Asset/Img/default_profile.png" alt="Current Profile">
                        <p>Current Profile Picture</p>
                    </div>

                    <form id="edit-form" enctype="multipart/form-data">

                        <label>Username</label>
                        <input type="text" id="username" class="form-control mb-2" required>

                        <label>Date of Birth</label>
                        <input type="date" id="dob" class="form-control mb-2" required>

                        <label>Address</label>
                        <textarea id="address" class="form-control mb-2" required></textarea>

                        <label>Contact Number</label>
                        <input type="text" id="contact" class="form-control mb-2" required>

                        <label>Profile Picture (Upload New)</label>
                        <input type="file" id="profile_image" class="form-control mb-2" accept="image/*" onchange="previewImage()">

                        <!-- Security Questions -->
                        <h6 class="mt-4 mb-2 font-weight-bold">Security Questions (for password recovery)</h6>

                        <label>Security Question 1</label>
                        <select id="question1" class="form-control mb-2" required>
                            <option value="">Select a question</option>
                            <option value="What is your mother's maiden name?">What is your mother's maiden name?</option>
                            <option value="What was the name of your first pet?">What was the name of your first pet?</option>
                            <option value="What was the name of your elementary school?">What was the name of your elementary school?</option>
                            <option value="What is your favorite book?">What is your favorite book?</option>
                            <option value="What city were you born in?">What city were you born in?</option>
                        </select>
                        <label>Answer 1</label>
                        <input type="text" id="answer1" class="form-control mb-2" required>

                        <label>Security Question 2</label>
                        <select id="question2" class="form-control mb-2" required>
                            <option value="">Select a question</option>
                            <option value="What is your mother's maiden name?">What is your mother's maiden name?</option>
                            <option value="What was the name of your first pet?">What was the name of your first pet?</option>
                            <option value="What was the name of your elementary school?">What was the name of your elementary school?</option>
                            <option value="What is your favorite book?">What is your favorite book?</option>
                            <option value="What city were you born in?">What city were you born in?</option>
                        </select>
                        <label>Answer 2</label>
                        <input type="text" id="answer2" class="form-control mb-2" required>

                        <label>Security Question 3</label>
                        <select id="question3" class="form-control mb-2" required>
                            <option value="">Select a question</option>
                            <option value="What is your mother's maiden name?">What is your mother's maiden name?</option>
                            <option value="What was the name of your first pet?">What was the name of your first pet?</option>
                            <option value="What was the name of your elementary school?">What was the name of your elementary school?</option>
                            <option value="What is your favorite book?">What is your favorite book?</option>
                            <option value="What city were you born in?">What city were you born in?</option>
                        </select>
                        <label>Answer 3</label>
                        <input type="text" id="answer3" class="form-control mb-2" required>

                        <button type="submit" class="btn btn-primary">Save Changes</button>

                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS for modal -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        loadProfile();
    });

    function loadProfile() {
        const profile = JSON.parse(localStorage.getItem('userProfile')) || {
            username: '',
            dob: '',
            address: '',
            contact: '',
            profile_picture: 'Asset/Img/default_profile.png',
            question1: '',
            answer1: '',
            question2: '',
            answer2: '',
            question3: '',
            answer3: ''
        };
        document.getElementById('profile-name').textContent = profile.username || 'Your Name';
        document.getElementById('profile-dob').textContent = 'Date of Birth: ' + (profile.dob || 'Not set');
        document.getElementById('profile-address').textContent = 'Address: ' + (profile.address || 'Not set');
        document.getElementById('profile-contact').textContent = 'Contact: ' + (profile.contact || 'Not set');
        document.getElementById('profile-pic').src = profile.profile_picture;

        // Load into edit form
        document.getElementById('username').value = profile.username;
        document.getElementById('dob').value = profile.dob;
        document.getElementById('address').value = profile.address;
        document.getElementById('contact').value = profile.contact;
        document.getElementById('preview-img').src = profile.profile_picture;
        document.getElementById('question1').value = profile.question1;
        document.getElementById('answer1').value = profile.answer1;
        document.getElementById('question2').value = profile.question2;
        document.getElementById('answer2').value = profile.answer2;
        document.getElementById('question3').value = profile.question3;
        document.getElementById('answer3').value = profile.answer3;
    }

    function previewImage() {
        const fileInput = document.getElementById('profile_image');
        if (fileInput.files.length > 0) {
            const reader = new FileReader();
            reader.onload = function (e) {
                document.getElementById('preview-img').src = e.target.result;
            };
            reader.readAsDataURL(fileInput.files[0]);
        }
    }

    document.getElementById('edit-form').addEventListener('submit', function (e) {
        e.preventDefault();
        const username = document.getElementById('username').value.trim();
        const dob = document.getElementById('dob').value;
        const address = document.getElementById('address').value.trim();
        const contact = document.getElementById('contact').value.trim();
        const question1 = document.getElementById('question1').value;
        const answer1 = document.getElementById('answer1').value.trim().toLowerCase();
        const question2 = document.getElementById('question2').value;
        const answer2 = document.getElementById('answer2').value.trim().toLowerCase();
        const question3 = document.getElementById('question3').value;
        const answer3 = document.getElementById('answer3').value.trim().toLowerCase();

        // Logic countermeasure: Ensure security questions are unique
        if (question1 === question2 || question1 === question3 || question2 === question3) {
            alert('Security questions must be different.');
            return;
        }

        // Additional error handling: Ensure answers are not empty (though required, for safety)
        if (!answer1 || !answer2 || !answer3) {
            alert('Please provide answers to all security questions.');
            return;
        }

        let profile_picture = JSON.parse(localStorage.getItem('userProfile'))?.profile_picture || 'Asset/Img/default_profile.png';
        const fileInput = document.getElementById('profile_image');
        if (fileInput.files.length > 0) {
            const file = fileInput.files[0];
            if (['image/jpeg', 'image/png', 'image/gif', 'image/jpg'].includes(file.type) && file.size < 5000000) {
                const reader = new FileReader();
                reader.onload = function (event) {
                    profile_picture = event.target.result; // base64
                    saveProfile(username, dob, address, contact, profile_picture, question1, answer1, question2, answer2, question3, answer3);
                };
                reader.onerror = function () {
                    alert('Error reading file. Please try again.');
                };
                reader.readAsDataURL(file);
            } else {
                alert('Invalid file type or size. Only JPG, PNG, JPEG, GIF under 5MB allowed.');
                return;
            }
        } else {
            saveProfile(username, dob, address, contact, profile_picture, question1, answer1, question2, answer2, question3, answer3);
        }
    });

    function saveProfile(username, dob, address, contact, profile_picture, question1, answer1, question2, answer2, question3, answer3) {
        // First, validate that all required fields are filled
        if (!username || !dob || !address || !contact) {
            alert('❌ Error: All fields (Name, DOB, Address, Contact) are required!');
            return;
        }

        const profile = { username, dob, address, contact, profile_picture, question1, answer1, question2, answer2, question3, answer3 };
        localStorage.setItem('userProfile', JSON.stringify(profile));
        
        // Send data to server to save to database (excluding profile_picture)
        const formData = new FormData();
        formData.append('action', 'update_profile');
        formData.append('name', username);
        formData.append('dob', dob);
        formData.append('address', address);
        formData.append('contact', contact);

        fetch('update_profile.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            console.log('Server response:', data);
            if (data.success) {
                alert('✅ Profile saved successfully! You can now book appointments.');
                const modal = bootstrap.Modal.getInstance(document.getElementById('editModal'));
                modal.hide();
                location.reload(); // Reload to show updated profile
            } else {
                alert('⚠️ Profile saved locally but there was an issue saving to the system: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            alert('⚠️ Network error when saving to system. Please check your connection and try again.');
        });
    }
    </script>
</body>
</html>