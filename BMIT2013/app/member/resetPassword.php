<?php
include '../_base.php';

$id = req('id');

if (!is_exists($id, 'MEMBERTOKEN', 'ID')) {
    temp('info', 'Invalid token. Try again');
}

if (is_post()) {
    $password = req('password');
    $confirm = req('confirm');

    $passwordRegex = "/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*\W)[A-Za-z\d\W]{8,}$/";
    // Validate: password
    if ($password == '') {
        $_err['password'] = 'Required';
    } else if (!preg_match($passwordRegex, $password)) {
        $_err['password'] = 'Password must be at least 8 characters, including uppercase, lowercase, a number, and a special character';
    }

    // Validate: confirm
    if ($confirm == '') {
        $_err['confirm'] = 'Required';
    } else if ($confirm != $password) {
        $_err['confirm'] = 'Passwords do not match';
    }

    if (!$_err) {
        $stm = $db->prepare('
            UPDATE MEMBER
            SET password = SHA1(?), status = "Active", failed_login_attempts = 0
            WHERE MEMBER_ID = (SELECT MEMBER_ID FROM MEMBERTOKEN WHERE ID = ?);

            DELETE FROM MEMBERTOKEN WHERE ID = ?;
        ');
        $stm->execute([$password, $id, $id]);

        temp('showSwal', true);
        temp('registerSuccess', 'Password updated successfully');
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <link rel="stylesheet" href="../../css/resetPassword.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.js"></script>

</head>

<body>
    <div class="container">
        <h1>Reset Password</h1>

        <!-- Show error messages if validation fails -->
        <?php if (isset($_err['password'])): ?>
            <div class="error-message"><?= $_err['password']; ?></div>
        <?php endif; ?>
        <?php if (isset($_err['confirm'])): ?>
            <div class="error-message"><?= $_err['confirm']; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <div class="input-icon">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="&nbsp &nbsp &nbsp New Password" required
                        maxlength="100">
                </div>
            </div>

            <div class="form-group">
                <div class="input-icon">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="confirm" placeholder="&nbsp &nbsp &nbsp Confirm Password" required
                        maxlength="100">
                </div>
            </div>

            <div class="form-group full">
                <button type="submit" class="submitButton">Submit</button>
            </div>
        </form>
    </div>

    <script>
        $(document).ready(function () {
            <?php if (temp('showSwal')): ?>
                swal("Congrats", "<?= temp('registerSuccess'); ?>", "success")
                    .then(function () {
                        window.location.href = 'memberLogin.php';
                    });
            <?php endif; ?>

            $('.input-icon input').each(function () {
                var $input = $(this);
                var $icon = $input.prev('i');

                $input.on('input', function () {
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