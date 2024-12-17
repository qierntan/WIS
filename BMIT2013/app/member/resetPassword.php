<?php
include '../_base.php';

// ----------------------------------------------------------------------------

// TODO: (1) Delete expired tokens
$db->query('DELETE FROM TOKEN WHERE EXPIRE < NOW()');

$id = req('id');

// TODO: (2) Is token id valid?
if (!is_exists($id, 'TOKEN', 'ID')) {
    temp('info', 'Invalid token. Try again');
    // redirect('resetPassword.php');
}

if (is_post()) {
    $password = req('password');
    $confirm  = req('confirm');

    // Validate: password
    if ($password == '') {
        $_err['password'] = 'Required';
    }
    else if (strlen($password) < 5 || strlen($password) > 100) {
        $_err['password'] = 'Between 5-100 characters';
    }

    // Validate: confirm
    if ($confirm == '') {
        $_err['confirm'] = 'Required';
    }
    else if (strlen($confirm) < 5 || strlen($confirm) > 100) {
        $_err['confirm'] = 'Between 5-100 characters';
    }
    else if ($confirm != $password) {
        $_err['confirm'] = 'Passwords do not match';
    }

    // DB operation
    if (!$_err) {
        // TODO: Update user (password) based on token id + delete token
        $stm = $db->prepare('
            UPDATE MEMBER
            SET password = SHA1(?)
            WHERE MEMBER_ID = (SELECT MEMBER_ID FROM TOKEN WHERE ID = ?);

            DELETE FROM TOKEN WHERE ID = ?;
        ');
        $stm->execute([$password, $id, $id]);

        temp('info', 'Password updated successfully');
        redirect('memberLogin.php');
    }
}

// ----------------------------------------------------------------------------
?>

<form method="post" class="form">
    <label for="password">Password</label>
    <?= html_password('password', 'maxlength="100"') ?>
    <?= err('password') ?>

    <label for="confirm">Confirm</label>
    <?= html_password('confirm', 'maxlength="100"') ?>
    <?= err('confirm') ?>

    <section>
        <button>Submit</button>
        <button type="reset">Reset</button>
    </section>
</form>