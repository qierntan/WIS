<?php
require '../_base.php';

$_title = 'Index';
include '../_head.php';

$sql = "SELECT * FROM product";
$result = $db->query($sql);


// Initialize an array to store products
$productList = [];
if ($result) {
    $productList = $result->fetchAll(PDO::FETCH_ASSOC); // Fetch all products as an associative array

    if (empty($productList)) {
        echo "No products found.";
    }
} else {
    echo "Error fetching products.";
}
?>

<?php 

$sqlfilter

?>

<?php

// Assuming productList is stored in the session
//$productList = isset($_SESSION['productList']) ? $_SESSION['productList'] : [];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/product.css"> 
    <title>All Products</title>
</head>

<body>
<h1>All Products</h1>
    <div class="container">
        <div class="search">
            <label for="productSearch" class="form-label"></label>
            <input type="text" class="form-control" id="productSearch" placeholder="Search Product Here. . . .">
        </div>

        <div class="filter">
            <a href="?">All</a>
            <a href='?PRODUCT_ID=seeds'>Seeds</a>
            <a href='?PRODUCT_ID=tools'>Tools</a>
            <a href='?PRODUCT_ID=accessories'>Accessories</a>
        </div>

        <div class="product-list">
            <?php if (!empty($productList)) { ?>
                <?php foreach ($productList as $product) { ?>
                    <div class="product">
                        <img src="data:image/jpeg;base64,<?php echo base64_encode($product['IMAGE']); ?>" alt="<?php echo htmlspecialchars($product['NAME']); ?>">
                        <div class="product-details">
                            <h3 class="product-title"><?php echo ($product['NAME']); ?></h3>
                            <h4 class="product-price">RM <?php echo (number_format($product['PRICE'], 2)); ?></h4>
                        </div>
                        </a>
                        <button>Add to Cart</button>
                    </div>
                <?php } ?>
            <?php } else { ?>
                <p class="no-product-found">No Products Available</p>
            <?php } ?>

            <!-- Hidden search message -->
            <p hidden="true" id="search-wrong" class="no-product-found">No Product Found</p>
        </div>
    </div>
    </div>

    <div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-labelledby="orderDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <table>
                    <tbody>
                        <!-- Dynamic content will be injected here -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#productSearch').on('input', function() {
                var searchText = $(this).val().trim().toUpperCase();
                var found = false;

                $('.product-list .product').each(function() {
                    var productTitle = $(this).find('.product-title').text().toUpperCase();

                    if (productTitle.includes(searchText)) {
                        $(this).show();
                        found = true;
                    } else {
                        $(this).hide();
                    }
                });

                if (!found && searchText !== '') {
                    $('#search-wrong').removeAttr('hidden');
                } else {
                    $('#search-wrong').attr('hidden', true);
                }
            });

            $('.productId').click(function() {
                var productDetails = $(this).closest('.product');
                var productTitle = productDetails.find('.product-title').text();
                var productPrice = productDetails.find('.product-price').text();
                var productImage = productDetails.find('img').attr('src');

                var productRow = `
                    <tr>
                        <td><img src="${productImage}" alt="${productTitle}" style="max-width: 100px;"></td>
                        <td>${productTitle}</td>
                        <td>${productPrice}</td>
                    </tr>`;
                $('#orderDetailsModal tbody').html(productRow);
                $('#orderDetailsModal').modal('show');
            });
        });
    </script>


</body>

</html>


<?php
include '../_foot.php';
?>