<?php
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
$stmt = $db->prepare("SELECT * FROM PRODUCT WHERE PRODUCT_ID = ?");
if (!$stmt) {
    die("Error preparing query: " . implode(" ", $db->errorInfo()));
}
$stmt->execute([$productId]);

// Get the product
$indProduct = $stmt->fetch(PDO::FETCH_ASSOC);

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
        <div class="product-image">
            <img class="product-image" id="productImage" 
                 src="data:image/jpeg;base64,<?= base64_encode($indProduct['IMAGE']) ?>" 
                 alt="<?= htmlspecialchars($indProduct['NAME']) ?>">
        </div>
        <div class="product-info">
            <h1 class="product-title"><?= htmlspecialchars($indProduct['NAME']) ?></h1>
            <h2 class="product-price">RM <?= number_format($indProduct['PRICE'], 2) ?></h2>
            <p class="product-stock">In stock: <?= intval($indProduct['COUNTINSTOCK']) ?></p>
            <p class="product-stock">Product Sold: <?= intval($indProduct['PRODUCTSOLD']) ?></p>
            <p class="product-description"><?= htmlspecialchars($indProduct['DESCRIPTION']) ?></p>
            <div class="add-to-cart-container">
                <form method="post" action="AddToCart.php">
                    <input type="hidden" name="productId" value="<?= htmlspecialchars($indProduct['PRODUCT_ID']) ?>">
                    <input type="hidden" name="stockRemain" value="<?= intval($indProduct['COUNTINSTOCK']) ?>">
                    <button type="submit" class="add-to-cart-btn">Add to Cart</button>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>
