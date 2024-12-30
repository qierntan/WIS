<?php
session_start(); // Ensure the session is started
require_once '../_base.php'; // Includes your database connection setup

// Initialize variables to retain input values
$retainUsername = $retainName = $retainContact = $retainEmail = $retainAddress = "";

// Registration Process
if (isset($_POST['register'])) {
    $recaptchaSecret = '6LdngJsqAAAAACps0_JYSsi91Tx4P_jxH8fKEHJM';
    $recaptchaResponse = $_POST['g-recaptcha-response'];

    // Verify reCAPTCHA response with Google
    $response = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret=$recaptchaSecret&response=$recaptchaResponse");
    $responseKeys = json_decode($response, true);

    // Retain user input values
    $retainUsername = htmlspecialchars($_POST['username']);
    $retainName = htmlspecialchars($_POST['name']);
    $retainContact = htmlspecialchars($_POST['contact']);
    $retainEmail = htmlspecialchars($_POST['email']);
    $retainAddress = htmlspecialchars($_POST['address']);

    // Check if reCAPTCHA verification is successful
    if (intval($responseKeys["success"]) !== 1) {
        $registerError = "Please verify that you are not a robot.";
    } else {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $username = $_POST['username'];
        $contact = $_POST['contact'];
        $address = $_POST['address'];
        $password = $_POST['password'];
        $confirmPassword = $_POST['confirm-password'];

        // Validate password
        if ($password !== $confirmPassword) {
            $registerError = "Passwords do not match!";
        } elseif (!preg_match('/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $password)) {
            $registerError = "Password must be at least 8 characters long, include an uppercase letter, a lowercase letter, a number, and a special character.";
        } else {
            $passwordHash = sha1($password);
            $memberId = 'M' . rand(1000, 9999);

            // Check if the email already exists
            $query = "SELECT * FROM MEMBER WHERE EMAIL = ?";
            $stmt = $db->prepare($query);
            $stmt->execute([$email]);
            $result = $stmt->fetch();

            if ($result) {
                if ($result->STATUS === 'Blocked') {
                    $registerError = "This email is associated with a blocked account.";
                } else {
                    $registerError = "Email already registered.";
                }
            } else {
                // Check if the username already exists
                $query = "SELECT * FROM MEMBER WHERE USERNAME = ?";
                $stmt = $db->prepare($query);
                $stmt->execute([$username]);
                $result = $stmt->fetch();

                if ($result) {
                    if ($result->STATUS === 'Blocked') {
                        $registerError = "This contact is associated with a blocked account.";
                    } else {
                        $registerError = "Contact already registered.";
                    }
                } else {
                    // Insert the new user
                    $verifyToken = bin2hex(random_bytes(50)); // Generate verification token
                    $insertQuery = "INSERT INTO MEMBER (MEMBER_ID, NAME, CONTACT, ADDRESS, EMAIL, USERNAME, PASSWORD, STATUS, VERIFY_TOKEN, ROLE) VALUES (?, ?, ?, ?, ?, ?, ?, 'Active', ?, 'Member')";
                    $stmt = $db->prepare($insertQuery);
                    $stmt->execute([$memberId, $name, $contact, $address, $email, $username, $passwordHash, $verifyToken]);

                    // Store the success message in temp() and set flag to show swal
                    temp('registerSuccess', "Account created successfully");
                    temp('showSwal', true); // Set flag to show SweetAlert
                }
            }
        }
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
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert/dist/sweetalert.min.js"></script>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
</head>

<body>
    <div class="container">
        <h1>Register Account</h1>

        <!-- Show registration error message -->
        <?php if (isset($registerError))
            echo "<p style='color:red;'>$registerError</p>"; ?>

        <form method="POST" action="">
            <div class="form-group">
                <div class="input-icon">
                    <i class="fas fa-user"></i>
                    <input type="text" id="username" name="username" placeholder="&nbsp &nbsp &nbsp Username" required
                        value="<?= $retainUsername; ?>">
                </div>
                <div class="input-icon">
                    <i class="fas fa-user-circle"></i>
                    <input type="text" id="name" name="name" placeholder="&nbsp &nbsp &nbsp Name" required
                        value="<?= $retainName; ?>">
                </div>
            </div>
            <div class="form-group">
                <div class="input-icon">
                    <i class="fas fa-phone-alt"></i>
                    <input type="text" id="contact" name="contact" placeholder="&nbsp &nbsp &nbsp Contact" required
                        value="<?= $retainContact; ?>">
                </div>
                <div class="input-icon">
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email" placeholder="&nbsp &nbsp &nbsp Email" required
                        value="<?= $retainEmail; ?>">
                </div>
            </div>
            <div class="form-group full">
                <div class="input-icon">
                    <i class="fas fa-map-marker-alt"></i>
                    <input type="text" id="address" name="address" placeholder="&nbsp &nbsp &nbsp Address" required
                        value="<?= $retainAddress; ?>">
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
            <div class="form-group full">
                <div id="password-error" style="font-size: 14px;"></div>
            </div>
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
         <!-- jQuery script to handle icon visibility -->
         <script>
            $(document).ready(function() {
                // Select all input fields with icons
                $('.input-icon input').each(function() {
                    var $input = $(this);  // jQuery reference to input field
                    var $icon = $input.prev('i');  // jQuery reference to icon

                    // Hide icon if input has value
                    if ($input.val().trim() !== '') {
                        $icon.hide();
                    }

                    // Add event listener for input event
                    $input.on('input', function() {
                        if ($input.val().trim() !== '') {
                            $icon.hide();  // jQuery hide the icon
                        } else {
                            $icon.show();  // jQuery show the icon
                        }
                    });
                });
            });
        </script>
    </div>
</body>

</html>