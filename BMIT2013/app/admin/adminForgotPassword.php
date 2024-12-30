<?php
include '../_base.php';

$email = '';

if (is_post()) {
    $email = req('email');

    if ($email == '') {
        $_err['email'] = 'Required';
    } else if (!is_email($email)) {
        $_err['email'] = 'Invalid email';
    } else if (!is_exists($email, 'ADMIN', 'EMAIL')) {
        $_err['email'] = 'Email not exists';
    }

    if (!$_err) {
        $stm = $db->prepare('SELECT * FROM ADMIN WHERE EMAIL = ?');
        $stm->execute([$email]);
        $u = $stm->fetch();

        $admin_id = $u->ADMIN_ID;

        // Generate a unique token and set its expiry time
        $token_id = uniqid('reset_'); 
        $expire = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $stmt = $db->prepare('
            INSERT INTO ADMINTOKEN (ID, EXPIRE, ADMIN_ID) 
            VALUES (?, ?, ?)
        ');
        $stmt->execute([$token_id, $expire, $admin_id]);

        $url = base("admin/adminResetPassword.php?id=$token_id");

        // Send the reset password email
        $m = get_mail();
        $m->addAddress(
            $u->EMAIL
            ,
            $u->NAME
        );
        $m->isHTML(true);
        $m->Subject = 'Reset Password';
        $m->Body = "
            <p>Dear Admin,</p>
            <p>We received a request to reset your password. Please click the link below to reset your password:</p>
            <a href='$url'>Reset Your Password</a>
            <p>If you did not request this, please ignore this email.</p>
        ";

    
        if ($m->send()) {
            temp('info', 'Email sent');
        } else {
            temp('error', 'Error sending email');
        }

    
        redirect('adminLogin.php');
    }
}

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
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>
    <div class="container">
        <h1>Forgot Password</h1>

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
                <p class="register-link">Remember your password? <a href="/admin/adminLogin.php">Login</a></p>
            </section>
        </form>
    </div>
    <script>
        $(document).ready(function () {
            $('.input-icon input').each(function () {
                const $input = $(this);
                const $icon = $input.prev('i');

                if ($input.val().trim() !== '') {
                    $icon.hide(); 
                }

                $input.on('input', function () {
                    if ($input.val().trim() !== '') {
                        $icon.hide(); 
                    } else {
                        $icon.show(); 
                    }
                });
            });
        });
    </script>
</body>

</html>