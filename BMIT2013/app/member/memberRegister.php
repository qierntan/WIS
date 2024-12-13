<?php
session_start(); // Ensure the session is started

require_once '../_base.php'; // Includes your database connection setup

// Registration Process
if (isset($_POST['register'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Check if the email already exists
    $query = "SELECT * FROM MEMBER WHERE EMAIL = ?";
    $stmt = $db->prepare($query); // Use $db here, which is defined in _base.php
    $stmt->execute([$email]);
    $result = $stmt->fetch(); // Use fetch() for PDO

    if ($result) {
        $registerError = "Email already registered.";
    } else {
        // Check if the username already exists
        $query = "SELECT * FROM MEMBER WHERE USERNAME = ?";
        $stmt = $db->prepare($query); // Use $db here
        $stmt->execute([$username]);
        $result = $stmt->fetch(); // Use fetch() for PDO

        if ($result) {
            $registerError = "Username already taken.";
        } else {
            // Insert the new user
            $verifyToken = bin2hex(random_bytes(50)); // Generate verification token
            $insertQuery = "INSERT INTO MEMBER (NAME, EMAIL, USERNAME, PASSWORD, STATUS, VERIFY_TOKEN, ROLE) VALUES (?, ?, ?, ?, 'Active', ?, 'Member')";
            $stmt = $db->prepare($insertQuery); // Use $db here
            $stmt->execute([$name, $email, $username, $password, $verifyToken]);

            // Store the success message in temp() and set flag to show swal
            temp('registerSuccess', "Account created successfully");
            temp('showSwal', true); // Set flag to show SweetAlert
        }
    }
}

// Verify Account Process (unchanged)
if (isset($_GET['token'])) {
    $token = $_GET['token'];

    // Verify token
    $query = "SELECT * FROM MEMBER WHERE VERIFY_TOKEN = ?";
    $stmt = $db->prepare($query); // Use $db here
    $stmt->execute([$token]);
    $user = $stmt->fetch(); // Use fetch() for PDO

    if ($user) {
        // Update the user's status to active once the token is verified
        $updateQuery = "UPDATE MEMBER SET STATUS = 'active', VERIFY_TOKEN = NULL WHERE VERIFY_TOKEN = ?";
        $stmt = $db->prepare($updateQuery); // Use $db here
        $stmt->execute([$token]);

        $verifySuccess = "Your account has been verified.";
    } else {
        $verifyError = "Invalid verification token.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>

    <!-- SweetAlert JS CDN (includes CSS) -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert/dist/sweetalert.min.js"></script>
</head>
<body>

<h1>Register</h1>

<!-- Show registration error message -->
<?php if (isset($registerError)) echo "<p style='color:red;'>$registerError</p>"; ?>

<form method="POST" action="">
    <input type="text" name="name" placeholder="Name" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="text" name="username" placeholder="Username" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit" name="register">Register</button>
</form>

<!-- Show account verification result -->
<?php if (isset($verifySuccess)) echo "<p style='color:green;'>$verifySuccess</p>"; ?>
<?php if (isset($verifyError)) echo "<p style='color:red;'>$verifyError</p>"; ?>

<!-- Show SweetAlert Modal on Registration Success -->
<?php if (temp('showSwal')): ?>
    <script>
        // Display swal() popup with the registration success message
        swal("Congrats", "<?= temp('registerSuccess'); ?>", "success")
            .then(function() {
                window.location.href = 'memberLogin.php'; // Redirect after the popup closes
            });
    </script>
<?php endif; ?>

</body>
</html>
