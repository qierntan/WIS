<?php

require '../_base.php';
$_title = 'Check Out Page';
include '../_head.php';

if ($_SESSION['member'] == null) {
    redirect('memberLogin.php');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">
    <style>
        h1 {
            text-align: center;
            color: #333;
        }

        .container-checkOut {
            padding: 20px;
            text-align: center;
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

        .subtotal-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }

        .total-item {
            display: flex;
            justify-content: space-between;
        }

        .subtotal-label,
        .total-label {
            flex: 1;
            text-align: right;
            margin-right: 2px;
        }

        .subtotal-value,
        .total-value {
            flex: 0.1;
            text-align: right;
        }



        .payment {
            text-align: center;
            margin-top: 30px;
        }

        .payment-btn {
            width: 140px;
            background-color: #007bff;
            color: #fff;
            text-align: center;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 18px;
            transition: background-color 0.3s ease;
        }

        .payment-btn:hover,
        .payment-btn:active {
            background-color: #0056b3;
            color: #fff;
            text-decoration: none;
        }

        .payment-btn:focus {
            outline: none;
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
            margin-bottom: 20px;
        }

        form {
            display: inline-block;
            text-align: left;
        }

        input[type="submit"] {
            font-family: 'Poppins', sans-serif;
            border-radius: 5px;
            border: none;
            padding: 10px 20px;
            background-color: #5E8A75;
            color: white;
            text-align: center;
            text-decoration: none;
            display: inline-block;
            font-size: 16px;
            margin-top: 20px;
            cursor: pointer;
        }

        input[type="submit"]:hover {
            background-color: #5E8A75;
        }


    </style>
</head>

<body>

    <!-- <input type="hidden" id="status" value="<%= session.getAttribute("PerrorMessage") %>"> -->

    <div class="container-checkOut">
        <h1>Checkout</h1>
        <div class="custom-breadcrumb">
            Home / Checkout
        </div>
        <div class="address">
            <h2>Delivery Address</h2>
            <?php $stm = $db->prepare('SELECT * FROM member WHERE member_id = ?');
            $stm->execute([$_SESSION['member']['MEMBER_ID']]);
            $member = $stm->fetch(); ?>
            <p><?= $member->NAME ?> (<?= $member->CONTACT ?>) <?= $member->ADDRESS ?></p>
            <button type="button" value="Change">Change</button>
        </div>
        <form method="POST" action="ProcessCheckOutOrder">
            <table>
                <thead>
                    <tr>
                        <th>Product Ordered</th>
                        <th>Unit Price</th>
                        <th>Quantity</th>
                        <th>Item Subtotal</th>
                    </tr>
                </thead>
                <tbody>

                    <?php if ($_SESSION['chk-carts']  != null): ?>
                        <?php foreach ($_SESSION['chk-carts'] as $item) : ?>
                            <?php
                            $stm = $db->prepare('
                            SELECT i.*, p.name, p.image, p.countinstock, p.price
                            FROM cartitem AS i, product AS p
                            WHERE i.product_ID = p.product_id 
                            AND i.cartitem_id = ?
                            ');
                            $stm->execute([$item]);
                            $arr = $stm->fetch();
                            ?>
                            <input type="checkbox" hidden="true" class="product-checkbox" name="cartChkBox" checked value="<?= $arr->CARTITEM_ID ?>">
                            <tr>
                                <td>
                                    <div class="product-info">
                                        <img class="product-img" src="data:image/jpg;charset=utf8;base64,<?php echo base64_encode($arr->image); ?>" />
                                        <div class="product-name">
                                            <?= $arr->name ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="unit-price">RM<?php echo sprintf("%.2f", $arr->price); ?></td>
                                </td>
                                <td class="quantity"><?= $arr->QUANTITY ?></td>
                                <td class="product-subtotal" name="productSubtotal">RM</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="no-products">No products available.</td>
                        </tr>
                    <?php endif ?>

                </tbody>

            </table>

            <div class="subtotal-item">
                <span class="subtotal-label">Subtotal:</span>
                <span class="subtotal-value" id="subtotal-value">RM0.00</span>
            </div>
            <div class="subtotal-item">
                <span class="subtotal-label">SST (6%):</span>
                <span class="subtotal-value" id="sst-value">RM0.00</span>
            </div>
            <div class="subtotal-item">
                <span class="subtotal-label">Shipping Fee:</span>
                <span class="subtotal-value" id="shipping-value">RM0.00</span>
            </div>
            <div class="total-item">
                <span class="total-label">Total Payment:</span>
                <span class="total-value" id="total-value" style="font-weight: bold; color: red;">RM0.00</span>
            </div>

            <div class="payment" id="paymentButton">
                <input type="submit" value="Payment" class="payment-btn" id="placeOrderBtn">
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            calculateTotals();
        });


        function calculateTotals() {
            var unitPrices = document.querySelectorAll('.unit-price');
            var quantities = document.querySelectorAll('.quantity');
            var subtotals = document.querySelectorAll('.product-subtotal');

            var subtotal = 0;

            if (unitPrices.length === 0) {
                document.getElementById('subtotal-value').innerText = 'RM0.00';
                document.getElementById('shipping-value').innerText = 'RM0.00';
                document.getElementById('sst-value').innerText = 'RM0.00';
                document.getElementById('total-value').innerText = 'RM0.00';
                return;
            }

            for (var i = 0; i < unitPrices.length; i++) {
                var unitPrice = parseFloat(unitPrices[i].innerText.replace('RM', ''));
                var quantity = parseInt(quantities[i].innerText);
                var itemSubtotal = unitPrice * quantity;
                subtotals[i].innerText = 'RM' + itemSubtotal.toFixed(2);
                subtotal += itemSubtotal;
            }

            var sst = subtotal * 0.06;
            var shippingFee = subtotal < 100 ? 25 : 0;
            var total = subtotal + sst + shippingFee;

            document.getElementById('subtotal-value').innerText = 'RM' + subtotal.toFixed(2);
            document.getElementById('sst-value').innerText = 'RM' + sst.toFixed(2);
            document.getElementById('shipping-value').innerText = 'RM' + shippingFee.toFixed(2);
            document.getElementById('total-value').innerText = 'RM' + total.toFixed(2);


        }

        // <% session.setAttribute("PerrorMessage", null); %>
    </script>

    <?php include '../_foot.php'; ?>
</body>

</html>