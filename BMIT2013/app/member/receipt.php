<?php
session_start();
require '../_base.php';
if ($_SESSION['member'] == null) {
    redirect('memberLogin.php');
}

if (!isset($_SESSION['Orders']) || $_SESSION['chk-carts'] == null) {
    redirect('/');
}

// Check if order details exist in session
if (isset($_SESSION['Orders'])) {

    $name = $_SESSION['Orders']['RecipientName'];
    $contact = $_SESSION['Orders']['RecipientContact'];
    $shippingAddress = $_SESSION['Orders']['ShippingAddress'];
    $paymentMethod = $_SESSION['Orders']['paymentMethod'];
    $subtotal = number_format($_SESSION['Orders']['subtotal'], 2);
    $deliveryCharge = number_format($_SESSION['Orders']['shipping'], 2);
    $SST = number_format($_SESSION['Orders']['SST'], 2);
    $discount = number_format($_SESSION['Orders']['discount'], 2);
    $totalAmount = $_SESSION['Orders']['total'];
    $selectedOrderItem = $_SESSION['Orders']['orderItems'];
    $orderID = 'O' . rand(1000, 9999);
    $orderDate = date('Y-m-d H:i:s');
    $memberID = $_SESSION['member']['MEMBER_ID'];

    $stm = $db->prepare('
    SELECT ci.quantity, p.COUNTINSTOCK, p.PRODUCT_ID, p.PRICE, p.PRODUCTSOLD
    FROM cartItem AS ci
    INNER JOIN product AS p ON ci.product_id = p.product_id
    WHERE ci.cartItem_id = ?
    ');

    $stmOrders = $db->prepare('
    INSERT INTO ORDERS
    (ORDER_ID, MEMBER_ID, PAYMENTMETHOD, STATUS, SHIPPINGADDRESS,
    RECIPIENTNAME, RECIPIENTCONTACT, DELIVERYCHARGE,
    SST, SUBTOTAL, DISCOUNT, TOTALAMOUNT, COURIERSERVICE)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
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
                'Pending',
                $shippingAddress,
                $name,
                $contact,
                $deliveryCharge,
                $SST,
                $subtotal,
                $discount,
                $totalAmount,
                'Pending'
            ]
        );

        foreach ($selectedOrderItem as $key => $value) {
            $stm->execute([$value]);

            $result = $stm->fetch();
            $productID = $result->PRODUCT_ID;
            $productPrice = $result->PRICE;
            $quantity = $result->quantity;
            $countInStock = $result->COUNTINSTOCK;
            $productSold = $result->PRODUCTSOLD;

            // Calculate the new count
            $newCountInStock = $countInStock - $quantity;

            // calculate subtotal product
            $subTotal = $productPrice  * $quantity;

            // calculate new Product SOld
            $newProductSold = $productSold + $quantity;

            // Update the Product table
            $stm1 = $db->prepare('
            UPDATE Product
            SET COUNTINSTOCK = ?, PRODUCTSOLD = ?
            WHERE product_id = ?
            ');
            $stm1->execute([$newCountInStock, $newProductSold, $productID]);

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

function uploadImageToFreeImageHost($imageData, $apiKey)
{
    $base64Image = base64_encode($imageData);
    $maxRetries = 10;
    $retryCount = 0;

    while ($retryCount < $maxRetries) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://freeimage.host/api/1/upload'); // FreeImage.host API URL
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, array(
            'key' => $apiKey, // FreeImage.host API key
            'source' => $base64Image, // Base64-encoded image
            'format' => 'json', // Ensure the response is in JSON format
        ));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Disable SSL verification (for testing purposes)
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false); // Disable SSL verification (for testing purposes)
        curl_setopt($ch, CURLOPT_TIMEOUT, 60); // Increase timeout to 60 seconds

        $response = curl_exec($ch);
        if (curl_errno($ch)) {
            error_log('Curl error: ' . curl_error($ch));
            $retryCount++;
            curl_close($ch);
            sleep(1); // Wait for 1 second before retrying
            continue;
        }
        curl_close($ch);

        $responseData = json_decode($response, true);

        if (isset($responseData['image']['url'])) {
            return $responseData['image']['url']; // Return the uploaded image URL
        } else {
            error_log('FreeImage.host API error: ' . json_encode($responseData));
            return false;
        }
    }

    return false;
}


