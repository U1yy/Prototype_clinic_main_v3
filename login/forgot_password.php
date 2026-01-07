<?php 
include("connection.php"); 
session_start();

if (isset($_GET['clear'])) {
    unset($_SESSION['reset_user']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background: linear-gradient(135deg, #cececeff 60%, #525252ff 140%);
            font-family: Arial, Helvetica, sans-serif;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">

<div class="bg-white backdrop-blur-md border border-white/20 shadow-2xl rounded-2xl p-8 w-full max-w-md text-black">
    
    <h2 class="text-3xl font-semibold text-center mb-6">
        <?php echo isset($_SESSION['reset_user']) ? "Change Password" : "Forgot Password"; ?>
    </h2>

    <?php
    // Show one-time flash message after redirect (POST-Redirect-GET)
    if (!empty($_SESSION['reset_msg'])) {
        echo "<script>window.onload = function(){ alert('" . addslashes($_SESSION['reset_msg']) . "'); };</script>";
        unset($_SESSION['reset_msg']);
    }
    ?>
    <!-- ====================================================
         STEP 1: USERNAME VERIFICATION FORM
         ==================================================== -->
    <?php if (!isset($_SESSION['reset_user'])) { ?>
        
        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-medium mb-2">Enter your username to verify your account:</label>
                <input 
                    type="text" 
                    name="username" 
                    placeholder="Enter your username"
                    required
                    class="w-full px-4 py-3 rounded-xl bg-black/20 text-black placeholder-gray-200 
                    focus:outline-none focus:ring-2 focus:ring-blue-400"
                >
            </div>

            <button 
                type="submit" 
                name="request_reset"
                class="w-full py-3 bg-blue-500 hover:bg-blue-600 text-black font-semibold rounded-xl shadow-lg transition"
            >
                Verify Account
            </button>
        </form>

    <?php } ?>

    <!-- ====================================================
         STEP 2: SECURITY QUESTION + PASSWORD CHANGE FORM
         ==================================================== -->
    <?php if (isset($_SESSION['reset_user'])) { ?>

        <!-- Account Verification Status -->
        <div id="account-status" class="alert alert-info mb-4" style="display: none;">
            <strong>Account Verified:</strong> <span id="verified-username"></span>
        </div>

        <!-- Security Questions Section -->
        <div id="security-section" style="display: none;">
            <h5 class="mb-3">Please answer your 3 security questions:</h5>
            <div id="questions-container" class="space-y-3"></div>
            <button 
                type="button" 
                onclick="verifyAllSecurityAnswers()"
                class="w-full py-3 bg-green-500 hover:bg-green-600 text-black font-semibold rounded-xl shadow-lg transition mt-4"
            >
                Verify All Answers
            </button>
        </div>

        <!-- Single Question Form (Legacy - will be hidden) -->
        <div id="security-form" class="space-y-4" style="display: none;">
            <p id="security-question" class="font-semibold"></p>
            <div>
                <input 
                    type="text" 
                    id="security_answer" 
                    placeholder="Enter your answer"
                    required
                    class="w-full px-4 py-3 rounded-xl bg-black/20 text-black placeholder-gray-200 
                    focus:outline-none focus:ring-2 focus:ring-blue-400"
                >
            </div>

            <button 
                type="button" 
                onclick="verifySecurityAnswer()"
                class="w-full py-3 bg-blue-500 hover:bg-blue-600 text-black font-semibold rounded-xl shadow-lg transition"
            >
                Verify Answer
            </button>
        </div>

        <!-- Password Change Form (hidden initially) -->
        <form id="password-form" method="POST" class="space-y-4" style="display: none;">
            <div>
                <input 
                    type="password" 
                    name="new_password" 
                    placeholder="New Password"
                    required
                    minlength="6"
                    pattern="(?=.*\d)(?=.*[A-Za-z]).{6,}"
                    title="Must be at least 6 characters and include letters and numbers"
                    class="w-full px-4 py-3 rounded-xl bg-black/20 text-black placeholder-gray-200 
                    focus:outline-none focus:ring-2 focus:ring-blue-400"
                >
            </div>

            <div>
                <input 
                    type="password" 
                    name="confirm_password" 
                    placeholder="Confirm Password"
                    required
                    minlength="6"
                    pattern="(?=.*\d)(?=.*[A-Za-z]).{6,}"
                    title="Must match the new password and be at least 6 characters"
                    class="w-full px-4 py-3 rounded-xl bg-black/20 text-black placeholder-gray-200 
                    focus:outline-none focus:ring-2 focus:ring-blue-400"
                >
            </div>

            <button 
                type="submit" 
                name="change_pass"
                class="w-full py-3 bg-blue-500 hover:bg-blue-600 text-black font-semibold rounded-xl shadow-lg transition"
            >
                Update Password
            </button>
        </form>

        <script>
            let selectedQuestionIndices = []; // Store all 3 question indices
            let userAnswers = {};
            
            document.addEventListener('DOMContentLoaded', function () {
                loadSecurityQuestions();
            });

            function loadSecurityQuestions() {
                const profile = JSON.parse(localStorage.getItem('userProfile'));
                const username = '<?php echo addslashes($_SESSION['reset_user']); ?>';

                // Verify account exists in profile
                if (!profile) {
                    alert('No profile found. Please create or edit your profile first in your account.');
                    window.location.href = '../user/account.php';
                    return;
                }

                let profileUsername = profile?.username || profile?.name || '';

                if (profileUsername.trim() !== username.trim()) {
                    alert('Account verification failed: Username mismatch. Please make sure your profile username is correct.');
                    window.location.href = 'forgot_password.php?clear=1';
                    return;
                }

                // Check if all security questions are set
                if (!profile.question1 || !profile.question2 || !profile.question3) {
                    alert('Security questions not set in your profile. Please set them up first.');
                    window.location.href = '../user/account.php';
                    return;
                }

                // Verify security questions are unique
                if (profile.question1 === profile.question2 || profile.question1 === profile.question3 || profile.question2 === profile.question3) {
                    alert('Security questions must be different. Please update your profile.');
                    window.location.href = '../user/account.php';
                    return;
                }

                // Show verified account
                document.getElementById('account-status').style.display = 'block';
                document.getElementById('verified-username').textContent = username;

                // Build all 3 security question form
                buildSecurityQuestionsForm(profile);
                document.getElementById('security-section').style.display = 'block';
            }

            function buildSecurityQuestionsForm(profile) {
                const container = document.getElementById('questions-container');
                container.innerHTML = '';
                selectedQuestionIndices = [1, 2, 3]; // Use all 3 questions
                userAnswers = {};

                for (let i = 1; i <= 3; i++) {
                    const question = profile[`question${i}`];
                    const answerId = `answer${i}`;
                    
                    const questionDiv = document.createElement('div');
                    questionDiv.className = 'border-b pb-3 mb-3';
                    questionDiv.innerHTML = `
                        <label class="font-semibold d-block mb-2">Question ${i}:</label>
                        <p class="text-sm mb-2">${question}</p>
                        <input 
                            type="text" 
                            id="${answerId}" 
                            placeholder="Your answer"
                            class="w-full px-4 py-2 rounded-lg bg-black/20 text-black placeholder-gray-200 
                            focus:outline-none focus:ring-2 focus:ring-blue-400"
                        >
                    `;
                    container.appendChild(questionDiv);
                }
            }

            function verifyAllSecurityAnswers() {
                const profile = JSON.parse(localStorage.getItem('userProfile'));
                let allCorrect = true;

                for (let i = 1; i <= 3; i++) {
                    const inputAnswer = document.getElementById(`answer${i}`).value.trim().toLowerCase();
                    const correctAnswer = profile[`answer${i}`].trim().toLowerCase();

                    if (inputAnswer !== correctAnswer) {
                        allCorrect = false;
                        break;
                    }
                }

                if (allCorrect) {
                    document.getElementById('security-section').style.display = 'none';
                    document.getElementById('password-form').style.display = 'block';
                } else {
                    alert('One or more answers are incorrect. Please try again.');
                }
            }

            // Keep legacy function for backward compatibility
            function verifySecurityAnswer() {
                const profile = JSON.parse(localStorage.getItem('userProfile'));
                const inputAnswer = document.getElementById('security_answer').value.trim().toLowerCase();
                const correctAnswer = profile[`answer${selectedQuestionIndices[0]}`];

                if (inputAnswer === correctAnswer) {
                    document.getElementById('security-form').style.display = 'none';
                    document.getElementById('password-form').style.display = 'block';
                } else {
                    alert('Incorrect answer. Please try again.');
                }
            }
        </script>

    <?php } ?>

    <div class="text-center mt-4">
        <a href="login.php" class="text-black hover:text-gray-300">Back to Login</a>
    </div>

</div>

<!-- ====================================================
     PHP LOGIC SECTION
     ==================================================== -->
<?php

# STEP 1 – VERIFY USERNAME & CHECK ACCOUNT IN ACCOUNT.PHP
if (isset($_POST['request_reset'])) {
    $username = trim($_POST['username']);

    // Check if account exists in database
    $check = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $check->bind_param("s", $username);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        // Set session to track the account being reset
        $_SESSION['reset_user'] = $username;
        $_SESSION['reset_start_time'] = time(); // Timestamp for security
        $_SESSION['reset_msg'] = 'Account verified! ✓ Please answer your 3 security questions to proceed.';
        header('Location: forgot_password.php');
        exit;
    } else {
        echo "<script>
                alert('No account found with that username. Please check and try again.');
                window.location.href='forgot_password.php';
              </script>";
    }
}

# STEP 2 – CHANGE PASSWORD (After security questions verified)
if (isset($_POST['change_pass'])) {

    // Security check: Ensure user completed the verification process
    if (!isset($_SESSION['reset_user'])) {
        echo "<script>alert('Session expired. Please try again.'); window.location.href='forgot_password.php';</script>";
        exit;
    }

    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    // Server-side validation: at least 6 chars, includes letters and numbers
    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{6,}$/', $new_pass)) {
        echo "<script>alert('Password must be at least 6 characters and include letters and numbers.'); window.location.href='forgot_password.php';</script>";
        exit;
    }

    if ($new_pass !== $confirm_pass) {
        echo "<script>alert('Passwords do not match!'); window.location.href='forgot_password.php';</script>";
        exit;
    }

    $username = $_SESSION['reset_user'];
    $hashed_password = password_hash($new_pass, PASSWORD_DEFAULT);

    $update = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
    $update->bind_param("ss", $hashed_password, $username);

    if ($update->execute()) {
        // Clear reset session variables
        unset($_SESSION['reset_user']);
        unset($_SESSION['reset_start_time']);
        unset($_SESSION['reset_msg']);
        
        echo "<script>
                alert('✓ Password updated successfully! You can now login with your new password.');
                window.location.href='login.php';
              </script>";
    } else {
        echo "<script>alert('Error updating password. Please try again.');</script>";
    }
}
?>

</body>
</html>