<?php
session_start();  // Ensure session is started
require '_base.php';
if (isset($_SESSION['member']['MEMBER_ID'])) {
    if (is_exists($_SESSION['member']['MEMBER_ID'], 'CART', 'MEMBER_ID') == false) {
        $stm1 = $db->prepare('INSERT INTO CART (CART_ID, MEMBER_ID) VALUES (?, ?)');
        $cart_id = 'C' . str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
        $memberId = $_SESSION['member']['MEMBER_ID'];
        $stm1->execute([$cart_id, $memberId]);
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $_title; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/head.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
</head>

<body>
    <!-- Navbar Start -->
    <div class="navbar">
        <!-- Brand -->
        <div class="navbar-brand">
            <a href="/">
                <img src="/images/logo.jpg" alt="Logo">
            </a>
        </div>

        <!-- Navigation Links -->
        <ul class="nav-links">
            <li><a href="#" onclick="navigateToHomePage()">Home</a></li>
            <li><a href="#" onclick="navigateToAboutUsPage()">About Us</a></li>
            <a href="#" onclick="navigateToProduct()">Product</a>
            <li><a href="#" onclick="navigateToPromotionPage()">Promotion</a></li>
            <li><a href="#" onclick="navigateToContactUsPage()">Contact</a></li>
        </ul>

        <!-- Icons -->
        <div class="icons">
            <!-- Cart Icon -->
            <div style="position: relative;">
                <i class="fas fa-shopping-cart" style="font-size: 24px; cursor: pointer;"
                    onclick="navigateToCart()"></i>
                <span class="badge bg-danger position-absolute top-0 start-100 translate-middle">
                    <?php
                    $count = 0;
                    if (isset($_SESSION['member'])) {
                        $stm = $db->prepare('
                    SELECT COUNT(ci.cartitem_id) AS item_count
                    FROM member AS m
                    INNER JOIN cart AS c ON m.member_id = c.member_id
                    INNER JOIN cartitem AS ci ON c.cart_id = ci.cart_id
                    WHERE m.member_id = ?
                ');
                        $stm->execute([$_SESSION['member']['MEMBER_ID']]);
                        $count = $stm->fetchColumn();
                    }
                    ?>
                    <?= $count ? $count : 0; ?>
                </span>
            </div>

            <!-- Wishlist Icon -->
            <div style="position: relative;">
                <img src="/images/wishlisticon.png" alt="Wishlist Icon" style="width: 24px; cursor: pointer;"
                    onclick="navigateToWishlist()">
                <span class="badge bg-danger position-absolute top-0 start-100 translate-middle">
                    <?php
                    $wishlistCount = 0;
                    if (isset($_SESSION['member'])) {
                        $stm = $db->prepare('
                    SELECT COUNT(w.WISHLIST_ID) AS wishlist_count
                    FROM member AS m
                    INNER JOIN wishlist AS w ON m.member_id = w.member_id
                    WHERE m.member_id = ?
                ');
                        $stm->execute([$_SESSION['member']['MEMBER_ID']]);
                        $wishlistCount = $stm->fetchColumn();
                    }
                    ?>
                    <?= $wishlistCount ? $wishlistCount : 0; ?>
                </span>
            </div>

            <?php if (isset($_SESSION['member']) && !empty($_SESSION['member']['USERNAME'])): ?>
                <span class="username"
                    style="margin-left:30px; margin-right:30px;"><?= htmlspecialchars($_SESSION['member']['USERNAME']); ?></span>
            <?php endif; ?>

            <!-- User Section -->
            <?php if (isset($_SESSION['member']) && !empty($_SESSION['member']['USERNAME'])): ?>
                <!-- When Logged In -->
                <div class="dropdown">
                    <a class="dropdown-toggle text-dark" href="#" role="button" id="profileDropdown"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        <?php if (isset($_SESSION['member']['IMAGE']) && !empty($_SESSION['member']['IMAGE'])): ?>
                            <?php $image = $_SESSION['member']['IMAGE']; ?>
                            <img src="data:image/jpg;charset=utf8;base64,<?= base64_encode($image);?>" alt="Profile Image"
                                class="profile-image"/>
                        <?php else: ?>
                            <img src="/images/default.png" alt="Profile Image" class="profile-image ms-4" width="40" height="40"
                                style="margin-right:30px;" />
                        <?php endif; ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="profileDropdown" style="min-width: 128px; left: -30px;">
                        <li><a class="dropdown-item" href="/member/memberProfile.php">Profile</a></li>
                        <li><a class="dropdown-item" href="/member/orderStatus.php">Order Status</a></li>
                        <li><a class="dropdown-item" href="/member/memberLogout.php">Logout</a></li>
                    </ul>


                </div>
            <?php else: ?>
                <!-- When Not Logged In -->
                <img src="/images/default.png" alt="User" onclick="window.location.href='/member/memberLogin.php';"
                    class="text-dark" style="margin-right:30px;" />
            <?php endif; ?>
        </div>
    </div>

    <!-- Navbar End -->

    <script>
        // Toggle mobile menu
        function toggleMenu() {
            const navLinks = document.querySelector('.nav-links');
            navLinks.classList.toggle('active');
        }

        // Navigate to homepage
        function navigateToHomePage() {
            window.location.href = '/index.php';
        }

        // Navigate to about us page
        function navigateToAboutUsPage() {
            window.location.href = '/aboutUs.php';
        }

        // Navigate to promotion page
        function navigateToPromotionPage() {
            window.location.href = '/promotion.php';
        }

        // Navigate to about us page
        function navigateToContactUsPage() {
            window.location.href = '/contactUs.php';
        }

        // Navigate to product page
        function navigateToProduct() {
            window.location.href = '/product/product.php';
        }

        // Navigate to cart
        function navigateToCart() {
            window.location.href = '/member/cart.php';
        }

        // Navigate to wishlist
        function navigateToWishlist() {
            window.location.href = '/member/wishList.php';
        }
    </script>

</body>

</html>
