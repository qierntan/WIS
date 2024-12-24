<?php
session_start();
require '../_base.php';
$manageOrder = "active";
include 'sideBar.php';

// Handle POST request for updating order status
if (is_post()) {
    if (post('orderID_COURIERSERVICE')) {
        if (post('J&T')) {
            $courierService = 'J&T';
        } else if (post('NinjaVan')) {
            $courierService = 'Ninja Van';
        }

        $orderNumber = req('orderID_COURIERSERVICE');
        $stm = $db->prepare('
        UPDATE orders
        SET COURIERSERVICE = ?
        WHERE order_id = ?
        ');
        $stm->execute([$courierService, $orderNumber]);
    }

    if (post('orderID_ReviewStatus')) {
        if (post('ApproveReview')) {
            $reviewStatus = 'Approved';
        } else if (post('DeclineReview')) {
            $reviewStatus = 'Decline';
        }

        $orderNumber = req('orderID_ReviewStatus');
        $stm = $db->prepare('
        UPDATE review
        SET REVIEWSTATUS = ?
        WHERE order_id = ?
        ');
        $stm->execute([$reviewStatus, $orderNumber]);
    }

    if (post('orderID_cancelStatus')) {
        if (post('ApproveCancel')) {
            $status = '-';
            $cancelStatus = 'Approved';
        } else if ('DECLINECancel') {
            $status = 'Processing';
            $cancelStatus = 'Decline';
        }

        $orderNumber = req('orderID_cancelStatus');
        $stm = $db->prepare('
        UPDATE orders
        SET STATUS = ?, CANCELSTATUS = ?
        WHERE order_id = ?
        ');
        $stm->execute([$status, $cancelStatus, $orderNumber]);
    }

    if (post('orderID_status')) {
        if (post('Processing')) {
            $status = 'Processing';
        } else if (post('Packing')) {
            $status = 'Packing';
        } else if (post('Delivery')) {
            $status = 'Parcel has been delivered';
        }

        $orderNumber = req('orderID_status');
        $stm = $db->prepare('
        UPDATE orders
        SET STATUS = ?
        WHERE order_id = ?
        ');
        $stm->execute([$status, $orderNumber]);
    }

    if ((post('orderNumber'))) {
        $orderNumber = req('orderNumber');

        // Fetch order items using the order number
        $stm = $db->prepare('
        SELECT i.*, p.name, pi.image, o.*
        FROM orderitem AS i
        INNER JOIN product AS p ON i.product_ID = p.product_id
        INNER JOIN orders AS o ON i.order_id = o.ORDER_ID
        INNER JOIN productimage AS pi ON i.product_id = pi.product_id
        WHERE i.order_id = ? AND pi.sequence = "head"
    ');
        $stm->execute([$orderNumber]);
        $orderItems = $stm->fetchAll();
    }
}

$keyword = $_SESSION['adminSearch'] ?? '';
$date = $_SESSION['searchDate'] ?? '';  
$status = $_SESSION['filterOrderStatus'] ?? '';

// Handle GET request and update session variables
if (is_get()) {
    $keyword = req('keyword') ?? '';
    $status = req('OrderStatus') ?? 'All';  // Default to "All"
    $date = req('orderDate') ?? '';

    $_SESSION['adminSearch'] = $keyword;
    $_SESSION['filterOrderStatus'] = $status;
    $_SESSION['searchDate'] = $date;  // Fixed the typo
}


// // Base query
$query = "SELECT o.*, m.name FROM orders AS o ";
$query .= "JOIN member AS m ON o.MEMBER_ID = m.member_id ";
$query .= "WHERE 1";

// Initialize the $params array
$params = [];

// Add filtering for keyword if it exists
if ($keyword) {
    $query .= " AND (o.ORDER_ID LIKE ? OR m.name LIKE ?)";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}

// Add filtering for order status if it exists
if ($status && $status !== "All") {  // "All" should fetch all statuses
    $query .= " AND o.STATUS = ?"; // Specify the table alias for STATUS
    $params[] = $status;
}

// Add filtering for order date if it exists
if ($date) {
    // For DATETIME format in the database
    $query .= " AND DATE(o.ORDERDATE) = ?";

    $params[] = $date;  // Assuming date is in format "YYYY-MM-DD"
}

$query .= " ORDER BY o.ORDERDATE DESC";

// Prepare and execute the query
$stm = $db->prepare($query);
$stm->execute($params);

//Fetch the results
$arr = $stm->fetchAll();

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Order Status</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <style>
        a {
            text-decoration: none;
            color: blue;
        }

        a:active {
            color: darkblue;
        }

        /* CONTENT */
        #content {
            position: relative;
            width: calc(100% - 280px);
            left: 280px;
            transition: .3s ease;
        }

        /* MAIN */
        #content main {
            width: 100%;
            padding: 36px 24px;
            max-height: calc(100vh - 56px);
            overflow-y: auto;
        }

        #content main .head-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            grid-gap: 16px;
            flex-wrap: wrap;
        }

        #content main .head-title .left h1 {
            font-size: 36px;
            font-weight: 600;
            margin-bottom: 10px;
            color: black;
        }

        #content main .head-title .left .breadcrumb {
            display: flex;
            align-items: center;
            grid-gap: 16px;
        }

        #content main .head-title .left .breadcrumb li {
            color: black;
        }

        #content main .head-title .left .breadcrumb li a {
            color: black;
            pointer-events: none;
        }

        #content main .head-title .left .breadcrumb li a.active {
            color: blue;
            pointer-events: unset;
        }

        h1 {
            text-align: center;
            color: #333;
        }

        /* Table Design */
        table {
            width: 100%;
            margin-top: 20px;
            margin-bottom: 50px;
            border-collapse: collapse;
            font-family: Arial, sans-serif;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
            white-space: nowrap;
            border-bottom: 1px solid #ddd;
        }

        th {
            color: #333;
            font-weight: bold;
        }


        td {
            color: #333;
            font-size: 14px;
        }

        .action-buttons {
            display: flex;
            justify-content: space-between;
            width: 100%;
            gap: 10px;
        }

        .action-buttons button {
            flex-grow: 1;
            padding: 8px 15px;
            background-color: #007bff;
            color: white;
            text-align: center;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            transition: background-color 0.3s, transform 0.3s;
            border: none;
            cursor: pointer;
        }

        .action-buttons button:hover {
            background-color: #0056b3;
            transform: scale(1.05);
        }

        .action-buttons button:last-child {
            flex-grow: 0;
            padding: 8px 15px;
        }

        .search-container {
            margin-top: 20px;
            margin-left: auto;
            width: 300px;
        }

        #orderSearch {
            width: 100%;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
            box-sizing: border-box;
        }

        .product-img {
            width: 80px;
            height: auto;
            margin-right: 20px;
            vertical-align: middle;
        }

        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-content {
            background-color: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            text-align: center;
            max-width: 700px;
            width: 100%;
            overflow-y: auto;
            max-height: 80vh;
        }


        .close {
            position: absolute;
            top: 10px;
            right: 10px;
            cursor: pointer;
        }

        .checkout-btn {
            border: none;
            background: none;
            color: black;
            font-weight: bold;
            text-decoration: none;
            font-size: 16px;
            cursor: pointer;
        }

        .checkout-btn:hover {
            color: blue;
            text-decoration: underline;
        }
    </style>
