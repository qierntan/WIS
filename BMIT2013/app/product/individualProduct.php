<?php
$_title = "Product";
include '../_head.php';

// Get product ID from the URL
$productId = isset($_GET['id']) ? trim($_GET['id']) : '';


if (is_post()) {
    $productId = req('productId');
    $memberId = $_SESSION['member']['MEMBER_ID'];

    $stm = $db->prepare('
            SELECT * FROM cart
            WHERE member_id = ?
        ');
    $stm->execute([$memberId]);
    $r = $stm->fetch();
    $cartId = $r->CART_ID;

    $stm = $db->prepare('
        SELECT ci.*, c.*
        FROM cartItem AS ci
        JOIN cart AS c ON ci.CART_ID = c.CART_ID
        WHERE ci.PRODUCT_ID = ? AND c.MEMBER_ID = ?
        ');
    $stm->execute([$productId, $memberId]);
    $result = $stm->fetch();

    if ($result) {
        $newQty = $result->QUANTITY + 1;
        $stm = $db->prepare('
            UPDATE cartitem 
            SET quantity = ?
            WHERE product_id = ?
        ');
        $stm->execute([$newQty, $productId]);
    } else {
        $cartItemId = 'CI' . rand(1000, 9999);
        $stm = $db->prepare('
            INSERT INTO cartitem (CARTITEM_ID, CART_ID, PRODUCT_ID, QUANTITY) VALUES (?, ?, ?, ?) 
        ');
        $stm->execute([$cartItemId, $cartId, $productId, 1]);
    }
    redirect();
}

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
                <form method="post">
                    <input type="text" hidden value="<?= urlencode($imgProduct->PRODUCT_ID) ?>" name="productId" />
                    <div class="add-to-cart-container">
                        <button type="submit" class="add-to-cart-btn">Add to Cart</button>
                    </div>
                </form>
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

            if (n > slides.length) {
                slideIndex = 1;
            }
            if (n < 1) {
                slideIndex = slides.length;
            }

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