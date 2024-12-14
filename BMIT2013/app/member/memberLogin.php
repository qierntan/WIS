<?php
session_start();  // Start the session
require_once '../_base.php';  // Include database connection

// Check if cookies are set and autofill the fields
$rememberedUsername = isset($_COOKIE['remember_username']) ? $_COOKIE['remember_username'] : '';
$rememberedPassword = isset($_COOKIE['remember_password']) ? $_COOKIE['remember_password'] : '';

if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $recaptchaResponse = $_POST['g-recaptcha-response']; // Get the reCAPTCHA response

    // Verify the reCAPTCHA response
    $recaptchaSecret = '6LdngJsqAAAAACps0_JYSsi91Tx4P_jxH8fKEHJM'; // Replace with your reCAPTCHA secret key
    $recaptchaVerification = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret=$recaptchaSecret&response=$recaptchaResponse");
    $recaptchaResult = json_decode($recaptchaVerification);

    // Check if the reCAPTCHA was successful
    if ($recaptchaResult->success) {
        // If reCAPTCHA is verified, proceed with the login check
        $query = "SELECT * FROM MEMBER WHERE USERNAME = ? AND STATUS = 'active'";
        $stmt = $db->prepare($query);
        $stmt->execute([$username]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // If user exists and password matches
        if ($user && password_verify($password, $user['PASSWORD'])) {
            $_SESSION['member'] = $user; // Store session for logged-in user

            // Set "Remember Me" cookie if checked
            if (isset($_POST['remember_me']) && $_POST['remember_me'] == 'on') {
                // Set cookies for username and password
                setcookie('remember_username', $username, time() + (30 * 24 * 60 * 60), "/");  // Expires in 30 days
                setcookie('remember_password', $password, time() + (30 * 24 * 60 * 60), "/");  // Expires in 30 days
            }

            // Redirect based on the role
            if ($user['ROLE'] == 'admin') {
                header("Location: ../admin/dashboard.php");
            } elseif ($user['ROLE'] == 'subadmin') {
                header("Location: ../subadmin/dashboard.php");
            } else {
                header("Location: ../index.php"); // Redirect to homepage for members
            }

            exit();
        } else {
            $loginError = "Invalid username or password.";
        }
    } else {
        // If reCAPTCHA failed
        $loginError = "Please verify that you are not a robot.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="../../css/memberLogin.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert/dist/sweetalert.min.js"></script>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
</head>

<body>
    <div class="container">
        <h1>Login</h1>

        <!-- Show error message if login fails -->
        <?php if (isset($loginError)): ?>
            <script>
                swal("Error", "<?= $loginError; ?>", "error");
            </script>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <div class="input-icon">
                    <i class="fas fa-user"></i>
                    <input type="text" name="username" placeholder="&nbsp &nbsp &nbsp Username" value="<?= htmlspecialchars($rememberedUsername); ?>" required>
                </div>
            </div>
            <div class="form-group">
                <div class="input-icon">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="&nbsp &nbsp &nbsp Password" value="<?= htmlspecialchars($rememberedPassword); ?>" required>
                </div>
            </div>

            <div class="form-group inline-options">
                <label>
                    <input type="checkbox" name="remember_me" <?= isset($_COOKIE['remember_username']) ? 'checked' : ''; ?> /> Remember Me
                </label>
                <p class="forgot-password">
                    <a href="forgotpassword.php" style="margin-left: auto;">Forgot Password?</a>
                </p>
            </div>
            
            <div class="form-group">
                <div class="g-recaptcha" data-sitekey="6LdngJsqAAAAAGNAJkWLSYVsuoG2wAY5q0O9JsgC"
                    style="margin-right:95px;"></div>
            </div>
            <div class="form-group full">
                <button type="submit" name="login" class="loginButton">Login</button>
            </div>
        </form>
        <p class="register-link">New Customer? <a href="/member/memberRegister.php">Register</a></p>
    </div>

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

                // Check if the input is autofilled and hide the icon
                if (input.value.trim() !== '') {
                    icon.style.display = 'none';
                }
            });
        });
    </script>
</body>

</html>
