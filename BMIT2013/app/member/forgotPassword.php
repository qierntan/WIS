<?php
// Include the necessary code for sending the email
include '../_base.php';

$email = '';

// Handle form submission
if (is_post()) {
    $email = req('email');

    // Validate: email
    if ($email == '') {
        $_err['email'] = 'Required';
    } else if (!is_email($email)) {
        $_err['email'] = 'Invalid email';
    } else if (!is_exists($email, 'MEMBER', 'EMAIL')) {
        $_err['email'] = 'Email not exists';
    }

    // Send reset token (if valid)
    if (!$_err) {
        // Select user from the MEMBER table based on the email provided
        $stm = $db->prepare('SELECT * FROM MEMBER WHERE EMAIL = ?');
        $stm->execute([$email]);
        $u = $stm->fetch();

        // Get the member_id from the fetched data
        $member_id = $u->MEMBER_ID;

        // Generate a unique token and set its expiry time
        $token_id = uniqid('reset_'); // Or any other method for generating a unique token ID
        $expire = date('Y-m-d H:i:s', strtotime('+1 hour')); // Set token expiry time

        // Insert the token into the MEMBERTOKEN table
        $stmt = $db->prepare('
            INSERT INTO MEMBERTOKEN (ID, EXPIRE, MEMBER_ID) 
            VALUES (?, ?, ?)
        ');
        $stmt->execute([$token_id, $expire, $member_id]);

        // Generate the reset password URL (with token as query parameter)
        $url = base("member/resetPassword.php?id=$token_id");

        // Send the reset password email
        $m = get_mail();
        $m->addAddress($u->EMAIL
        , $u->NAME);
        $m->isHTML(true);
        $m->Subject = 'Reset Password';
        $m->Body = "
            <p>Dear {$u->NAME},</p>
            <p>We received a request to reset your password. Please click the link below to reset your password:</p>
            <a href='$url'>Reset Your Password</a>
            <p>If you did not request this, please ignore this email.</p>
            <p>From, 🌴 Admin</p>
        ";

        // Send the email and check for success
        if ($m->send()) {
            temp('info', 'Email sent');
        } else {
            temp('error', 'Error sending email');
        }

        // Redirect the user to the login page after sending the email
        redirect('memberLogin.php');
    }
}

// ----------------------------------------------------------------------------
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="../../css/forgotPassword.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>

<body>
    <div class="container">
        <h1>Forgot Password</h1>

        <!-- Show error message if form validation fails -->
        <?php if (isset($_err['email'])): ?>
            <div class="error-message"><?= $_err['email']; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <div class="input-icon">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" placeholder="&nbsp &nbsp &nbsp Email" required
                        value="<?= htmlspecialchars($email); ?>" maxlength="100">
                </div>
            </div>

            <div class="form-group full">
                <button type="submit" class="submitButton">Submit</button>
            </div>

            <section>
                <p class="register-link">Remember your password? <a href="/member/memberLogin.php">Login</a></p>
            </section>
        </form>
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
