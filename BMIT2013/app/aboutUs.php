<?php
include '_head.php'; // Include the header file
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@100;200;300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <title>About Us</title>
    <style>
        body, h1, h2, h3{
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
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
        .left {
            width: 23.33%;
            float: left;
        }
        .right {
            width: 23.33%;
            float: right;
        }
        .bottom {
            margin-top: 50px;
            text-align: center;
        }
        img {
            max-width: 320px;
            margin-bottom: 20px;
        }
        .info {
            margin-bottom: 10px;
        }
    </style>
</head>

<body>
    <div class="left"></div>
    <div class="header-au">
        <h1>Our Mission</h1>
        <h2>Making the Earth Healthier for Everyone</h2>
    </div>
    <div class="para" style="margin-bottom: 80px;">
        <p>At Garden4U, we're not just a store - we're a community of passionate gardeners committed to cultivating a greener, healthier world. Our online shop is your one-stop destination for all things gardening, whether you're an experienced green thumb or just beginning your journey into the wonderful world of plants.</p>
    </div>
    <div class="para">
        <img src="images/aboutUs.png" style="margin-right: 40px; margin-bottom: 60px;">
        <div class="text-box" style="margin-bottom: 20px;">
            <h2>Our Goal</h2>
            <p>Our story began with a simple mission: to provide gardeners with high-quality products and expert advice while promoting sustainable practices that benefit both people and the planet. From seeds and tools to planters and accessories, we've carefully curated a selection of products that will inspire and empower you to create the garden of your dreams.</p>
            <p class="info">Want to learn more? Check out our <a href="faq.php">FAQ</a> page.</p>
            <br><br>
        </div>
    </div>
    <div class="right"></div>
</body>

<?php
include '_foot.php'; // Include the footer file
?>

</html>
