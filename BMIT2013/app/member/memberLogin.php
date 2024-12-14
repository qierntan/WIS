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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert/dist/sweetalert.min.js"></script>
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
                    <input type="text" name="username" placeholder="&nbsp &nbsp &nbsp Username" required>
                </div>
            </div>
            <div class="form-group">
                <div class="input-icon">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="&nbsp &nbsp &nbsp Password" required>
                </div>
            </div>
            
            <p class="forgot-password"><a href="forgotpassword.php" style="margin-left: 65%;">Forgot Password?</a></p>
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
            });
        });
    </script>
</body>

</html>