<?php
ob_start(); 
session_start();
$_title = 'Admin Profile';
require_once '../_base.php';
include 'sideBar.php';

if (!isset($_SESSION['admin']) || !isset($_SESSION['admin']['ROLE'])) {
    header("Location: adminLogin.php");
    exit();
}

// Fetch details
$adminId = $_SESSION['admin']['ADMIN_ID'];
$sql = "SELECT * FROM ADMIN WHERE ADMIN_ID = ?";
$stmt = $db->prepare($sql);
$stmt->execute([$adminId]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

$defaultProfileImage = '/images/default.png';
$profileImage = !empty($admin['IMAGE']) ? 'data:image/jpg;base64,' . base64_encode($admin['IMAGE']) : $defaultProfileImage;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $contact = $_POST['contact'];
    $joinDate = $_POST['joinDate'];
    
    $newPassword = !empty($_POST['newPassword']) ? $_POST['newPassword'] : null;
    $confirmPassword = !empty($_POST['confirmPassword']) ? $_POST['confirmPassword'] : null;
    
    $error = null;

    // Prevent superadmin from updating password
    if ($_SESSION['admin']['ROLE'] === 'Superadmin' && ($newPassword || $confirmPassword)) {
        $error = "Superadmins cannot update their password.";
    }

    // Check if passwords match (only for admins who can update password)
    if ($_SESSION['admin']['ROLE'] !== 'Superadmin' && (!$newPassword || !$confirmPassword)) {
        $error = "Both password fields are required!";
    } elseif ($_SESSION['admin']['ROLE'] !== 'Superadmin' && $newPassword !== $confirmPassword) {
        $error = "Passwords do not match!";
    } elseif ($_SESSION['admin']['ROLE'] !== 'Superadmin' && 
              !preg_match('/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $newPassword)) {
        $error = "Password must be at least 8 characters long, include an uppercase letter, a lowercase letter, a number, and a special character.";
    }

    // Check if email is already used by another admin
    $emailCheckSql = "SELECT ADMIN_ID FROM ADMIN WHERE EMAIL = ? AND ADMIN_ID != ?";
    $stmt = $db->prepare($emailCheckSql);
    $stmt->execute([$email, $adminId]);
    if (!$error && $stmt->fetch()) {
        $error = "The email is already in use by another account.";
    }
    
    if (!$error) {
        // Update password for admins only
        if ($_SESSION['admin']['ROLE'] !== 'Superadmin' && $newPassword) {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $updateSql = "UPDATE ADMIN SET PASSWORD = ? WHERE ADMIN_ID = ?";
            $stmt = $db->prepare($updateSql);
            $stmt->execute([$hashedPassword, $adminId]);

            redirect();
            exit();
        }

        // Update other details
        $updateDetailsSql = "UPDATE ADMIN SET NAME = ?, EMAIL = ?, CONTACT = ?, JOINDATE = ? WHERE ADMIN_ID = ?";
        $stmt = $db->prepare($updateDetailsSql);
        $stmt->execute([$name, $email, $contact, $joinDate, $adminId]);

        redirect();
        exit();
    }
}

ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($_title) ?></title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert/dist/sweetalert.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/adminProfile.css">
</head>
<body>
<?php include('sideBar.php'); ?>
<?php if (isset($error)) : ?>
    <div class="error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="profile-wrapper">
<div class="profile-container">
    <form class="profile-form" method="POST" action="adminProfile.php" enctype="multipart/form-data">
        <div class="profile-header-container">
            <img src="<?= htmlspecialchars($profileImage) ?>" id="previewImage" alt="Profile Picture" class="profile-pic">
            <label for="profileImageInput" class="edit-icon">+</label>
            <input type="file" id="profileImageInput" name="profileImageInput" />
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="name">Name:</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($admin['NAME']) ?>" required>
            </div>

            <div class="form-group">
                <label for="username">ID:</label>
                <input type="text" id="id" name="id" value="<?= htmlspecialchars($admin['ADMIN_ID']) ?>" readonly>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($admin['EMAIL']) ?>" required>
            </div>

            <div class="form-group">
                <label for="contact">Contact:</label>
                <input type="text" id="contact" name="contact" value="<?= htmlspecialchars($admin['CONTACT']) ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="address">Join Date:</label>
            <input type="text" id="joinDate" name="joinDate" value="<?= htmlspecialchars($admin['JOINDATE']) ?>">
        </div>

        <div class="form-row">
            <div class="form-group">
                <input type="password" 
                    id="newPassword" 
                    name="newPassword" 
                    placeholder="New Password" 
                    <?php echo ($_SESSION['admin']['ROLE'] === 'Superadmin') ? 'disabled' : ''; ?>>
            </div>

            <div class="form-group">
                <input type="password" 
                    id="confirmPassword" 
                    name="confirmPassword" 
                    placeholder="Confirm Password" 
                    <?php echo ($_SESSION['admin']['ROLE'] === 'Superadmin') ? 'disabled' : ''; ?>>
            </div>
        </div>
        <button type="submit" class="submit-btn">Update Profile</button>

        <?php if (temp('showSwal')): ?>
            <script>
                swal("Congrats", "<?= temp('updateSuccess'); ?>", "success")
                    .then(function () {
                        window.location.href = '../admin/adminProfile.php'; 
                    });
            </script>
        <?php endif; ?>
    </form>
</div>
</div>

<script>
    document.getElementById('profileImageInput').addEventListener('change', function(event) {
        const preview = document.getElementById('previewImage');
        const file = event.target.files[0];
        const reader = new FileReader();
        
        reader.onload = function(e) {
            preview.src = e.target.result;
        };
        
        if (file) {
            reader.readAsDataURL(file);
        }
    });
</script>
</body>
</html>
