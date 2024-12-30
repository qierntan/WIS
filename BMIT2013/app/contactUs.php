<?php
ini_set('display_errors', 0);
error_reporting(0);
include '_head.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us</title>

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Poppins", sans-serif;
        }

        .container1 {
            position: relative;
            width: 100%;
            min-height: 100vh;
            padding: 2rem;
            background-color: #E9E6E1;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 30px;
            margin-top: -35px;
        }

        .form {
            width: 100%;
            max-width: 820px;
            height: auto;
            box-shadow: 0 0 20px 1px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            overflow: hidden;
            display: grid;
        }

        .contact-info {
            padding: 2.3rem 2.2rem;
            position: relative;
            border: 2px solid black;
            border-radius: 10px;
            display: inline-block;
        }

        .title {
            color: #5E8A75;
        }

        .text {
            color: hsl(180, 1.00%, 19.40%);
            margin: 1.5rem 0 2rem 0;
        }

        .information {
            display: flex;
            color: #555;
            margin: 0.7rem 0;
            align-items: center;
            font-size: 0.95rem;
        }

        .social-media {
            margin-top: 30px;
            color: hsl(180, 1.00%, 19.40%);
        }

        .social-icons a {
            display: inline-block;
            width: 30px;
            height: 30px;
            line-height: 30px;
            text-align: center;
            margin-right: 5px;
            border: 1px solid rgb(28, 88, 64);
            border-radius: 50%;
            color: rgb(28, 88, 64);
            text-decoration: none;
            transition: 0.3s;
            margin-top: 15px;
        }

        .social-icons a:hover {
            background-color: rgb(28, 88, 64);
            color: white;
        }

        .icon {
            margin-right: 0.7rem;
        }

        .address {
            color: #555;
        }

        .map-container {
            width: 100%;
            height: 300px;
            margin-top: 50px;
            margin-bottom: 20px;
            overflow: hidden;
        }
    </style>
</head>

<body>
    <div class="container1">
        <div class="form">
            <div class="contact-info">
                <h2 class="title">Let's get in touch</h2>
                <p class="text">
                    If you have any questions or inquiries, feel free to reach out to us through any of the
                    following platforms. Our dedicated email address, our customer support hotline, or our
                    social media channels. Our team is here to assist you with any concerns you may have,
                    ensuring a seamless and satisfying experience. We value your feedback and look forward
                    to hearing from you soon!
                </p>
                <div class="info">
                    <div class="information">
                        <div class="icon">
                            <i class="fa fa-phone"></i> +017 963 2554
                        </div>
                        <div class="icon">
                            <i class="fa fa-envelope"></i> garden4u@gmail.com
                        </div>
                    </div>
                    <div class="social-media">
                        <p>Connect with us:</p>
                        <div class="social-icons">
                            <a href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
                            <a href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" title="YouTube"><i class="fab fa-youtube"></i></a>
                            <a href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                        </div>
                    </div>
                </div>

                <!-- Google Map -->
                <div class="map-container">
                    <iframe
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3181.8566142615944!2d101.6117643!3d3.1044936!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31cc4bd29b93a5e9%3A0x7f25c68fcd3b1e21!2sJalan%20SS%2023%2F12%2C%20Taman%20Sea%2C%2047300%20Petaling%20Jaya%2C%20Selangor%2C%20Malaysia!5e0!3m2!1sen!2sus!4v1693284045564!5m2!1sen!2sus"
                        width="50%" height="100%" style="border:0;" allowfullscreen="" loading="lazy">
                    </iframe>
                </div>


                <div class="address">
                    <p><br>Address:</p>
                    <p>No. 56 Jalan SS 23/12, 47300, Petaling Jaya, Selangor, Malaysia.</p>
                </div>
            </div>
        </div>
    </div>

    <?php include '_foot.php';?>
</body>

</html>