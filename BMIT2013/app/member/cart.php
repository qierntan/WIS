<?php
require '../_base.php';


// if($_SESSION['user']== null){
//     redirect('/login.php');
// }

$stm = $db->prepare('SELECT * FROM cart WHERE member_id = ?');
$stm->execute(['M001']);
// $stm->execute([$_user->id]);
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
        if ($qty > 0) {
            $stm = $db->prepare('UPDATE cartitem SET quantity = ? WHERE cartitem_id = ?');
            $stm->execute([$qty, $cartItemId]);
            redirect();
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
    <?php
    $_title = 'Cart Page';
    include '../_head.php';
    ?>
    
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

    <!-- <% if ( session.getAttribute("QtyError") != null) { %>
        <input type="hidden" id="status" value="<%=  session.getAttribute("QtyError") %>">
        <% } %> -->

    <div class="container">
        <form id="cartForm" method="post" action="">
            <h1>Shopping Cart</h1>
            <div class="custom-breadcrumb">
                Home / Shopping Cart
            </div>

            <!--                select all check -->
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
                    //$stm->execute([$member->cart_id]);
                    $stm->execute(['C001']);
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
        </form>
        </td>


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
                <span class="quantity"><?= $i->QUANTITY ?></span>
                <button type="button" disabled>+</button>

            <?php elseif ($i->QUANTITY >= $i->countinstock): ?>
                <input type="text" id="notEnoughStockProductname_<?= $i->CARTITEM_ID ?>" value="<?= $i->name ?>" hidden="true">
                <form method="POST" id="qtyUpdate_<?= $i->CARTITEM_ID ?>">
                    <button type="button" id="decrease_<?= $i->CARTITEM_ID ?>">-</button>
                    <span><input type="text" name="quantity" value="<?= $i->QUANTITY ?>" id="quantityInput_<?= $i->CARTITEM_ID ?>"></span>
                    <button type="button" id="notEnoughStock_<?= $i->CARTITEM_ID ?>" disabled value="true">+</button>
                    <input type="hidden" name="cartItemId" value="<?= $i->CARTITEM_ID ?>">
                </form>
            <?php else: ?>
                <form method="POST" id="qtyUpdate_<?= $i->CARTITEM_ID ?>">
                    <button type="button" id="decrease_<?= $i->CARTITEM_ID ?>">-</button>
                    <span><input type="text" name="quantity" value="<?= $i->QUANTITY ?>" id="quantityInput_<?= $i->CARTITEM_ID ?>"></span>
                    <button type="button" id="increase_<?= $i->CARTITEM_ID ?>">+</button>
                    <input type="hidden" name="cartItemId" value="<?= $i->CARTITEM_ID ?>">
                </form>



            <?php endif; ?>
        </td>

        <!-- Placeholder for product total -->

        <td class="product-total">RM</td>

        <!-- Delete button -->
        <td>
            <form  method="POST" style="display:inline;">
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
            <a href="../product.jsp" style="color: red;">Go Shopping Now</a>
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
                var unitPrice = parseFloat(row.querySelector('.unit-price').innerText.replace('RM', ''));
                var quantity = parseInt(row.querySelector('input[name="quantity"]').value);
                var productTotal = unitPrice * quantity;
                row.querySelector('.product-total').innerText = 'RM' + productTotal.toFixed(2);
            }

            var checkboxes = document.querySelectorAll('.product-checkbox');
            checkboxes.forEach(function(checkbox) {
                checkbox.addEventListener('change', updateTotalPrice);
                checkbox.addEventListener('change', updateSelectAllCheckbox);
            });
            var selectAllCheckbox = document.getElementById('selectAllCheckbox');
            if (selectAllCheckbox) {
                selectAllCheckbox.addEventListener('change', toggleSelectAll);
            }


        });

        function updateSelectAllCheckbox() {
            var checkboxes = document.querySelectorAll('.product-checkbox');
            var selectAllCheckbox = document.getElementById('selectAllCheckbox');
            var allChecked = true;
            checkboxes.forEach(function(checkbox) {
                if (!checkbox.checked) {
                    allChecked = false;
                }
            });
            selectAllCheckbox.checked = allChecked;
        }

        function toggleSelectAll() {
            var checkboxes = document.querySelectorAll('.product-checkbox');
            var selectAllCheckbox = document.getElementById('selectAllCheckbox');
            checkboxes.forEach(function(checkbox) {
                checkbox.checked = selectAllCheckbox.checked;
            });
            updateTotalPrice();
        }

        var checkboxes = document.querySelectorAll('.product-checkbox');
        checkboxes.forEach(function(checkbox) {
            checkbox.addEventListener('change', updateTotalPrice);
        });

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
                var shippingFee = total < 1000 ? 25 : 0;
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



        // document.addEventListener("DOMContentLoaded", () => {
        //     // Get all forms and process their buttons
        //     document.querySelectorAll("[id^='qtyUpdate_']").forEach(form => {
        //         const formId = form.id.split("_")[1]; // Extract unique identifier (CARTITEM_ID)

        //         // Decrease button logic
        //         const decreaseButton = document.querySelector(`#decrease_${formId}`);
        //         decreaseButton.addEventListener("click", function() {
        //             const quantityInput = document.querySelector(`#quantityInput_${formId}`);
        //             let quantity = parseInt(quantityInput.value, 10) || 1;
        //             if (quantity > 1) {
        //                 quantityInput.value = quantity - 1;
        //                 form.submit(); // Submit the form
        //             }
        //         });

        //         // Increase button logic
        //         const increaseButton = document.querySelector(`#increase_${formId}`);
        //         if (increaseButton) { // Check if button exists (not for out-of-stock case)
        //             increaseButton.addEventListener("click", function() {
        //                 const quantityInput = document.querySelector(`#quantityInput_${formId}`);
        //                 let quantity = parseInt(quantityInput.value, 10) || 0;
        //                 quantityInput.value = quantity + 1;
        //                 form.submit(); // Submit the form
        //             });
        //         }

        //         // Manual quantity input change
        //         const quantityInput = document.querySelector(`#quantityInput_${formId}`);
        //         quantityInput.addEventListener("change", function() {
        //             form.submit(); // Submit the form
        //         });
        //     });
        // });
    </script>

    <?php include '../_foot.php'; ?>


</body>

</html>