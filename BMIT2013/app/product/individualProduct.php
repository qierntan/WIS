<?php

require_once 'product.php'; // Include the Product entity class

// Assume product data is retrieved using the product ID passed via GET
$productId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$product = null;

if ($productId > 0) {
    // Fetch product details from the database
    require 'db_connection.php';
    $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
}

// If no product is found, redirect to a 404 page
if (!$product) {
    header("Location: 404.php");
    exit;
}

// Status for displaying messages
$status = isset($_SESSION['status']) ? $_SESSION['status'] : null;
unset($_SESSION['status']);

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
            <img class="product-image" id="productImage" src="data:image/jpeg;base64,<?= base64_encode($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
        </div>
        <div class="product-info">
            <h1 class="product-title"><?= htmlspecialchars($product['name']) ?></h1>
            <h2 class="product-price">RM <?= number_format($product['price'], 2) ?></h2>
            <p class="product-stock">In stock: <?= intval($product['count_in_stock']) ?></p>
            <p class="product-stock">Product Sold: <?= intval($product['product_sold']) ?></p>
            <p class="product-description"><?= htmlspecialchars($product['description']) ?></p>
            <div class="add-to-cart-container">
                <form method="post" action="AddToCart.php">
                    <input type="hidden" name="productId" value="<?= intval($product['id']) ?>">
                    <input type="hidden" name="stockRemain" value="<?= intval($product['count_in_stock']) ?>">
                    <button type="submit" class="add-to-cart-btn">Add to Cart</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if ($status === "success"): ?>
    <script>
        alert("Congrats! Product Added Successfully.");
    </script>
<?php elseif ($status === "failed"): ?>
    <script>
        alert("Sorry! Failed to add the product.");
    </script>
<?php endif; ?>

<?php include '../foot.php'; ?>

</body>
</html>
