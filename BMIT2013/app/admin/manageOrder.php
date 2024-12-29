<?php
session_start();
require '../_base.php';
if ($_SESSION['admin'] == null) {
    redirect('adminLogin.php');
}
$manageOrder = "active";
include 'sideBar.php';

$_SESSION['ordersId'] = [];
if (is_post()) {
    // UPDATE SELECTED ORDER Review STATUS
    if (isset($_POST['updateReviewStatus'])) {
        if (!empty($_POST['orderChkBox'])) {
            if (post('order_review_status') != null) {
                $selectedOrder = $_POST['orderChkBox'] ?? [];
                if (!empty($selectedOrder)) {
                    $placeholders = implode(',', array_fill(0, count($selectedOrder), '?'));
                    $stm = $db->prepare("
                    UPDATE review
                    SET REVIEWSTATUS = ?
                    WHERE order_id IN ($placeholders)");
                    $stm->execute(array_merge([post('order_review_status')], $selectedOrder));
                    redirect();
                }
            } else {
                echo "<script>
                    alert('Please select a Review status');
                    window.location.href = window.location.href;
                  </script>";
                exit();
            }
        } else {
            echo "<script>
            alert('Please select an order');
            window.location.href = window.location.href;
          </script>";
            exit();
        }
    }
    // UPDATE SELECTED ORDER Courier Service STATUS
    if (isset($_POST['updateCourierService'])) {
        if (!empty($_POST['orderChkBox'])) {
            if (post('order_courierService_status') != null) {
                $selectedOrder = $_POST['orderChkBox'] ?? [];
                if (!empty($selectedOrder)) {
                    $placeholders = implode(',', array_fill(0, count($selectedOrder), '?'));
                    $stm = $db->prepare("
                    UPDATE orders
                    SET COURIERSERVICE = ?
                    WHERE order_id IN ($placeholders)");
                    $stm->execute(array_merge([post('order_courierService_status')], $selectedOrder));
                    redirect();
                }
            } else {
                echo "<script>
                    alert('Please select a Courier Service status');
                    window.location.href = window.location.href;
                  </script>";
                exit();
            }
        } else {
            echo "<script>
            alert('Please select an order');
            window.location.href = window.location.href;
          </script>";
            exit();
        }
    }
    // UPDATE SELECTED ORDER Cancel STATUS
    if (isset($_POST['updateCancelStatus'])) {
        if (!empty($_POST['orderChkBox'])) {
            if (post('order_cancel_status') != null) {
                $selectedOrder = $_POST['orderChkBox'] ?? [];
                if (!empty($selectedOrder)) {
                    $placeholders = implode(',', array_fill(0, count($selectedOrder), '?'));
                    // Find Product 
                    $stm = $db->prepare("
                    SELECT oi.*, o.*, p.*
                    FROM ORDERITEM AS oi
                    JOIN ORDERS AS o ON o.order_id = oi.order_id
                    JOIN PRODUCT AS p ON oi.product_id = p.product_id
                    WHERE o.order_id IN ($placeholders)
                    ");
                    $stm->execute($selectedOrder); // Execute the query with the selected orders
                    $arrayOrderItem = $stm->fetchAll();
                    if (post('order_cancel_status') == 'Approved') {
                        $status = '-';
                        $courierService = '-';
                    } else {
                        $status = 'Processing';
                        $courierService = 'Pending';
                    }
                    // Update Orders
                    $stm = $db->prepare("
                    UPDATE orders
                    SET STATUS = ?, CANCELSTATUS = ?, COURIERSERVICE = ?
                    WHERE order_id IN ($placeholders)");
                    $stm->execute(array_merge(
                        [$status, post('order_cancel_status'), $courierService],
                        $selectedOrder
                    ));

                    // Update Product Stock
                    foreach ($arrayOrderItem as $item) {
                        if ($item->CANCELSTATUS == 'Requested') {
                            if (post('order_cancel_status') == 'Approved') {
                                $itemId = $item->PRODUCT_ID;
                                $newCountInStock = $item->COUNTINSTOCK + $item->QTY;
                                $stm = $db->prepare('
                                UPDATE product
                                SET COUNTINSTOCK = ?
                                WHERE PRODUCT_ID = ?
                                ');
                                $stm->execute([$newCountInStock, $itemId]);
                            } elseif (post('order_cancel_status') == 'Decline') {
                                redirect();
                            }
                        } else {
                            $itemId = $item->PRODUCT_ID;
                            $orderCancelStatus = $item->CANCELSTATUS;
                            if ($orderCancelStatus == 'Decline') {
                                $newCountInStock = $item->COUNTINSTOCK + $item->QTY;
                            } elseif ($orderCancelStatus == 'Approved') {
                                $newCountInStock = $item->COUNTINSTOCK - $item->QTY;
                            }
                            $stm = $db->prepare('
                            UPDATE product
                            SET COUNTINSTOCK = ?
                            WHERE PRODUCT_ID = ?
                            ');
                            $stm->execute([$newCountInStock, $itemId]);
                        }
                    }
                    redirect();
                }
            } else {
                echo "<script>
                    alert('Please select a cancel status');
                    window.location.href = window.location.href;
                  </script>";
                exit();
            }
        } else {
            echo "<script>
            alert('Please select an order');
            window.location.href = window.location.href;
          </script>";
            exit();
        }
    }
    // UPDATE SELECTED ORDER STATUS
    if (isset($_POST['updateStatus'])) {
        if (!empty($_POST['orderChkBox'])) {
            if (post('order_status') != null) {
                $selectedOrder = $_POST['orderChkBox'] ?? [];
                if (!empty($selectedOrder)) {
                    $placeholders = implode(',', array_fill(0, count($selectedOrder), '?'));
                    $stm = $db->prepare("
            UPDATE orders
            SET STATUS = ?
            WHERE order_id IN ($placeholders)");
                    $stm->execute(array_merge([post('order_status')], $selectedOrder));
                    redirect();
                }
            } else {
                echo "<script>
                    alert('Please select a status');
                    window.location.href = window.location.href;
                  </script>";
                exit();
            }
        } else {
            echo "<script>
            alert('Please select an order');
            window.location.href = window.location.href;
          </script>";
            exit();
        }
    }

    if (isset($_POST['deleteSelected'])) {
        $selectedOrder = $_POST['orderChkBox'] ?? [];
        if (!empty($selectedOrder)) {
            $placeholders = implode(',', array_fill(0, count($selectedOrder), '?'));
            $stm = $db->prepare("
            UPDATE orders
            SET STATUS = 'Deleted'
            WHERE order_id IN ($placeholders)");
            $stm->execute($selectedOrder);
            redirect();
        }
    }

    if (req('deleteId') != null) {
        $orderId = req('deleteId');
        $stm = $db->prepare('
        UPDATE orders 
        SET STATUS = "Deleted"
        WHERE order_id = ?');
        $stm->execute([$orderId]);
        redirect();
    }
    if (post('orderID_ReviewStatus')) {
        $orderNumber = req('orderID_ReviewStatus');
        if (post('viewReview')) {
            $_SESSION['viewReviewOrderId'] = $orderNumber;
        } else {
            if (post('ApproveReview')) {
                $reviewStatus = 'Approved';
            } else if (post('DeclineReview')) {
                $reviewStatus = 'Decline';
            }
            $stm = $db->prepare('
            UPDATE review
            SET REVIEWSTATUS = ?
            WHERE order_id = ?
            ');
            $stm->execute([$reviewStatus, $orderNumber]);
        }
    }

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

    if (post('orderID_cancelStatus')) {

        $orderId = req('orderID_cancelStatus');
        $stm = $db->prepare('
        SELECT oi.*, o.*, p.*
        FROM ORDERITEM AS oi
        JOIN ORDERS AS o ON o.order_id = oi.order_id
        JOIN PRODUCT AS p ON oi.product_id = p.product_id
        WHERE o.order_id = ?
        ');
        $stm->execute([$orderId]);
        $arrayOrderItem = $stm->fetchAll();


        if (post('ApproveCancel')) {
            $status = '-';
            $cancelStatus = 'Approved';
            $courierService = '-';
        } else {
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

        // if pass in is approved and database is not approved
        if ($cancelStatus == 'Approved' && $arrayOrderItem[0]->CANCELSTATUS != 'Approved') {
            foreach ($arrayOrderItem as $item) {
                $itemId = $item->PRODUCT_ID;
                $newCountInStock = $item->COUNTINSTOCK + $item->QTY;
                $stm = $db->prepare('
                    UPDATE product
                    SET COUNTINSTOCK = ?
                    WHERE PRODUCT_ID = ?
                    ');
                $stm->execute([$newCountInStock, $itemId]);
            }
        }

        // if pass in is decline and database is not decline
        if ($arrayOrderItem[0]->CANCELSTATUS != 'Requested') {
            if ($cancelStatus == 'Decline' && $arrayOrderItem[0]->CANCELSTATUS != 'Decline') {
                foreach ($arrayOrderItem as $item) {
                    $itemId = $item->PRODUCT_ID;
                    $newCountInStock = $item->COUNTINSTOCK - $item->QTY;
                    $stm = $db->prepare('
                    UPDATE product
                    SET COUNTINSTOCK = ?
                    WHERE PRODUCT_ID = ?
                    ');
                    $stm->execute([$newCountInStock, $itemId]);
                }
            }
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
        $orderNumber = $_POST['orderNumber'];
        $_SESSION['ordersId'] = $orderNumber;
    }
}

// Set records per page
$recordsPerPage = 5;

// Determine the current page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;

// Calculate the offset
$offset = ($page - 1) * $recordsPerPage;

// Default sorting
$defaultSortColumn = 'o.ORDERDATE';
$defaultSortOrder = 'desc';

$sortColumn = isset($_GET['sort']) ? $_GET['sort'] : $defaultSortColumn;
$sortOrder = isset($_GET['order']) ? $_GET['order'] : $defaultSortOrder;

// Validate sorting parameters
if (!in_array($sortColumn, ['o.ORDERDATE', 'o.ORDER_ID', 'm.name', 'o.STATUS', 'o.CANCELSTATUS', 'o.COURIERSERVICE', 'r.REVIEWSTATUS'])) {
    $sortColumn = $defaultSortColumn;
}

if (!in_array($sortOrder, ['asc', 'desc'])) {
    $sortOrder = $defaultSortOrder;
}

// Fetch filter criteria from session or defaults
$keyword = $_SESSION['adminSearch'] ?? '';
$date = $_SESSION['searchDate'] ?? '';
$status = $_SESSION['filterOrderStatus'] ?? 'All';
$cancelStatus = $_SESSION['filterOrderCancelStatus'] ?? 'All';
$courierServiceStatus = $_SESSION['filterOrderCourierServiceStatus'] ?? 'All';
$reviewStatus = $_SESSION['filterOrderReviewStatus'] ?? 'All';

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $keyword = isset($_GET['keyword']) ? $_GET['keyword'] : '';
    $status = isset($_GET['OrderStatus']) ? $_GET['OrderStatus'] : 'All';
    $cancelStatus = isset($_GET['OrderCancelStatus']) ? $_GET['OrderCancelStatus'] : 'All';
    $courierServiceStatus = isset($_GET['OrderCourierServiceStatus']) ? $_GET['OrderCourierServiceStatus'] : 'All';
    $reviewStatus = isset($_GET['OrderReviewStatus']) ? $_GET['OrderReviewStatus'] : 'All';
    $date = isset($_GET['orderDate']) ? $_GET['orderDate'] : '';

    $_SESSION['adminSearch'] = $keyword;
    $_SESSION['filterOrderStatus'] = $status;
    $_SESSION['filterOrderCancelStatus'] = $cancelStatus;
    $_SESSION['filterOrderCourierServiceStatus'] = $courierServiceStatus;
    $_SESSION['filterOrderReviewStatus'] = $reviewStatus;
    $_SESSION['searchDate'] = $date;
}

// Build the base query
$query = "SELECT o.*, m.name, r.reviewstatus FROM orders AS o ";
$query .= "JOIN member AS m ON o.MEMBER_ID = m.member_id ";
$query .= "LEFT JOIN (SELECT order_id, MAX(REVIEWSTATUS) as reviewstatus FROM review GROUP BY order_id) AS r ON o.ORDER_ID = r.order_id ";
$query .= "WHERE 1 AND o.STATUS != 'Deleted'";

$params = [];

// Apply filters to the query
if ($keyword) {
    $query .= " AND (o.ORDER_ID LIKE ? OR m.name LIKE ?)";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}

if ($status && $status !== "All") {
    $query .= " AND o.STATUS = ?";
    $params[] = $status;
}

if ($cancelStatus && $cancelStatus !== "All") {
    $query .= " AND o.CANCELSTATUS = ?";
    $params[] = $cancelStatus;
}

if ($reviewStatus && $reviewStatus !== "All") {
    $query .= " AND r.REVIEWSTATUS = ?";
    $params[] = $reviewStatus;
}

if ($courierServiceStatus && $courierServiceStatus !== "All") {
    $query .= " AND o.COURIERSERVICE = ?";
    $params[] = $courierServiceStatus;
}

if ($date) {
    $query .= " AND DATE(o.ORDERDATE) = ?";
    $params[] = $date;
}

// Get the total number of records for pagination
$totalQuery = "SELECT COUNT(*) FROM ($query) AS total";
$totalStm = $db->prepare($totalQuery);
$totalStm->execute($params);
$totalRecords = $totalStm->fetchColumn();
$totalPages = ceil($totalRecords / $recordsPerPage);

// Add sorting and pagination to the query
$query .= " ORDER BY $sortColumn $sortOrder";
$query .= " LIMIT $recordsPerPage OFFSET $offset";
$stm = $db->prepare($query);
$stm->execute($params);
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

            <!-------- Mulltiple Action Buttons ------------------------------------------------------------->
            <form method="POST">
                <div class="select-all-container">
                    <!-- Select All Check -->
                    <div class="select-all-checkbox">
                        <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll()">
                        <label for="selectAllCheckbox">Select All (<span id="totalItemsCount">0</span>)</label>
                    </div>

                    <!-- Update Selected Button for Parcel has been delivered + Pending -->
                    <?php if ($_SESSION['filterOrderStatus'] == 'Parcel has been delivered' && $_SESSION['filterOrderCourierServiceStatus'] == 'Pending'): ?>
                        <?php
                        $orderStatuses = [
                            'Processing' => 'Processing',
                            'Packing' => 'Packing',
                        ];
                        html_radios('order__status', $orderStatuses, true);
                        ?>
                        <!-- Update Selected Button -->
                        <div class="updated-selected">
                            <button type="submit" name="updateStatus" class="update-btn">Update Status</button>
                        </div>
                        <?php
                        $orderCourierServiceStatuses = [
                            'J&T' => 'J&T',
                            'Ninja Van' => 'Ninja Van',
                        ];
                        html_radios('order_courierService_status', $orderCourierServiceStatuses, true);
                        ?>
                        <div class="updated-selected">
                        <button type="submit" name="updateCourierService" class="update-btn">Update Courier Service Status</button>
                        </div>
                        <!-- Update Selected Button for Parcel has been delivered + J&T -->
                    <?php elseif ($_SESSION['filterOrderStatus'] == 'Parcel has been delivered' && $_SESSION['filterOrderCourierServiceStatus'] == 'J&T'): ?>
                        <?php
                        $orderStatuses = [
                            'Processing' => 'Processing',
                            'Packing' => 'Packing',
                        ];
                        html_radios('order__status', $orderStatuses, true);
                        ?>
                        <!-- Update Selected Button -->
                        <div class="updated-selected">
                            <button type="submit" name="updateStatus" class="update-btn">Update Status</button>
                        </div>
                        <?php
                        $orderCourierServiceStatuses = [
                            'Ninja Van' => 'Ninja Van',
                        ];
                        html_radios('order_courierService_status', $orderCourierServiceStatuses, true);
                        ?>
                        <div class="updated-selected">
                        <button type="submit" name="updateCourierService" class="update-btn">Update Courier Service Status</button>
                        </div>
                        <!-- Update Selected Button for Parcel has been delivered + Ninja Van -->
                    <?php elseif ($_SESSION['filterOrderStatus'] == 'Parcel has been delivered' && $_SESSION['filterOrderCourierServiceStatus'] == 'Ninja Van'): ?>
                        <?php
                        $orderStatuses = [
                            'Processing' => 'Processing',
                            'Packing' => 'Packing',
                        ];
                        html_radios('order_status', $orderStatuses, true);
                        ?>
                        <!-- Update Selected Button -->
                        <div class="updated-selected">
                            <button type="submit" name="updateStatus" class="update-btn">Update Status</button>
                        </div>
                        <?php
                        $orderCourierServiceStatuses = [
                            'J&T' => 'J&T',
                        ];
                        html_radios('order_courierService_status', $orderCourierServiceStatuses, true);
                        ?>
                        <div class="updated-selected">
                        <button type="submit" name="updateCourierService" class="update-btn">Update Courier Service Status</button>
                        </div>
                </div>
            <?php elseif ($_SESSION['filterOrderStatus'] != 'All'): ?>
                <?php if ($_SESSION['filterOrderStatus'] == "Order Received"): ?>
                    <!-- Delete Selected Button -->
                    <div class="delete-selected">
                        <button type="submit" name="deleteSelected" class="delete-btn">Delete</button>
                    </div>
                <?php else: ?>
                    <?php
                            if ($_SESSION['filterOrderStatus'] == 'Pending'):
                                $orderStatuses = [
                                    'Processing' => 'Processing',
                                    'Packing' => 'Packing',
                                    'Parcel has been delivered' => 'Out for Delivery',
                                ];
                            elseif ($_SESSION['filterOrderStatus'] == 'Processing'):
                                $orderStatuses = [
                                    'Packing' => 'Packing',
                                    'Parcel has been delivered' => 'Out for Delivery',
                                ];
                            elseif ($_SESSION['filterOrderStatus'] == 'Packing'):
                                $orderStatuses = [
                                    'Processing' => 'Processing',
                                    'Parcel has been delivered' => 'Out for Delivery',
                                ];
                            elseif ($_SESSION['filterOrderStatus'] == 'Parcel has been delivered'):
                                $orderStatuses = [
                                    'Processing' => 'Processing',
                                    'Packing' => 'Packing',
                                ];
                            endif;
                            html_radios('order_status', $orderStatuses, true);
                    ?>
                    <!-- Update Selected Button -->
                    <div class="updated-selected">
                        <button type="submit" name="updateStatus" class="update-btn">Update Status</button>
                    </div>
                <?php endif; ?>
            <?php elseif ($_SESSION['filterOrderCancelStatus'] != 'All'): ?>
                <?php
                        if ($_SESSION['filterOrderCancelStatus'] == 'Requested'):
                            $orderCancelStatuses = [
                                'Approved' => 'Approved',
                                'Decline' => 'Decline',
                            ];
                        elseif ($_SESSION['filterOrderCancelStatus'] == 'Approved'):
                            $orderCancelStatuses = [
                                'Decline' => 'Decline',
                            ];
                        elseif ($_SESSION['filterOrderCancelStatus'] == 'Decline'):
                            $orderCancelStatuses = [
                                'Approved' => 'Approved',
                            ];
                        endif;
                        html_radios('order_cancel_status', $orderCancelStatuses, true);
                ?>
                <!-- Update Selected Button -->
                <div class="updated-selected">
                    <button type="submit" name="updateCancelStatus" class="update-btn">Update Cancel Status</button>
                </div>
            <?php elseif ($_SESSION['filterOrderCourierServiceStatus'] != 'All'): ?>
                <?php
                        if ($_SESSION['filterOrderCourierServiceStatus'] == 'Pending'):
                            $orderCourierServiceStatuses = [
                                'J&T' => 'J&T',
                                'Ninja Van' => 'Ninja Van',
                            ];
                        elseif ($_SESSION['filterOrderCourierServiceStatus'] == 'J&T'):
                            $orderCourierServiceStatuses = [
                                'Ninja Van' => 'Ninja Van',
                            ];
                        elseif ($_SESSION['filterOrderCourierServiceStatus'] == 'Ninja Van'):
                            $orderCourierServiceStatuses = [
                                'J&T' => 'J&T',
                            ];
                        endif;
                        html_radios('order_courierService_status', $orderCourierServiceStatuses, true);
                ?>
                <!-- Update Selected Courier Service Button -->
                <div class="updated-selected">
                    <button type="submit" name="updateCourierService" class="update-btn">Update Courier Service Status</button>
                </div>
            <?php elseif ($_SESSION['filterOrderReviewStatus'] != 'All'): ?>
                <?php
                        if ($_SESSION['filterOrderReviewStatus'] == 'Requested'):
                            $orderReviewStatuses = [
                                'Approved' => 'Approved',
                                'Decline' => 'Decline',
                            ];
                        elseif ($_SESSION['filterOrderReviewStatus'] == 'Approved'):
                            $orderReviewStatuses = [
                                'Decline' => 'Decline',
                            ];
                        elseif ($_SESSION['filterOrderReviewStatus'] == 'Decline'):
                            $orderReviewStatuses = [
                                'Approved' => 'Approved',
                            ];
                        endif;
                        html_radios('order_review_status', $orderReviewStatuses, true);
                ?>
                <!-- Update Selected Reivew Button -->
                <div class="updated-selected">
                    <button type="submit" name="updateReviewStatus" class="update-btn">Update Review Status</button>
                </div>
            <?php else: ?>
                <!-- Delete Selected Button -->
                <div class="delete-selected">
                    <button type="submit" name="deleteSelected" class="delete-btn">Delete</button>
                </div>
            <?php endif; ?>
            </div>

            <!-- Table Displaying Orders -->
            <div class="table-data">
                <table id="orderTable">
                    <thead>
                        <tr>
                            <th>Select</th>
                            <th>ORDER NUMBER</th>
                            <th>MEMBER NAME</th>
                            <th>
                                ORDER DATE
                                <?php
                                $nextSortOrder = ($sortColumn == 'o.ORDERDATE' && $sortOrder == 'asc') ? 'desc' : 'asc';
                                ?>
                                <a href="?keyword=<?= $_SESSION['adminSearch'] ?>&OrderStatus=<?= $_SESSION['filterOrderStatus']; ?>&OrderCancelStatus=<?= urlencode($cancelStatus); ?>&OrderCourierServiceStatus=<?= urlencode($courierServiceStatus); ?>&OrderReviewStatus=<?= urlencode($reviewStatus); ?>&orderDate=<?= urlencode($date); ?>&sort=o.ORDERDATE&order=<?= $nextSortOrder; ?>&page=<?= $page; ?>" class="sortable <?= ($sortColumn == 'o.ORDERDATE' && $sortOrder) ? $sortOrder : 'desc'; ?>">
                                    <?= $sortColumn == 'o.ORDERDATE' ? ($sortOrder == 'asc' ? '▲' : '▼') : '▼'; ?>
                                </a>
                            </th>

                            <?php if ($_SESSION['filterOrderStatus'] == 'Parcel has been delivered'&& $_SESSION['filterOrderCourierServiceStatus'] == 'Pending' || $_SESSION['filterOrderCourierServiceStatus'] == 'J&T' || $_SESSION['filterOrderCourierServiceStatus'] == 'Ninja Van'): ?>
                                <th>STATUS</th>
                                <th>STATUS ACTION</th>
                                <th>COURIER SERVICE</th>
                                <th>COURIER SERVICE ACTION</th>
                            <?php elseif ($_SESSION['filterOrderStatus'] != 'All' && !empty($_SESSION['filterOrderStatus'])): ?>
                                <?php if ($_SESSION['filterOrderStatus'] == "Order Received"): ?>
                                    <th>STATUS</th>
                                    <th>Action</th>
                                <?php else: ?>
                                    <th>STATUS</th>
                                    <th>STATUS ACTION</th>
                                <?php endif ?>
                            <?php elseif ($_SESSION['filterOrderCancelStatus'] != "All" && !empty($_SESSION['filterOrderCancelStatus'])): ?>
                                <th>CANCEL ORDER STATUS</th>
                                <th>CANCEL ORDER ACTION</th>
                            <?php elseif ($_SESSION['filterOrderCourierServiceStatus'] != "All" && !empty($_SESSION['filterOrderCourierServiceStatus'])): ?>
                                <th>COURIER SERVICE</th>
                                <th>COURIER SERVICE ACTION</th>
                            <?php elseif ($_SESSION['filterOrderReviewStatus'] != "All" && !empty($_SESSION['filterOrderReviewStatus'])): ?>
                                <th>REVIEW STATUS</th>
                                <th>REVIEW ACTION</th>
                            <?php else: ?>
                                <th>STATUS</th>
                                <th>CANCEL ORDER STATUS</th>
                                <th>COURIER SERVICE</th>
                                <th>REVIEW STATUS</th>
                                <th>Action</th>
                            <?php endif; ?>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if ($arr): ?>
                            <?php foreach ($arr as $i): ?>
                                <?php
                                $stm = $db->prepare('SELECT * FROM review WHERE order_id = ?');
                                $stm->execute([$i->ORDER_ID]);
                                $r = $stm->fetch();
                                $dateObj = new DateTime($i->ORDERDATE);
                                $date = $dateObj->format('Y-m-d');
                                ?>
                                <tr>
                                    <!-- Checkbox for selecting the product -->
                                    <td>
                                        <label class="custom-checkbox">
                                            <input type="checkbox" class="product-checkbox" name="orderChkBox[]" value="<?= htmlspecialchars($i->ORDER_ID); ?>">
                                            <span class="checkmark"></span>
                                        </label>
                                    </td>
            </form>
            <td class="order-number">
                <form method="POST">
                    <input type="hidden" name="orderNumber" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                    <button type="submit" class="checkout-btn" title="View Order" style="margin-left: 16px;"><?= $i->ORDER_ID ?></button>
                </form>
            </td>

            <td><?= htmlspecialchars($i->name); ?></td>
            <td><?= htmlspecialchars($date); ?></td>

            <!-- Filter Pacel has been delivered + Pending -->
            <?php if ($_SESSION['filterOrderStatus'] != 'All' && $_SESSION['filterOrderStatus'] == 'Parcel has been delivered' && $_SESSION['filterOrderCourierServiceStatus'] == 'Pending'): ?>
                <td><?= htmlspecialchars($i->STATUS); ?></td>
                <td class="action-buttons">
                    <form method="post">
                        <input type="hidden" name="orderID_status" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                        <button type="submit" class="button" name="Processing" value="Processing">Processing</button>
                        <button type="submit" class="button" name="Packing" value="Packing">Packing</button>
                    </form>
                </td>
                <td><?= $i->COURIERSERVICE ? htmlspecialchars($i->COURIERSERVICE) : '-'; ?></td>
                <td class="action-buttons">
                    <?php if (!$i->CANCELSTATUS || $i->CANCELSTATUS == 'Decline'): ?>
                        <form method="post">
                            <input type="hidden" name="orderID_COURIERSERVICE" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                            <button type="submit" class="button" name="J&T" value="J&T">J&T</button>
                            <button type="submit" class="button" name="NinjaVan" value="NinjaVan">Ninja Van</button>
                        </form>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>

                <!-- Filter Pacel has been delivered + J&T -->
            <?php elseif ($_SESSION['filterOrderStatus'] != 'All' && $_SESSION['filterOrderStatus'] == 'Parcel has been delivered' && $_SESSION['filterOrderCourierServiceStatus'] == 'J&T'): ?>
                <td><?= htmlspecialchars($i->STATUS); ?></td>
                <td class="action-buttons">
                    <form method="post">
                        <input type="hidden" name="orderID_status" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                        <button type="submit" class="button" name="Processing" value="Processing">Processing</button>
                        <button type="submit" class="button" name="Packing" value="Packing">Packing</button>
                    </form>
                </td>
                <td><?= $i->COURIERSERVICE ? htmlspecialchars($i->COURIERSERVICE) : '-'; ?></td>
                <td class="action-buttons">
                    <?php if (!$i->CANCELSTATUS || $i->CANCELSTATUS == 'Decline'): ?>
                        <form method="post">
                            <input type="hidden" name="orderID_COURIERSERVICE" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                            <button type="submit" class="button" name="NinjaVan" value="NinjaVan">Ninja Van</button>
                        </form>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>

                <!-- Filter Pacel has been delivered + Ninja Van -->
            <?php elseif ($_SESSION['filterOrderStatus'] != 'All' && $_SESSION['filterOrderStatus'] == 'Parcel has been delivered' && $_SESSION['filterOrderCourierServiceStatus'] == 'Ninja Van'): ?>
                <td><?= htmlspecialchars($i->STATUS); ?></td>
                <td class="action-buttons">
                    <form method="post">
                        <input type="hidden" name="orderID_status" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                        <button type="submit" class="button" name="Processing" value="Processing">Processing</button>
                        <button type="submit" class="button" name="Packing" value="Packing">Packing</button>
                    </form>
                </td>
                <td><?= $i->COURIERSERVICE ? htmlspecialchars($i->COURIERSERVICE) : '-'; ?></td>
                <td class="action-buttons">
                    <?php if (!$i->CANCELSTATUS || $i->CANCELSTATUS == 'Decline'): ?>
                        <form method="post">
                            <input type="hidden" name="orderID_COURIERSERVICE" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                            <button type="submit" class="button" name="J&T" value="J&T">J&T</button>
                        </form>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>

            <?php elseif ($_SESSION['filterOrderStatus'] != 'All' && !empty($_SESSION['filterOrderStatus'])): ?>
                <td><?= htmlspecialchars($i->STATUS); ?></td>
                <td class="action-buttons">
                    <input type="hidden" name="orderID_status" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                    <?php if ($_SESSION['filterOrderStatus'] == 'Order Received'): ?>

                        <input type="hidden" name="deleteId" value="<?= $i->ORDER_ID ?>">
                        <button type="submit" class="delete-btn" onclick="return confirmDelete('<?= $i->ORDER_ID ?>');">Delete</button>

                    <?php else: ?>
                        <?php if ($_SESSION['filterOrderStatus'] != 'Processing'): ?>
                            <button type="submit" class="button" name="Processing" value="Processing">Processing</button>
                        <?php endif ?>
                        <?php if ($_SESSION['filterOrderStatus'] != 'Packing'): ?>
                            <button type="submit" class="button" name="Packing" value="Packing">Packing</button>
                        <?php endif ?>
                        <?php if ($_SESSION['filterOrderStatus'] != 'Parcel has been delivered'): ?>
                            <button type="submit" class="button" name="Delivery" value="Delivery">Out for Delivery</button>
                        <?php endif ?>
                    <?php endif ?>
                    </form>
                </td>

            <?php elseif ($_SESSION['filterOrderCancelStatus'] != 'All' && !empty($_SESSION['filterOrderCancelStatus'])): ?>
                <?php if ($_SESSION['filterOrderCancelStatus'] == 'Requested'): ?>
                    <td><?= $i->CANCELSTATUS ? htmlspecialchars($i->CANCELSTATUS) : '-'; ?></td>
                    <td class="action-buttons">
                        <?php if ($i->CANCELSTATUS && $i->STATUS != 'Order Received'): ?>
                            <form method="post">
                                <input type="hidden" name="orderID_cancelStatus" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                <button type="submit" class="button" name="ApproveCancel" value="ApproveCancel">Approve</button>
                                <button type="submit" class="button" name="DeclineCancel" value="DeclineCancel">Decline</button>
                            </form>
                        <?php endif ?>
                    <?php elseif ($_SESSION['filterOrderCancelStatus'] == 'Approved'): ?>
                    <td><?= $i->CANCELSTATUS ? htmlspecialchars($i->CANCELSTATUS) : '-'; ?></td>
                    <td class="action-buttons">
                        <?php if ($i->CANCELSTATUS && $i->STATUS != 'Order Received'): ?>
                            <form method="post">
                                <input type="hidden" name="orderID_cancelStatus" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                <button type="submit" class="button" name="DeclineCancel" value="DeclineCancel">Decline</button>
                            </form>
                        <?php endif ?>

                    <?php elseif ($_SESSION['filterOrderCancelStatus'] == 'Decline'): ?>
                    <td><?= $i->CANCELSTATUS ? htmlspecialchars($i->CANCELSTATUS) : '-'; ?></td>
                    <td class="action-buttons">
                        <?php if ($i->CANCELSTATUS && $i->STATUS != 'Order Received'): ?>
                            <form method="post">
                                <input type="hidden" name="orderID_cancelStatus" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                <button type="submit" class="button" name="ApproveCancel" value="ApproveCancel">Approve</button>
                            </form>
                        <?php endif ?>

                    <?php else: ?>
                        -
                    <?php endif; ?>
                    </td>

                <?php elseif ($_SESSION['filterOrderCourierServiceStatus'] != 'All' && !empty($_SESSION['filterOrderCourierServiceStatus'])): ?>
                    <?php if ($_SESSION['filterOrderCourierServiceStatus'] == "Pending"): ?>
                        <td><?= $i->COURIERSERVICE ? htmlspecialchars($i->COURIERSERVICE) : '-'; ?></td>
                        <td class="action-buttons">
                            <?php if (!$i->CANCELSTATUS || $i->CANCELSTATUS == 'Decline'): ?>
                                <form method="post">
                                    <input type="hidden" name="orderID_COURIERSERVICE" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                    <button type="submit" class="button" name="J&T" value="J&T">J&T</button>
                                    <button type="submit" class="button" name="NinjaVan" value="NinjaVan">Ninja Van</button>
                                </form>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    <?php elseif ($_SESSION['filterOrderCourierServiceStatus'] == "J&T"): ?>
                        <td><?= $i->COURIERSERVICE ? htmlspecialchars($i->COURIERSERVICE) : '-'; ?></td>
                        <td class="action-buttons">
                            <?php if (!$i->CANCELSTATUS || $i->CANCELSTATUS == 'Decline'): ?>
                                <form method="post">
                                    <input type="hidden" name="orderID_COURIERSERVICE" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                    <button type="submit" class="button" name="NinjaVan" value="NinjaVan">Ninja Van</button>
                                </form>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>

                    <?php elseif ($_SESSION['filterOrderCourierServiceStatus'] == "Ninja Van"): ?>
                        <td><?= $i->COURIERSERVICE ? htmlspecialchars($i->COURIERSERVICE) : '-'; ?></td>
                        <td class="action-buttons">
                            <?php if (!$i->CANCELSTATUS || $i->CANCELSTATUS == 'Decline'): ?>
                                <form method="post">
                                    <input type="hidden" name="orderID_COURIERSERVICE" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                    <button type="submit" class="button" name="J&T" value="J&T">J&T</button>
                                </form>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    <?php endif ?>

                <?php elseif ($_SESSION['filterOrderReviewStatus'] != 'All' && !empty($_SESSION['filterOrderReviewStatus'])): ?>
                    <?php if ($_SESSION['filterOrderReviewStatus'] == 'Requested'): ?>
                        <td><?= $r && $r->REVIEWSTATUS ? htmlspecialchars($r->REVIEWSTATUS) : '-'; ?></td>
                        <td class="action-buttons">
                            <form method="post">
                                <input type="hidden" name="orderID_ReviewStatus" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                <button type="submit" class="button" name="ApproveReview" value="Approve">Approve</button>
                                <button type="submit" class="button" name="DeclineReview" value="Decline">Decline</button>
                                <button type="submit" class="button" name="viewReview" value="viewReview">View Review</button>
                            </form>
                        </td>

                    <?php elseif ($_SESSION['filterOrderReviewStatus'] == 'Approved'): ?>
                        <td><?= $r && $r->REVIEWSTATUS ? htmlspecialchars($r->REVIEWSTATUS) : '-'; ?></td>
                        <td class="action-buttons">
                            <form method="post">
                                <input type="hidden" name="orderID_ReviewStatus" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                <button type="submit" class="button" name="DeclineReview" value="Decline">Decline</button>
                                <button type="submit" class="button" name="viewReview" value="viewReview">View Review</button>
                            </form>
                        </td>

                    <?php elseif ($_SESSION['filterOrderReviewStatus'] == 'Decline'): ?>
                        <td><?= $r && $r->REVIEWSTATUS ? htmlspecialchars($r->REVIEWSTATUS) : '-'; ?></td>
                        <td class="action-buttons">
                            <form method="post">
                                <input type="hidden" name="orderID_ReviewStatus" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                <button type="submit" class="button" name="ApproveReview" value="Approve">Approve</button>
                                <button type="submit" class="button" name="viewReview" value="viewReview">View Review</button>
                            </form>
                        </td>
                    <?php endif ?>

                <?php else: ?>
                    <td><?= htmlspecialchars($i->STATUS); ?></td>
                    <td><?= $i->CANCELSTATUS ? htmlspecialchars($i->CANCELSTATUS) : '-'; ?></td>
                    <td><?= $i->COURIERSERVICE ? htmlspecialchars($i->COURIERSERVICE) : '-'; ?></td>
                    <td><?= $r && $r->REVIEWSTATUS ? htmlspecialchars($r->REVIEWSTATUS) : '-'; ?></td>
                    <!-- Delete button -->
                    <td>
                        <form method="POST" style="display:inline;" onsubmit="return confirmDelete('<?= $i->ORDER_ID ?>');">
                            <input type="hidden" name="deleteId" value="<?= $i->ORDER_ID ?>">
                            <button type="submit" class="delete-btn">Delete</button>
                        </form>

                    </td>
                <?php endif; ?>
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

        <!-- Pagination -->
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?keyword=<?= urlencode($_SESSION['adminSearch']); ?>&OrderStatus=<?= urlencode($_SESSION['filterOrderStatus']); ?>&OrderCancelStatus=<?= urlencode($_SESSION['filterOrderCancelStatus']); ?>&OrderCourierServiceStatus=<?= urlencode($_SESSION['filterOrderCourierServiceStatus']); ?>&OrderReviewStatus=<?= urlencode($_SESSION['filterOrderReviewStatus']); ?>&orderDate=<?= urlencode($_SESSION['searchDate']); ?>&sort=<?= urlencode($sortColumn); ?>&order=<?= urlencode($sortOrder); ?>&page=<?= $page - 1 ?>">Previous</a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php if ($i == $page): ?>
                    <span><?= $i ?></span>
                <?php else: ?>
                    <a href="?keyword=<?= urlencode($_SESSION['adminSearch']); ?>&OrderStatus=<?= urlencode($_SESSION['filterOrderStatus']); ?>&OrderCancelStatus=<?= urlencode($_SESSION['filterOrderCancelStatus']); ?>&OrderCourierServiceStatus=<?= urlencode($_SESSION['filterOrderCourierServiceStatus']); ?>&OrderReviewStatus=<?= urlencode($_SESSION['filterOrderReviewStatus']); ?>&orderDate=<?= urlencode($_SESSION['searchDate']); ?>&sort=<?= urlencode($sortColumn); ?>&order=<?= urlencode($sortOrder); ?>&page=<?= $i ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?keyword=<?= urlencode($_SESSION['adminSearch']); ?>&OrderStatus=<?= urlencode($_SESSION['filterOrderStatus']); ?>&OrderCancelStatus=<?= urlencode($_SESSION['filterOrderCancelStatus']); ?>&OrderCourierServiceStatus=<?= urlencode($_SESSION['filterOrderCourierServiceStatus']); ?>&OrderReviewStatus=<?= urlencode($_SESSION['filterOrderReviewStatus']); ?>&orderDate=<?= urlencode($_SESSION['searchDate']); ?>&sort=<?= urlencode($sortColumn); ?>&order=<?= urlencode($sortOrder); ?>&page=<?= $page + 1 ?>">Next</a>
            <?php endif; ?>
        </div>


        <!-------Order Details Model -->
        <div id="orderDetailsModal" class="order-modal" style="display: none;">
            <div class="order-modal-content">
                <span class="close-btn" onclick="closeModal()">&times;</span>
                <h2>Order Details: <?= $_SESSION['ordersId'] ?></h2>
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
                        <?php
                        // Fetch order items using the order number
                        $stm = $db->prepare('
                        SELECT i.*, p.name, pi.image, o.*
                        FROM orderitem AS i
                        INNER JOIN product AS p ON i.product_ID = p.product_id
                        INNER JOIN orders AS o ON i.order_id = o.ORDER_ID
                        INNER JOIN productimage AS pi ON i.product_id = pi.product_id
                        WHERE i.order_id = ? AND pi.sequence = "head"
                        ');
                        $stm->execute([$_SESSION['ordersId']]);
                        $orderItems = $stm->fetchAll();
                        ?>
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
                    <p><strong>Order Total</strong> <?= number_format($item->TOTALAMOUNT, 2); ?></p>
                    <p><strong>Payment Method:</strong> <?= htmlspecialchars($item->PAYMENTMETHOD); ?></p>
                </div>
            </div>
        </div>

        <!------Review Modal ------>
        <div id="viewReviewModal" class="order-modal" style="display: none;">
            <div class="order-modal-content">
                <span class="close-btn" onclick="closeViewReviewModal()">&times;</span>
                <h2>View Review</h2>
                <?php if (isset($_SESSION['viewReviewOrderId'])): ?>
                    <?php
                    $stm = $db->prepare('
                        SELECT * FROM review
                        WHERE ORDER_ID = ?
                        ');
                    $stm->execute([$orderNumber]);
                    $r = $stm->fetch();
                    ?>
                    <textarea
                        name="reviewviewDescription"
                        id="viewdes"
                        disabled><?= htmlspecialchars($r->DESCRIPTION); ?></textarea>
                    <div class="viewstar-rating">
                        <?php
                        $rating = $r->RATING;
                        for ($i = 1; $i <= 5; $i++): ?>
                            <span
                                class="viewstar <?= $i <= $rating ? 'yellow' : 'gray' ?>">
                                &#9733;
                            </span>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        </main>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Function to update the total number of items in the table
            function updateTotalItemsCount() {
                var totalItems = document.querySelectorAll('.product-checkbox').length;
                totalItemsCount.innerText = totalItems;
            }
            updateTotalItemsCount();

            const selectAllCheckbox = document.getElementById('selectAllCheckbox');
            const checkboxes = document.querySelectorAll('.product-checkbox');
            // Add event listener for "Select All" checkbox
            if (selectAllCheckbox) {
                selectAllCheckbox.addEventListener('change', toggleSelectAll);
            }

            // Add event listener for individual checkboxes
            checkboxes.forEach(function(checkbox) {
                checkbox.addEventListener('change', updateSelectAllState);
            });

            function toggleSelectAll() {
                const isChecked = selectAllCheckbox.checked;
                checkboxes.forEach(function(checkbox) {
                    if (!checkbox.disabled) {
                        checkbox.checked = isChecked;
                    }
                });
            }

            function updateSelectAllState() {
                // Check if all enabled checkboxes are checked
                const allChecked = Array.from(checkboxes).every(
                    (checkbox) => checkbox.checked || checkbox.disabled
                );
                // Update the "Select All" checkbox state
                selectAllCheckbox.checked = allChecked;
            }
        });

        function confirmDelete(orderID) {
            return confirm(`Are you sure you want to delete Order Id: ${orderID}?`);
        }

        document.addEventListener('DOMContentLoaded', function() {
            const deleteSelectedButton = document.querySelector('.delete-selected button');

            if (deleteSelectedButton) {
                deleteSelectedButton.addEventListener('click', function(event) {
                    // Find all selected checkboxes
                    const selectedCheckboxes = document.querySelectorAll('.product-checkbox:checked');
                    const selectedCount = selectedCheckboxes.length;

                    if (selectedCount === 0) {
                        // No products selected
                        alert("Please select at least one Order to delete.");
                        event.preventDefault(); // Prevent form submission
                    } else {
                        // Dynamic confirmation alert
                        // Dynamic confirmation alert
                        const confirmMessage = selectedCount === 1 ?
                            `Do you want to remove the ${selectedCount} Order?` :
                            `Do you want to remove the ${selectedCount} Orders?`;
                        const confirmDeletion = confirm(confirmMessage);
                        if (!confirmDeletion) {
                            // Prevent form submission if the user clicks "Cancel"
                            event.preventDefault();
                        }
                    }
                });
            }
        });

        // Show the modal when View Review
        <?php if (isset($r) && post('viewReview')): ?>
            document.getElementById('viewReviewModal').style.display = 'flex';
        <?php endif; ?>


        // Close the modal when clicking the background (View Review modal)
        $('#viewReviewModal').on('click', function(e) {
            if (e.target === this) {
                closeViewReviewModal();
            }
        });

        // Close the View Review modal function
        function closeViewReviewModal() {
            document.getElementById('viewReviewModal').style.display = 'none';
        }


        // Show the modal when order data is available
        <?php if (!empty($_SESSION['ordersId'])): ?>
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