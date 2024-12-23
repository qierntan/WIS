<?php

$manageOrder = "active";
include 'sideBar.php';

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Order Status</title>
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

        .action-buttons a {
            display: inline-block;
            padding: 6px 12px;
            margin-right: 8px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            transition: background-color 0.3s;
        }

        .action-buttons a:hover {
            background-color: #0056b3;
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

        .order-number:hover {
            cursor: pointer;
            text-decoration: underline;
            color: blue;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }

        .modal-content {
            position: fixed;
            top: 50%;
            left: 60%;
            transform: translate(-50%, -50%);
            max-width: 50%;
            max-height: 70%;
            overflow-y: auto;
            background-color: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.3);
        }

        .close {
            position: absolute;
            top: 10px;
            right: 10px;
            cursor: pointer;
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

            <div class="search-container">
                <input type="text" id="orderSearch" placeholder="Search by Order Number....">
            </div>


            <!-- Table Displaying Orders -->
            <div class="table-data">
                <table id="orderTable">
                    <thead>
                        <tr>
                            <th>ORDER NUMBER</th>
                            <th>MEMBER ID</th>
                            <th>TOTAL AMOUNT</th>
                            <th>PAYMENT METHOD</th>
                            <th>ORDER DATE</th>
                            <th>STATUS</th>
                            <th>STATUS ACTION</th>
                            <th>CANCEL ORDER STATUS</th>
                            <th>CANCEL ORDER ACTION</th>
                            <th>REVIEW STATUS</th>
                            <th>REVIEW</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stm = $db->prepare('
                        SELECT i.*, o.*, r.*
                        FROM cartitem AS i
                        JOIN orders AS o ON i.order_id = o.order_id
                        LEFT JOIN review AS r ON o.order_id = r.order_id
                        ');

                        $stm->execute();
                        $arr = $stm->fetchAll();
                        ?>
                        <?php foreach ($arr  as $i) : ?>
                        <tr>
                            <td class="order-number"><?= $i->ORDER_ID ?></td>
                            <td><?= $i->MEMBER_ID ?></td></td>
                            <td><?= $i->TOTALAMOUNT ?></td></td>
                            <td><?= $i->PAYMENTMETHOD ?></td></td>
                            <td><?= $i->ORDERDATE ?></td></td>
                            <td><?= $i->STATUS ?></td></td>
                            <td class="action-buttons">
                                <a href="ManageOrderStatus?orderNumber=<%= orderNumberList.get(i).getOrdernumber() %>&action=packaging">Packaging</a>
                                <a href="ManageOrderStatus?orderNumber=<%= orderNumberList.get(i).getOrdernumber() %>&action=shipping">Shipping</a>
                                <a href="ManageOrderStatus?orderNumber=<%= orderNumberList.get(i).getOrdernumber() %>&action=delivery">Delivery</a>
                            </td>
                        </tr>
                        <% } %>
                        <% } else { %>
                        <tr>
                            <td colspan="3">No Orders Found</td>
                        </tr>
                        <% } %>
                        <tr hidden="true" id="search-wrong">
                            <td colspan="6">No Orders Found</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Updated Modal Section (without Bootstrap) -->
            <div id="orderDetailsModal" class="modal">
                <div class="modal-content">
                    <span class="close">&times;</span>
                    <table>
                        <thead>
                            <tr>
                                <th>PRODUCT IMAGE</th>
                                <th>PRODUCT NAME</th>
                                <th>QUANTITY</th>
                                <th>TOTAL PRICE</th>
                            </tr>
                        </thead>
                        <tbody id="orderDetailsBody">
                            <!-- Content will be dynamically populated here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </section>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>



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
                    $('#search-wrong').show();
                } else {
                    $('#search-wrong').hide();
                }

            });

            var modal = document.getElementById('orderDetailsModal');
            var closeModalButton = modal.querySelector('.close');

            closeModalButton.addEventListener('click', function() {
                modal.style.display = 'none';
            });

            window.addEventListener('click', function(event) {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });

            var orderNumberElements = document.querySelectorAll('.order-number');

            orderNumberElements.forEach(function(element) {
                element.addEventListener('click', function() {
                    var orderNumber = element.textContent.trim();

                    var modalBody = document.getElementById('orderDetailsBody');
                    modalBody.innerHTML = '';

                    <
                    %
                    for (int i = 0; i < orderitemList.size(); i++) {
                        % >
                        if ("<%= orderitemList.get(i).getOrdernumber() %>" === orderNumber) {
                            var productRow = `
                        <tr>
                            <td><img class="product-img" src="data:image/jpg;base64,<%= productList.get(i).getImage() %>" alt="<%= productList.get(i).getName() %>"></td>
                            <td><%= productList.get(i).getName() %></td>
                            <td><%= orderitemList.get(i).getQty() %></td>
                            <td><%= String.format("%.2f", orderitemList.get(i).getTotalprice()) %></td>
                        </tr>
                    `;
                            modalBody.innerHTML += productRow;
                        } <
                        %
                    } % >

                    modal.style.display = 'block';
                });
            });
        });
    </script>
</body>

</html>