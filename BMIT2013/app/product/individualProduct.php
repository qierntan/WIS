<?php
$_title = "Product";
include "../_base.php";
include '../_head.php';

// Get product ID from the URL
$productId = isset($_GET['id']) ? trim($_GET['id']) : '';

if (empty($productId)) {
    die("Invalid product ID.");
}

// Debugging database connection
if (!$db) {
    die("Database connection failed.");
}

// Fetch product details from the database
$stmt = $db->prepare("SELECT p.*, 
                      pi.IMAGE AS image 
                      FROM product p
                      JOIN productimage pi 
                      ON p.PRODUCT_ID = pi.PRODUCT_ID  
                      WHERE p.PRODUCT_ID = ?");
if (!$stmt) {
    die("Error preparing query: " . implode(" ", $db->errorInfo()));
}
$stmt->execute([$productId]);

// Get the product
$indProduct = $stmt->fetchAll();

if (!$indProduct) {
    die("No product found with PRODUCT_ID = $productId.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/individualProduct.css">
    <title>Product</title>
</head>
<body>
<div class="cart-container">
    <div class="product-details">
        <div class="product-image-slideshow">
            <div class="slideshow-container">
                <?php foreach ($indProduct as $key => $imgProduct) { ?>
                    <div class="slide fade">
                        <img 
                            src="data:image/jpeg;base64,<?= base64_encode($imgProduct->image) ?>" 
                            alt="<?= htmlspecialchars($imgProduct->NAME) ?>">
                    </div>
                <?php } ?>
                <a class="prev" onclick="changeSlide(-1)">&#10094;</a>
                <a class="next" onclick="changeSlide(1)">&#10095;</a>
            </div>
            <div class="dot-container">
                <?php foreach ($indProduct as $key => $imgProduct) { ?>
                    <span class="dot" onclick="setCurrentSlide(<?= $key + 1 ?>)"></span>
                <?php } ?>
            </div>
        </div>
        <div class="product-info">
            <h1 class="product-title"><?= htmlspecialchars($imgProduct->NAME) ?></h1>
            <h2 class="product-price">RM <?= number_format($imgProduct->PRICE, 2) ?></h2>
            <p class="product-stock">In stock: <?= intval($imgProduct->COUNTINSTOCK) ?></p>
            <p class="product-stock">Product Sold: <?= intval($imgProduct->PRODUCTSOLD) ?></p>
            <p class="product-description"><?= htmlspecialchars($imgProduct->DESCRIPTION) ?></p>
            <div class="add-to-cart-container">
                <form method="post" action="AddToCart.php">
                    <input type="hidden" name="productId" value="<?= htmlspecialchars($imgProduct->PRODUCT_ID) ?>">
                    <input type="hidden" name="stockRemain" value="<?= intval($imgProduct->COUNTINSTOCK) ?>">
                    <button type="submit" class="add-to-cart-btn">Add to Cart</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    let slideIndex = 1;
showSlides(slideIndex);

function changeSlide(n) {
    showSlides(slideIndex += n);
}

function setCurrentSlide(n) {
    showSlides(slideIndex = n);
}

function showSlides(n) {
    let slides = document.getElementsByClassName("slide");
    let dots = document.getElementsByClassName("dot");
    
    if (n > slides.length) { slideIndex = 1; }
    if (n < 1) { slideIndex = slides.length; }
    
    for (let i = 0; i < slides.length; i++) {
        slides[i].style.display = "none";
    }
    
    for (let i = 0; i < dots.length; i++) {
        dots[i].className = dots[i].className.replace(" active", "");
    }
    
    slides[slideIndex - 1].style.display = "block";
    dots[slideIndex - 1].className += " active";
}

</script>
</body>
</html>

<?php 
include "../_foot.php";
?>
