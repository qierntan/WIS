<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Check if the admin is logged in
if (!isset($_SESSION['admin'])) {
    // Redirect to login page if not logged in
    header("Location: adminLogin.php");
    exit();
}

$adminName = $_SESSION['admin']['NAME'];
$adminRole = $_SESSION['admin']['ROLE'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Boxicons -->
    <link rel="stylesheet" href="../css/sideBar.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <title>Admin</title>
</head>

<body>
    <section id="sidebar">
        <div class="username">
            <p style="font-size:20px;">
                Welcome, <?php echo encode($adminName); ?>!
                <a href="notifications.php" style="color:black; font-size:20px; margin-left:10px;">
                    <i class="fa-solid fa-bell"></i>
                    <span class="badge bg-danger position-absolute top-0 start-100 translate-middle">
                        <?php
                        $count = 0;
                        if (isset($_SESSION['admin'])) {
                            $stm = $db->prepare('
                            SELECT COUNT(*) 
                            FROM PRODUCT
                            WHERE COUNTINSTOCK < 2
                            ');
                            $stm->execute();
                            $count = $stm->fetchColumn();
                        }
                        ?>
                        <?= $count ? $count : 0; ?>
                    </span>

                </a>
            </p>
        </div>
        <ul class="side-menu top">
            <li class="<?= $dashboard ?>">
                <a id="admin-dashboard-link" href="adminDashboard.php">
                    <i class='bx bxs-dashboard'></i>
                    <span class="text">Dashboard</span>
                </a>
            </li>
            <?php if ($adminRole === 'Superadmin'): ?>
                <li class="<?= $manageAdmin ?>">
                    <a id="manage-admin-link" href="manageAdmin.php">
                        <i class='bx bxs-user-circle'></i>
                        <span class="text">Manage Admin</span>
                    </a>
                </li>
            <?php endif; ?>

            <li class="?">
                <a id="manage-member-link" href="manageMember.php">
                    <i class='bx bxs-user'></i>
                    <span class="text">Manage Member</span>
                </a>
            </li>

            <li class="<?= $manageOrder ?>">
                <a id="manage-order-status-link" href="manageOrder.php">
                    <i class='bx bxs-shopping-bag-alt'></i>
                    <span class="text">Manage Order</span>
                </a>
            </li>

            <li class="<?= $manageProduct ?>">
                <a id="manage-product-link" href="manageProduct.php">
                    <i class='bx bxs-box'></i>
                    <span class="text">Manage Product</span>
                </a>
            </li>

            <li class="<?= $manageCategory ?>">
                <a id="manage-category-link" href="manageCategory.php">
                    <i class="fa fa-list-alt" style="margin-left: 12px;"></i>
                    <span class="text" style="margin-left: 12px;">Manage Category</span>
                </a>
            </li>

            <li class="<?= $managePromotion ?>">
                <a id="manage-promotion-link" href="managePromotion.php">
                    <i class='bx bxs-discount'></i>
                    <span class="text">Manage Promotion</span>
                </a>

            </li>

            <li class="?">
                <a id="view-top10product-link" href="#">
                    <i class='bx bxs-report'></i>
                    <span class="text">Top 10 Product Sold</span>
                </a>
            </li>
        </ul>

        <ul class="side-menu">
            <!-- <li>
                    <a href="#" class="profile" id="profile-link">
                        <img src="data:image/jpg;base64,${admin.image}" alt="" class="profile-img" style="margin-right: 10px; margin-left: 8px;">
                        <span class="text">Profile</span>
                    </a>
                </li> -->

            <!-- <li>
                    <a href="#" class="profile" id="profile-link">
                        <img src="../images/default.png" alt="" class="profile-img" style="margin-right: 10px; margin-left: 8px;">
                        <span class="text">Profile</span>
                    </a>
                    </li> -->

            <li>
                <a href="adminLogout.php" class="logout" id="logout-link">
                    <i class='bx bxs-log-out-circle'></i>
                    <span class="text">Logout</span>
                </a>
            </li>
        </ul>
    </section>

</body>

</html>