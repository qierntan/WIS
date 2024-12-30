<?php
ini_set('display_errors', 0);
error_reporting(0);
include '_head.php'; // Include the header file
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <title>About Us</title>
    <style>
        h1,
        h2 {
            font-family: 'Poppins', sans-serif;
            margin-top: -18px;
            color: rgb(29, 80, 59);
        }

        p {
            font-family: 'Poppins', sans-serif;
            margin-top: 25px;
            padding: 0;
            color: #555;
        }

        .header-au {
            text-align: center;
        }

        .para {
            text-align: center;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 53.33%;
            margin: 0 auto;
            margin-top: -30px;
        }

        h2 {
            text-align: center;
        }

        .para2 {
            text-align: left;
            margin-top: 50px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 53.33%;
            height: 150px;
            margin: 0 auto;
        }

        .bottom {
            margin-top: 50px;
            text-align: center;
        }

        .info {
            margin-bottom: 10px;
        }

        .faq{
            color: #287c56;
            text-decoration: none;
        }
    </style>
</head>

<body>

    <div class="header-au">
        <h1>Our Mission</h1>
        <h2>Making the Earth Healthier for Everyone</h2>
    </div>
    <div class="para" style="margin-bottom: 80px;">
        <p>At Garden4U, we're not just a store - we're a community of passionate gardeners committed to cultivating a
            greener, healthier world. Our online shop is your one-stop destination for all things gardening, whether
            you're an experienced green thumb or just beginning your journey into the wonderful world of plants.</p>
    </div>
    <div class="para">
        <img src="images/aboutUs.png" style="margin-right: 40px; margin-bottom: 60px; max-width: 320px; margin-top:-20px;">
        <div class="text-box" style="margin-top: -20px; max-width: 420px;">
            <h2>Our Goal</h2>
            <p style="margin-top: -5px;">Our story began with a simple mission: to provide gardeners with high-quality products and expert advice
                while promoting sustainable practices that benefit both people and the planet. From seeds and tools to
                planters and accessories, we've carefully curated a selection of products that will inspire and empower
                you to create the garden of your dreams.</p>
            <p class="info">Want to learn more? Check out our <a href="faq.php" class="faq">FAQ</a> page.</p>
            <br><br>
        </div>
    </div>
</body>

<?php
include '_foot.php';
?>

</html>