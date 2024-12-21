<?php
require '../_base.php';
$_title = 'Cart Page';
include '../_head.php';
if ($_SESSION['member'] == null) {
    redirect('memberLogin.php');
}

$stm0 = $db->prepare('SELECT * FROM CART WHERE MEMBER_ID = ?');
$stm0->execute([$_SESSION['member']['MEMBER_ID']]);
$cartExists = $stm0->fetch();
if ($cartExists == null) {
    $stm1 = $db->prepare('INSERT INTO CART (CART_ID, MEMBER_ID) VALUES (?, ?)');
    $cart_id = 'C' . str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
    $memberId = $_SESSION['member']['MEMBER_ID'];
    $stm1->execute([$cart_id,  $memberId]);
}


$stm = $db->prepare('SELECT * FROM cart WHERE member_id = ?');
$stm->execute([$_SESSION['member']['MEMBER_ID']]);
$member = $stm->fetch();

?>

<?php



if (is_post()) {
    $qty = req('quantity');
    $cartItemId = req('cartItemId');

    if (req('deleteId') != null) {
        $cartItemId = req('deleteId');
        $stm = $db->prepare('DELETE FROM cartitem WHERE cartitem_id = ?');
        $stm->execute([$cartItemId]);
        redirect();
    } else {
        $stm = $db->prepare('
    SELECT ci.quantity, p.COUNTINSTOCK
    FROM cartItem AS ci
    INNER JOIN product AS p ON ci.product_id = p.product_id
    WHERE ci.cartItem_id = ?
    ');
        $stm->execute([$cartItemId]);
        $result = $stm->fetch();
        if ($qty > 0 && is_numeric($qty)) {
            if ($result->COUNTINSTOCK >= $qty) {
                $stm = $db->prepare('UPDATE cartitem SET quantity = ? WHERE cartitem_id = ?');
                $stm->execute([$qty, $cartItemId]);
                redirect();
            } else {
                $_qtyerr = "Not enough stock...";
            }
        } else {
            $_qtyerr = "Please enter a valid quantity.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart Page</title>


    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="../js/cart.js"></script>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
        }

        a {
            color: #5E8A75;
        }

        h1 {
            text-align: center;
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #f2f2f2;
        }

        .product-img {
            width: 80px;
            height: auto;
            margin-right: 20px;
            vertical-align: middle;
        }

        .product-info {
            display: flex;
            align-items: center;
        }

        .product-name {
            flex: 1;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .cart-total {
            margin-top: 20px;
            text-align: right;
        }

        .checkout-btn {
            display: block;
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #007bff;
            color: #fff;
            text-align: center;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .checkout-btn:hover {
            background-color: #0056b3;
        }

        .select-all-checkbox {
            margin-bottom: 10px;
        }

        .discount-msg {
            margin-top: 10px;
            text-align: right;
            font-style: italic;
            color: #888;
        }

        .savings-msg {
            margin-top: 5px;
            text-align: right;
            font-weight: bold;
            color: #28a745;
        }

        .total-row {
            font-weight: bold;
        }

        .total-price {
            font-weight: bold;
            color: #333;
        }

        @media(max-width: 768px) {
            .container {
                padding: 10px;
            }

            .product-img {
                width: 60px;
                margin-right: 10px;
            }
        }

        .custom-breadcrumb {
            text-align: center;
            font-size: 14px;
            color: black;
            margin-bottom: 0px;
        }

        .quantity-control {
            display: flex;
            align-items: center;
        }

        .quantity-control button {
            margin: 0 5px;
        }

        .quantity {
            display: inline-block;
            min-width: 20px;
            text-align: center;
        }

        .checkOut {
            text-align: center;
        }

        .checkout {
            margin-top: 20px;
            margin-bottom: 50px;
            ;
            padding: 10px;
            background-color: #5E8A75;
            color: #fff;
            text-align: center;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 16px;
            width: 100%;
        }

        .checkout:hover,
        .checkout:focus,
        .checkout:active {
            background-color: #5E8A75;
            color: #fff;
            text-decoration: none;
        }

        .checkout:hover,
        .checkout:focus,
        .checkout:active {
            text-decoration: none;
        }
    </style>
</head>

<body>

    <div class="container">
        <form id="cartForm" method="post" action="">
            <h1>Shopping Cart</h1>
            <div class="custom-breadcrumb">
                Home / Shopping Cart
            </div>

            <!-- select all check -->
            <div class="select-all-checkbox">
                <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll()">
                <label for="selectAllCheckbox">Select All</label>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Select</th>
                        <th>Product</th>
                        <th>Unit Price</th>
                        <th>Quantity</th>
                        <th>Total Price</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stm = $db->prepare('
                        SELECT i.*, p.name, p.image, p.countinstock, p.price
                        FROM cartitem AS i, product AS p
                        WHERE i.product_ID = p.product_id 
                        AND i.cart_id = ?
                        ');
                    $stm->execute([$member->CART_ID]);
                    $arr = $stm->fetchAll();
                    ?>
                    <?php if ($arr != null): ?>

                        <?php foreach ($arr as $i) : ?>

                            <tr>
                                <!-- Checkbox for selecting the product -->
                                <td>
                                    <?php if ($i->QUANTITY > $i->countinstock): ?>
                                        Out Of Stock
                                    <?php else: ?>
                                        <input type="checkbox" class="product-checkbox" name="cartChkBox" value="<?= $i->CARTITEM_ID ?>">
                                    <?php endif ?>

                                </td>
        </form>



        <!-- Product image and name -->
        <td>
            <div class="product-info">
                <img class="product-img" src="data:image/jpg;charset=utf8;base64,<?php echo base64_encode($i->image); ?>" />
                <div class="product-name">
                    <?= $i->name ?>
                </div>
            </div>
        </td>


        <!-- Unit price of the product -->
        <td class="unit-price">RM
            <?= $i->price ?></td>



        <!-- Quantity adjustment form -->
        <td>
            <?php if ($i->countinstock == 0): ?>
                <button type="button" disabled>-</button>
                <span class="quantity" style="width: 25px; text-align:center;"><?= $i->QUANTITY ?></span>
                <button type="button" disabled>+</button>

            <?php elseif ($i->QUANTITY >= $i->countinstock): ?>
                <input type="text" id="notEnoughStockProductname_<?= $i->CARTITEM_ID ?>" value="<?= $i->name ?>" hidden="true">
                <form method="POST" id="qtyUpdate_<?= $i->CARTITEM_ID ?>">
                    <button type="button" id="decrease_<?= $i->CARTITEM_ID ?>">-</button>
                    <span><input type="text" name="quantity" value="<?= $i->QUANTITY ?>" id="quantityInput_<?= $i->CARTITEM_ID ?>" style="width: 25px; text-align:center;"></span>
                    <button type="button" id="notEnoughStock_<?= $i->CARTITEM_ID ?>" disabled value="true">+</button>
                    <input type="hidden" name="cartItemId" value="<?= $i->CARTITEM_ID ?>">
                </form>
            <?php else: ?>
                <form method="POST" id="qtyUpdate_<?= $i->CARTITEM_ID ?>">
                    <button type="button" id="decrease_<?= $i->CARTITEM_ID ?>">-</button>
                    <span><input type="text" name="quantity" value="<?= $i->QUANTITY ?>" id="quantityInput_<?= $i->CARTITEM_ID ?>" style="width: 25px; text-align:center;"></span>
                    <button type="button" id="increase_<?= $i->CARTITEM_ID ?>">+</button>
                    <input type="hidden" name="cartItemId" value="<?= $i->CARTITEM_ID ?>">
                </form>



            <?php endif; ?>
        </td>

        <!-- Placeholder for product total -->

        <td class="product-total">RM</td>

        <!-- Delete button -->
        <td>
            <form method="POST" style="display:inline;" onsubmit="return confirmDelete('<?= $i->name ?>');">
                <input type="hidden" name="deleteId" value="<?= $i->CARTITEM_ID ?>">
                <button type="submit" class="delete-btn">Delete</button>
            </form>

        </td>
        </tr>
    <?php endforeach; ?>
<?php else:  ?>
    <!-- Display a message when no products are in the cart -->
    <tr>
        <td colspan="6" class="no-products">
            No products available.
            <a href="../product/product.php" style="color: red;">Go Shopping Now</a>
        </td>
    </tr>

<?php endif; ?>

</tbody>


</table>


<div class="cart-total">
    <div class="total-row">Total:</div>
    <div class="total-price" id="cartTotal">RM0.00</div>
    <div class="shipping-msg" id="shippingMessage"></div>
</div>



<div class="checkOut">
    <button type="button" class="checkout" onclick="submitForm()">Check Out</button>
</div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var allProductRows = document.querySelectorAll('tbody tr');

            allProductRows.forEach(function(row) {
                calculateProductTotal(row);
            });

            function calculateProductTotal(row) {
                var checkbox = row.querySelector('.product-checkbox');
                if (checkbox && !checkbox.closest('tr').querySelector('.product-checkbox:disabled')) {
                    var unitPrice = parseFloat(row.querySelector('.unit-price').innerText.replace('RM', ''));
                    var quantity = parseInt(row.querySelector('input[name="quantity"]').value);
                    var productTotal = unitPrice * quantity;
                    row.querySelector('.product-total').innerText = 'RM' + productTotal.toFixed(2);
                }
            }

            var checkboxes = document.querySelectorAll('.product-checkbox');
            checkboxes.forEach(function(checkbox) {
                checkbox.addEventListener('change', updateTotalPrice);
            });

            var selectAllCheckbox = document.getElementById('selectAllCheckbox');
            if (selectAllCheckbox) {
                selectAllCheckbox.addEventListener('change', toggleSelectAll);
            }

            function toggleSelectAll() {
                var checkboxes = document.querySelectorAll('.product-checkbox');
                var selectAllCheckbox = document.getElementById('selectAllCheckbox');
                checkboxes.forEach(function(checkbox) {
                    if (!checkbox.disabled) {
                        checkbox.checked = selectAllCheckbox.checked;
                    }
                });
                updateTotalPrice();
            }

            function updateTotalPrice() {
                var total = 0;
                var checkedCheckboxes = document.querySelectorAll('.product-checkbox:checked');
                var allProductRows = document.querySelectorAll('tbody tr');

                if (checkedCheckboxes.length > 0) {
                    checkedCheckboxes.forEach(function(checkbox) {
                        var row = checkbox.closest('tr');
                        var unitPrice = parseFloat(row.querySelector('.unit-price').innerText.replace('RM', ''));
                        var quantity = parseInt(row.querySelector('input[name="quantity"]').value);
                        total += unitPrice * quantity;
                    });

                    var shippingFee = total < 100 ? 25 : 0;
                    var totalPriceWithShipping = total + shippingFee;

                    allProductRows.forEach(function(row) {
                        var unitPrice = parseFloat(row.querySelector('.unit-price').innerText.replace('RM', ''));
                        var quantity = parseInt(row.querySelector('input[name="quantity"]').value);
                        var productTotal = unitPrice * quantity;
                        row.querySelector('.product-total').innerText = 'RM' + productTotal.toFixed(2);
                    });

                    var shippingMessage = shippingFee > 0 ? 'Shipping Fee: RM25.00' : 'Free Shipping!';
                    document.getElementById('shippingMessage').innerText = shippingMessage;
                    document.getElementById('cartTotal').innerText = 'RM' + totalPriceWithShipping.toFixed(2);
                } else {
                    document.getElementById('cartTotal').innerText = 'RM0.00';
                    document.getElementById('shippingMessage').innerText = '';
                }
            }

        });

        document.addEventListener('DOMContentLoaded', function() {
            var QtyError = document.getElementById("status").value;
            if (QtyError && QtyError.trim() !== "") {
                alert(QtyError);
            }
        });

        function submitForm() {
            var form = document.getElementById('cartForm');
            form.submit();
        }

        function submitForm() {
            var checkedCheckboxes = document.querySelectorAll('.product-checkbox:checked');
            if (checkedCheckboxes.length === 0) {
                alert("Please select at least one product.");
            } else {
                var form = document.getElementById('cartForm');
                form.submit();
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            var notEnoughStockBtn = document.getElementById('notEnoughStock').value;
            var notEnoughStockAlertShown = sessionStorage.getItem('notEnoughStockAlertShown');


            if (notEnoughStockBtn && !notEnoughStockAlertShown) {
                var productName = document.getElementById('notEnoughStockProductname').value;
                alert('Not enough stock for product: ' + productName);
                sessionStorage.setItem('notEnoughStockAlertShown', 'true');
            }

        });

        document.addEventListener('DOMContentLoaded', function() {
            const qtyErr = <?= json_encode($_qtyerr ?? '') ?>;

            if (qtyErr) {
                alert(qtyErr);
            }
        });

        function confirmDelete(name) {
            return confirm(`Are you sure you want to delete ${name}?`);
        }
    </script>

    <?php include '../_foot.php'; ?>

</body>

</html>