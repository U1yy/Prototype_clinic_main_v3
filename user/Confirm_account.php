<link rel="stylesheet" href="confirm_account_style.css">
<div class="modal-header">
    <h5 class="modal-title">Edit Profile</h5>
    <button class="btn-close" data-bs-dismiss="modal"></button>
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
            const modalElement = document.getElementById('editModal');
            if (modalElement) {
                const modal = bootstrap.Modal.getInstance(modalElement);
                if (modal) modal.hide();
            }
            window.location.href = 'account.php';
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