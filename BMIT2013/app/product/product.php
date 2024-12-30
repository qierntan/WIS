<?php
ob_start();
$_title = 'Index';
include '../_head.php';

// Fetch categories dynamically
$stm = $db->prepare('SELECT CATEGORY_NAME FROM category WHERE STATUS = "Active"');
$stm->execute();
$categories = $stm->fetchAll(PDO::FETCH_COLUMN);

// Prepend "all" to the list of categories for the dropdown
$prodType = array_merge(['all'], $categories);

if (is_post()) {
    if (!isset($_SESSION['member']['MEMBER_ID'])) {
        // Redirect to login if user is not logged in
        header('Location: ../member/memberLogin.php');
        exit();
    }

    $productId = req('productId');
    $memberId = $_SESSION['member']['MEMBER_ID'];

    // Check the stock count
    $stm = $db->prepare('
        SELECT COUNTINSTOCK 
        FROM product 
        WHERE PRODUCT_ID = ?
    ');
    $stm->execute([$productId]);
    $product = $stm->fetch();

    if ($product && $product->COUNTINSTOCK > 0) {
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
            if ($newQty <= $product->COUNTINSTOCK) {
                $stm = $db->prepare('
                    UPDATE cartitem 
                    SET quantity = ?
                    WHERE product_id = ?
                ');
                $stm->execute([$newQty, $productId]);
            } else {
                $_SESSION['add_to_cart_error'] = 'Product stock is maxed out.';
            }
        } else {
            $cartItemId = 'CI' . rand(1000, 9999);
            $stm = $db->prepare('
                INSERT INTO cartitem (CARTITEM_ID, CART_ID, PRODUCT_ID, QUANTITY) VALUES (?, ?, ?, ?) 
            ');
            $stm->execute([$cartItemId, $cartId, $productId, 1]);
        }

        // Set session variable to indicate success
        $_SESSION['add_to_cart_success'] = true;
    } else {
        $_SESSION['add_to_cart_error'] = 'Product is out of stock.';
    }

    redirect();
}

// Retrieve search and filter input
$name = isset($_GET['name']) ? trim($_GET['name']) : ''; // Search by name
$filterProdType = isset($_GET['prodType']) ? trim($_GET['prodType']) : 'all'; // Filter by prodType
$sortOrder = isset($_GET['sortOrder']) ? trim($_GET['sortOrder']) : 'low'; // Default to "low-to-high"

// Build SQL query with JOIN to fetch product and image
$sql = "
    SELECT 
        p.*, 
        c.*, 
        pi.IMAGE AS image
    FROM 
        product p
    LEFT JOIN 
        productimage pi  
        ON p.PRODUCT_ID = pi.PRODUCT_ID 
        AND pi.sequence = 'head' 
    JOIN 
        category c 
        ON p.CATEGORY_ID = c.CATEGORY_ID
    WHERE 
        p.STATUS = 'active' 
        AND p.COUNTINSTOCK > 0 
        AND c.STATUS = 'Active'
";

// Add search condition for name if provided
if (!empty($name)) {
    $sql .= " AND p.NAME LIKE :name";
}

// Add filter condition for prodType if provided and not "all"
if ($filterProdType !== 'all') {
    $sql .= " AND c.CATEGORY_NAME = :prodType";
}

// Add sorting condition
if ($sortOrder === 'low') {
    $sql .= " ORDER BY p.PRICE ASC"; // Low to High
} elseif ($sortOrder === 'high') {
    $sql .= " ORDER BY p.PRICE DESC"; // High to Low
}

// Prepare and execute the query
$stm = $db->prepare($sql);

// Bind parameters if necessary
if (!empty($name)) {
    $stm->bindValue(':name', '%' . $name . '%');
}
if ($filterProdType !== 'all') {
    $stm->bindValue(':prodType', $filterProdType);
}

$stm->execute();

// Fetch the filtered product list
$productList = $stm->fetchAll(PDO::FETCH_ASSOC);

$_SESSION['productList'] = $productList;
ob_end_flush();
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert/dist/sweetalert.min.js"></script>
    <link rel="stylesheet" href="../css/product.css">
    <title>All Products</title>
</head>

<body>

    <!-- Show success message if product added to cart -->
    <?php if (isset($_SESSION['add_to_cart_success'])): ?>
        <script>
            swal("Success", "Product added to cart successfully!", "success");
        </script>
        <?php unset($_SESSION['add_to_cart_success']); // Unset the session variable after displaying the message 
        ?>
    <?php endif; ?>

    <!-- Show error message if product cannot be added to cart -->
    <?php if (isset($_SESSION['add_to_cart_error'])): ?>
        <script>
            swal("Error", "<?= htmlspecialchars($_SESSION['add_to_cart_error']) ?>", "error");
        </script>
        <?php unset($_SESSION['add_to_cart_error']); // Unset the session variable after displaying the message 
        ?>
    <?php endif; ?>

    <h1>All Products</h1>
    <div class="container">
        <!-- Search and Filter Form -->
        <form class="search" method="get" action="">
            <input type="text" name="name" placeholder="Search Product Here..." value="<?= htmlspecialchars($name) ?>">
            <select name="prodType">
                <?php foreach ($prodType as $type): ?>
                    <option value="<?= htmlspecialchars($type) ?>" <?= $type === $filterProdType ? 'selected' : '' ?>>
                        <?= htmlspecialchars(ucfirst($type)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="sortOrder">
                <option value="low" <?= $sortOrder === 'low' ? 'selected' : '' ?>>Price: Low to High</option>
                <option value="high" <?= $sortOrder === 'high' ? 'selected' : '' ?>>Price: High to Low</option>
            </select>
            <button type="submit">Search</button>
        </form>

        <div class="product-list">
            <?php if (!empty($productList)) { ?>
                <?php foreach ($productList as $product) { ?>
                    <a href="individualProduct.php?id=<?= urlencode($product['PRODUCT_ID']) ?>" class="individualProduct">
                        <div class="product">
                            <?php if (!empty($product['image'])) { ?>
                                <img src="data:image/jpeg;base64,<?= base64_encode($product['image']) ?>"
                                    alt="<?= htmlspecialchars($product['NAME']) ?>">
                            <?php } else { ?>
                                <img src="../images/placeholder.png" alt="No image available">
                            <?php } ?>
                            <div class="product-details">
                                <h3 class="product-title"><?= htmlspecialchars($product['NAME']) ?></h3>
                                <h4 class="product-price">RM <?= number_format($product['PRICE'], 2) ?></h4>
                            </div>
                            <form method="post">
                                <input type="text" hidden value="<?= urlencode($product['PRODUCT_ID']) ?>" name="productId" />
                                <button type="submit">Add to Cart</button>
                            </form>
                        </div>
                    </a>
                <?php } ?>
            <?php } else { ?>
                <p class="no-product-found">No Products Available</p>
            <?php } ?>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</body>

</html>

<?php
include '../_foot.php';
?>