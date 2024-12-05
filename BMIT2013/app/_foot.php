<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Footer</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
        }

        /*** Footer ***/
        .footer {
            background-color: #5E8A75;
            color: black;
            font-size: 14px;
            padding: 20px;
            width: 100%;
            box-sizing: border-box;
        }

        .footer h4 {
            font-size: 16px;
            margin-bottom: 10px;
        }

        .footer .btn-link {
            display: block;
            margin-bottom: 3px;
            padding: 0;
            text-align: left;
            color: black;
            text-decoration: none;
            font-weight: normal;
            text-transform: capitalize;
            font-size: 14px;
            transition: 0.3s;
        }

        .footer .btn-link:hover {
            color: #E9E6E1;
            letter-spacing: 1px;
        }

        .footer .social-icons a {
            display: inline-block;
            width: 30px;
            height: 30px;
            line-height: 30px;
            text-align: center;
            margin-right: 5px;
            border: 1px solid black;
            border-radius: 50%;
            color: black;
            text-decoration: none;
            transition: 0.3s;
        }

        .footer .social-icons a:hover {
            background-color: black;
            color: white;
        }

        .footer .row {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 20px;
        }

        .footer .col {
            flex: 1;
            min-width: 200px;
            margin: 10px;
        }

        .footer p {
            margin: 5px 0;
        }

        .footer .copyright {
            text-align: center;
            margin-top: 20px;
        }
    </style>
</head>
<body>

    <!-- Footer Start -->
    <footer class="footer">
        <div class="row">
            <div class="col">
                <h4>Our Location</h4>
                <p><i class="fas fa-map-marker-alt"></i> Petaling Jaya</p>
                <p><i class="fas fa-phone-alt"></i> ${companyPhone}</p>
                <p><i class="fas fa-envelope"></i> ${companyEmail}</p>
                <div class="social-icons">
                    <a href="#" title="Twitter">T</a>
                    <a href="#" title="Facebook">F</a>
                    <a href="#" title="YouTube">Y</a>
                    <a href="#" title="LinkedIn">L</a>
                </div>
            </div>
            <div class="col">
                <h4>Information</h4>
                <a href="#" class="btn-link" onclick="footernavigateToHome()">Home</a>
                <a href="#" class="btn-link" onclick="footernavigateToAboutUs()">About Us</a>
                <a href="#" class="btn-link" onclick="footernavigateToProduct()">Product</a>
                <a href="#" class="btn-link" onclick="footernavigateToFAQ()">FAQs</a>
                <a href="#" class="btn-link" onclick="footernavigateToContact()">Contact Us</a>
            </div>
            <div class="col">
                <h4>Category</h4>
                <a href="#" class="btn-link" onclick="footernavigateToSeeds()">Seeds</a>
                <a href="#" class="btn-link" onclick="footernavigateToTools()">Tools</a>
                <a href="#" class="btn-link" onclick="footernavigateToAccessories()">Accessories</a>
                <a href="#" class="btn-link" onclick="footernavigateToCompost()">Compost</a>
            </div>
        </div>
        <div class="copyright">
            <p>&copy; 2024 Your Company</p>
        </div>
    </footer>
    <!-- Footer End -->

</body>
</html>