</head>

<body style="background-color: #EEEEEE">

    <section id="content">
        <main>
            <div class="head-title">
                <div class="left">
                    <h1>Manage Order Status</h1>
                    <ul class="breadcrumb">
                        <li>
                            <a href="index.html">Dashboard</a>
                        </li>
                        <li><i class='bx bx-chevron-right'></i></li>
                        <li>
                            <a class="active" href="#">Order</a>
                        </li>
                    </ul>
                </div>

            </div>

            <!-- Search and Filter Form -->
            <form method="GET">
                <input type="text" name="keyword" placeholder="Search by Order ID, Member Name"
                    value="<?php echo isset($_SESSION['adminSearch']) ? $_SESSION['adminSearch'] :  '' ?>">
                <select name="OrderStatus">
                    <option value="All" <?= (!isset($_SESSION['filterOrderStatus']) || $_SESSION['filterOrderStatus'] == "All") ? 'selected' : '' ?>>
                        All
                    </option>
                    <?php
                    $orderStatuses = ["Pending", "Processing", "Packing", "Parcel has been delivered", "Order Received"];

                    foreach ($orderStatuses as $status): ?>
                        <option value="<?= htmlspecialchars($status) ?>" <?= (isset($_SESSION['filterOrderStatus']) && $_SESSION['filterOrderStatus'] == $status) ? 'selected' : '' ?>>
                            <?= htmlspecialchars(ucfirst($status)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>


                <input type="date" name="orderDate" value="<?php echo isset($_SESSION['searchDate']) ? $_SESSION['searchDate'] : '' ?>">
                <button type="submit">Search</button>
            </form>


            <!-- Table Displaying Orders -->
            <div class="table-data">
                <table id="orderTable">
                    <thead>
                        <tr>
                            <th>ORDER NUMBER</th>
                            <th>MEMBER Name</th>
                            <th>TOTAL AMOUNT</th>
                            <th>PAYMENT METHOD</th>
                            <th>ORDER DATE</th>
                            <th>STATUS</th>
                            <th>STATUS ACTION</th>
                            <th>CANCEL ORDER STATUS</th>
                            <th>CANCEL ORDER ACTION</th>
                            <th>COURIER SERVICE</th>
                            <th>COURIER SERVICE ACTION</th>
                            <th>REVIEW STATUS</th>
                            <th>REVIEW ACTION</th>

                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($arr): ?>
                            <?php foreach ($arr as $i): ?>
                                <?php $dateObj = new DateTime($i->ORDERDATE);
                                $date = $dateObj->format('Y-m-d'); ?>
                                <tr>
                                    <td class="order-number">
                                        <form method="POST">
                                            <input type="hidden" name="orderNumber" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                            <button type="submit" class="checkout-btn" title="View Order" style="margin-left: 16px;"><?= $i->ORDER_ID ?></button>
                                        </form>
                                    </td>

                                    <td><?= $i->name ?></td>
                                    <td><?= $i->TOTALAMOUNT ?></td>
                                    <td><?= $i->PAYMENTMETHOD ?></td>
                                    <td><?= htmlspecialchars($date); ?></td>
                                    <td><?= $i->STATUS ?></td>
                                    <?php if (
                                        $i->STATUS != 'Order Received' && $i->CANCELSTATUS != 'Approved'
                                        && $i->CANCELSTATUS != 'Requested'
                                    ): ?>
                                        <td class="action-buttons">
                                            <form method="post">
                                                <input type="hidden" name="orderID_status" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                                <button type="submit" class="button" name="Processing" value="Processing">Processing</button>
                                                <button type="submit" class="button" name="Packing" value="Packing">Packing</button>
                                                <button type="submit" class="button" name="Delivery" value="Delivery">Out of Delivery</button>
                                            </form>
                                        </td>
                                    <?php else: ?>
                                        <td>-</td>
                                    <?php endif ?>
                                    <?php if ($i->CANCELSTATUS != null): ?>
                                        <td><?= $i->CANCELSTATUS ?></td>
                                    <?php else: ?>
                                        <td>-</td>
                                    <?php endif ?>
                                    <?php if ($i->CANCELSTATUS != null && $i->STATUS != 'Order Received'): ?>
                                        <td class="action-buttons">
                                            <form method="post">
                                                <input type="hidden" name="orderID_cancelStatus" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                                <button type="submit" class="button" name="ApproveCancel" value="ApproveCancel">Approve</button>
                                                <button type="submit" class="button" name="DeclineCancel" value="DeclineCancel">Decline</button>
                                            </form>
                                        </td>
                                    <?php else: ?>
                                        <td>-</td>
                                    <?php endif ?>

                                    <?php if ($i->COURIERSERVICE != null): ?>
                                        <td><?= $i->COURIERSERVICE ?></td>
                                    <?php else: ?>
                                        <td>-</td>
                                    <?php endif ?>

                                    <?php if ($i->CANCELSTATUS == null || $i->CANCELSTATUS == 'Decline'): ?>
                                        <td class="action-buttons">
                                            <form method="post">
                                                <input type="hidden" name="orderID_COURIERSERVICE" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                                <button type="submit" class="button" name="J&T" value="J&T">J&T</button>
                                                <button type="submit" class="button" name="NinjaVan" value="NinjaVan">Ninja Van</button>
                                            </form>
                                        </td>
                                    <?php else: ?>
                                        <td>-</td>
                                    <?php endif ?>


                                    <?php
                                    $stm = $db->prepare('
                                    SELECT * FROM review
                                    WHERE order_id = ?
                                                ');
                                    $stm->execute([$i->ORDER_ID]);
                                    $r = $stm->fetch();
                                    ?>
                                    <?php if ($r): ?>
                                        <td><?= $r->REVIEWSTATUS ?></td>
                                    <?php else: ?>
                                        <td>-</td>
                                    <?php endif ?>
                                    <?php if ($r): ?>
                                        <?php if ($r->REVIEWSTATUS != null): ?>
                                            <?php if ($i->CANCELSTATUS != 'Approved' && $i->STATUS == 'Order Received'): ?>
                                                <td class="action-buttons">
                                                    <form method="post">
                                                        <input type="hidden" name="orderID_ReviewStatus" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                                        <button type="submit" class="button" name="ApproveReview" value="Processing">Approve</button>
                                                        <button type="submit" class="button" name="DeclineReview" value="Packing">Decline</button>
                                                    </form>
                                                </td>
                                            <?php else: ?>
                                                <td>-</td>
                                            <?php endif ?>
                                        <?php endif ?>
                                    <?php else: ?>
                                        <td>-</td>
                                    <?php endif ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr id="search-wrong">
                                <td colspan="11">No Orders Found</td>
                            </tr>
                        <?php endif; ?>



                    </tbody>
                </table>
            </div>

            <!-------Order Details Model -->
            <div id="orderDetailsModal" class="modal" style="display: none;">
                <div class="modal-content">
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
        </main>
    </section>


    <script>
        // Show the modal when order data is available
        <?php if (isset($orderItems)): ?>
            document.getElementById('orderDetailsModal').style.display = 'flex';

        <?php endif; ?>

        // Close the modal when clicking the background (order-modal)
        $('#orderDetailsModal').on('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Close the modal function
        function closeModal() {
            document.getElementById('orderDetailsModal').style.display = 'none';
        }
    </script>
</body>

</html>