// Compose the email body using heredoc syntax
$body = <<<EOD
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Receipt</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background-color: #f8f9fa; color: #333; }
        .receipt-container { max-width: 900px; margin: 40px auto; background-color: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15); }
        .receipt-header { text-align: center; font-size: 28px; font-weight: bold; margin-bottom: 20px; color: #007bff; }
        .receipt-subheader { text-align: center; font-size: 16px; margin-bottom: 30px; color: #555; }
        .receipt-details { margin-bottom: 30px; border: 1px solid #ddd; padding: 15px; border-radius: 8px; }
        .receipt-details label { font-weight: bold; }
        .receipt-details p { margin: 8px 0; line-height: 1.5; }
        .order-item { display: flex; align-items: center; margin-bottom: 20px; padding: 10px; border: 1px solid #eee; border-radius: 8px; background-color: #f9f9f9; }
        .product-img { width: 120px; height: auto; margin-right: 20px; border-radius: 8px; border: 1px solid #ddd; }
        .order-item-details { flex: 1; }
        .order-item-details p { margin: 5px 0; font-size: 14px; }
        .total-summary p { display: flex; justify-content: space-between; font-size: 16px; margin: 10px 0; }
        .total-summary label { font-weight: bold; width: 200px; }
        .amount { font-weight: normal; text-align: right; }
        .footer { text-align: center; margin-top: 30px; font-size: 14px; color: #666; }
        .footer a { color: #007bff; text-decoration: none; }
        .footer a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="receipt-container">
        <div class="receipt-header">Order Receipt</div>
        <div class="receipt-subheader">Thank you for your order! Below are your order details.</div>
        <div class="receipt-details">
            <p><label>Order ID:</label> {$orderID}</p>
            <p><label>Order Date:</label> {$orderDate}</p>
            <p><label>Recipient:</label> {$name}</p>
            <p><label>Contact:</label> {$contact}</p>
            <p><label>Shipping Address:</label> {$shippingAddress}</p>
            <p><label>Payment Method:</label> {$paymentMethod}</p>
        </div>
EOD;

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

foreach ($arr as $value) {
    $totalPrice = number_format($value->TOTALPRICE, 2);
    $imageUrl = uploadImageToFreeImageHost($value->image, $imgbbApiKey);
    if ($imageUrl) {
        $body .= <<<EOD
        <div class="order-item">
            <img class="product-img" src="{$imageUrl}" alt="{$value->name}" />
            <div class="order-item-details">
                <p><strong>Product:</strong> {$value->name}</p>
                <p><strong>Quantity:</strong> {$value->QTY}</p>
                <p><strong>Price:</strong> RM {$totalPrice}</p>
            </div>
        </div>
EOD;
    } else {
        // Log or handle the error
        error_log("Failed to upload image for product ID: {$value->PRODUCT_ID}");
    }
}

$subtotal = number_format($_SESSION['Orders']['subtotal'], 2);
$deliveryCharge = number_format($_SESSION['Orders']['shipping'], 2);
$SST = number_format($_SESSION['Orders']['SST'], 2);
$discount = number_format($_SESSION['Orders']['discount'], 2);
$totalAmount = number_format($_SESSION['Orders']['total'], 2);

$body .= <<<EOD
        <div class="total-summary">
            <p><label>Subtotal:</label> RM {$subtotal}</p>
            <p><label>Delivery Charge:</label> RM {$deliveryCharge}</p>
            <p><label>SST (6%):</label> RM {$SST}</p>
            <p><label>Discount:</label> RM {$discount}</p>
            <p><label>Total Amount:</label> RM {$totalAmount}</p>
        </div>
    </div>
</body>
</html>
EOD;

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

unset($_SESSION['recipientName']);
unset($_SESSION['recipientContact']);
unset($_SESSION['recipientAddress']);
unset($_SESSION['voucherCode']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/receipt.css">
    <title>Order Receipt</title>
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