<?
    // if(session.getAttribute("role") == null){
    //     response.sendRedirect("../login.jsp");
    // }
?>
<!-- <%@page import="entity.Cart, entity.Product, java.util.*" %>
<% List<Product> productList = (List<Product>) session.getAttribute("products");
   List<Cart> cartList = (List<Cart>) session.getAttribute("carts");
%> -->
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Cart Page</title>
<?
        $_title = 'Cart Page';
        include '../../_head.php';
?>
        <style>
            body {
                font-family: Arial, sans-serif;
                margin: 0;
                padding: 0;
                background-color: #f5f5f5;
            }

            a{
                color: #5E8A75;
            }

            h1 {
                text-align: center;
                color: #333;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 20px;
            }

            th, td {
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

            .cart-total {
                margin-top: 20px;
                text-align: right;
            }

            .checkout-btn {
                display: block;
                margin-top: 20px;
                padding: 10px 20px;
                background-color: #007bff;
                color: #fff;
                text-align: center;
                text-decoration: none;
                border-radius: 5px;
                transition: background-color 0.3s;
            }

            .checkout-btn:hover {
                background-color: #0056b3;
            }

            .select-all-checkbox {
                margin-bottom: 10px;
            }

            .discount-msg {
                margin-top: 10px;
                text-align: right;
                font-style: italic;
                color: #888;
            }

            .savings-msg {
                margin-top: 5px;
                text-align: right;
                font-weight: bold;
                color: #28a745;
            }

            .total-row {
                font-weight: bold;
            }

            .total-price {
                font-weight: bold;
                color: #333;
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

            .custom-breadcrumb{
                text-align: center;
                font-size: 14px;
                color: black;
                margin-bottom: 0px;
            }

            .quantity-control {
                display: flex;
                align-items: center;
            }

            .quantity-control button {
                margin: 0 5px;
            }

            .quantity {
                display: inline-block;
                min-width: 20px;
                text-align: center;
            }

            .checkOut {
                text-align: center;
            }

            .checkout {
                margin-top: 20px;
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

            .checkout:hover,
            .checkout:focus,
            .checkout:active  {
                background-color: #5E8A75;
                color: #fff;
                text-decoration: none;
            }
            .checkout:hover,
            .checkout:focus,
            .checkout:active {
                text-decoration: none;
            }

        </style>
    </head>
    <body>

        <!-- <% if ( session.getAttribute("QtyError") != null) { %>
        <input type="hidden" id="status" value="<%=  session.getAttribute("QtyError") %>">
        <% } %> -->

        <div class="container">
            <form id="cartForm" method="post" action="CheckOutServlet">
                <h1>Shopping Cart</h1>
                <div class="custom-breadcrumb">
                    Home / Shopping Cart
                </div>

                <!--                select all check -->
                <div class="select-all-checkbox">
                    <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll()">
                    <label for="selectAllCheckbox">Select All</label>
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
                        <!-- <% if (cartList != null && !cartList.isEmpty()) { %>
                        <% for (int i = 0; i < cartList.size(); i++) { %> -->
                        <tr>
                            <!-- Checkbox for selecting the product -->
                            <!-- <td><% if (cartList.get(i).getQty() > productList.get(i).getCountinstock()) { %>
                                Out Of Stock
                                <% } else { %>
                                <input type="checkbox" class="product-checkbox" name="cartChkBox" value="<%= cartList.get(i).getId() %>">
                                <% } %>
                                </form>
                            </td> -->

                            <!-- Product image and name -->
                            <!-- <td>
                                <div class="product-info">
                                    <img class="product-img" src="data:image/jpg;base64,<%= productList.get(i).getImage() %>" alt="<%= productList.get(i).getName() %>">
                                    <div class="product-name">
                                        <%= productList.get(i).getName() %>
                                    </div>
                                </div>
                            </td> -->

                            <!-- Unit price of the product -->
                            <td class="unit-price">RM
                                <%= productList.get(i).getPrice() %></td>

                            <!-- Quantity adjustment form -->
                            <!-- <td>
                                <% if (productList.get(i).getCountinstock() == 0) { %>
                                <button type="button" disabled>-</button>
                                <span class="quantity"><%= cartList.get(i).getQty() %></span>
                                <button type="button" disabled>+</button>
                                <% } else if (cartList.get(i).getQty() >= productList.get(i).getCountinstock()) { %>
                                <input type="text" id="notEnoughStockProductname" value="<%= productList.get(i).getName() %>" hidden="true">
                                <form action="CartServlet" method="post" id="qtyUpdate">
                                    <button type="submit" name="decrease" id="decrease">-</button>
                                    <span class="quantity"><%= cartList.get(i).getQty() %></span>
                                    <button type="button" id="notEnoughStock" disabled value="true">+</button>
                                    <input type="hidden" name="cartItemId" value="<%= cartList.get(i).getId() %>">
                                    <input type="hidden" name="quantity" value="<%= cartList.get(i).getQty() %>">
                                </form>
                                <% } else { %>
                                <form action="CartServlet" method="post" id="qtyUpdate">
                                    <button type="submit" name="decrease" id="decrease">-</button>
                                    <span class="quantity"><%= cartList.get(i).getQty() %></span>
                                    <button type="submit" name="increase">+</button>
                                    <input type="hidden" name="cartItemId" value="<%= cartList.get(i).getId() %>">
                                    <input type="hidden" name="quantity" value="<%= cartList.get(i).getQty() %>">
                                </form>
                                <% } %>
                            </td> -->


                            <!-- Placeholder for product total -->

                            <td class="product-total">RM</td>

                            <!-- Delete button -->
                            <td>
                                <a href="CartServlet?deleteId=<%= cartList.get(i).getId() %>" class="delete-btn">Delete</a>
                            </td>
                        </tr>
                        <!-- <% } %>
                        <% } else { %> -->
                        <!-- Display a message when no products are in the cart -->
                        <tr>
                            <td colspan="6" class="no-products">
                                No products available.
                                <a href="../product.jsp" style="color: red;">Go Shopping Now</a>
                            </td>
                        </tr>
                        <!-- <% } %> -->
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

            document.addEventListener('DOMContentLoaded', function () {
                var allProductRows = document.querySelectorAll('tbody tr');
                allProductRows.forEach(function (row) {
                    calculateProductTotal(row);
                });
                function calculateProductTotal(row) {
                    var unitPrice = parseFloat(row.querySelector('.unit-price').innerText.replace('RM', ''));
                    var quantity = parseInt(row.querySelector('.quantity').innerText);
                    var productTotal = unitPrice * quantity;
                    row.querySelector('.product-total').innerText = 'RM' + productTotal.toFixed(2);
                }

                var checkboxes = document.querySelectorAll('.product-checkbox');
                checkboxes.forEach(function (checkbox) {
                    checkbox.addEventListener('change', updateTotalPrice);
                    checkbox.addEventListener('change', updateSelectAllCheckbox);
                });
                var selectAllCheckbox = document.getElementById('selectAllCheckbox');
                if (selectAllCheckbox) {
                    selectAllCheckbox.addEventListener('change', toggleSelectAll);
                }


            });
            function updateSelectAllCheckbox() {
                var checkboxes = document.querySelectorAll('.product-checkbox');
                var selectAllCheckbox = document.getElementById('selectAllCheckbox');
                var allChecked = true;
                checkboxes.forEach(function (checkbox) {
                    if (!checkbox.checked) {
                        allChecked = false;
                    }
                });
                selectAllCheckbox.checked = allChecked;
            }

            function toggleSelectAll() {
                var checkboxes = document.querySelectorAll('.product-checkbox');
                var selectAllCheckbox = document.getElementById('selectAllCheckbox');
                checkboxes.forEach(function (checkbox) {
                    checkbox.checked = selectAllCheckbox.checked;
                });
                updateTotalPrice();
            }

            var checkboxes = document.querySelectorAll('.product-checkbox');
            checkboxes.forEach(function (checkbox) {
                checkbox.addEventListener('change', updateTotalPrice);
            });
            function updateTotalPrice() {
                var total = 0;
                var checkedCheckboxes = document.querySelectorAll('.product-checkbox:checked');
                var allProductRows = document.querySelectorAll('tbody tr');
                if (checkedCheckboxes.length > 0) {
                    checkedCheckboxes.forEach(function (checkbox) {
                        var row = checkbox.closest('tr');
                        var unitPrice = parseFloat(row.querySelector('.unit-price').innerText.replace('RM', ''));
                        var quantity = parseInt(row.querySelector('.quantity').innerText);
                        total += unitPrice * quantity;
                    });
                    var shippingFee = total < 1000 ? 25 : 0;
                    var totalPriceWithShipping = total + shippingFee;
                    allProductRows.forEach(function (row) {
                        var unitPrice = parseFloat(row.querySelector('.unit-price').innerText.replace('RM', ''));
                        var quantity = parseInt(row.querySelector('.quantity').innerText);
                        var productTotal = unitPrice * quantity;
                        row.querySelector('.product-total').innerText = 'RM' + productTotal.toFixed(2);
                    });
                    var shippingMessage = shippingFee > 0 ? 'Shipping Fee: RM25.00' : 'Free Shipping!';
                    document.getElementById('shippingMessage').innerText = shippingMessage;
                    document.getElementById('cartTotal').innerText = 'RM' + totalPriceWithShipping.toFixed(2);
                } else {
                    document.getElementById('cartTotal').innerText = 'RM0.00';
                    document.getElementById('shippingMessage').innerText = '';
                }
            }



            document.addEventListener('DOMContentLoaded', function () {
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

            document.addEventListener('DOMContentLoaded', function () {
                var notEnoughStockBtn = document.getElementById('notEnoughStock').value;
                var notEnoughStockAlertShown = sessionStorage.getItem('notEnoughStockAlertShown');
                
                
                if (notEnoughStockBtn && !notEnoughStockAlertShown) {
                    var productName = document.getElementById('notEnoughStockProductname').value;
                    alert('Not enough stock for product: ' + productName);
                    sessionStorage.setItem('notEnoughStockAlertShown', 'true');
                }

            });




        </script>
        <!-- <%@include file="../footer.jsp" %> -->

    </body>
</html>