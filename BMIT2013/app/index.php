<?php
$_title = 'Index';
include '_head.php'; 
?>

<?php
$top10ProductsQuery = "
SELECT 
    p.PRODUCT_ID, 
    p.NAME, 
    p.PRICE, 
    pi.IMAGE 
FROM 
    PRODUCT p
JOIN 
    PRODUCTIMAGE pi ON p.PRODUCT_ID = pi.PRODUCT_ID
WHERE 
    pi.SEQUENCE = 'head' 
ORDER BY 
    p.PRODUCTSOLD DESC
LIMIT 10;
";

$top10ProductsResult = $db->query($top10ProductsQuery);
$top10ProductsData = [];
while ($row = $top10ProductsResult->fetch(PDO::FETCH_OBJ)) {
$top10ProductsData[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($_title) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/index.css"> 
</head>

<body>

<div class="content-section">
    <div class="content-container">
        <img src="images/gardening1.jpg" alt="Lush Garden" class="background-image">
        <div class="overlay"></div>
        <div class="content">
            <div class="a">
                <p class="main-title"><b>Create Your Own</b></p>
                <p class="main-title"><b>Small Garden</b></p>
                <p class="main-title"><b>At Home</b></p>
            </div>
        </div>
    </div>
</div>

<div class="why-us-section">
    <h2 class="section-title">Why Garden4U?</h2>
        <div class="card-container">
            <div class="flip-card">
                <div class="flip-card-inner">
                    <div class="flip-card-front">
                        <img src="/images/card1.jpg" alt="Plant Sticker" class="card1-img">
                            <h3 class="card-title">Premium<br>Quality</h3>
                        </div>
                        <div class="flip-card-back">
                            <p>We source the finest seeds and tools both locally and internationally, ensuring top quality and reliability.</p>
                        </div>
                    
                </div>
            </div>
            <div class="flip-card">
                <div class="flip-card-inner">
                    <div class="flip-card-front">
                        <img src="/images/card2.jpg" alt="Plant Sticker" class="card2-img">
                            <h3 class="card-title">Affordable<br>Prices</h3>
                        </div>
                        <div class="flip-card-back">
                            <p>We believe that quality should always be accessible by offering prices that won't strain your wallet.</p>
                        </div>
                    
                </div>
            </div>
            <div class="flip-card">
                <div class="flip-card-inner">
                    <div class="flip-card-front">
                        <img src="/images/card3.jpg" alt="Plant Sticker" class="card3-img">
                            <h3 class="card-title">Customer<br>Support</h3>
                        </div>
                        <div class="flip-card-back">
                            <p>Our experienced team is here to support you with personalized gardening advice and assistance.</p>
                        </div>
                </div>
            </div>
        </div>
</div>

<div class="top-sold-section">
    <h2 class="section-title">Top 10 Products Sold</h2>
    <div class="slider-container">
        <div class="slider">
            <?php foreach ($top10ProductsData as $product): ?>
                <div class="slide">
                    <img class="product-image" src="data:image/jpeg;base64, <?= base64_encode($product->IMAGE) ?>" alt="<?= htmlspecialchars($product->NAME) ?>">
                    <div class="product-info">
                        <p class="product-name"><?= htmlspecialchars($product->NAME) ?></p>
                        <p class="product-price">RM<?= number_format($product->PRICE, 2) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Slider navigation buttons -->
        <a class="prev" onclick="moveSlide(-1)">&#10094;</a>
        <a class="next" onclick="moveSlide(1)">&#10095;</a>
    </div> 
</div>

<div class="info-section">
    <h2 class="section-title">Uncover Our Passion</h2>
    <div class="experience-container">
        <div class="experience-content">
            <img src="images/gardening2.jpg" alt="Experience Gardening" class="experience-image">
            <div class="experience-text">
                <p><span class="years"><b>25</b></span> Years of Experience</p>
                <p>
                    At Garden4U, we believe that everyone deserves to experience the joy of a flourishing garden at home. Whether you're cultivating a bountiful vegetable patch, designing a colorful flower bed, or enhancing your outdoor living space with decorative accents, we're here to provide the tools and inspiration you need to bring your garden dreams to life.
                </p>
            </div>
        </div>
        <a href="/product.php" class="explore-button">Explore</a>
    </div>
        
    <div class="seeds-container">
        <div class="seeds-content">
            <p class="seeds-text">
                Our seeds are chosen for their performance, flavor, and beauty. Each variety undergoes rigorous testing and evaluation to ensure superior quality and reliability, giving you the confidence to grow a successful garden year after year.        </p>
            <img src="images/gardening3.jpg" alt="High-Quality Seeds" class="seeds-image">
        </div>
    </div>
</div>

<div class="testimonials-section">
    <h2 class="section-title">Hear from Our Happy Gardeners</h2>
    <p class="section-subtitle">We value the feedback from our customers</p>
    <div class="testimonials-container">
        <div class="testimonial">
            <p class="testimonial-text">"Love the variety and quality! My new favourite gardening supllies store, highly recommend."</p>
            <div class="customer-info">
                <img src="/images/cust1.jpg" alt="Customer 1" class="customer-photo">
                <p class="customer-name">Bae Suzy</p>
            </div>
        </div>
        <div class="testimonial">
            <p class="testimonial-text">"Great advice from the team, and the products exceeded my expectations. Definitely coming back."</p>
            <div class="customer-info">
                <img src="/images/cust2.jpg" alt="Customer 2" class="customer-photo">
                <p class="customer-name">Muhammad Ali</p>
            </div>
        </div>
        <div class="testimonial">
            <p class="testimonial-text">"I was really impressed with how well everything was packaged. No damage during shipping, and everything arrived on time."</p>
            <div class="customer-info">
                <img src="/images/cust3.jpg" alt="Customer 3" class="customer-photo">
                <p class="customer-name">Emily Wong</p>
            </div>
        </div>
    </div>
</div>

<script src="js/app.js"></script>
</body>
</html>
<?php include '_foot.php'; ?>