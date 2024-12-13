<?php
session_start();  // Start the session
require_once '../_base.php';  // Include database connection

if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Check if user exists using PDO
    $query = "SELECT * FROM MEMBER WHERE USERNAME = ? AND STATUS = 'active'";
    $stmt = $db->prepare($query);
    $stmt->execute([$username]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // If user exists and password matches
    if ($user && password_verify($password, $user['PASSWORD'])) {
        $_SESSION['member'] = $user; // Store session for logged-in user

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
</head>
<body>

    <div class="container">
        <div class="form-container">
            <h1>Login</h1>

            <?php if (isset($loginError)): ?>
                <p class="error"><?php echo $loginError; ?></p>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="text" name="username" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit" name="login">Login</button>
            </form>

            <p class="forgot-password"><a href="forgotpassword.php">Forgot Password?</a></p>

            <p class="register-link">New Customer? <a href="/member/memberRegister.php">Register</a></p>
        </div>
    </div>

</body>
</html>
