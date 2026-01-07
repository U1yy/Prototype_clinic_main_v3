<?php
include("connection.php");
session_start();
include("activity.php");

// -----------------------------
// RESET LOGIN ATTEMPTS AUTOMATICALLY
// -----------------------------
if (!isset($_POST['username']) && !isset($_POST['password'])) {
    $_SESSION['login_attempts'] = 0; // fresh page load resets attempts
}

// Initialize login attempt counter
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}

// LOGIN PROCESS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Check for empty fields
    if ($username === '' || $password === '') {
        $error = 'Please enter username and password.';
    } else {

        // Fetch user info
        $stmt = $conn->prepare('
            SELECT u.user_id, u.password, ut.role
            FROM users u
            JOIN user_type ut ON u.user_type_id = ut.user_type_id
            WHERE u.username = ?
            LIMIT 1
        ');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->store_result();

        // If username exists
        if ($stmt->num_rows === 1) {
            $stmt->bind_result($user_id, $hashed_password, $role);
            $stmt->fetch();

            if (password_verify($password, $hashed_password)) {

                // SUCCESSFUL LOGIN
                $_SESSION['login_attempts'] = 0;  // Reset attempts

                $_SESSION['username'] = $username;
                $_SESSION['user_id']  = $user_id;
                $_SESSION['role']     = $role;

                // Log success
                logActivity($conn, $user_id, $username, "Login Success", "Login", "User logged in successfully.");

                // Redirect based on role
                switch ($role) {
                    case 'admin':
                        header('Location: ../admin_panel/dashboard.php');
                        break;
                    case 'staff':
                        header('Location: ../staff_panel/staff_dashboard.php');
                        break;
                    case 'Resident':
                        header('Location: ../user/Homepage.php');
                        break;
                    default:
                        header('Location: dashboard.php');
                }
                exit;

            } else {
                // WRONG PASSWORD
                $_SESSION['login_attempts']++;
                $remaining = 3 - $_SESSION['login_attempts'];

                if ($_SESSION['login_attempts'] >= 3) {
                    echo "<script>
                        alert('You have entered wrong password 3 times. Please reset your password.');
                        window.location.href='forgot_password.php';
                    </script>";
                    exit;
                } else {
                    $error = "Invalid username or password. You have $remaining attempt(s) left.";
                }
            }

        } else {
            // USERNAME NOT FOUND
            $_SESSION['login_attempts']++;
            $remaining = 3 - $_SESSION['login_attempts'];

            if ($_SESSION['login_attempts'] >= 3) {
                echo "<script>
                    alert('You have entered wrong password 3 times. Please reset your password.');
                    window.location.href='forgot_password.php';
                </script>";
                exit;
            } else {
                $error = "Invalid username or password. You have $remaining attempt(s) left.";
            }
        }

        $stmt->close();
    }
}

include("header.php");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay Login</title>
    <link rel="stylesheet" href="login_style.css">
    <link rel="stylesheet" href="header_footer.css">
</head>
<body>

<div class="main-container">
    <div class="login-section">
        <h1>LOGIN</h1>
        <br>
        <p class="login-subtext">Login to your account</p>
        <br>

        <?php 
        if (!empty($error)) {
            echo "<script>
                window.onload = function(){ alert('" . addslashes($error) . "'); };
            </script>";
        }
        ?>

        <form action="login.php" method="POST">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="type......">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="type......">

            <button type="submit" class="login-button">Login</button>
        </form>
    </div>

    <div class="branding-section">
        <img src="Asset/Img/Stetoscope.jpg" alt="Barangay Logo" class="branding-logo-placeholder">
    </div>
</div>

</body>
</html>
