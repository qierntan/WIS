<?php
require '../_base.php';
require '../lib/dompdf/vendor/autoload.php'; 
// Start a session to access order details
session_start();
if ($_SESSION['member'] == null) {
    redirect('memberLogin.php');
}

use Dompdf\Dompdf;



if (!isset($_SESSION['Orders'])) {
    echo "No order details available.";
    exit;
}

// Retrieve order details from the session
$orderID = $_SESSION['Orders']['orderID'];
$orderDate = $_SESSION['Orders']['orderDate'];
$name = $_SESSION['Orders']['RecipientName'];
$contact = $_SESSION['Orders']['RecipientContact'];
$shippingAddress = $_SESSION['Orders']['ShippingAddress'];
$paymentMethod = $_SESSION['Orders']['paymentMethod'];
$subtotal = $_SESSION['Orders']['subtotal'];
$deliveryCharge = $_SESSION['Orders']['shipping'];
$SST = $_SESSION['Orders']['SST'];
$discount = $_SESSION['Orders']['discount'];
$totalAmount = $_SESSION['Orders']['total'];

// Fetch order items from the database
$stm = $db->prepare('
    SELECT i.*, p.name, pi.image
    FROM orderitem AS i
    INNER JOIN product AS p ON i.product_ID = p.product_id
    INNER JOIN productimage AS pi ON i.product_id = pi.product_id
    WHERE i.order_id = ? AND pi.sequence = "head"
');
$stm->execute([$orderID]);
$orderItems = $stm->fetchAll();

// Generate the HTML for the receipt
$html = '
<!DOCTYPE html>
<html lang="en">
<head>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .receipt-container { margin: 0 auto; width: 80%; }
        .header { text-align: center; margin-bottom: 20px; }
        .details { margin-bottom: 20px; }
        .details p { margin: 5px 0; }
        .items { margin-bottom: 20px; border: 1px solid #ddd; padding: 10px; }
        .items p { margin: 5px 0; }
        .total { font-weight: bold; }
        .product-img {
            width: 120px;
            height: auto;
            margin-right: 20px;
            border-radius: 8px;
            border: 1px solid #ddd;
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <div class="header">
            <h2>Order Receipt</h2>
        </div>
        <div class="details">
            <p>Order ID: ' . $orderID . '</p>
            <p>Order Date: ' . $orderDate . '</p>
            <p>Recipient: ' . $name . '</p>
            <p>Contact: ' . $contact . '</p>
            <p>Shipping Address: ' . $shippingAddress . '</p>
            <p>Payment Method: ' . $paymentMethod . '</p>
        </div>
        <div class="items">
';

// Add order items
foreach ($orderItems as $item) {
    $html .= '
        <div>
            <img class="product-img" src="data:image/jpg;charset=utf8;base64,' . base64_encode($item->image) . '" alt="' . htmlspecialchars($item->name) . '" />
            <p>Product: ' . htmlspecialchars($item->name) . '</p>
            <p>Quantity: ' . $item->QTY . '</p>
            <p>Price: RM ' . number_format($item->TOTALPRICE, 2) . '</p>
        </div>
        <hr>
    ';
}


$html .= '
        </div>
        <div class="total">
            <p>Subtotal: RM ' . number_format($subtotal, 2) . '</p>
            <p>Delivery Charge: RM ' . number_format($deliveryCharge, 2) . '</p>
            <p>SST (6%): RM ' . number_format($SST, 2) . '</p>
            <p>Discount: RM ' . number_format($discount, 2) . '</p>
            <p>Total Amount: RM ' . number_format($totalAmount, 2) . '</p>
        </div>
    </div>
</body>
</html>
';

// Create a Dompdf instance
$dompdf = new Dompdf();
$dompdf->loadHtml($html);

// Set paper size and orientation
$dompdf->setPaper('A4', 'portrait');

// Render the HTML as PDF
$dompdf->render();

// Stream the PDF to the browser
$dompdf->stream("Order_Receipt_$orderID.pdf", ["Attachment" => true]);
?>
