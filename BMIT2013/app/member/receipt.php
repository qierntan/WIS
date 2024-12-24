<?php
require '../_base.php';
session_start();

if (!isset($_SESSION['Orders']) || $_SESSION['chk-carts'] == null) {
    redirect('/');
}

// Check if order details exist in session
if (isset($_SESSION['Orders'])) {

    $name = $_SESSION['Orders']['RecipientName'];
    $contact = $_SESSION['Orders']['RecipientContact'];
    $shippingAddress = $_SESSION['Orders']['ShippingAddress'];
    $paymentMethod = $_SESSION['Orders']['paymentMethod'];
    $subtotal = $_SESSION['Orders']['subtotal'];
    $deliveryCharge = $_SESSION['Orders']['shipping'];
    $SST = $_SESSION['Orders']['SST'];
    $discount = $_SESSION['Orders']['discount'];
    $totalAmount = $_SESSION['Orders']['total'];
    $selectedOrderItem = $_SESSION['Orders']['orderItems'];
    $orderID = 'O' . rand(1000, 9999);
    $orderDate = date('Y-m-d H:i:s');
    $memberID = $_SESSION['member']['MEMBER_ID'];


    $stm = $db->prepare('
    SELECT ci.quantity, p.COUNTINSTOCK, p.PRODUCT_ID, p.PRICE
    FROM cartItem AS ci
    INNER JOIN product AS p ON ci.product_id = p.product_id
    WHERE ci.cartItem_id = ?
');

    $stmOrders = $db->prepare('
    INSERT INTO ORDERS
    (ORDER_ID, MEMBER_ID, PAYMENTMETHOD, ORDERDATE, STATUS, SHIPPINGADDRESS,
    RECIPIENTNAME, RECIPIENTCONTACT, DELIVERYCHARGE,
    SUBTOTAL, DISCOUNT, TOTALAMOUNT)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');

    $stmOrderitems = $db->prepare('
    INSERT INTO orderitem
    (ORDERITEM_ID, MEMBER_ID, PRODUCT_ID, ORDER_ID, QTY, TOTALPRICE)
    VALUES (?, ?, ?, ?, ?, ?)
    ');

    $stmDeleteCartItem = $db->prepare('
    DELETE FROM cartitem
    WHERE cartitem_id = ?
    ');

    try {
        $db->beginTransaction();
        $stmOrders->execute(
            [
                $orderID,
                $memberID,
                $paymentMethod,
                $orderDate,
                'Pending',
                $shippingAddress,
                $name,
                $contact,
                $deliveryCharge,
                $subtotal,
                $discount,
                $totalAmount
            ]
        );

        foreach ($selectedOrderItem as $key => $value) {
            $stm->execute([$value]);

            $result = $stm->fetch();
            $productID = $result->PRODUCT_ID;
            $productPrice = $result->PRICE;
            $quantity = $result->quantity;
            $countInStock = $result->COUNTINSTOCK;

            // Calculate the new count
            $newCountInStock = $countInStock - $quantity;

            // calculate subtotal product
            $subTotal = $productPrice  * $quantity;

            // Update the Product table
            $stm1 = $db->prepare('
            UPDATE Product
            SET COUNTINSTOCK = ?
            WHERE product_id = ?
            ');
            $stm1->execute([$newCountInStock, $productID]);

            $orderitemID = 'OI' . rand(1000, 9999);
            $stmOrderitems->execute([$orderitemID, $memberID, $productID, $orderID, $quantity, $subTotal]);
            $stmDeleteCartItem->execute([$value]);
            $_SESSION['chk-carts'] = null;
        }

        $db->commit();
        $_SESSION['Orders']['orderID'] = $orderID;
        $_SESSION['Orders']['orderDate'] = $orderDate;
        unset($_SESSION['recipientName']);
        unset($_SESSION['recipientContact']);
        unset($_SESSION['recipientAddress']);
    } catch (Exception $e) {
        $db->rollBack();
        echo "Failed to update product stock: " . $e->getMessage();
    }
} else {
    echo "No order details available.";
    exit;
}

// function of HOST image
function uploadImageToImgBB($imageData, $apiKey)
{
    $base64Image = base64_encode($imageData);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.imgbb.com/1/upload');
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, array(
        'key' => $apiKey,
        'image' => $base64Image,
    ));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    curl_close($ch);

    $responseData = json_decode($response, true);

    if (isset($responseData['data']['url'])) {
        return $responseData['data']['url'];
    } else {
        return false;
    }
}

// Compose the email body
$body = '
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Receipt</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f8f9fa;
            color: #333;
        }
        .receipt-container {
            max-width: 900px;
            margin: 40px auto;
            background-color: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        .receipt-header {
            text-align: center;
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 20px;
            color: #007bff;
        }
        .receipt-subheader {
            text-align: center;
            font-size: 16px;
            margin-bottom: 30px;
            color: #555;
        }
        .receipt-details {
            margin-bottom: 30px;
            border: 1px solid #ddd;
            padding: 15px;
            border-radius: 8px;
        }
        .receipt-details label {
            font-weight: bold;
        }
        .receipt-details p {
            margin: 8px 0;
            line-height: 1.5;
        }
        .order-item {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding: 10px;
            border: 1px solid #eee;
            border-radius: 8px;
            background-color: #f9f9f9;
        }
        .product-img {
            width: 120px;
            height: auto;
            margin-right: 20px;
            border-radius: 8px;
            border: 1px solid #ddd;
        }
        .order-item-details {
            flex: 1;
        }
        .order-item-details p {
            margin: 5px 0;
            font-size: 14px;
        }
        .total-summary p {
            display: flex;
            justify-content: space-between;
            font-size: 16px;
            margin: 10px 0;
        }
        .total-summary label {
            font-weight: bold;
            width: 200px;
        }
        .amount {
            font-weight: normal;
            text-align: right;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 14px;
            color: #666;
        }
        .footer a {
            color: #007bff;
            text-decoration: none;
        }
        .footer a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <div class="receipt-header">
            Order Receipt
        </div>
        <div class="receipt-subheader">
            Thank you for your order! Below are your order details.
        </div>
        <div class="receipt-details">
            <p><label>Order ID:</label> ' . $orderID . '</p>
            <p><label>Order Date:</label> ' . $orderDate . '</p>
            <p><label>Recipient:</label> ' . $name . '</p>
            <p><label>Contact:</label> ' . $contact . '</p>
            <p><label>Shipping Address:</label> ' . $shippingAddress . '</p>
            <p><label>Payment Method:</label> ' . $paymentMethod . '</p>
        </div>';

$stm = $db->prepare('
        SELECT i.*, p.name, pi.image, o.*
        FROM orderitem AS i
        INNER JOIN product AS p ON i.product_ID = p.product_id
        INNER JOIN orders AS o ON i.order_id = o.ORDER_ID
        INNER JOIN productimage AS pi ON i.product_id = pi.product_id
        WHERE i.order_id = ? AND pi.sequence = "head"
        ');

$stm->execute([$orderID]);
$arr = $stm->fetchAll();

$apiKey = '54b46e5e22ea05ffac9826399b189053';
foreach ($arr as $value) {
    $imageUrl = uploadImageToImgBB($value->image, $apiKey); // Assuming $value['image'] contains the raw image data
    if ($imageUrl) {
        $body .= '
        <div class="order-item">
            <img class="product-img" src="' . htmlspecialchars($imageUrl) . '" alt="' . htmlspecialchars($value->name) . '" />
            <div class="order-item-details">
                <p><strong>Product:</strong> ' . htmlspecialchars($value->name) . '</p>
                <p><strong>Quantity:</strong> ' . htmlspecialchars($value->QTY) . '</p>
                <p><strong>Price:</strong> RM ' . number_format($value->TOTALPRICE, 2) . '</p>
            </div>
        </div>';
    }
}


$body .= '
        <div class="total-summary">
            <p><label>Subtotal:</label> RM ' . number_format($subtotal, 2) . '</p>
            <p><label>Delivery Charge:</label> RM ' . number_format($deliveryCharge, 2) . '</p>
            <p><label>SST (6%):</label> RM ' . number_format($SST, 2) . '</p>
            <p><label>Discount:</label> RM ' . number_format($discount, 2) . '</p>
            <p><label>Total Amount:</label> RM ' . number_format($totalAmount, 2) . '</p>
        </div>
    </div>
</body>
</html>';


// Send email
$email = $_SESSION['member']['EMAIL'];
if (!$_err) {
    $m = get_mail();
    $m->addAddress($email);
    $m->Subject = 'Your payment has been confirmed';
    $m->Body = $body;
    $m->isHTML(true);
    $m->send();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Receipt</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f8f9fa;
            color: #333;
        }

        .receipt-container {
            max-width: 900px;
            margin: 40px auto;
            background-color: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .receipt-subheader-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .receipt-subheader {
            flex-grow: 1;
            text-align: center;
            font-size: 16px;
            color: #555;
            margin-left: 180px;
        }

        .receipt-header {
            flex-grow: 1;
            text-align: center;
            font-size: 16px;
            color: blue;
            margin: 0;
        }

        button {
            background-color: #5E8A75;
            color: white;
            border: none;
            padding: 12px 24px;
            font-size: 16px;
            border-radius: 8px;
            cursor: pointer;
        }

        button:hover {
            background-color: #4a705e;
        }

        .receipt-details {
            margin-bottom: 30px;
            border: 1px solid #ddd;
            padding: 15px;
            border-radius: 8px;
        }

        .receipt-details label {
            font-weight: bold;
        }

        .receipt-details p {
            margin: 8px 0;
            line-height: 1.5;
        }

        .order-item {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding: 10px;
            border: 1px solid #eee;
            border-radius: 8px;
            background-color: #f9f9f9;
        }

        .product-img {
            width: 120px;
            height: auto;
            margin-right: 20px;
            border-radius: 8px;
            border: 1px solid #ddd;
        }

        .order-item-details {
            flex: 1;
        }

        .order-item-details p {
            margin: 5px 0;
            font-size: 14px;
        }

        .total-summary p {
            display: flex;
            justify-content: space-between;
            font-size: 16px;
            margin: 10px 0;
        }

        .total-summary label {
            font-weight: bold;
            width: 200px;
        }

        .amount {
            font-weight: normal;
            text-align: right;
        }


        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 14px;
            color: #666;
        }

        .footer a {
            color: #007bff;
            text-decoration: none;
        }

        .footer a:hover {
            text-decoration: underline;
        }

        button {
            background-color: #5E8A75;
            color: white;
            border: none;
            padding: 12px 24px;
            font-size: 16px;
            border-radius: 8px;
            cursor: pointer;
        }
    </style>
</head>

<body>

    <div class="receipt-container">
        <div class="receipt-header">
            <h1>Order Receipt</h1>
        </div>

        <div class="receipt-subheader-container">
            <div class="receipt-subheader">
                Thank you for your order! Below are your order details.
            </div>
            <button onclick="window.location.href='download_receipt.php'">Download PDF</button>
        </div>

        <div class="receipt-details">
            <p><label>Order ID:</label> <?= $orderID ?></p>
            <p><label>Order Date:</label> <?= $orderDate ?></p>
            <p><label>Recipient:</label> <?= $name ?></p>
            <p><label>Contact:</label> <?= $contact ?></p>
            <p><label>Shipping Address:</label> <?= $shippingAddress ?></p>
            <p><label>Payment Method:</label> <?= $paymentMethod ?></p>
        </div>

        <?php
        $stm = $db->prepare('
        SELECT i.*, p.name, pi.image, o.*
        FROM orderitem AS i
        INNER JOIN product AS p ON i.product_ID = p.product_id
        INNER JOIN orders AS o ON i.order_id = o.ORDER_ID
        INNER JOIN productimage AS pi ON i.product_id = pi.product_id
        WHERE i.order_id = ? AND pi.sequence = "head"
        ');

        $stm->execute([$orderID]);
        $arr = $stm->fetchAll();
        ?>

        <?php foreach ($arr as $item) : ?>
            <div class="order-item">
                <img class="product-img" src="data:image/jpg;charset=utf8;base64,<?php echo base64_encode($item->image); ?>" alt="<?= $item->name ?>" />
                <div class="order-item-details">
                    <p><strong>Product:</strong> <?= $item->name ?></p>
                    <p><strong>Quantity:</strong> <?= $item->QTY ?></p>
                    <p><strong>Price:</strong> RM <?= number_format($item->TOTALPRICE, 2); ?></p>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="total-summary">
            <p><label>Subtotal:</label> RM <?= number_format($subtotal, 2); ?></p>
            <p><label>Delivery Charge:</label> RM <?= number_format($deliveryCharge, 2); ?></p>
            <p><label>SST (6%):</label> RM <?= number_format($SST, 2); ?></p>
            <p><label>Discount:</label> RM <?= number_format($discount, 2); ?></p>
            <p><label>Total Amount:</label> RM <?= number_format($totalAmount, 2); ?></p>
        </div>

        <div class="footer">
            <a href="../index.php">Back to Homepage</a>
        </div>
    </div>

</body>

</html>