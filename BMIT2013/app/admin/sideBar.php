<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <!-- Boxicons -->
        <link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
        <title>Side Bar Page</title>
    </head>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html{
            overflow-x: hidden;
        }

        a {
            text-decoration: none;
        }

        li {
            list-style: none;
        }


        body {
            background: #eee;
            overflow-x: hidden;
        }

        #sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 280px;
            height: 100%;
            background: #F9F9F9;
            z-index: 2000;
            transition: .3s ease;
            overflow-x: hidden;
        }

        .username{
            margin-top: 20px;
            display: flex;
            justify-content: center;
        }

        #sidebar .brand {
            font-size: 24px;
            font-weight: 700;
            height: 56px;
            display: flex;
            align-items: center;
            color: #3C91E6;
            position: sticky;
            top: 0;
            left: 0;
            background: #F9F9F9;
            z-index: 500;
            padding-bottom: 20px;
            box-sizing: content-box;
        }
        #sidebar .brand .bx {
            min-width: 60px;
            display: flex;
            justify-content: center;
        }
        #sidebar .side-menu {
            width: 100%;
            margin-top: 20px;
        }
        #sidebar .side-menu li {
            height: 48px;
            background: transparent;
            margin-left: 6px;
            border-radius: 48px 0 0 48px;
            padding: 4px;
        }
        #sidebar .side-menu li.active {
            background: #eee;
            position: relative;
        }
        #sidebar .side-menu li.active::before {
            content: '';
            position: absolute;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            top: -40px;
            right: 0;
            box-shadow: 20px 20px 0 #eee;
            z-index: -1;
        }
        #sidebar .side-menu li.active::after {
            content: '';
            position: absolute;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            bottom: -40px;
            right: 0;
            box-shadow: 20px -20px 0 #eee;
            z-index: -1;
        }

        #sidebar .side-menu li.active a{
            background-color: #eee;
        }

        #sidebar .side-menu li a{
            width: 100%;
            height: 100%;
            background: #F9F9F9;
            display: flex;
            align-items: center;
            border-radius: 48px;
            font-size: 16px;
            color: black;
            white-space: nowrap;
            overflow-x: hidden;
        }
        #sidebar .side-menu.top li.active a {
            color: #3C91E6;
        }
        #sidebar .side-menu li a.logout {
            color: #DB504A;
        }
        #sidebar .side-menu.top li a:hover {
            color: #3C91E6;
        }
        #sidebar .side-menu li a .bx {
            min-width: calc(60px  - ((4px + 6px) * 2));
            display: flex;
            justify-content: center;
        }

        @media screen and (max-width: 768px) {
            #sidebar {
                width: 200px;
            }

            #content {
                width: calc(100% - 60px);
                left: 200px;
            }

            #content nav .nav-link {
                display: none;
            }
        }

        .profile-img {
            width: 25px;
            height: 25px;
            border-radius: 50%;
            border: 2px solid #fff;
        }
    </style>
    <body>
        <section id="sidebar">
            <div class="username">
                <span class="text" style="font-size: 40px;">CKF</span>
            </div>
            <ul class="side-menu top">
                <li class="?">
                    <a id="admin-dashboard-link" href="#">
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
                    <a href="#" class="logout" id="logout-link">
                        <i class='bx bxs-log-out-circle' ></i>
                        <span class="text">Logout</span>
                    </a>
                </li>
            </ul>
        </section>

    </body>
</html>