<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Garden4U</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/header.css">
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
            <li><a href="#">Home</a></li>
            <li><a href="#">About Us</a></li>
            <li class="dropdown">
                <a href="#" onclick="navigateToProduct()">Product</a>
                <ul class="dropdown-menu">
                    <li><a href="#" onclick="navigateToCategory('seed')">Seed</a></li>
                    <li><a href="#" onclick="navigateToCategory('plant')">Plant</a></li>
                    <li><a href="#" onclick="navigateToCategory('tools')">Tools</a></li>
                    <li><a href="#" onclick="navigateToCategory('fertilizer')">Fertilizer</a></li>
                </ul>
            </li>

            <li><a href="#">Promotion</a></li>
            <li><a href="#">Contact</a></li>
        </ul>

        <!-- Hamburger Menu Icon -->
        <div class="menu-icon" onclick="toggleMenu()">
            <div></div>
            <div></div>
            <div></div>
        </div>

        <!-- Icons -->
        <div class="icons">
            <!-- Cart Icon -->
            <div style="position: relative;">
                <i class="fas fa-shopping-cart" style="font-size: 24px; cursor: pointer;" onclick="navigateToCart()"></i>
                <span class="badge bg-danger position-absolute top-0 start-100 translate-middle">
                    <?= isset($_SESSION['cartQty']) ? $_SESSION['cartQty'] : 0; ?>
                </span>
            </div>


            <!-- User Section -->
            <?php if (!isset($_SESSION['customer']) || empty($_SESSION['customer']['username'])): ?>
                <!-- When Not Logged In -->
                <img src="/images/default.png" alt="User" onclick="navigateToLogin()" class="text-dark" />
            <?php else: ?>
                <!-- When Logged In -->
                <div class="dropdown">
                    <a class="dropdown-toggle text-dark" href="#" role="button" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <?php if (isset($_SESSION['imageBase64'])): ?>
                            <img src="data:image/jpg;base64,<?= $_SESSION['imageBase64']; ?>" alt="Profile Image" class="profile-image ms-4" style="margin-right: 5px;" width="240" height="300" />
                        <?php else: ?>
                            <img id="dynamic-image-profile" alt="Profile Image" class="profile-image ms-4" style="margin-right: 5px;" width="240" height="300" />
                        <?php endif; ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="profileDropdown">
                        <li><a id="profile-link" class="dropdown-item" href="#" onclick="navigateToProfile()">Profile</a></li>
                        <li><a id="order-status-link" class="dropdown-item" href="#" onclick="navigateToOrderStatus()">Order Status</a></li>
                        <li><a id="logout-link" class="dropdown-item" href="#" onclick="navigateToLogout()">Logout</a></li>
                    </ul>
                </div>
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

        // Toggle dropdown menu on mobile
        document.querySelectorAll('.dropdown > a').forEach(dropdownLink => {
            dropdownLink.addEventListener('click', function(e) {
                e.preventDefault(); // Prevent navigation
                const dropdown = this.parentElement;
                dropdown.classList.toggle('active');
            });
        });

        //Navigate to product page
        function navigateToProduct() {
            window.location.href = 'product.php';
        }

        //Navigate to product category page
        function navigateToCategory(category) {
            window.location.href = 'product.php?category=${category}';
        }
    </script>

</body>

</html>