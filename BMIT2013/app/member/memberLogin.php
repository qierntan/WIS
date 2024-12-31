<?php
session_start();
require_once '../_base.php';

$rememberedEmail = isset($_COOKIE['remember_email']) ? $_COOKIE['remember_email'] : '';
$rememberedPassword = isset($_COOKIE['remember_password']) ? $_COOKIE['remember_password'] : '';

if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $recaptchaResponse = $_POST['g-recaptcha-response']; // Get the reCAPTCHA response

    // Verify the reCAPTCHA response
    $recaptchaSecret = '6LdngJsqAAAAACps0_JYSsi91Tx4P_jxH8fKEHJM';
    $recaptchaVerification = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret=$recaptchaSecret&response=$recaptchaResponse");
    $recaptchaResult = json_decode($recaptchaVerification);

    if ($recaptchaResult->success) {
        $query = "SELECT * FROM MEMBER WHERE EMAIL = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            if ($user['STATUS'] === 'Blocked') {
                $loginError = "Your account has been blocked. Please contact support.";
            } elseif ($user['STATUS'] === 'Inactive') {
                $loginError = "Your account is inactive. Please contact support.";
            } elseif (sha1($password) === $user['PASSWORD']) {
                // Reset failed attempts on successful login
                $resetAttemptsQuery = "UPDATE MEMBER SET FAILED_LOGIN_ATTEMPTS = 0 WHERE EMAIL = ?";
                $resetStmt = $db->prepare($resetAttemptsQuery);
                $resetStmt->execute([$email]);

                $_SESSION['member'] = $user;

                // Set "Remember Me" cookie if checked
                if (isset($_POST['remember_me']) && $_POST['remember_me'] == 'on') {
                    setcookie('remember_email', $email, time() + (30 * 24 * 60 * 60), "/");  // Expires in 30 days
                    setcookie('remember_password', $password, time() + (30 * 24 * 60 * 60), "/");  // Expires in 30 days
                }
                header("Location: ../index.php");
                exit();
            } else {
                $incrementAttemptsQuery = "UPDATE MEMBER SET FAILED_LOGIN_ATTEMPTS = FAILED_LOGIN_ATTEMPTS + 1 WHERE EMAIL = ?";
                $incrementStmt = $db->prepare($incrementAttemptsQuery);
                $incrementStmt->execute([$email]);

                if ($user['FAILED_LOGIN_ATTEMPTS'] + 1 >= 3) {
                    $token_id = uniqid('reset_');
                    $expire = date('Y-m-d H:i:s', strtotime('+1 hour')); // Set token expiry time

                    $stmt = $db->prepare('
                        INSERT INTO MEMBERTOKEN (ID, EXPIRE, MEMBER_ID) 
                        VALUES (?, ?, ?)
                    ');
                    $stmt->execute([$token_id, $expire, $user['MEMBER_ID']]);

                    $url = base("member/resetPassword.php?id=$token_id");

                    // Send reset password email
                    $m = get_mail();
                    $m->addAddress($user['EMAIL'], $user['NAME']);
                    $m->isHTML(true);
                    $m->Subject = 'Password Reset Request';
                    $m->Body = "
                        <p>Dear {$user['NAME']},</p>
                        <p>We noticed multiple failed login attempts to your account. If you did not attempt to log in, please ignore this message.</p>
                        <p>If you would like to reset your password, click the link below:</p>
                        <a href='$url'>Reset Your Password</a>
                        <p>If you did not request this, please contact support immediately.</p>
                        <p>From, 🌴 Admin</p>
                    ";

                    if ($m->send()) {
                        temp('info', 'Email sent with instructions to reset your password.');
                    } else {
                        temp('error', 'Error sending password reset email.');
                    }

                    // Deactivate the account after sending the reset email
                    $deactivateQuery = "UPDATE MEMBER SET STATUS = 'Inactive' WHERE EMAIL = ?";
                    $deactivateStmt = $db->prepare($deactivateQuery);
                    $deactivateStmt->execute([$email]);

                    $loginError = "Your account has been deactivated due to too many failed login attempts. A reset password email has been sent.";
                } else {
                    $loginError = "Invalid email or password.";
                }
            }
        } else {
            $loginError = "Invalid email or password.";
        }
    } else {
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
    <link rel="stylesheet" href="../../css/login.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
                    <i class="fas fa-envelope"></i>
                    <input type="text" name="email" placeholder="&nbsp &nbsp &nbsp Email"
                        value="<?= htmlspecialchars($rememberedEmail); ?>" required>
                </div>
            </div>
            <div class="form-group">
                <div class="input-icon">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="&nbsp &nbsp &nbsp Password"
                        value="<?= htmlspecialchars($rememberedPassword); ?>" required>
                </div>
            </div>

            <div class="form-group inline-options">
                <label>
                    <input type="checkbox" name="remember_me" <?= isset($_COOKIE['remember_email']) ? 'checked' : ''; ?> /> Remember Me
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
        $(document).ready(function() {
            $('.input-icon input').each(function() {
                var $input = $(this);
                var $icon = $input.prev('i');

                $input.on('input', function() {
                    if ($input.val().trim() !== '') {
                        $icon.hide();
                    } else {
                        $icon.show();
                    }
                });

                if ($input.val().trim() !== '') {
                    $icon.hide();
                }
            });
        });
    </script>
</body>

</html>
