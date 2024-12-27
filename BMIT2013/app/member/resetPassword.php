<?php
include '../_base.php';

// ----------------------------------------------------------------------------

$id = req('id');

// TODO: (2) Is token id valid?
if (!is_exists($id, 'MEMBERTOKEN', 'ID')) {
    temp('info', 'Invalid token. Try again');
    // redirect('resetPassword.php');
}

if (is_post()) {
    $password = req('password');
    $confirm = req('confirm');

    $passwordRegex = "/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/";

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

    // DB operation
    if (!$_err) {
        // TODO: Update user (password) based on token id + delete token
        $stm = $db->prepare('
            UPDATE MEMBER
            SET password = SHA1(?)
            WHERE MEMBER_ID = (SELECT MEMBER_ID FROM MEMBERTOKEN WHERE ID = ?);

            DELETE FROM MEMBERTOKEN WHERE ID = ?;
        ');
        $stm->execute([$password, $id, $id]);

        // Set session for SweetAlert
        temp('showSwal', true);  // This flag will trigger the SweetAlert
        temp('registerSuccess', 'Password updated successfully');  // Success message
    }
}

// ----------------------------------------------------------------------------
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

    <!-- SweetAlert CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.css" rel="stylesheet">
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

    <!-- SweetAlert JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Check if 'showSwal' flag is set after form submission
            <?php if (temp('showSwal')): ?>
                swal("Congrats", "<?= temp('registerSuccess'); ?>", "success")
                    .then(function () {
                        window.location.href = 'memberLogin.php'; // Redirect after the popup closes
                    });
            <?php endif; ?>
        });
    </script>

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