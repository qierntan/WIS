<?php
$_title = 'Check Out Page';
include '../_head.php';

if ($_SESSION['chk-carts'] == null) {
    redirect('/');
}

echo '<script src="https://js.stripe.com/v3/"></script>';
if ($_SESSION['member'] == null) {
    redirect('memberLogin.php');
}

if (is_post()) {

    if(post('submitDeliveryDetails')){
        $name = req('name');
        $contact = req('contact');
        $address = req('address');
        $_SESSION['recipientName'] = $name;
        $_SESSION['recipientContact'] = $contact;
        $_SESSION['recipientAddress'] = $address;
        redirect();
    }

    if (isset($_POST['submitVoucher']) && $_POST['submitVoucher'] == 'Apply') {
        $voucherCode = req('voucher');
        $stm = $db->prepare('SELECT * FROM promotion WHERE code = ?');
        $stm->execute([$voucherCode]);
        $voucher = $stm->fetch();
        if ($voucher->STATUS == 'Available') {
            $_SESSION['voucherCode'] = $voucher->CODE;
            $_SESSION['voucherAmount'] = $voucher->DISCOUNT;
            redirect();
        } else {
            $_errMessage = "voucherCodeError";
            $_SESSION['statusMessage'] = $_errMessage;
            $_SESSION['voucherCode'] = "";
            $_SESSION['voucherAmount'] = 0;
            redirect();
        }
    }

    $name = req('name');
    $contact = req('contact');
    $shippingAddress = req('address');
    $paymentMethod = req('paymentMethod');
    $subtotal = req('subtotal');
    $deliveryCharge = req('shippingFee');
    $discount = req('discountFee') ?? 0;
    $totalAmount = req('totalFee');
    $selectedOrderItem = $_POST['cartChkBox'] ?? [];

    $orderDetails = array(
        'RecipientName' => $name,
        'RecipientContact' => $contact,
        'ShippingAddress' => $shippingAddress,
        'paymentMethod' => $paymentMethod,
        'subtotal' => $subtotal,
        'shipping' => $deliveryCharge,
        'SST' => 0.06,
        'discount' => $discount,
        'total' => $totalAmount,
        'orderItems' => $selectedOrderItem,
    );

    $_SESSION['Orders'] = $orderDetails;



    if ($paymentMethod == 'Cash') {
        echo "
        <html>
            <head>
                <style>
                    .loading-overlay {
                        position: fixed;
                        top: 0;
                        left: 0;
                        width: 100%;
                        height: 100%;
                        background-color: rgba(0, 0, 0, 0.7);
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        z-index: 9999;
                    }
                    .spinner {
                        width: 50px;
                        height: 50px;
                        border: 6px solid #f3f3f3;
                        border-top: 6px solid #3498db;
                        border-radius: 50%;
                        animation: spin 1s linear infinite;
                    }
                    @keyframes spin {
                        0% { transform: rotate(0deg); }
                        100% { transform: rotate(360deg); }
                    }
                </style>
            </head>
            <body>
                <div class='loading-overlay'>
                    <div class='spinner'></div>
                </div>
                <script>
                    setTimeout(function() {
                        window.location.href = 'receipt.php';
                    }, 2000); // Redirect after 5 seconds
                </script>
            </body>
        </html>
        ";
        exit;
    }


    if ($paymentMethod == 'Stripe') {
        echo "<script>
            const stripe = Stripe('" . STRIPE_PUBLISHABLE_KEY . "');
    
            const createCheckoutSession = function() {
                return fetch('payment_init.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        createCheckoutSession: 1,
                    }),
                })
                .then(function(result) {
                    return result.json();
                })
                .then(function(data) {
                    console.log(data); // Debug the response
                    return data;
                })
                .catch(function(error) {
                    console.error('Error in createCheckoutSession:', error);
                });
            };
    
            createCheckoutSession().then(function(data) {
                if (data.sessionId) {
                    return stripe.redirectToCheckout({
                        sessionId: data.sessionId,
                    }).then(function(result) {
                        if (result.error) {
                            console.error('Stripe Checkout error:', result.error.message);
                        }
                    });
                }
            });
        </script>";
    }
}


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout</title>
    <link rel="icon" href="../images/logo.jpg" />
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

        .voucher {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 20px;
        }

        .voucher-row {
            display: flex;
            gap: 10px;
            align-items: center;
        }


        .payment-button {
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

        .payment-button :hover,
        .payment-button :focus,
        .payment-button :active {
            background-color: #5E8A75;
            color: #fff;
            text-decoration: none;
        }

        .payment-button :hover,
        .payment-button :focus,
        .payment-button :active {
            text-decoration: none;
        }
    </style>
</head>

<body style="background-color: #fff;">

    <input type="hidden" id="status" value="<?php echo isset($_SESSION['statusMessage']) ? $_SESSION['statusMessage'] : ''; ?>">

    <div class="container-checkOut">
        <h1>Checkout</h1>
        <div class="custom-breadcrumb">
            Home / Checkout
        </div>

        <form method="POST" id="checkoutForm">
            <div class="address">
                
                <h3>Delivery Address</h3>
                <?php $stm = $db->prepare('SELECT * FROM member WHERE member_id = ?');
                $stm->execute([$_SESSION['member']['MEMBER_ID']]);
                $member = $stm->fetch(); ?>
                Name: <input type="text" name="name" id="name" value="<?php echo isset($_SESSION['recipientName']) ? $_SESSION['recipientName'] :  $member->NAME ; ?>">
                Contact: <input type="text" name="contact" id="contact" value="<?php echo isset($_SESSION['recipientContact']) ? $_SESSION['recipientContact'] :  $member->CONTACT ; ?>">
                Address: <input type="text" name="address" id="address" value="<?php echo isset($_SESSION['recipientAddress']) ? $_SESSION['recipientAddress'] :  $member->ADDRESS ; ?>" style="width: 500px;">
                <button type="submit" name="submitDeliveryDetails" value="Update">Update</button>
            </div>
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
                            SELECT i.*, p.name, pi.image, p.countinstock, p.price
                            FROM cartitem AS i
                            JOIN product AS p ON i.product_ID = p.product_id
                            JOIN productimage AS pi ON p.product_id = pi.product_id
                            WHERE i.cartitem_id = ? 
                            AND pi.sequence = "head"
                            ');
                            $stm->execute([$item]);
                            $arr = $stm->fetch();
                            ?>
                            <input type="checkbox" hidden="true" class="product-checkbox" name="cartChkBox[]" checked value="<?= $arr->CARTITEM_ID ?>">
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
                                <input type="hidden" name="productSubtotal[]" id="productSubtotal-hidden" value="<?= $arr->QUANTITY * $arr->price ?>">
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="no-products">No products available.</td>
                        </tr>
                    <?php endif ?>

                </tbody>

            </table>
            <div class="voucher">
                <h3>Voucher / Discount</h3>
                <div class="voucher-row">
                    <input
                        type="text"
                        name="voucher"
                        id="voucher"
                        placeholder="Voucher code"
                        value="<?php echo isset($_SESSION['voucherCode']) ? $_SESSION['voucherCode'] : ''; ?>">
                    <input type="hidden" name="discount" id="discount" value="<?php echo isset($_SESSION['voucherAmount']) ? $_SESSION['voucherAmount'] : 0; ?>">
                    <button type="submit" name="submitVoucher" value="Apply">Apply</button>
                </div>
            </div>

            <div class="paymentMethod">
                <h3>Payment Method</h3>
                <div class="paymentMethod-row">
                    <input type="radio" name="paymentMethod" id="paymentMethodCash" value="Cash" checked>Cash On Delivery
                    <input type="radio" name="paymentMethod" id="paymentMethodStripe" value="Stripe">Stripe
                </div>
            </div>


            <div class="subtotal-item">
                <span class="subtotal-label">Subtotal:</span>
                <span class="subtotal-value" id="subtotal-value">RM0.00</span>
                <input type="hidden" name="subtotal" id="subtotal-hidden" value="">
            </div>
            <div class="subtotal-item">
                <span class="subtotal-label">SST (6%):</span>
                <span class="subtotal-value" id="sst-value">RM0.00</span>
            </div>
            <div class="subtotal-item">
                <span class="subtotal-label">Shipping Fee:</span>
                <span class="subtotal-value" id="shipping-value">RM0.00</span>
                <input type="hidden" name="shippingFee" id="shipping-fee-hidden" value="">
            </div>
            <?php if (isset($_SESSION['voucherAmount']) && $_SESSION['voucherAmount'] > 0): ?>
                <div class="subtotal-item">
                    <span class="subtotal-label">Discount:</span>
                    <span class="subtotal-value" id="discount-value">RM<?php echo number_format($_SESSION['voucherAmount'], 2); ?></span>
                </div>
            <?php endif; ?>
            <input type="hidden" name="discountFee" id="discount-value-hidden" value="">

            <div class="total-item">
                <span class="total-label">Total Payment:</span>
                <span class="total-value" id="total-value" style="font-weight: bold; color: red;">RM0.00</span>
                <input type="hidden" name="totalFee" id="total-hidden" value="">
            </div>

            <button class="payment-button" id="payButton" type="submit">
                Pay Now
            </button>

        </form>
    </div>

    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            calculateTotals();
        });



        function calculateTotals() {
            var unitPrices = document.querySelectorAll('.unit-price');
            var quantities = document.querySelectorAll('.quantity');
            var subtotals = document.querySelectorAll('.product-subtotal');

            var subtotal = 0;

            // Handle empty cart scenario
            if (unitPrices.length === 0) {
                document.getElementById('subtotal-value').innerText = 'RM0.00';
                document.getElementById('shipping-value').innerText = 'RM0.00';
                document.getElementById('sst-value').innerText = 'RM0.00';
                document.getElementById('total-value').innerText = 'RM0.00';
                document.getElementById('discount-value').innerText = 'RM0.00'; // Display no discount
                return;
            }

            // Calculate subtotals for each product
            for (var i = 0; i < unitPrices.length; i++) {
                var unitPrice = parseFloat(unitPrices[i].innerText.replace('RM', ''));
                var quantity = parseInt(quantities[i].innerText);
                var itemSubtotal = unitPrice * quantity;
                subtotals[i].innerText = 'RM' + itemSubtotal.toFixed(2);
                subtotal += itemSubtotal;
            }

            // Calculate SST (6%)
            var sst = subtotal * 0.06;

            // Calculate shipping fee (Free shipping for subtotal >= 100)
            var shippingFee = subtotal < 100 ? 25 : 0;

            // Retrieve discount value from the hidden input
            var discount = parseFloat(document.getElementById('discount').value) || 0;

            // Apply the discount(Discount %)
            var subtotals = subtotal + sst + shippingFee;
            var total = subtotals - (subtotals * discount);
            var discount = subtotals * discount;

            // Apply the voucher(money RM5)
            // var total = subtotal + sst + shippingFee - discount;

            // Update the displayed values
            document.getElementById('subtotal-value').innerText = 'RM' + subtotal.toFixed(2);
            document.getElementById('sst-value').innerText = 'RM' + sst.toFixed(2);
            document.getElementById('shipping-value').innerText = 'RM' + shippingFee.toFixed(2);
            <?php if (isset($_SESSION['voucherAmount']) && $_SESSION['voucherAmount'] > 0): ?>
                document.getElementById('discount-value').innerText = '-RM' + discount.toFixed(2);
            <?php endif; ?>
            document.getElementById('total-value').innerText = 'RM' + total.toFixed(2);

            // Update Hidden value
            document.getElementById('subtotal-hidden').value = subtotal.toFixed(2);
            document.getElementById('shipping-fee-hidden').value = shippingFee.toFixed(2);
            document.getElementById('discount-value-hidden').value = discount.toFixed(2);
            document.getElementById('total-hidden').value = total.toFixed(2);


        }

        var pStatus = document.getElementById("status").value;
        if (pStatus === "voucherCodeError") {
            swal("Sorry", "Invalid voucher code or voucher not available.", "error");
        }

        <?php unset($_SESSION['statusMessage']); ?>
    </script>

    <?php include '../_foot.php'; ?>
</body>

</html>