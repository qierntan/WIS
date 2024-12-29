<?php
$_title = "Product";
include '../_head.php';

// Get product ID from the URL
$productId = isset($_GET['id']) ? trim($_GET['id']) : '';

$quantityExceeded = false;

if (is_post()) {
    if (!isset($_SESSION['member']['MEMBER_ID'])) {
        // Redirect to login if user is not logged in
        header('Location: ../member/memberLogin.php');
        exit();
    }

    $action = req('action'); // Determine whether it's Add to Cart or Add to Wishlist
    $productId = req('productId');
    $quantity = req('quantity');
    $memberId = $_SESSION['member']['MEMBER_ID'];

    if ($action === 'addToCart') {
        // Add to Cart logic
        $stm = $db->prepare('
                SELECT * FROM cart
                WHERE member_id = ? 
            ');
        $stm->execute([$memberId]);
        $r = $stm->fetch();
        $cartId = $r->CART_ID;

        $stm = $db->prepare('
                SELECT COUNTINSTOCK FROM product
                WHERE product_id = ? 
            ');
        $stm->execute([$productId]);
        $r = $stm->fetch();
        $countInStock = $r->COUNTINSTOCK;

        $stm = $db->prepare('
            SELECT ci.*, c.* 
            FROM cartItem AS ci 
            JOIN cart AS c ON ci.CART_ID = c.CART_ID 
            WHERE ci.PRODUCT_ID = ? AND c.MEMBER_ID = ? 
            ');
        $stm->execute([$productId, $memberId]);
        $result = $stm->fetch();

        if ($result) {
            $newQty = $result->QUANTITY + $quantity;
            if ($newQty > $countInStock) {
                $quantityExceeded = true;
            } else {
                $stm = $db->prepare('
                    UPDATE cartitem 
                    SET quantity = ? 
                    WHERE product_id = ? 
                ');
                $stm->execute([$newQty, $productId]);
            }
        } else {
            if ($quantity > $countInStock) {
                $quantityExceeded = true;
            } else {
                $cartItemId = 'CI' . sprintf('%03d', rand(000, 999));
                $stm = $db->prepare('
                    INSERT INTO cartitem (CARTITEM_ID, CART_ID, PRODUCT_ID, QUANTITY) VALUES (?, ?, ?, ?) 
                ');
                $stm->execute([$cartItemId, $cartId, $productId, $quantity]);
            }
        }

        if (!$quantityExceeded) {
            $_SESSION['add_to_cart_success'] = 'Product added to cart successfully!';
            redirect();
        }
    } elseif ($action === 'addToWishlist') {
        // Add to Wishlist logic
        $wishlistId = 'W' . sprintf('%03d', rand(000, 999));
        $dateAdded = date('Y-m-d H:i:s');

        // Check if product is already in the wishlist
        $stm = $db->prepare('
            SELECT * FROM wishlist 
            WHERE MEMBER_ID = ? AND PRODUCT_ID = ?
        ');
        $stm->execute([$memberId, $productId]);
        $existingWishlist = $stm->fetch();

        if ($existingWishlist) {
            // Show a message if the product is already in the wishlist
            $_SESSION['wishlist_info'] = 'This product is already in your wishlist.';
            redirect();
        } else {
            // Insert the product into the wishlist
            $stm = $db->prepare('
                INSERT INTO wishlist (WISHLIST_ID, MEMBER_ID, PRODUCT_ID, DATE_ADDED) 
                VALUES (?, ?, ?, ?)
            ');
            $stm->execute([$wishlistId, $memberId, $productId, $dateAdded]);

            // Show a success message
            $_SESSION['wishlist_success'] = 'The product has been successfully added to your wishlist.';
            redirect();
            
        }
    }
}

if (empty($productId)) {
    die("Invalid product ID.");
}

// Debugging database connection
if (!$db) {
    die("Database connection failed.");
}

// Fetch the head image
$stmt = $db->prepare("SELECT p.*, 
                      pi.IMAGE AS image 
                      FROM product p
                      JOIN productimage pi 
                      ON p.PRODUCT_ID = pi.PRODUCT_ID  
                      WHERE p.PRODUCT_ID = ? AND pi.SEQUENCE = 'head'");
$stmt->execute([$productId]);
$headImage = $stmt->fetch();

if (!$headImage) {
    die("No head image found for PRODUCT_ID = $productId.");
}

// Fetch the continue images
$stmt = $db->prepare("SELECT p.*, 
                      pi.IMAGE AS image 
                      FROM product p
                      JOIN productimage pi 
                      ON p.PRODUCT_ID = pi.PRODUCT_ID  
                      WHERE p.PRODUCT_ID = ? AND pi.SEQUENCE = 'continue'");
$stmt->execute([$productId]);
$continueImages = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/individualProduct.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script> <!-- SweetAlert CDN -->
    <title>Product</title>
</head>

<body>
    <div class="cart-container">
        <div class="product-details">
            <div class="product-image-slideshow">
                <div class="slideshow-container">
                    <!-- Display the head image first -->
                    <div class="slide fade">
                        <img
                            src="data:image/jpeg;base64,<?= base64_encode($headImage->image) ?>"
                            alt="<?= htmlspecialchars($headImage->NAME) ?>">
                    </div>
                    <!-- Continue with the rest of the images -->
                    <?php foreach ($continueImages as $key => $imgProduct) { ?>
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
                    <span class="dot" onclick="setCurrentSlide(1)"></span>
                    <?php foreach ($continueImages as $key => $imgProduct) { ?>
                        <span class="dot" onclick="setCurrentSlide(<?= $key + 2 ?>)"></span>
                    <?php } ?>
                </div>
            </div>
            <div class="product-info">
                <h1 class="product-title"><?= htmlspecialchars($headImage->NAME) ?></h1>
                <h2 class="product-price">RM <?= number_format($headImage->PRICE, 2) ?></h2>
                <p class="product-stock">In stock: <?= intval($headImage->COUNTINSTOCK) ?></p>
                <p class="product-stock">Product Sold: <?= intval($headImage->PRODUCTSOLD) ?></p>
                <p class="product-description"><?= htmlspecialchars($headImage->DESCRIPTION) ?></p>
                <button class="add-to-cart-btn" onclick="showQuantitySelection('addToCart')">Add to Cart</button>
                <button class="add-to-wishlist-btn" onclick="addToWishlist()"><i class="fas fa-heart"></i></button>
                <!-- Quantity selection form (modal) -->
                <div id="quantity-form">
                    <div class="modal-content">
                        <h3>Choose Quantity</h3>
                        <form id="quantityForm" method="post">
                            <label for="quantity">Quantity:</label>
                            <input type="number" id="quantity" name="quantity" min="1" max="<?= intval($headImage->COUNTINSTOCK) ?>" required>
                            <input type="hidden" name="productId" value="<?= urlencode($headImage->PRODUCT_ID) ?>">
                            <input type="hidden" id="actionField" name="action"> <!-- Hidden action field -->
                            <div class="modal-buttons">
                                <button type="button" onclick="hideQuantitySelection()" class="cancel-btn">Cancel</button>
                                <button type="button" onclick="validateQuantity()" class="confirm-btn">Confirm</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showQuantitySelection(action) {
            document.getElementById('quantity-form').style.display = 'flex';
            document.getElementById('actionField').value = action; // Set action value
        }

        function hideQuantitySelection() {
            document.getElementById('quantity-form').style.display = 'none';
        }

        function validateQuantity() {
            let quantity = parseInt(document.getElementById('quantity').value);
            let stock = <?= intval($headImage->COUNTINSTOCK) ?>;

            if (quantity > stock) {
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Quantity',
                    text: 'Please enter a valid quantity. The quantity cannot be larger than the available stock.',
                    confirmButtonText: 'OK'
                });
            } else {
                document.getElementById('quantityForm').submit();
            }
        }

        function addToWishlist() {
            let form = document.createElement('form');
            form.method = 'post';
            form.action = '';

            let actionField = document.createElement('input');
            actionField.type = 'hidden';
            actionField.name = 'action';
            actionField.value = 'addToWishlist';
            form.appendChild(actionField);

            let productIdField = document.createElement('input');
            productIdField.type = 'hidden';
            productIdField.name = 'productId';
            productIdField.value = '<?= urlencode($headImage->PRODUCT_ID) ?>';
            form.appendChild(productIdField);

            document.body.appendChild(form);
            form.submit();
        }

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

        <?php if ($quantityExceeded) { ?>
            Swal.fire({
                icon: 'error',
                title: 'Quantity Exceeded',
                text: 'The quantity you are trying to add exceeds the available stock.',
                confirmButtonText: 'OK'
            });
        <?php } ?>

        <?php if (isset($_SESSION['wishlist_info'])): ?>
            Swal.fire({
                icon: 'info',
                title: 'Already in Wishlist',
                text: '<?= htmlspecialchars($_SESSION['wishlist_info']) ?>',
                confirmButtonText: 'OK'
            });
            <?php unset($_SESSION['wishlist_info']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['wishlist_success'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Added to Wishlist',
                text: '<?= htmlspecialchars($_SESSION['wishlist_success']) ?>',
                confirmButtonText: 'OK'
            });
            <?php unset($_SESSION['wishlist_success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['add_to_cart_success'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Added to Cart',
                text: '<?= htmlspecialchars($_SESSION['add_to_cart_success']) ?>',
                confirmButtonText: 'OK'
            });
            <?php unset($_SESSION['add_to_cart_success']); ?>
        <?php endif; ?>
    </script>
</body>

</html>

<?php
include "../_foot.php";
?>
