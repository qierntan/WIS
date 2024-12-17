<?php
include '../_base.php';

// ----------------------------------------------------------------------------

if (is_post()) {
    $email = req('email');

    // Validate: email
    if ($email == '') {
        $_err['email'] = 'Required';
    } else if (!is_email($email)) {
        $_err['email'] = 'Invalid email';
    } else if (!is_exists($email, 'MEMBER', 'EMAIL')) {
        $_err['email'] = 'Not exists';
    }

    // Send reset token (if valid)
    if (!$_err) {
        // TODO: (1) Select user
        $stm = $db->prepare('SELECT * FROM MEMBER WHERE EMAIL = ?');
        $stm->execute([$email]);
        $u = $stm->fetch();

        // TODO: (2) Generate token id
        $id = sha1(uniqid() . rand());

        // TODO: (3) Delete old and insert new token
        $stm = $db->prepare('
            DELETE FROM TOKEN WHERE MEMBER_ID = ?;

            INSERT INTO TOKEN (ID, EXPIRE, MEMBER_ID) VALUES (?, ADDTIME(NOW(), "00:05"), ?);
        ');
        $stm->execute([$u->ID, $id, $u->ID]);

        // TODO: (4) Generate token url
        $url = base("member/resetPassword.php?id=$id");

        // TODO: (5) Send email
        $m = get_mail();
        $m->addAddress($u->EMAIL, $u->NAME);
        $m->isHTML(true);
        $m->Subject = 'Reset Password';
        $m->Body = "
            <p>Dear $u->NAME,<p>
            <h1 style='color: red'>Reset Password</h1>
            <p>
                Please click <a href='$url'>here</a>
                to reset your password.
            </p>
            <p>From, 😺 Admin</p>
        ";
        $m->send();

        temp('info', 'Email sent');
        redirect('memberLogin.php');
    }
}

// ----------------------------------------------------------------------------
?>

<form method="post" class="form">
    <label for="email">Email</label>
    <?= html_text('email', 'maxlength="100"') ?>
    <?= err('email') ?>

    <section>
        <button>Submit</button>
        <button type="reset">Reset</button>
    </section>
</form>