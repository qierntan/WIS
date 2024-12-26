<?php
session_start(); // Ensure the session is started
require_once '../_base.php'; // Includes your database connection setup

// Registration Process
if (isset($_POST['register'])) {
    $recaptchaSecret = '6LdngJsqAAAAACps0_JYSsi91Tx4P_jxH8fKEHJM';
    $recaptchaResponse = $_POST['g-recaptcha-response'];

    // Verify reCAPTCHA response with Google
    $response = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret=$recaptchaSecret&response=$recaptchaResponse");
    $responseKeys = json_decode($response, true);

    // Check if reCAPTCHA verification is successful
    if (intval($responseKeys["success"]) !== 1) {
        $registerError = "Please verify that you are not a robot.";
    } else {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $username = $_POST['username'];
        $password = sha1($_POST['password']);
        $contact = $_POST['contact'];
        $address = $_POST['address'];

        $memberId = 'M' . rand(1000, 9999);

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
                $insertQuery = "INSERT INTO MEMBER (MEMBER_ID, NAME, CONTACT, ADDRESS, EMAIL, USERNAME, PASSWORD, STATUS, VERIFY_TOKEN, ROLE) VALUES (?, ?, ?, ?, ?, ?, ?, 'Active', ?, 'Member')";
                $stmt = $db->prepare($insertQuery); // Use $db here
                $stmt->execute([$memberId, $name, $contact, $address, $email, $username, $password, $verifyToken]);

                // Store the success message in temp() and set flag to show swal
                temp('registerSuccess', "Account created successfully");
                temp('showSwal', true); // Set flag to show SweetAlert
            }
        }
    }
}

// Verify Account Process (unchanged)
if (isset($_GET['token'])) {
    $token = $_GET['token'];

    // Verify token
    $query = "SELECT * FROM MEMBER WHERE VERIFY_TOKEN = ?";
    $stmt = $db->prepare($query);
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
    <title>Register Account</title>
    <link rel="stylesheet" href="../../css/memberRegister.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert/dist/sweetalert.min.js"></script>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>

    <script>
        // Function to check if password and confirm password match
        function validatePassword() {
            var password = document.getElementById("password").value;
            var confirmPassword = document.getElementById("confirm-password").value;
            var errorMsg = document.getElementById("password-error");

            if (password !== confirmPassword) {
                errorMsg.innerHTML = "Passwords do not match!";
                errorMsg.style.color = "red";
                return false;
            } else {
                errorMsg.innerHTML = "";
                return true;
            }
        }
    </script>
</head>

<body>

    <div class="container">
        <h1>Register Account</h1>

        <!-- Show registration error message -->
        <?php if (isset($registerError))
            echo "<p style='color:red;'>$registerError</p>"; ?>

        <form method="POST" action="" onsubmit="return validatePassword();">
            <div class="form-group">
                <div class="input-icon">
                    <i class="fas fa-user"></i>
                    <input type="text" id="username" name="username" placeholder="&nbsp &nbsp &nbsp Username" required>
                </div>
                <div class="input-icon">
                    <i class="fas fa-user-circle"></i>
                    <input type="text" id="name" name="name" placeholder="&nbsp &nbsp &nbsp Name" required>
                </div>
            </div>
            <div class="form-group">
                <div class="input-icon">
                    <i class="fas fa-phone-alt"></i>
                    <input type="text" id="contact" name="contact" placeholder="&nbsp &nbsp &nbsp Contact" required>
                </div>
                <div class="input-icon">
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email" placeholder="&nbsp &nbsp &nbsp Email" required>
                </div>
            </div>
            <div class="form-group full">
                <div class="input-icon">
                    <i class="fas fa-map-marker-alt"></i>
                    <input type="text" id="address" name="address" placeholder="&nbsp &nbsp &nbsp Address" required>
                </div>
            </div>
            <div class="form-group">
                <div class="input-icon">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" placeholder="&nbsp &nbsp &nbsp Password"
                        required>
                </div>
                <div class="input-icon">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="confirm-password" name="confirm-password"
                        placeholder="&nbsp &nbsp &nbsp Confirm Password" required>
                </div>
            </div>

            <!-- Display error message if passwords do not match -->
            <div id="password-error" style="font-size: 14px;"></div>
            <div class="form-group">
                <div class="g-recaptcha" data-sitekey="6LdngJsqAAAAAGNAJkWLSYVsuoG2wAY5q0O9JsgC"></div>
            </div>
            <div class="form-group full">
                <button type="submit" name="register" class="regButton">Register</button>
            </div>
        </form>

        <!-- Footer -->
        <div class="footer">
            Already have an account? <a href="memberLogin.php">Login</a>
        </div>

        <!-- Show SweetAlert Modal on Registration Success -->
        <?php if (temp('showSwal')): ?>
            <script>
                swal("Congrats", "<?= temp('registerSuccess'); ?>", "success")
                    .then(function () {
                        window.location.href = 'memberLogin.php'; // Redirect after the popup closes
                    });
            </script>
        <?php endif; ?>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                // Select all input fields with icons
                const inputs = document.querySelectorAll('.input-icon input');

                inputs.forEach(input => {
                    // Get the icon that corresponds to the input field
                    const icon = input.previousElementSibling; // <i> tag

                    // Add event listener for input event
                    input.addEventListener('input', function () {
                        if (input.value.trim() !== '') {
                            icon.style.display = 'none'; // Hide the icon when typing
                        } else {
                            icon.style.display = 'inline-block'; // Show the icon when input is empty
                        }
                    });
                });
            });
        </script>

    </div>

</body>

</html>