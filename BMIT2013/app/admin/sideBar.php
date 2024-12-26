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
        <title>Side Bar Page</title>
    </head>
    <body>
        <section id="sidebar">
            <div class="username">
                <span class="text" style="font-size: 40px;"><?php echo htmlspecialchars($adminName); ?></span>
            </div>
            <ul class="side-menu top">
                <li class="?">
                    <a id="admin-dashboard-link" href="adminDashboard.php">
                        <i class='bx bxs-dashboard'></i>
                        <span class="text">Dashboard</span>
                    </a>
                </li>
                <!-- <li class="?">
                    <a id="staff-dashboard-link" href="" onclick="navigateToStaffDashBoard()">
                        <i class='bx bxs-dashboard'></i>
                        <span class="text">Dashboard</span>
                    </a>
                </li> -->

                <li class="?">
                    <a id="manage-admin-link" href="hehe.php">
                        <i class='bx bxs-user-circle'></i>
                        <span class="text">Manage Admin</span>
                    </a>
                </li>

                <li class="?">
                    <a id="manage-user-link" href="hehe.php">
                        <i class='bx bxs-user'></i>
                        <span class="text">Manage User</span>
                    </a>
                </li>

                <li class="<?= $manageOrder ?>">
                    <a id="manage-order-status-link" href="manageOrder.php">
                        <i class='bx bxs-shopping-bag-alt' ></i>
                        <span class="text">Manage Order</span>
                    </a>
                </li>

                <li class="?">
                    <a id="manage-staff-link" href="#">
                        <i class='bx bxs-user-circle' ></i>
                        <span class="text">Manage Staff</span>
                    </a>
                </li>

                <li class="?">
                    <a id="manage-product-link" href="manageProduct.php">
                        <i class='bx bxs-box'></i>
                        <span class="text">Manage Product</span>
                    </a>

                </li>
                
                <li class="?">
                    <a id="manage-promotion-link" href="#">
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
                        <img src="data:image/jpg;base64,${staff.image}" alt="" class="profile-img" style="margin-right: 10px; margin-left: 8px;">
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
                    <a href="adminLogin.php" class="logout" id="logout-link">
                        <i class='bx bxs-log-out-circle' ></i>
                        <span class="text">Logout</span>
                    </a>
                </li>
            </ul>
        </section>

    </body>
</html>