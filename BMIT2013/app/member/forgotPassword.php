<?php
require_once '../_base.php';

if (is_post()) {
    $email = post('email');

    if (!is_email($email)) {
        $_err['email'] = 'Invalid email format.';
    } elseif (!is_exists($email, 'users', 'email')) {
        $_err['email'] = 'Email not found.';
    }

    if (empty($_err)) {
        $token = bin2hex(random_bytes(16));
        global $db;

        $db->prepare("UPDATE users SET reset_token = ?, reset_expiry = NOW() + INTERVAL 1 HOUR WHERE email = ?")->execute([$token, $email]);

        // Send email
        mail($email, 'Password Reset', "Click here to reset your password: http://yourdomain.com/reset_password.php?token=$token");

        temp('success', 'Reset link sent to your email.');
        redirect('forgot_password.php');
    }
}
?>

<form method="post">
    <label>Email: </label>
    <?php html_text('email', 'required'); ?>
    <button type="submit">Reset Password</button>
    <?php err('email'); ?>
    <p><?php echo temp('success'); ?></p>
</form>
