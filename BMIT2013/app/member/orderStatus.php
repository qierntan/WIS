<?php
require '../_base.php';
$_title = 'Order Status Page';
include '../_head.php';
?>

<?php
if (is_post()) {
    if (isset($_POST['orderNumber'])) {
        $orderNumber = req('orderNumber');

        // Fetch order items using the order number
        $stm = $db->prepare('
        SELECT i.*, p.name, p.image, o.*
        FROM orderitem AS i
        INNER JOIN product AS p ON i.product_ID = p.product_id
        INNER JOIN orders AS o ON i.order_id = o.ORDER_ID
        WHERE i.order_id = ?
    ');
        $stm->execute([$orderNumber]);
        $orderItems = $stm->fetchAll();
    }

    if(isset($_POST['cancel'])){
        $orderNumber = req('orderNum');
        $stm = $db->prepare('
        UPDATE orders
        SET STATUS = "Requested Cancel"
        WHERE order_id = ?
    ');
        $stm->execute([$orderNumber]);
    }
}
?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Status</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f5f5;
            display: flex;
            flex-direction: column;
        }

        h1 {
            text-align: center;
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            margin-bottom: 100px;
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

        .custom-breadcrumb {
            text-align: center;
            font-size: 14px;
            color: black;
            margin-bottom: 0px;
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

        .search-container {
            display: flex;
            align-items: center;
            width: 250px;
            margin-left: auto;
            padding: 0px;
            border-radius: 5px;
        }

        .search-container .form-label {
            margin-right: 10px;
        }

        .order-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .order-modal-content {
            background-color: white;
            padding: 20px;
            border-radius: 5px;
            width: 80%;
            max-width: 600px;
            overflow-y: auto;
        }

        .close-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 20px;
            font-weight: bold;
            cursor: pointer;
        }

        .product-img {
            width: 80px;
            height: auto;
            margin-right: 20px;
            vertical-align: middle;
        }
    </style>
</head>

<body>

    <div class="container">
        <h1>Order Status</h1>

        <div class="custom-breadcrumb">
            Home / Order Status
        </div>

        <!-- Search Bar -->
        <div class="mb-3 search-container">
            <label for="orderSearch" class="form-label">Search: </label>
            <input type="text" class="form-control" id="orderSearch" placeholder="Enter Order Number">
        </div>

        <table id="orderTable">
            <thead>
                <tr>
                    <th>Order Number</th>
                    <th>Total Price</th>
                    <th>PAYMENT METHOD</th>
                    <th>ORDER DATE</th>
                    <th>STATUS</th>
                    <th>Details</th>
                    <th>Action</th>
                    <th></th>
                </tr>
            </thead>

            <tbody>
                <?php
                $stm = $db->prepare('
        SELECT * FROM orders
        WHERE member_id = ?
        ORDER BY orderdate DESC
    ');
                $memberId = $_SESSION['member']['MEMBER_ID'];
                $stm->execute([$memberId]);
                $arr = $stm->fetchAll();
                ?>

                <?php if ($arr): ?>
                    <?php foreach ($arr as $i) : ?>
                        <?php

                        $dateObj = new DateTime($i->ORDERDATE);
                        $date = $dateObj->format('Y-m-d');
                        ?>
                        <tr>
                            <td class="order-number"><?= htmlspecialchars($i->ORDER_ID); ?></td>
                            <td><?= number_format($i->TOTALAMOUNT, 2); ?></td>
                            <td><?= htmlspecialchars($i->PAYMENTMETHOD); ?></td>
                            <td><?= htmlspecialchars($date); ?></td>
                            <td><?= htmlspecialchars($i->STATUS); ?></td>
                            <form method="POST">
                                <td>
                                    <input type="hidden" name="orderNumber" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                    <button type="submit" class="checkout-btn" title="View Order" style="margin-left: 16px;">&#8505;</button>
                                </td>
                            </form>
                            <?php if ($i->STATUS === 'Pending'): ?>
                                <form method="post" onsubmit="return confirmCancel()">
                                <input type="hidden" name="orderNum" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                    <td><button type="submit" name="cancel" value="cancel">Cancel</button></td>
                                </form>
                            <?php elseif ($i->STATUS === 'Order Received'): ?>
                                <td>Review </td>
                            <?php else: ?>
                                <td style="padding-left: 38px;">-</td>

                            <?php endif; ?>

                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">No orders yet</td>
                    </tr>
                <?php endif; ?>
                <tr hidden="true" id="search-wrong">
                    <td colspan="6">No Orders Found</td>
                </tr>
            </tbody>


        </table>

        <div id="orderModal" class="order-modal" style="display: none;">
            <div class="order-modal-content">
                <span class="close-btn" onclick="closeModal()">&times;</span>
                <h2>Order Details</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Product Image</th>
                            <th>Product Name</th>
                            <th>Quantity</th>
                            <th>Total Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (isset($orderItems)): ?>
                            <?php foreach ($orderItems as $item): ?>
                                <tr>
                                    <td><img class="product-img" src="data:image/jpg;charset=utf8;base64,<?= base64_encode($item->image); ?>" alt="<?= htmlspecialchars($item->name); ?>" /></td>
                                    <td><?= htmlspecialchars($item->name); ?></td>
                                    <td><?= htmlspecialchars($item->QTY); ?></td>
                                    <td><?= number_format($item->TOTALPRICE, 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>


    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        $(document).ready(function() {

            $('#orderSearch').on('input', function() {
                var searchText = $(this).val().toUpperCase().trim();
                var found = false;

                $('#orderTable tbody tr').each(function() {
                    var orderNumber = $(this).find('.order-number').text().toUpperCase();

                    if (orderNumber.includes(searchText)) {
                        $(this).show();
                        found = true;
                    } else {
                        $(this).hide();
                    }
                });

                if (!found && searchText !== '') {
                    $('#search-wrong').attr('hidden', false).show();
                } else {
                    if (searchText === '') {
                        $('#search-wrong').attr('hidden', true).show();
                        $('#orderTable tbody tr').show();
                    }
                }
            });

            // Show the modal when order data is available
            <?php if (isset($orderItems)): ?>
                document.getElementById('orderModal').style.display = 'flex';
            <?php endif; ?>

            // Close the modal when clicking the background (order-modal)
            $('#orderModal').on('click', function(e) {
                if (e.target === this) {
                    closeModal();
                }
            });

            // Close the modal
            function closeModal() {
                document.getElementById('orderModal').style.display = 'none';
            }

            
        });
        function confirmCancel() {
            var confirmed = window.confirm("Are you sure you want to cancel this order?");
            return confirmed;
        }
    </script>


    <?php include '../_foot.php'; ?>


</body>

</html>