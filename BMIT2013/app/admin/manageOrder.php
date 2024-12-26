<?php
session_start();
require '../_base.php';
$manageOrder = "active";
include 'sideBar.php';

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
            $courierService = '-';
        } else if ('DECLINECancel') {
            $status = 'Processing';
            $cancelStatus = 'Decline';
            $courierService = 'Pending';
        }

        $orderNumber = req('orderID_cancelStatus');
        $stm = $db->prepare('
        UPDATE orders
        SET STATUS = ?, CANCELSTATUS = ?, COURIERSERVICE = ?
        WHERE order_id = ?
        ');
        $stm->execute([$status, $cancelStatus, $courierService, $orderNumber]);

        if($cancelStatus =='Approved'){
            $orderitemId = req('orderitemID');
           $stm = $db->prepare('
            SELECT ci.*, p.COUNTINSTOCK, p.PRODUCT_ID 
            FROM orderitem AS ci
            JOIN product AS p ON ci.PRODUCT_ID = p.PRODUCT_ID 
            WHERE ci.ORDERITEM_ID = ?
        ');
        $stm->execute([$orderitemId]);
        $r = $stm->fetch();

        $productId = $r->PRODUCT_ID;
        $newCountInStock = $r->COUNTINSTOCK+1;

        $stm = $db->prepare('
        UPDATE product
        SET COUNTINSTOCK = ?
        WHERE PRODUCT_ID = ?
        ');
        $stm->execute([$newCountInStock, $productId]); 
        }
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
$cancelStatus = $_SESSION['filterOrderCancelStatus'] ?? '';
$courierServiceStatus = $_SESSION['filterOrderCourierServiceStatus'] ?? '';
$reviewStatus = $_SESSION['filterOrderReviewStatus'] ?? '';

if (is_get()) {
    $keyword = req('keyword') ?? '';
    $status = req('OrderStatus') ?? 'All';
    $cancelStatus = req('OrderCancelStatus') ?? 'All';
    $courierServiceStatus = req('OrderCourierServiceStatus') ?? 'All';
    $reviewStatus = req('OrderReviewStatus') ?? 'All';
    $date = req('orderDate') ?? '';

    $_SESSION['adminSearch'] = $keyword;
    $_SESSION['filterOrderStatus'] = $status;
    $_SESSION['filterOrderCancelStatus'] = $cancelStatus;
    $_SESSION['filterOrderCourierServiceStatus'] = $courierServiceStatus;
    $_SESSION['filterOrderReviewStatus'] = $reviewStatus;
    $_SESSION['searchDate'] = $date;
}


// // Base query
$query = "SELECT o.*, m.name, r.reviewstatus, oi.* FROM orders AS o ";
$query .= "JOIN member AS m ON o.MEMBER_ID = m.member_id ";
$query .= "JOIN orderitem AS oi ON o.order_id = oi.order_id ";
$query .= "LEFT JOIN (SELECT order_id, MAX(REVIEWSTATUS) as reviewstatus FROM review GROUP BY order_id) AS r ON o.ORDER_ID = r.order_id ";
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
if ($status && $status !== "All") {
    $query .= " AND o.STATUS = ?";
    $params[] = $status;
}

// Add filtering for order cancel status if it exists
if ($cancelStatus && $cancelStatus !== "All") {
    $query .= " AND o.CANCELSTATUS = ?";
    $params[] = $cancelStatus;
}

// Add filtering for order review status if it exists
if ($reviewStatus && $reviewStatus !== "All") {
    $query .= " AND r.REVIEWSTATUS = ?";
    $params[] = $reviewStatus;
}

if ($courierServiceStatus && $courierServiceStatus !== "All") {
    $query .= " AND o.COURIERSERVICE = ?";
    $params[] = $courierServiceStatus;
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
    <link rel="stylesheet" href="../css/manageOrder.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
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
            <div class="filter-container">
                <form method="GET" class="filter-form">
                    <!---- Search Bar -->
                    <div class="filter-field search-bar">
                        <input type="text" name="keyword" placeholder="Enter Order Number or Member Name" value="<?php echo isset($_SESSION['adminSearch']) ? $_SESSION['adminSearch'] : ''; ?>" />
                    </div>
                    <!------ Order Status Filter -->
                    <div class="filter-field">
                        <select id="OrderStatus" name="OrderStatus">
                            <option value="" disabled <?= (!isset($_SESSION['filterOrderStatus'])) ? 'selected' : '' ?>>Select Order Status</option>
                            <option value="All" <?= (isset($_SESSION['filterOrderStatus']) && $_SESSION['filterOrderStatus'] == "All") ? 'selected' : '' ?>>All</option>
                            <?php
                            $orderStatuses = ["Pending", "Processing", "Packing", "Parcel has been delivered", "Order Received"];
                            foreach ($orderStatuses as $status): ?>
                                <option value="<?= htmlspecialchars($status) ?>" <?= (isset($_SESSION['filterOrderStatus']) && $_SESSION['filterOrderStatus'] == $status) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(ucfirst($status)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <!---Order Cancel Status---->
                    <div class="filter-field">
                        <select name="OrderCancelStatus" id="OrderCancelStatus">
                            <option value="" disabled <?= (!isset($_SESSION['filterOrderCancelStatus'])) ? 'selected' : '' ?>>Select Cancel Order Status</option>
                            <option value="All" <?= (!isset($_SESSION['filterOrderCancelStatus']) || $_SESSION['filterOrderCancelStatus'] == "All") ? 'selected' : '' ?>>
                                All
                            </option>
                            <?php
                            $orderCancelStatuses = ["Requested", "Approved", "Decline"];

                            foreach ($orderCancelStatuses as $status): ?>
                                <option value="<?= htmlspecialchars($status) ?>" <?= (isset($_SESSION['filterOrderCancelStatus']) && $_SESSION['filterOrderCancelStatus'] == $status) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(ucfirst($status)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <!-----Courier Service Filter ---->
                    <div class="filter-field">
                        <select name="OrderCourierServiceStatus" id="OrderCourierServiceStatus">
                            <option value="" disabled <?= (!isset($_SESSION['filterOrderCourierServiceStatus'])) ? 'selected' : '' ?>>Select Courier Service Status</option>
                            <option value="All" <?= (!isset($_SESSION['filterOrderCourierServiceStatus']) || $_SESSION['filterOrderCourierServiceStatus'] == "All") ? 'selected' : '' ?>>
                                All
                            </option>
                            <?php
                            $orderCourierServiceStatuses = ["Pending", "J&T", "Ninja Van"];

                            foreach ($orderCourierServiceStatuses as $status): ?>
                                <option value="<?= htmlspecialchars($status) ?>" <?= (isset($_SESSION['filterOrderCourierServiceStatus']) && $_SESSION['filterOrderCourierServiceStatus'] == $status) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(ucfirst($status)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <!-----Review Filter---->
                    <div class="filter-field">
                        <select name="OrderReviewStatus" id="OrderReviewStatus">
                            <option value="" disabled <?= (!isset($_SESSION['filterOrderReviewStatus'])) ? 'selected' : '' ?>>Select Review Status</option>
                            <option value="All" <?= (!isset($_SESSION['filterOrderReviewStatus']) || $_SESSION['filterOrderReviewStatus'] == "All") ? 'selected' : '' ?>>
                                All
                            </option>
                            <?php
                            $orderReviewStatuses = ["Requested", "Approved", "Decline"];

                            foreach ($orderReviewStatuses as $status): ?>
                                <option value="<?= htmlspecialchars($status) ?>" <?= (isset($_SESSION['filterOrderReviewStatus']) && $_SESSION['filterOrderReviewStatus'] == $status) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars(ucfirst($status)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <!-----Date Filter--->
                    <div class="filter-field">
                        <input
                            type="date"
                            name="orderDate"
                            value="<?php echo isset($_SESSION['searchDate']) ? $_SESSION['searchDate'] : ''; ?>">
                    </div>
                    <button type="submit" class="filter-btn">Search</button>
                </form>
            </div>

            <!-- Table Displaying Orders -->
            <div class="table-data">
                <table id="orderTable">

                    <thead>
                        <tr>
                            <th>ORDER NUMBER</th>
                            <th>MEMBER NAME</th>
                            <th>ORDER DATE</th>
                            <?php if (
                                $_SESSION['filterOrderStatus'] == 'All' && $_SESSION['filterOrderStatus'] == 'All'
                                && $_SESSION['filterOrderStatus'] == 'All' && ($_SESSION['filterOrderCancelStatus'] == 'All') &&
                                $_SESSION['filterOrderCourierServiceStatus'] == 'All' && $_SESSION['filterOrderReviewStatus'] == 'All'
                            ): ?>
                                <th>STATUS</th>
                                <th>CANCEL ORDER STATUS</th>
                                <th>COURIER SERVICE</th>
                                <th>REVIEW STATUS</th>
                            <?php endif ?>

                            <?php if ($_SESSION['filterOrderStatus'] != 'All'): ?>
                                <th>STATUS</th>
                                <th>STATUS ACTION</th>
                            <?php endif ?>

                            <?php if ($_SESSION['filterOrderCancelStatus'] != "All"): ?>
                                <th>CANCEL ORDER STATUS</th>
                                <th>CANCEL ORDER ACTION</th>
                            <?php endif ?>

                            <?php if ($_SESSION['filterOrderCourierServiceStatus'] != "All"): ?>
                                <th>COURIER SERVICE</th>
                                <th>COURIER SERVICE ACTION</th>
                            <?php endif ?>

                            <?php if ($_SESSION['filterOrderReviewStatus'] != "All"): ?>
                                <th>REVIEW STATUS</th>
                                <th>REVIEW ACTION</th>
                            <?php endif ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($arr): ?>
                            <?php foreach ($arr as $i): ?>
                                <?php
                                $stm = $db->prepare('
                                    SELECT * FROM review
                                    WHERE order_id = ?
                                                ');
                                $stm->execute([$i->ORDER_ID]);
                                $r = $stm->fetch();
                                ?>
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
                                    <td><?= htmlspecialchars($date); ?></td>
                                    <?php if (
                                        $_SESSION['filterOrderStatus'] == 'All' && $_SESSION['filterOrderStatus'] == 'All'
                                        && $_SESSION['filterOrderStatus'] == 'All' && ($_SESSION['filterOrderCancelStatus'] == 'All') &&
                                        $_SESSION['filterOrderCourierServiceStatus'] == 'All' && $_SESSION['filterOrderReviewStatus'] == 'All'
                                    ): ?>
                                        <td><?= $i->STATUS ?></td>
                                        <?php if ($i->CANCELSTATUS != null): ?>
                                            <td><?= $i->CANCELSTATUS ?></td>
                                        <?php else: ?>
                                            <td>-</td>
                                        <?php endif ?>

                                        <?php if ($i->COURIERSERVICE != null): ?>
                                            <td><?= $i->COURIERSERVICE ?></td>
                                        <?php else: ?>
                                            <td>-</td>
                                        <?php endif ?>

                                        <?php if ($r): ?>
                                            <td><?= $r->REVIEWSTATUS ?></td>
                                        <?php else: ?>
                                            <td>-</td>
                                        <?php endif ?>
                                    <?php endif ?>

                                    <?php if ($_SESSION['filterOrderStatus'] != 'All'): ?>
                                        <td><?= $i->STATUS ?></td>
                                        <td class="action-buttons">
                                            <form method="post">
                                                <input type="hidden" name="orderID_status" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                                <button type="submit" class="button" name="Processing" value="Processing">Processing</button>
                                                <button type="submit" class="button" name="Packing" value="Packing">Packing</button>
                                                <button type="submit" class="button" name="Delivery" value="Delivery">Out of Delivery</button>
                                            </form>
                                        </td>
                                    <?php endif ?>

                                    <?php if ($_SESSION['filterOrderCancelStatus'] != 'All'): ?>
                                        <?php if ($i->CANCELSTATUS != null): ?>
                                            <td><?= $i->CANCELSTATUS ?></td>
                                        <?php else: ?>
                                            <td>-</td>
                                        <?php endif ?>
                                        <?php if ($i->CANCELSTATUS != null && $i->STATUS != 'Order Received'): ?>
                                            <td class="action-buttons">
                                                <form method="post">
                                                    <input type="hidden" name="orderID_cancelStatus" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                                    <input type="hidden" name="orderitemID" value="<?= htmlspecialchars($i->ORDERITEM_ID); ?>" />
                                                    <button type="submit" class="button" name="ApproveCancel" value="ApproveCancel">Approve</button>
                                                    <button type="submit" class="button" name="DeclineCancel" value="DeclineCancel">Decline</button>
                                                </form>
                                            </td>
                                        <?php else: ?>
                                            <td>-</td>
                                        <?php endif ?>
                                    <?php endif ?>

                                    <?php if ($_SESSION['filterOrderCourierServiceStatus'] != 'All'): ?>
                                        <?php if ($i->COURIERSERVICE != null): ?>
                                            <td><?= $i->COURIERSERVICE ?></td>
                                        <?php else: ?>
                                            <td>-</td>
                                        <?php endif ?>
                                        <?php if ($i->CANCELSTATUS == null || $i->CANCELSTATUS == 'Decline'): ?>
                                            <td class="action-buttons">
                                                <form method="post">
                                                    <input type="hidden" name="orderID_COURIERSERVICE"
                                                        value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                                    <button type="submit" class="button" name="J&T" value="J&T">J&T</button>
                                                    <button type="submit" class="button" name="NinjaVan" value="NinjaVan">Ninja Van</button>
                                                </form>
                                            </td>
                                        <?php else: ?>
                                            <td>-</td>
                                        <?php endif ?>
                                    <?php endif ?>

                                    <?php if ($r): ?>
                                        <?php if ($_SESSION['filterOrderReviewStatus'] != 'All'): ?>
                                            <?php if ($r->REVIEWSTATUS != null): ?>
                                                <?php if ($r): ?>
                                                    <td><?= $r->REVIEWSTATUS ?></td>
                                                <?php else: ?>
                                                    <td>-</td>
                                                <?php endif ?>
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
                    <h2>Order Details: <?= $orderItems[0]->ORDER_ID ?></h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Product Image</th>
                                <th>Product Name</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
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
                    <div class="order-summary">
                        <p><strong>Order Total</strong> <?= number_format($i->TOTALAMOUNT, 2); ?></p>
                        <p><strong>Payment Method:</strong> <?= htmlspecialchars($i->PAYMENTMETHOD); ?></p>
                    </div>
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