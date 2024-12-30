<?php
ob_start(); 
$_title = 'Member Profile';
include '../_head.php';
require_once '../_base.php';

if (!isset($_SESSION['member']['MEMBER_ID'])) {
    header('Location: ../member/memberLogin.php');
    exit();
}

// Fetch details
$memberId = $_SESSION['member']['MEMBER_ID'];
$sql = "SELECT * FROM MEMBER WHERE MEMBER_ID = ?";
$stmt = $db->prepare($sql);
$stmt->execute([$memberId]);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

$defaultProfileImage = '/images/default.png';
$profileImage = !empty($member['IMAGE']) ? 'data:image/jpg;base64,' . base64_encode($member['IMAGE']) : $defaultProfileImage;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $contact = $_POST['contact'];
    $address = $_POST['address'];
    
    // Validate new password fields
    $newPassword = !empty($_POST['newPassword']) ? $_POST['newPassword'] : null;
    $confirmPassword = !empty($_POST['confirmPassword']) ? $_POST['confirmPassword'] : null;
    
    $error = null;

    // Check if passwords match
    if ($newPassword !== $confirmPassword) {
        $error = "Passwords do not match!";
    } elseif ($newPassword && !preg_match('/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $newPassword)) {
        $error = "Password must be at least 8 characters long, include an uppercase letter, a lowercase letter, a number, and a special character.";
    }
    
    // Check if email is already used by another member
    $emailCheckSql = "SELECT MEMBER_ID FROM MEMBER WHERE EMAIL = ? AND MEMBER_ID != ?";
    $stmt = $db->prepare($emailCheckSql);
    $stmt->execute([$email, $memberId]);
    if ($stmt->fetch()) {
        $error = "The email is already in use by another account.";
    }

    //Handle image upload
    $profileImageData = null;
    if (isset($_FILES['profileImageInput']) && $_FILES['profileImageInput']['error'] === UPLOAD_ERR_OK) {
        $imageFile = $_FILES['profileImageInput'];
        $imageMimeType = mime_content_type($imageFile['tmp_name']);
        $allowedMimeTypes = ['image/jpg', 'image/jpeg', 'image/png', 'image/gif'];
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        $fileExtension = strtolower(pathinfo($imageFile['name'], PATHINFO_EXTENSION));

        // Validate the file type
        if (in_array($imageMimeType, $allowedMimeTypes) || in_array($fileExtension, $allowedExtensions)) {
            $profileImageData = file_get_contents($imageFile['tmp_name']);
        } else {
            $error = "Invalid image format. Only JPG, PNG, and GIF are allowed.";
        }
    }

    if (!$error) {
        // If a new password is provided, hash it and update the database
        if ($newPassword) {
            $hashedPassword = sha1($newPassword);
            $updateSql = "UPDATE MEMBER SET NAME = ?, EMAIL = ?, CONTACT = ?, ADDRESS = ?, PASSWORD = ? WHERE MEMBER_ID = ?";
            $stmt = $db->prepare($updateSql);
            $stmt->execute([$name, $email, $contact, $address, $hashedPassword, $memberId]);
            temp('updateSuccess', "Profile updated successfully");
            temp('showSwal', true); 
            
        } else {
            $updateSql = "UPDATE MEMBER SET NAME = ?, EMAIL = ?, CONTACT = ?, ADDRESS = ? WHERE MEMBER_ID = ?";
            $stmt = $db->prepare($updateSql);
            $stmt->execute([$name, $email, $contact, $address, $memberId]);
            temp('updateSuccess', "Profile updated successfully");
            temp('showSwal', true); 
        }

        if ($profileImageData !== null) {
            $updateImageSql = "UPDATE MEMBER SET IMAGE = ? WHERE MEMBER_ID = ?";
            $stmt = $db->prepare($updateImageSql);
            $stmt->execute([$profileImageData, $memberId]);

            $_SESSION['member']['IMAGE'] = $profileImageData; // Update session image
            temp('updateSuccess', "Image uploaded successfully");
            temp('showSwal', true); 
        }

        header("Location: ../member/memberProfile.php");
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
    <link rel="stylesheet" href="/css/memberProfile.css">
</head>
<body>

<?php if (isset($error)) : ?>
    <div class="error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="profile-wrapper">
<div class="profile-container">
    <form class="profile-form" method="POST" action="memberProfile.php" enctype="multipart/form-data">
        <div class="profile-header-container">
            <img src="<?= htmlspecialchars($profileImage) ?>" id="previewImage" alt="Profile Picture" class="profile-pic">
            <label for="profileImageInput" class="edit-icon">+</label>
            <input type="file" id="profileImageInput" name="profileImageInput" />
            <p class="profile-id">ID: <?= htmlspecialchars($member['MEMBER_ID']) ?></p>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="name">Name:</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($member['NAME']) ?>" required>
            </div>

            <div class="form-group">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" value="<?= htmlspecialchars($member['USERNAME']) ?>" readonly>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($member['EMAIL']) ?>" required>
            </div>

            <div class="form-group">
                <label for="contact">Contact:</label>
                <input type="text" id="contact" name="contact" value="<?= htmlspecialchars($member['CONTACT']) ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="address">Address:</label>
            <input type="text" id="address" name="address" value="<?= htmlspecialchars($member['ADDRESS']) ?>">
        </div>

        <div class="form-row">
            <div class="form-group">
                <input type="password" id="newPassword" name="newPassword" placeholder="New Password">
            </div>

            <div class="form-group">
                <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Confirm Password">
            </div>
        </div>
        <button type="submit" class="submit-btn">Update Profile</button>

        <?php if (temp('showSwal')): ?>
            <script>
                swal("Congrats", "<?= temp('updateSuccess'); ?>", "success")
                    .then(function () {
                        window.location.href = '../member/memberProfile.php'; 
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

<?php
include '../_foot.php';
?>