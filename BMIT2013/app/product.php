<?php
require '_base.php';

$_title = 'Index';
include '_head.php';

$sql = "SELECT * FROM product";
$result = $db->query($sql);

// Initialize an array to store products
$productList = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // Store each product in the array
        $productList[] = $row;
    }
} else {
    echo "No products found.";
}

$category = isset($_GET['category']) ? $_GET['category'] : null;

if ($category) {
    // Display products for the selected category
    echo "<h1>Products in category: " . htmlspecialchars($category) . "</h1>";
    // Load category-specific content here
} else {
    // Display the main product page
    echo "<h1>Welcome to the Product Page</h1>";
    // Load general product content here
}
?>

<?php
session_start();

// Assuming productList is stored in the session
$productList = isset($_SESSION['productList']) ? $_SESSION['productList'] : [];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <title>All Products</title>
    <style>
        /* Your existing CSS styles */
        .container {
            max-width: 1200px;
            margin: auto;
            padding: 20px;
        }

        .product {
            display: inline-block;
            margin: 15px;
            border: 1px solid #ddd;
            padding: 15px;
            border-radius: 10px;
            width: 200px;
            text-align: center;
        }

        .product img {
            max-width: 100%;
            height: auto;
            border-radius: 5px;
        }

        .product-title {
            font-size: 18px;
            font-weight: bold;
            margin: 10px 0;
        }

        .product-price {
            color: green;
            font-size: 16px;
        }

        .no-product-found {
            color: red;
            font-size: 18px;
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="search">
            <h1>All Products</h1>
            <label for="productSearch" class="form-label"></label>
            <input type="text" class="form-control" id="productSearch" placeholder="Search Product Here. . . .">
        </div>

        <div class="product-list">
            <?php if (!empty($productList)) { ?>
                <?php foreach ($productList as $product) { ?>
                    <div class="product">
                        <input type="hidden" class="productId" name="productId" value="<?php echo htmlspecialchars($product['product_id']); ?>">

                        <a href="individualProduct.php?id=<?php echo htmlspecialchars($product['product_id']); ?>">
                            <img src="data:image/jpeg;base64,<?php echo base64_encode($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <div class="product-details">
                                <h3 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                                <h4 class="product-price">RM <?php echo htmlspecialchars(number_format($product['price'], 2)); ?></h4>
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
include '_foot.php';
?>