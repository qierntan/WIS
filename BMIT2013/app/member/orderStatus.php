<?php
$_title = 'Order Status Page';
include '../_head.php';
?>

<?php
if (is_post()) {
    if (post('orderDeliveredID')) {
        $orderID = req('orderDeliveredID');
        $stm = $db->prepare('
        UPDATE orders
        SET STATUS = "Order Received"
        WHERE order_id = ?
        ');
        $stm->execute([$orderID]);
    }

    if (post('reviewView')) {
        $reviewid = req('reviewView');

        // Fetch order items using the order number
        $stm = $db->prepare('
        SELECT * FROM review
        WHERE review_id = ?
    ');
        $stm->execute([$reviewid]);
        $r = $stm->fetch();
    }


    if (isset($_POST['orderNumber'])) {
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

    if (post('cancel')) {
        $orderNumber = req('orderNum');
        $stm = $db->prepare('
    UPDATE orders
    SET CANCELSTATUS = "Requested", STATUS = "-"
    WHERE order_id = ?
');
        $stm->execute([$orderNumber]);
    }



    if (isset($_POST['rating'])) {
        // Sanitize the inputs
        $orderID = req('orderID');
        $rating = req('rating') ?? 1;
        $review = req('reviewText') ?? '';
        $review_id = 'R' . rand(1000, 9999);
        $memberId = $_SESSION['member']['MEMBER_ID'];

        $stmt = $db->prepare('
             INSERT INTO review (REVIEW_ID, MEMBER_ID, ORDER_ID, DESCRIPTION, RATING, REVIEWSTATUS)
             VALUES (?, ?, ?, ?, ?, "Requested")
         ');
        $stmt->execute([$review_id, $memberId, $orderID, $review, $rating]);
    }
}

$keyword = req('keyword') ?? '';
$orderStatus = req('OrderStatus') ?? 'All';
$cancelStatus = req('OrderCancelStatus') ?? 'All';


if (is_get()) {
    $keyword = req('keyword') ?? '';
    $orderStatus = req('OrderStatus') ?? 'All';
    $cancelStatus = req('OrderCancelStatus') ?? 'All';
    $_SESSION['filterOrderCancelStatus'] = $cancelStatus;
    $_SESSION['filterOrderStatus'] = $orderStatus;
    $_SESSION['searchOrder'] = $keyword;
}

// Base query
$query = "SELECT o.*, m.name FROM orders AS o ";
$query .= "JOIN member AS m ON o.MEMBER_ID = m.member_id ";
$query .= "WHERE 1=1";

// Initialize the $params array
$params = [];

// Add filtering for member ID from session
if (isset($_SESSION['member']['MEMBER_ID'])) {
    $memberId = $_SESSION['member']['MEMBER_ID'];
    $query .= " AND o.MEMBER_ID = ?";
    $params[] = $memberId;
}

// Add filtering for keyword if it exists
if (!empty($_SESSION['searchOrder'])) {
    $keyword = '%' . $_SESSION['searchOrder'] . '%';
    $query .= " AND (o.ORDER_ID LIKE ? OR m.name LIKE ?)";
    $params[] = $keyword;
    $params[] = $keyword;
}

// Add filtering for order status if it exists and is not "All"
if (!empty($_SESSION['filterOrderStatus']) && $_SESSION['filterOrderStatus'] !== "All") {
    $status = $_SESSION['filterOrderStatus'];
    $query .= " AND o.STATUS = ?";
    $params[] = $status;
}

// Add filtering for cancel status if it exists and is not "All"
if (!empty($_SESSION['filterOrderCancelStatus']) && $_SESSION['filterOrderCancelStatus'] !== "All") {
    $cancelStatus = $_SESSION['filterOrderCancelStatus'];
    $query .= " AND o.CANCELSTATUS = ?";
    $params[] = $cancelStatus;
}

$query .= " ORDER BY o.ORDERDATE DESC";

// Prepare and execute the query
$stm = $db->prepare($query);
$stm->execute($params);

// Fetch the results
$arr = $stm->fetchAll();
?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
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

        .product-img {
            width: 80px;
            height: auto;
            margin-right: 20px;
            vertical-align: middle;
        }

        .order-modal {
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

        .order-modal-content {
            background-color: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            text-align: center;
            max-width: 500px;
            width: 100%;
            overflow-y: auto;
            max-height: 80vh;
        }

        h2 {
            font-size: 1.5rem;
            margin-bottom: 20px;
            color: #333;
        }

        textarea {
            width: 100%;
            height: 100px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 16px;
        }

        .star-rating {
            display: flex;
            justify-content: center;
            margin-bottom: 20px;
        }

        .star-rating .star {
            font-size: 30px;
            color: #ddd;
            cursor: pointer;
            transition: color 0.3s;
        }

        .star-rating .star:hover,
        .star-rating .star.selected {
            color: #ffcc00;
        }

        .submit-btn {
            background-color: #4CAF50;
            color: #fff;
            border: none;
            padding: 12px 20px;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
        }

        .submit-btn:hover {
            background-color: #45a049;
        }

        /* Textarea Styling */
        #viewdes {
            width: 100%;
            height: 100px;
            padding: 10px;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            border-radius: 5px;
            resize: none;
            font-size: 14px;
            color: #555;
            background-color: #f9f9f9;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
            overflow-y: auto;
        }

        /* Star Rating Styling */
        .viewstar-rating {
            display: flex;
            justify-content: center;
            gap: 5px;
        }

        .viewstar {
            font-size: 32px;
            cursor: pointer;
            transition: transform 0.2s ease;
        }

        .viewstar.yellow {
            color: #FFD700;
            /* Gold color */
        }

        .viewstar.gray {
            color: #ccc;
            /* Gray color */
        }

        .viewstar:hover {
            transform: scale(1.2);
        }
    </style>
</head>

<body>

    <div class="container">
        <h1>Order Status</h1>

        <div class="custom-breadcrumb">
            Home / Order Status
        </div>

        <form method="get">
            <!-- Search Bar -->
            <div class="mb-3 search-container">
                <input type="text" class="form-control" id="orderSearch" placeholder="Search by Order Number" name="keyword"
                    value="<?php echo isset($_SESSION['searchOrder']) ? $_SESSION['searchOrder'] :  '' ?>">
                <!----- Order Status Filtter---->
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

                <select name="OrderCancelStatus">
                    <option value="All" <?= (!isset($_SESSION['filterOrderCancelStatus']) || $_SESSION['filterOrderCancelStatus'] == "All") ? 'selected' : '' ?>>
                        All
                    </option>
                    <?php
                    $orderCancelStatuses = ["Approved", "Decline"];

                    foreach ($orderCancelStatuses as $status): ?>
                        <option value="<?= htmlspecialchars($status) ?>" <?= (isset($_SESSION['filterOrderCancelStatus']) && $_SESSION['filterOrderCancelStatus'] == $status) ? 'selected' : '' ?>>
                            <?= htmlspecialchars(ucfirst($status)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Search</button>
            </div>
        </form>

        <table id="orderTable">
            <thead>
                <tr>
                    <th>Order Number</th>
                    <th>Total Price</th>
                    <th>PAYMENT METHOD</th>
                    <th>ORDER DATE</th>
                    <th>COURIER SERVICE</th>
                    <th>STATUS</th>
                    <th>Cancel Order Status</th>
                    <th>Details</th>
                    <th>Action</th>
                    <th></th>
                </tr>
            </thead>

            <tbody>
                <?php if (!empty($arr)): ?>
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
                            <?php if ($i->COURIERSERVICE != null): ?>
                                <td><?= htmlspecialchars($i->COURIERSERVICE); ?></td>
                            <?php else: ?>
                                <td>-</td>
                            <?php endif; ?>
                            <?php if ($i->CANCELSTATUS == "Requested" || $i->CANCELSTATUS == "Approve"): ?>
                                <td>-</td>
                            <?php else: ?>
                                <td><?= htmlspecialchars($i->STATUS); ?></td>
                            <?php endif; ?>
                            <!-- Cancel Order (if Pending) -->
                            <?php if ($i->STATUS == "Pending"): ?>
                                <form method="post" onsubmit="return confirmCancel()">
                                    <input type="hidden" name="orderNum" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                    <td><button type="submit" name="cancel" value="cancel">Cancel</button></td>
                                </form>
                            <?php elseif ($i->CANCELSTATUS == "Requested"): ?>
                                <td>
                                    Requested Cancel order...
                                </td>
                            <?php elseif ($i->CANCELSTATUS == "Decline"): ?>
                                <td>
                                    Decline
                                </td>
                            <?php elseif ($i->CANCELSTATUS == "Approved"): ?>
                                <td>
                                    Approved
                                </td>
                            <?php else: ?>
                                <td>-</td>
                            <?php endif; ?>
                            <!-- View Order Form -->
                            <form method="POST">
                                <td>
                                    <input type="hidden" name="orderNumber" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                    <button type="submit" class="checkout-btn" title="View Order" style="margin-left: 16px;">&#8505;</button>
                                </td>
                            </form>
                            <?php if ($i->STATUS === 'Order Received'): ?>
                                <?php
                                // Fetch review data for this order
                                $stm = $db->prepare('SELECT * FROM review WHERE order_id = ?');
                                $stm->execute([$i->ORDER_ID]);
                                $review = $stm->fetch();
                                ?>

                                <!-- Review Button (Make or View Rate) -->
                                <?php if ($review): ?>
                                    <?php if ($review->REVIEWSTATUS == "Approved"): ?>
                                        <form method="POST">
                                            <td>
                                                <input type="hidden" name="reviewView" value="<?= htmlspecialchars($review->REVIEW_ID); ?>" />
                                                <button type="submit" class="checkout-btn" title="View Review">View Review</button>
                                            </td>
                                        </form>
                                    <?php elseif ($review->REVIEWSTATUS == "Requested"): ?>
                                        <td>
                                            Requested approve review...
                                        </td>
                                    <?php elseif ($review->REVIEWSTATUS == "Decline"): ?>
                                        <td>
                                            Review has been rejected
                                        </td>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <td>
                                        <button type="button" onclick="openReviewModal('<?= htmlspecialchars($i->ORDER_ID); ?>')">Make Review</button>
                                    </td>
                                <?php endif; ?>
                            <?php elseif ($i->STATUS === 'Parcel has been delivered'): ?>
                                <form method="POST" onsubmit="return confirmReceived();">
                                    <td>
                                        <input type="hidden" name="orderDeliveredID" value="<?= htmlspecialchars($i->ORDER_ID); ?>" />
                                        <button type="submit" class="checkout-btn" title="Confirm Received">Confirm Received</button>
                                    </td>
                                </form>
                            <?php else: ?>
                                <td style="padding-left: 38px;">-</td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php if (isset($_SESSION['searchOrder']) && !empty($_SESSION['searchOrder'])): ?>
                        <tr id="search-wrong">
                            <td colspan="6">No Orders Found</td>
                        </tr>
                    <?php else: ?>
                        <?php
                        if (!empty($_SESSION['searchOrder']) && $_SESSION['searchOrder'] !== ''): ?>
                            <!-- No orders matching the search keyword -->
                            <tr id="search-wrong">
                                <td colspan="9">No Orders Found</td>
                            </tr>
                        <?php elseif (
                            (!empty($_SESSION['filterOrderStatus']) && $_SESSION['filterOrderStatus'] !== 'All') ||
                            (!empty($_SESSION['filterOrderCancelStatus']) && $_SESSION['filterOrderCancelStatus'] !== 'All')
                        ): ?>
                            <!-- No orders matching the filters -->
                            <tr id="filter-wrong">
                                <td colspan="9">No Orders Found</td>
                            </tr>
                        <?php else: ?>
                            <!-- No orders exist at all -->
                            <tr>
                                <td colspan="9" class="no-products">
                                    No order yet..
                                </td>
                            </tr>
                        <?php endif; ?>



                    <?php endif; ?>
                <?php endif; ?>
            </tbody>

        </table>

        <!-------Order Details Model -->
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

        <!----Rating Model---->
        <div id="reviewModal" class="order-modal" style="display: none;">
            <div class="order-modal-content">
                <span class="close-btn" onclick="closeReviewModal()">&times;</span>
                <h2>Leave a Review</h2>
                <form method="post" id="review">
                    <input type="hidden" name="orderID" id="orderID" />
                    <textarea name="reviewText" id="reviewText" placeholder="Write your review here..."></textarea>
                    <div class="star-rating">
                        <span class="star" data-value="1">&#9733;</span>
                        <span class="star" data-value="2">&#9733;</span>
                        <span class="star" data-value="3">&#9733;</span>
                        <span class="star" data-value="4">&#9733;</span>
                        <span class="star" data-value="5">&#9733;</span>
                    </div>
                    <input type="hidden" name="rating" id="ratingValue" />
                    <button type="submit">Submit Review</button>
                </form>
            </div>
        </div>



        <!-------View Review Model -->
        <div id="viewReviewModal" class="order-modal" style="display: none;">
            <div class="order-modal-content">
                <span class="close-btn" onclick="closeViewReviewModal()">&times;</span>
                <h2>View Review</h2>
                <?php if (isset($r)): ?>
                    <textarea
                        name="reviewviewDescription"
                        id="viewdes"
                        disabled><?= $r->DESCRIPTION ?></textarea>
                    <div class="viewstar-rating">
                        <?php
                        $rating = $r->RATING; // Assume $r->RATING is the rating value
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
    </div>

    <script>
        $(document).ready(function() {
            // Handle star clicks for rating
            $('.star').on('click', function() {
                var ratingValue = $(this).data('value');

                // Reset previous stars
                $('.star').css('color', 'gray');

                // Highlight the selected stars
                for (var i = 1; i <= ratingValue; i++) {
                    $('.star[data-value="' + i + '"]').css('color', 'yellow');
                }

                // Set the rating value in the hidden input
                $('#ratingValue').val(ratingValue);
            });

            // Handle hover effect on stars
            $('.star').on('mouseenter', function() {
                var hoverValue = $(this).data('value');

                // Highlight all stars up to the hovered star
                for (var i = 1; i <= hoverValue; i++) {
                    $('.star[data-value="' + i + '"]').css('color', 'yellow');
                }
            });

            $('.star').on('mouseleave', function() {
                var currentRating = $('#ratingValue').val();

                // Reset all stars to default color
                $('.star').css('color', 'gray');

                // Reapply the color to stars based on the selected rating
                if (currentRating) {
                    for (var i = 1; i <= currentRating; i++) {
                        $('.star[data-value="' + i + '"]').css('color', 'yellow');
                    }
                }
            });

            $('#review').on('submit', function(event) {
                var ratingValue = $('#ratingValue').val();

                // Check if no rating has been selected
                if (!ratingValue) {
                    event.preventDefault(); // Prevent form submission
                    alert("Please select a rating before submitting your review.");
                }
            });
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

        // Close the modal function
        function closeModal() {
            document.getElementById('orderModal').style.display = 'none';
        }


        ////////////////////////////////////////////////////
        // Show the modal when View Review
        <?php if (isset($r)): ?>
            document.getElementById('viewReviewModal').style.display = 'flex';
        <?php endif; ?>

        // Close the modal when clicking the background (order-modal)
        $('#viewReviewModal').on('click', function(e) {
            if (e.target === this) {
                closeViewReviewModal();
            }
        });

        // Close the modal function
        function closeViewReviewModal() {
            document.getElementById('viewReviewModal').style.display = 'none';
        }


        // Function to open the review modal with the order ID
        function openReviewModal(orderID) {
            document.getElementById('reviewModal').style.display = 'flex';
            document.getElementById('orderID').value = orderID; // Set order ID in the hidden input
        }


        // Close the modal when clicking the background (review modal)
        $('#reviewModal').on('click', function(e) {
            if (e.target === this) {
                closeReviewModal();
            }
        });

        // Function to close the review modal
        function closeReviewModal() {
            document.getElementById('reviewModal').style.display = 'none';
            $('.star').css('color', 'gray');
            $('#ratingValue').val('');
            document.getElementById('reviewText').value = '';
        }

        // Confirm cancel action
        function confirmCancel() {
            var confirmed = window.confirm("Are you sure you want to cancel this order?");
            return confirmed;
        }

        function confirmReceived() {
            return confirm("Confirm you have received the order in good condition?");
        }
    </script>

    <script>

    </script>

    <?php include '../_foot.php'; ?>


</body>

</html>