<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Garden4U Navbar</title>
    <style>
        /* General Styles */
        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background-color: #E9E6E1;
        }

        /* Navbar Styles */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #E9E6E1;
            padding: 10px 30px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .navbar-brand {
            display: flex;
            align-items: center;
        }

        .navbar-brand img {
            width: 40px;
            height: auto;
            margin-right: 10px;
        }

        .navbar-brand span {
            font-size: 24px;
            font-weight: bold;
            color: #4a4a4a;
        }

        .navbar-brand span span {
            color: #287c56;
            /* Highlighted "4U" */
        }

        .nav-links {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .nav-links li {
            margin: 0 15px;
        }

        .nav-links a {
            text-decoration: none;
            color: #4a4a4a;
            font-size: 16px;
            font-weight: 500;
            transition: color 0.3s;
        }

        .nav-links a:hover {
            color: #287c56;
        }

        /* Icons */
        .icons {
            display: flex;
            align-items: center;
        }

        .icons img {
            width: 24px;
            height: auto;
            margin-left: 20px;
            cursor: pointer;
        }

        .badge {
            background-color: #e63946;
            color: white;
            border-radius: 50%;
            font-size: 12px;
            padding: 2px 6px;
            position: relative;
            top: -10px;
            left: -10px;
            font-weight: bold;
        }

        /* Hamburger Menu Styles */
        .menu-icon {
            display: none;
            flex-direction: column;
            cursor: pointer;
        }

        .menu-icon div {
            width: 25px;
            height: 3px;
            background-color: #287c56;
            margin: 4px 0;
            transition: 0.4s;
        }

        /* Dropdown Menu */
        .dropdown {
            position: relative;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            background-color: #E9E6E1;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            list-style: none;
            margin: 0;
            padding: 10px 0;
            border-radius: 5px;
            z-index: 1000;
        }

        .dropdown-menu li {
            margin: 0;
            padding: 0;
        }

        .dropdown-menu a {
            display: block;
            padding: 10px 20px;
            color: #4a4a4a;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: background-color 0.3s, color 0.3s;
        }

        .dropdown-menu a:hover {
            background-color: #287c56;
            color: white;
        }

        .dropdown:hover .dropdown-menu {
            display: block;
        }


        /* Mobile Responsive Styles */
        @media screen and (max-width: 768px) {
            .nav-links {
                display: none;
                width: 100%;
                text-align: center;
                position: absolute;
                top: 60px;
                left: 0;
                background-color: #E9E6E1;
                flex-direction: column;
                padding-top: 20px;
            }

            .nav-links.active {
                display: flex;
            }

            .menu-icon {
                display: flex;
            }

            .icons {
                display: none;
            }

            .nav-links li {
                margin: 15px 0;
            }

            .navbar {
                justify-content: space-between;
            }

            @media screen and (max-width: 768px) {

                /* Style for Dropdown on Mobile */
                .dropdown-menu {
                    position: static;
                    /* Allow menu to stack naturally */
                    display: none;
                    /* Initially hide */
                    background-color: transparent;
                    /* Match background for seamless appearance */
                    box-shadow: none;
                    /* Remove shadow for a simpler look */
                }

                .dropdown:hover .dropdown-menu {
                    display: none;
                    /* Prevent hover behavior on mobile */
                }

                .dropdown-menu li {
                    margin: 10px 0;
                }

                .dropdown.active .dropdown-menu {
                    display: block;
                    /* Show dropdown when the menu is toggled */
                }

                .nav-links li {
                    text-align: center;
                }

                .dropdown a {
                    font-size: 16px;
                }
            }

        }
    </style>
</head>

<body>

    <!-- Navbar Start -->
    <div class="navbar">
        <!-- Brand -->
        <div class="navbar-brand">
            <img src="" alt="Logo">
            <span>Garden<span>4U</span></span>
        </div>

        <!-- Navigation Links -->
        <ul class="nav-links">
            <li><a href="#">Home</a></li>
            <li><a href="#">About Us</a></li>
            <li class="dropdown">
                <a href="#">Product</a>
                <ul class="dropdown-menu">
                    <li><a href="#">Seed</a></li>
                    <li><a href="#">Plant</a></li>
                    <li><a href="#">Tools</a></li>
                    <li><a href="#">Fertilizer</a></li>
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
            <div style="position: relative;">
                <img src="" alt="Cart">
                <span class="badge">0</span>
            </div>
            <img src="" alt="User">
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
            dropdownLink.addEventListener('click', function (e) {
                e.preventDefault(); // Prevent navigation
                const dropdown = this.parentElement;
                dropdown.classList.toggle('active');
            });
        });
    </script>

</body>

</html>