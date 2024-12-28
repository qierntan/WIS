<?php
ob_start();
$_title = 'Cart Page';
include '../_head.php';
if ($_SESSION['member'] == null) {
    redirect('memberLogin.php');
}

$stm = $db->prepare('SELECT * FROM cart WHERE member_id = ?');
$stm->execute([$_SESSION['member']['MEMBER_ID']]);
$member = $stm->fetch();

?>

<?php
if (is_post()) {
    if (isset($_POST['deleteSelected'])) {
        $selectedCartItems = $_POST['cartChkBox'] ?? [];
        if (!empty($selectedCartItems)) {
            $placeholders = implode(',', array_fill(0, count($selectedCartItems), '?'));
            $stm = $db->prepare("DELETE FROM cartitem WHERE cartitem_id IN ($placeholders)");
            $stm->execute($selectedCartItems);
            redirect();
        }
    }
    $selectedCart = $_POST['cartChkBox'] ?? [];
    if (!empty($selectedCart)) {
        $_SESSION['chk-carts'] = $selectedCart;
        $_SESSION['voucherCode'] = "";
        $_SESSION['voucherAmount'] = "";
        redirect('checkOut.php');
    }

    $qty = req('quantity');
    $cartItemId = req('cartItemId');

    if (req('deleteId') != null) {
        $cartItemId = req('deleteId');
        $stm = $db->prepare('DELETE FROM cartitem WHERE cartitem_id = ?');
        $stm->execute([$cartItemId]);
        redirect();
    } else {
        $stm = $db->prepare('
        SELECT ci.quantity, p.COUNTINSTOCK
        FROM cartItem AS ci
        INNER JOIN product AS p ON ci.product_id = p.product_id
        WHERE ci.cartItem_id = ?
        ');
        $stm->execute([$cartItemId]);
        $result = $stm->fetch();
        if ($qty > 0 && is_numeric($qty)) {
            if ($qty <= $result->COUNTINSTOCK) {
                // Allow update if the new quantity does not exceed the stock
                $stm = $db->prepare('UPDATE cartitem SET quantity = ? WHERE cartitem_id = ?');
                $stm->execute([$qty, $cartItemId]);
            } elseif ($qty < $result->quantity) {
                // Allow decrease operation even if the cartItem quantity exceeds stock
                $stm = $db->prepare('UPDATE cartitem SET quantity = ? WHERE cartitem_id = ?');
                $stm->execute([$qty, $cartItemId]);
            } else {
                $_qtyerr = "Not enough stock...";
            }
        } else {
            $_qtyerr = "Invalid quantity...";
        }
    }
}

if (is_get()) {
    $productName = req('keyword');
    $_SESSION['searchCart'] = $productName;
}
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart Page</title>
    <link rel="stylesheet" href="../css/cart.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="../js/cart.js"></script>
</head>

<body>

    <div class="container">

        <h1>Shopping Cart</h1>
        <div class="custom-breadcrumb">
            Home / Shopping Cart
        </div>

        <form method="GET">
            <!-- Search bar -->
            <div class="search-bar">
                <input type="text" name="keyword" placeholder="Search product by name" value="<?php echo isset($_SESSION['searchCart']) ? $_SESSION['searchCart'] :  '' ?>">
                <button type="submit">Search</button>
            </div>
        </form>

        <form id="cartForm" method="post">
            <div class="select-all-container">
                <!-- Select All Check -->
                <div class="select-all-checkbox">
                    <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll()">
                    <label for="selectAllCheckbox">Select All (<span id="totalItemsCount">0</span>)</label>
                </div>

                <!-- Delete Selected Button -->
                <div class="delete-selected">
                    <button type="submit" name="deleteSelected" class="delete-btn">Delete</button>
                </div>
            </div>


            <table>
                <thead>
                    <tr>
                        <th>Select</th>
                        <th>Product</th>
                        <th>Unit Price</th>
                        <th>Quantity</th>
                        <th>Total Price</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $searchKeyword = $_SESSION['searchCart'] ?? '';
                    $searchKeyword = trim($searchKeyword); // Trim any leading/trailing spaces

                    if (!empty($searchKeyword)) {
                        $searchKeyword = '%' . $searchKeyword . '%'; // Add wildcards for the LIKE clause
                        $stm = $db->prepare('
                            SELECT i.*, p.name, pi.image, p.countinstock, p.price
                            FROM cartitem AS i
                            JOIN product AS p ON i.product_ID = p.product_id
                            JOIN productimage AS pi ON p.product_id = pi.product_id
                            WHERE i.cart_id = ? AND pi.sequence = "head" AND p.name LIKE ?
                        ');
                        $stm->execute([$member->CART_ID, $searchKeyword]);
                    } else {
                        $stm = $db->prepare('
                            SELECT i.*, p.name, pi.image, p.countinstock, p.price
                            FROM cartitem AS i
                            JOIN product AS p ON i.product_ID = p.product_id
                            JOIN productimage AS pi ON p.product_id = pi.product_id
                            WHERE i.cart_id = ? AND pi.sequence = "head"
                        ');
                        $stm->execute([$member->CART_ID]);
                    }

                    $arr = $stm->fetchAll();
                    ?>
                    <?php if ($arr != null): ?>

                        <?php foreach ($arr as $i) : ?>

                            <tr>
                                <!-- Checkbox for selecting the product -->
                                <td>
                                    <?php if ($i->QUANTITY > $i->countinstock): ?>
                                        Out Of Stock
                                    <?php else: ?>
                                        <label class="custom-checkbox">
                                            <input type="checkbox" class="product-checkbox" name="cartChkBox[]" value="<?= $i->CARTITEM_ID ?>">
                                            <span class="checkmark"></span>
                                        </label>
                                    <?php endif ?>

                                </td>
        </form>
        <!-- Product image and name -->
        <td>
            <div class="product-info">
                <img class="product-img" src="data:image/jpg;charset=utf8;base64,<?php echo base64_encode($i->image); ?>" />
                <div class="product-name">
                    <?= $i->name ?>
                </div>
            </div>
        </td>

        <!-- Unit price of the product -->
        <td class="unit-price">RM
            <?= number_format($i->price, 2) ?>
        </td>


        <!-- Quantity adjustment form -->
        <td>
            <?php if ($i->countinstock == 0): ?>
                <button type="button" disabled>-</button>
                <span class="quantity" style="width: 25px; text-align:center;"><?= $i->QUANTITY ?></span>
                <button type="button" disabled>+</button>

            <?php elseif ($i->QUANTITY >= $i->countinstock): ?>
                <input type="text" id="notEnoughStockProductname_<?= $i->CARTITEM_ID ?>" value="<?= $i->name ?>" hidden="true">
                <form method="POST" id="qtyUpdate_<?= $i->CARTITEM_ID ?>">
                    <button type="button" id="decrease_<?= $i->CARTITEM_ID ?>">-</button>
                    <span><input type="text" name="quantity" value="<?= $i->QUANTITY ?>" id="quantityInput_<?= $i->CARTITEM_ID ?>" style="width: 25px; text-align:center;"></span>
                    <button type="button" id="notEnoughStock_<?= $i->CARTITEM_ID ?>" disabled value="true">+</button>
                    <input type="hidden" name="cartItemId" value="<?= $i->CARTITEM_ID ?>">
                </form>
            <?php else: ?>
                <form method="POST" id="qtyUpdate_<?= $i->CARTITEM_ID ?>">
                    <button type="button" id="decrease_<?= $i->CARTITEM_ID ?>">-</button>
                    <span><input type="text" name="quantity" value="<?= $i->QUANTITY ?>" id="quantityInput_<?= $i->CARTITEM_ID ?>" style="width: 25px; text-align:center;"></span>
                    <button type="button" id="increase_<?= $i->CARTITEM_ID ?>">+</button>
                    <input type="hidden" name="cartItemId" value="<?= $i->CARTITEM_ID ?>">
                </form>



            <?php endif; ?>
        </td>

        <!-- Placeholder for product total -->
        <td class="product-total">RM</td>

        <!-- Delete button -->
        <td>
            <form method="POST" style="display:inline;" onsubmit="return confirmDelete('<?= $i->name ?>');">
                <input type="hidden" name="deleteId" value="<?= $i->CARTITEM_ID ?>">
                <button type="submit" class="delete-btn">Delete</button>
            </form>

        </td>
        </tr>
    <?php endforeach; ?>
<?php else:  ?>
    <?php if (isset($_SESSION['searchCart']) && !empty($_SESSION['searchCart'])): ?>
        <tr id="search-wrong">
            <td colspan="6">No cart item found</td>
        </tr>
    <?php else:  ?>
        <!-- Display a message when no products are in the cart -->
        <tr>
            <td colspan="6" class="no-products">
                No products available.
                <a href="../product/product.php" style="color: red;">Go Shopping Now</a>
            </td>
        </tr>
    <?php endif; ?>

<?php endif; ?>

</tbody>


</table>


<div class="cart-total">
    <div class="total-row">Total:</div>
    <div class="total-price" id="cartTotal">RM0.00</div>
    <div class="shipping-msg" id="shippingMessage"></div>
</div>



<div class="checkOut">
    <button type="button" class="checkout" onclick="submitForm()">Check Out</button>
</div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var allProductRows = document.querySelectorAll('tbody tr');
            // Function to update the total number of items in the table
            function updateTotalItemsCount() {
                var totalItems = document.querySelectorAll('.product-checkbox').length;
                totalItemsCount.innerText = totalItems;
            }
            updateTotalItemsCount();

            allProductRows.forEach(function(row) {
                calculateProductTotal(row);
            });

            function calculateProductTotal(row) {
                var checkbox = row.querySelector('.product-checkbox');
                if (checkbox && !checkbox.closest('tr').querySelector('.product-checkbox:disabled')) {
                    var unitPrice = parseFloat(row.querySelector('.unit-price').innerText.replace('RM', ''));
                    var quantity = parseInt(row.querySelector('input[name="quantity"]').value);
                    var productTotal = unitPrice * quantity;
                    row.querySelector('.product-total').innerText = 'RM' + productTotal.toFixed(2);
                }
            }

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
                updateTotalPrice(); // Update the total price when toggling all
            }

            function updateSelectAllState() {
                // Check if all enabled checkboxes are checked
                const allChecked = Array.from(checkboxes).every(
                    (checkbox) => checkbox.checked || checkbox.disabled
                );
                // Update the "Select All" checkbox state
                selectAllCheckbox.checked = allChecked;
                updateTotalPrice(); // Update the total price when toggling individual checkboxes
            }

            function updateTotalPrice() {
                var total = 0;
                var shippingFee = 0;
                var checkedCheckboxes = document.querySelectorAll('.product-checkbox:checked');
                if (checkedCheckboxes.length > 0) {
                    checkedCheckboxes.forEach(function(checkbox) {
                        var row = checkbox.closest('tr');
                        var unitPrice = parseFloat(row.querySelector('.unit-price').innerText.replace('RM', ''));
                        var quantity = parseInt(row.querySelector('input[name="quantity"]').value);
                        total += unitPrice * quantity;
                    });
                    shippingFee = total < 100 ? 25 : 0;
                    document.getElementById('cartTotal').innerText = 'RM' + (total + shippingFee).toFixed(2);
                    document.getElementById('shippingMessage').innerText = shippingFee > 0 ? 'Shipping Fee: RM25.00' : 'Free Shipping!';
                } else {
                    document.getElementById('cartTotal').innerText = 'RM0.00';
                    document.getElementById('shippingMessage').innerText = ''
                }

            }

        });

        document.addEventListener('DOMContentLoaded', function() {
            var QtyError = document.getElementById("status").value;
            if (QtyError && QtyError.trim() !== "") {
                alert(QtyError);
            }
        });

        function submitForm() {
            var form = document.getElementById('cartForm');
            form.submit();
        }

        function submitForm() {
            var checkedCheckboxes = document.querySelectorAll('.product-checkbox:checked');
            if (checkedCheckboxes.length === 0) {
                alert("Please select at least one product.");
            } else {
                var form = document.getElementById('cartForm');
                form.submit();
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            var notEnoughStockBtn = document.getElementById('notEnoughStock').value;
            var notEnoughStockAlertShown = sessionStorage.getItem('notEnoughStockAlertShown');


            if (notEnoughStockBtn && !notEnoughStockAlertShown) {
                var productName = document.getElementById('notEnoughStockProductname').value;
                alert('Not enough stock for product: ' + productName);
                sessionStorage.setItem('notEnoughStockAlertShown', 'true');
            }

        });

        document.addEventListener('DOMContentLoaded', function() {
            const qtyErr = <?= json_encode($_qtyerr ?? '') ?>;

            if (qtyErr) {
                alert(qtyErr);
            }
        });

        function confirmDelete(name) {
            return confirm(`Are you sure you want to delete ${name}?`);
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
                        alert("Please select at least one product to delete.");
                        event.preventDefault(); // Prevent form submission
                    } else {
                        // Dynamic confirmation alert
                        // Dynamic confirmation alert
                        const confirmMessage = selectedCount === 1 ?
                            `Do you want to remove the ${selectedCount} product?` :
                            `Do you want to remove the ${selectedCount} products?`;
                        const confirmDeletion = confirm(confirmMessage);
                        if (!confirmDeletion) {
                            // Prevent form submission if the user clicks "Cancel"
                            event.preventDefault();
                        }
                    }
                });
            }
        });
    </script>

    <?php include '../_foot.php'; ?>

</body>

</html>