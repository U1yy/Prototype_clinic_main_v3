<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include("connection.php");
include("activity.php"); // Ensure logActivity() is defined here

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? '';

    // Ensure `user_type` has default roles if the table is empty
    $ct = $conn->query("SELECT COUNT(*) as cnt FROM user_type");
    if ($ct) {
      $r = $ct->fetch_assoc();
      if ((int)$r['cnt'] === 0) {
        // Insert default roles matching form values
        $conn->query("INSERT INTO user_type (role) VALUES ('admin'), ('staff'), ('Resident')");
      }
    }

    /* ---------------------------
       1. Map role → user_type_id
    ---------------------------- */
    $stmt = $conn->prepare("SELECT user_type_id FROM user_type WHERE role = ?");
    $stmt->bind_param("s", $role);
    $stmt->execute();
    $stmt->bind_result($user_type_id);

    if (!$stmt->fetch()) {
        // Debug: Check connection and database
        $debug_msg = "DEBUG:\nRole sent: " . $role;
        
        // Check if connection exists
        if (!$conn) {
            $debug_msg .= "\nERROR: No database connection";
        } else {
            $debug_msg .= "\nConnection OK";
            // Try to count user_type rows
            $count_result = $conn->query("SELECT COUNT(*) as cnt FROM user_type");
            if ($count_result) {
                $count_row = $count_result->fetch_assoc();
                $debug_msg .= "\nuser_type table rows: " . $count_row['cnt'];
            } else {
                $debug_msg .= "\nERROR querying user_type: " . $conn->error;
            }
        }
        
        // Optional: log invalid role attempt
        logActivity($conn, null, $username, "Registration Failed", "Registration", "Invalid role selected: $role");
        $js = json_encode($debug_msg);
        echo "<script> alert($js); window.location.href='Registration.php'; </script>";
        exit();
    }
    $stmt->close();

    /* ---------------------------
       2. Check if username exists
    ---------------------------- */
    $check = $conn->prepare("SELECT user_id FROM users WHERE username=?");
    $check->bind_param("s", $username);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        // Optional: log duplicate username attempt
        logActivity($conn, null, $username, "Registration Failed", "Registration", "Username already exists");
        $js = json_encode('Username already exists!');
        echo "<script> alert($js); window.location.href='login.php'; </script>";
        exit();
    }
    $check->close();

    /* ---------------------------
       3. Register new user
    ---------------------------- */
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $insert = $conn->prepare("INSERT INTO users (username, password, user_type_id) VALUES (?, ?, ?)");
    if (!$insert) {
      $err = "Prepare failed for user insert: " . $conn->error;
      error_log($err);
      $js = json_encode($err);
      echo "<script> alert($js); window.location.href='Registration.php'; </script>";
      exit();
    }

    $insert->bind_param("ssi", $username, $hashed_password, $user_type_id);

    if ($insert->execute()) {
        $new_user_id = $insert->insert_id;

        // ✔ If role is 'staff', also create a staff record
        if ($role === 'staff') {
            $staffInsert = $conn->prepare("INSERT INTO staff (user_id, name) VALUES (?, ?)");
            if (!$staffInsert) {
                error_log("Staff insert prepare failed: " . $conn->error);
            } else {
                $staffInsert->bind_param("is", $new_user_id, $username);
                if (!$staffInsert->execute()) {
                    error_log("Staff insert execute failed: " . $staffInsert->error);
                }
                $staffInsert->close();
            }
        }

        // ✔ Log successful registration
        logActivity(
            $conn,
            $new_user_id,
            $username,
            "Registration Success",
            "Registration",
            "User registered with role: $role"
        );

        $msg = "Registration successful as $role!";
        $js = json_encode($msg);
        echo "<script> alert($js); window.location.href='login.php'; </script>";
    } else {
      // Detailed DB insertion failure
      $err = "User insert failed: " . $insert->error . " | Conn: " . $conn->error;
      error_log($err);
      logActivity($conn, null, $username, "Registration Failed", "Registration", $err);
      $js = json_encode($err);
      echo "<script> alert($js); window.location.href='Registration.php'; </script>";
    }

    $insert->close();
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Clinic Registration</title>
  <link rel="stylesheet" href="registration_style.css">
  <link rel="stylesheet" href="header_footer.css">
</head>
<body>
  <?php include("header.php"); ?>

  <div class="main-container">
    <div class="registration-section">
      <h1>REGISTER</h1>
      <p class="registration-subtext">Create an account to access the system</p>

      <form method="POST" action="Registration.php">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" placeholder="Username" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Password" required>

        <label for="role">Register as</label>
        <select id="role" name="role" required>
          <option value="Resident">Patient</option>
          <option value="staff">Health Worker</option>
          <option value="admin">Admin</option>
        </select>

        <button type="submit" class="registration-button">Create Account</button>
      </form>
      <p>Already have an account? <a class="back-button-login" href="login.php">Login here</a></p>
    </div>

    <div class="branding-section">
      <img src="Asset/Img/Logo.png" alt="Barangay Logo" class="branding-logo-placeholder"><br>
      <h2 class="website-name">WEBSITE NAME</h2><br>
      <p class="website-slogan">website slogan???</p>
    </div>
  </div>

</body>
</html>
