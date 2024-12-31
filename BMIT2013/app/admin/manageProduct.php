<?php
ob_start();
session_start();
require '../_base.php';
$manageProduct = "active";
include 'sideBar.php';

// Define products per page
$productsPerPage = 10;

// Get the current page or set default to 1
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $productsPerPage;

// Fetch the products for the current page with correct LIMIT
$stm = $db->prepare('
    SELECT p.*, pi.IMAGE 
    FROM product p 
    JOIN productimage pi ON p.PRODUCT_ID = pi.PRODUCT_ID 
    JOIN category c ON p.CATEGORY_ID = c.CATEGORY_ID
    WHERE pi.SEQUENCE = "head" AND c.STATUS = "active"
    LIMIT :offset, :limit');
$stm->bindParam(':offset', $offset, PDO::PARAM_INT);
$stm->bindParam(':limit', $productsPerPage, PDO::PARAM_INT);
$stm->execute();
$productListt = $stm->fetchAll(PDO::FETCH_ASSOC);

// Fetch total number of products for pagination
$stm = $db->prepare('SELECT COUNT(*) FROM product');
$stm->execute();
$totalProducts = $stm->fetchColumn();

// Calculate total pages
$totalPages = ceil($totalProducts / $productsPerPage);

// Fetch product images grouped by product ID
$productImages = [];
$stm = $db->prepare('SELECT * FROM productimage');
$stm->execute();
foreach ($stm->fetchAll(PDO::FETCH_ASSOC) as $image) {
    $productImages[$image['PRODUCT_ID']][] = $image;
}

// Fetch product images grouped by product ID
$productImages = [];
$stm = $db->prepare('SELECT * FROM productimage');
$stm->execute();
foreach ($stm->fetchAll(PDO::FETCH_ASSOC) as $image) {
    $productImages[$image['PRODUCT_ID']][] = $image;
}

// Fetch head images
$stm = $db->prepare('SELECT * FROM productimage pi JOIN product p ON pi.PRODUCT_ID = p.PRODUCT_ID WHERE pi.SEQUENCE = "head"');
$stm->execute();
$headImage = $stm->fetchAll(PDO::FETCH_ASSOC);

// Fetch continue images
$stm = $db->prepare('SELECT * FROM productimage pi JOIN product p ON pi.PRODUCT_ID = p.PRODUCT_ID WHERE pi.SEQUENCE = "continue"');
$stm->execute();
$continueImage = $stm->fetchAll(PDO::FETCH_ASSOC);

// Handle add form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $productName = $_POST['name'] ?? '';
    $price = $_POST['price'] ?? 0;
    $description = $_POST['description'] ?? '';
    $countInStock = $_POST['countInStock'] ?? 0;
    $prodType = $_POST['prodType'] ?? '';

    // Handle uploaded images
    $headImage = $_FILES['headImage'] ?? null;
    $continueImages = [$_FILES['continueImages1'] ?? null, $_FILES['continueImages2'] ?? null, $_FILES['continueImages3'] ?? null];

    $stm = $db->prepare('SELECT * FROM category WHERE CATEGORY_NAME = ?');
    $stm->execute([$prodType]);
    $r = $stm->fetch(PDO::FETCH_ASSOC);
    if (!$r) {
        $_SESSION['ProductMessage'] = 'Invalid product category.';
        redirect();
        exit;
    }
    $categoryId = $r['CATEGORY_ID'];

    if (empty($productName) || empty($description)) {
        $_SESSION['ProductMessage'] = 'Product name or Description are required.';
    } elseif ($price <= 0 || $countInStock <= 0) {
        $_SESSION['ProductMessage'] = 'Price or Count In Stock need to be greater than 1.';
    } else {
        try {
            $productId = 'P' . sprintf('%03d', rand(000, 999));
            // Insert product into the database
            $stm = $db->prepare('INSERT INTO product (PRODUCT_ID, NAME, PRICE, DESCRIPTION, COUNTINSTOCK, PRODTYPE, STATUS, CATEGORY_ID) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stm->execute([$productId, $productName, $price, $description, $countInStock, $prodType, 'active', $categoryId]);

            // Insert head image
            if ($headImage && $headImage['error'] === 0) {
                $headImageData = file_get_contents($headImage['tmp_name']);
                $imageId = 'PI' . sprintf('%03d', rand(000, 999));
                $stm = $db->prepare('INSERT INTO productimage (IMAGE_ID, PRODUCT_ID, IMAGE, SEQUENCE) VALUES (?, ?, ?, "head")');
                $stm->execute([$imageId, $productId, $headImageData]);
            }

            // Insert continue images
            foreach ($continueImages as $index => $continueImage) {
                if ($continueImage && $continueImage['error'] === 0) {
                    $imageData = file_get_contents($continueImage['tmp_name']);
                    $imageId = 'PI' . sprintf('%03d', rand(000, 999));
                    $stm = $db->prepare('INSERT INTO productimage (IMAGE_ID, PRODUCT_ID, IMAGE, SEQUENCE) VALUES (?, ?, ?, "continue")');
                    $stm->execute([$imageId, $productId, $imageData]);
                }
            }

            $_SESSION['ProductMessage'] = 'Product added successfully';
        } catch (Exception $e) {
            $_SESSION['ProductMessage'] = 'Error adding product: ' . $e->getMessage();
            if ($e instanceof PDOException && $e->errorInfo[1] == 1062) {
                $_SESSION['ProductMessage'] = 'Product ID already exists';
            }
        }
    }
    redirect();
    exit;
}

// Handle update status form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'updateStatus') {
    $productId = $_POST['Id'] ?? '';
    $status = $_POST['status'] ?? '';

    try {
        // Update product in the database
        $stm = $db->prepare('UPDATE product SET STATUS = ? WHERE PRODUCT_ID = ?');
        $stm->execute([$status, $productId]);

        $_SESSION['ProductMessage'] = 'Product Status Updated Successfully';
    } catch (Exception $e) {
        $_SESSION['ProductMessage'] = 'Error Updating product Status: ' . $e->getMessage();
    }
    redirect();
    exit;
}


// Handle update form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $productId = $_POST['Id'] ?? '';
    $productName = $_POST['name'] ?? '';
    $price = $_POST['price'] ?? 0;
    $description = $_POST['description'] ?? '';
    $countInStock = $_POST['countInStock'] ?? 0;
    $prodType = $_POST['prodType'] ?? '';

    if (empty($productName) || empty($description)) {
        $_SESSION['ProductMessage'] = 'Product name or Description are required.';
    } elseif ($price <= 0 || $countInStock <= 0) {
        $_SESSION['ProductMessage'] = 'Price or Count In Stock need to be greater than 1.';
    } else {
        try {
            // Update product in the database
            $stm = $db->prepare('UPDATE product SET NAME = ?, PRICE = ?, DESCRIPTION = ?, COUNTINSTOCK = ?, PRODTYPE = ? WHERE PRODUCT_ID = ?');
            $stm->execute([$productName, $price, $description, $countInStock, $prodType, $productId]);

            // Handle uploaded images
            $headImage = $_FILES['headImage'] ?? null;
            $continueImages = [$_FILES['continueImages1'] ?? null, $_FILES['continueImages2'] ?? null, $_FILES['continueImages3'] ?? null];

            // Update head image if provided
            if ($headImage && $headImage['error'] === 0) {
                $headImageData = file_get_contents($headImage['tmp_name']);
                $stm = $db->prepare('UPDATE productimage SET IMAGE = ? WHERE PRODUCT_ID = ? AND SEQUENCE = "head"');
                $stm->execute([$headImageData, $productId]);
            }

            // Delete old continue images if new ones are provided
            $newContinueImages = array_filter($continueImages, function ($image) {
                return $image && $image['error'] === 0;
            });

            if (!empty($newContinueImages)) {
                $deleteStm = $db->prepare('DELETE FROM productimage WHERE PRODUCT_ID = ? AND SEQUENCE = "continue"');
                $deleteStm->execute([$productId]);

                // Insert new continue images
                foreach ($newContinueImages as $index => $continueImage) {
                    $imageData = file_get_contents($continueImage['tmp_name']);
                    $imageId = 'PI' . sprintf('%03d', rand(000, 999));
                    $stm = $db->prepare('INSERT INTO productimage (IMAGE_ID, PRODUCT_ID, IMAGE, SEQUENCE) VALUES (?, ?, ?, "continue")');
                    $stm->execute([$imageId, $productId, $imageData]);
                }
            }

            $_SESSION['ProductMessage'] = 'Product Edited successfully';
        } catch (Exception $e) {
            $_SESSION['ProductMessage'] = 'Error updating product: ' . $e->getMessage();
        }
    }
    redirect();
    exit;
}

// Handle delete submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $productId = $_POST['Id'] ?? '';
    // Check if the product is referenced in the cartitem table
    $stm = $db->prepare('SELECT COUNT(*) FROM cartitem WHERE PRODUCT_ID = ?');
    $stm->execute([$productId]);
    $productInCart = $stm->fetchColumn();

    $stm = $db->prepare('SELECT * FROM orderitem oi JOIN product p ON oi.PRODUCT_ID = p.PRODUCT_ID WHERE oi.PRODUCT_ID = ?');
    $stm->execute([$productId]);
    $productInOrder = $stm->fetchColumn();

    if ($productInCart > 0) {
        $_SESSION['ProductMessage'] = 'Cannot delete product. It is in use in one or more carts.';
        redirect();
        exit;
    } else if($productInOrder){
        $_SESSION['ProductMessage'] = 'Cannot delete product. It is in currently in an order.';
        redirect();
        exit;
    }else {
        // Proceed with deleting the product and its associated images
        $stm = $db->prepare('DELETE FROM productimage WHERE PRODUCT_ID = ?');
        $stm->execute([$productId]);

        
        $stm = $db->prepare('DELETE FROM product WHERE PRODUCT_ID = ?');
        $stm->execute([$productId]);

        $_SESSION['ProductMessage'] = 'Product Deleted Successfully';
        redirect();
        exit;
    }
}

$productMessage = $_SESSION['ProductMessage'] ?? null;
$role = $_SESSION['role'] ?? null;
ob_end_flush();
?>


<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/manageProduct.css">
</head>

<body>

    <!-- CONTENT -->
    <section id="content">
        <!-- MAIN -->
        <main>
            <div class="head-title">
                <div class="left">
                    <h1 style="font-weight: bold;">Manage Product</h1>
                    <ul class="breadcrumb">
                        <li>
                            <div class="search" style="margin-top: 15px;">
                                <label for="productSearch" class="form-label"></label>
                                <form id="searchForm" method="get">
                                    <input type="text" class="form-control" id="productSearch" name="search" placeholder="Search Product ID Here..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                                </form>
                            </div>
                        </li>
                    </ul>
                </div>
                <!-- Add Product Button -->
                <button onclick="showAddForm()" class="add-product-button">+ Add Product</button>
            </div>

            <!-- Table Displaying Products -->
            <div class="table-data">
                <div class="product">
                    <table>
                        <thead>
                            <tr>
                                <th>IMAGE</th>
                                <th>
                                <a href="?sort=id&order=<?= ($_GET['order'] ?? 'asc') === 'asc' ? 'desc' : 'asc' ?>">ID</a>

                                </th>
                                <th>NAME</th>
                                <th>PRICE</th>
                                <th>DESCRIPTION</th>
                                <th>COUNT IN STOCK</th>
                                <th>STOCK STATUS</th>
                                <th>PRODUCT TYPE</th>
                                <th>PRODUCT STATUS</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody class="mProduct">
                            <?php
                            // Determine sorting order
                            $sortOrder = $_GET['order'] ?? 'asc';
                            //$sortOrder = $sortOrder === 'desc' ? 'DESC' : 'ASC';
                            $sortColumn = isset($_GET['sort']) && $_GET['sort'] === 'id' ? 'p.PRODUCT_ID' : 'p.PRODUCT_ID';

                            // Search functionality
                            $search = $_GET['search'] ?? '';
                            $searchQuery = $search ? ' AND p.PRODUCT_ID LIKE :search' : '';

                            // Fetch the products for the current page with correct LIMIT and ORDER BY
                            $stm = $db->prepare("
                                SELECT p.*, pi.IMAGE 
                                FROM product p 
                                JOIN productimage pi ON p.PRODUCT_ID = pi.PRODUCT_ID 
                                JOIN category c ON p.CATEGORY_ID = c.CATEGORY_ID
                                WHERE pi.SEQUENCE = 'head' AND c.STATUS = 'active' $searchQuery
                                ORDER BY $sortColumn $sortOrder
                                LIMIT :offset, :limit");
                            if ($search) {
                                $stm->bindValue(':search', '%' . $search . '%', PDO::PARAM_STR);
                            }
                            $stm->bindParam(':offset', $offset, PDO::PARAM_INT);
                            $stm->bindParam(':limit', $productsPerPage, PDO::PARAM_INT);
                            $stm->execute();
                            $productListt = $stm->fetchAll(PDO::FETCH_ASSOC);

                            if (empty($productListt)) {
                                echo '<tr><td colspan="10" style="color: red; text-align: center;">Product not found</td></tr>';
                            } else {
                                foreach ($productListt as $product) {
                                    // Determine stock status
                                    $stockStatus = '';
                                    $stockStatusColor = '';
                                    if ($product['COUNTINSTOCK'] <= 2 && $product['COUNTINSTOCK'] > 0) {
                                        $stockStatus = 'Low';
                                        $stockStatusColor = 'style="color:red;"';
                                    } elseif ($product['COUNTINSTOCK'] >= 10) {
                                        $stockStatus = 'Normal';
                                        $stockStatusColor = 'style="color:green;"';
                                    } elseif ($product['COUNTINSTOCK'] < 10 && $product['COUNTINSTOCK'] > 2) {
                                        $stockStatus = 'Restock';
                                        $stockStatusColor = 'style="color:orange;"';
                                    } else {
                                        $stockStatus = 'Out of Stock';
                                        $stockStatusColor = 'style="color:red;"';
                                    }
                            ?>
                                    <tr>
                                        <td><img class="product-image" src="data:image/jpeg;base64,<?= base64_encode($product['IMAGE']) ?>" alt="<?= htmlspecialchars($product['NAME']) ?>"></td>
                                        <td class="productId"><?= $product['PRODUCT_ID'] ?></td>
                                        <td><?= $product['NAME'] ?></td>
                                        <td><?= $product['PRICE'] ?></td>
                                        <td><?= $product['DESCRIPTION'] ?></td>
                                        <td><?= $product['COUNTINSTOCK'] ?></td>
                                        <td <?= $stockStatusColor ?>><?= $stockStatus ?></td>
                                        <td><?= $product['PRODTYPE'] ?></td>
                                        <td>
                                            <form method="post" class="status-form" style="display:inline;">
                                                <select name="status" class="status-select" data-product-id="<?= $product['PRODUCT_ID'] ?>" onchange="this.form.submit()" required>
                                                    <option value="active" <?= $product['STATUS'] == 'active' ? 'selected' : '' ?>>Active</option>
                                                    <option value="inactive" <?= $product['STATUS'] == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                                </select>
                                                <input type="hidden" name="Id" value="<?= $product['PRODUCT_ID'] ?>">
                                                <input type="hidden" name="action" value="updateStatus">
                                            </form>
                                        </td>
                                        <td>
                                            <button onclick="showEditForm('<?= $product['PRODUCT_ID'] ?>', '<?= $product['NAME'] ?>', '<?= $product['PRICE'] ?>', '<?= $product['DESCRIPTION'] ?>', '<?= $product['COUNTINSTOCK'] ?>', '<?= $product['PRODTYPE'] ?>')" class="edit-button"> Edit</button>
                                            <?php if (!$role || $role !== 'staff') { ?>
                                                <form method="post" style="display:inline;">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="Id" value="<?= $product['PRODUCT_ID'] ?>">
                                                    <button onclick="return confirmDeleteMsg()" class="delete-button"> Delete</button>
                                                </form>
                                            <?php } ?>
                                        </td>
                                    </tr>
                            <?php
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="pagination">
                <?php if ($page > 1) { ?>
                    <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&sort=<?= urlencode($sortColumn) ?>&order=<?= urlencode($sortOrder) ?>">Previous</a>
                <?php } ?>
                <span>Page <?= $page ?> of <?= $totalPages ?></span>
                <?php if ($page < $totalPages) { ?>
                    <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&sort=<?= urlencode($sortColumn) ?>&order=<?= urlencode($sortOrder) ?>">Next</a>
                <?php } ?>
            </div>

            <input type="hidden" id="ProdStatus" value="<?= $productMessage ?>">
        </main>
        <!-- MAIN -->
    </section>
    <!-- CONTENT -->

    <!-- Add Product -->
    <div id="addProductModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close-button" onclick="hideAddForm()">&times;</span>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                <label for="productName">Product Name:</label>
                <input type="text" id="name" name="name" required><br>
                <label for="headImage">Head Image</label>
                <div id="headImageDropArea" class="drop-area">
                    <p>Drag & Drop Head Image Here or Click to Upload</p>
                    <input type="file" id="headImage" name="headImage" accept="image/*" required hidden>
                </div>

                <div id="continueImageDropArea1" class="drop-area">
                    <p>Continue Image 1</p>
                    <input type="file" id="continueImages1" name="continueImages1" accept="image/*" hidden>
                </div>

                <div id="continueImageDropArea2" class="drop-area">
                    <p>Continue Image 2</p>
                    <input type="file" id="continueImages2" name="continueImages2" accept="image/*" hidden>
                </div>

                <div id="continueImageDropArea3" class="drop-area">
                    <p>Continue Image 3</p>
                    <input type="file" id="continueImages3" name="continueImages3" accept="image/*" hidden>
                </div>
                <label for="productPrice">Price:</label>
                <input type="number" id="price" name="price" step="0.01" required><br>
                <label for="description">Description:</label>
                <textarea id="description" name="description" rows="4" cols="50" required></textarea><br>
                <label for="productCountInStock">Count in Stock:</label>
                <input type="number" id="countInStock" name="countInStock" required><br>
                <label>Product Category:</label>
                <select name="prodType" id="prodType" required>
                    <option value="">Select a Category</option>
                    <?php
                    // Fetch active categories from the database
                    $stm = $db->prepare("SELECT CATEGORY_NAME FROM category WHERE STATUS = 'Active'");
                    $stm->execute();
                    $categories = $stm->fetchAll(PDO::FETCH_ASSOC);

                    // Loop through categories and add them as options
                    foreach ($categories as $category) {
                        echo '<option value="' . htmlspecialchars($category['CATEGORY_NAME']) . '">' . htmlspecialchars($category['CATEGORY_NAME']) . '</option>';
                    }
                    ?>
                </select>
                <input type="submit" name="add" value="Add Product">
                <button type="button" class="cancel-button" onclick="hideAddForm()">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Edit Product -->
    <div id="updateModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close-button" onclick="hideUpdateForm()">&times;</span>
            <form id="updateForm" method="POST" enctype="multipart/form-data" class="update-form">
                <input type="hidden" name="action" value="update">
                <input type="hidden" id="productId" name="Id">
                <label for="productName">Product Name :</label>
                <input type="text" id="productName" name="name">
                <label for="productPrice">Product Price :</label>
                <input type="number" step="0.01" id="productPrice" name="price">
                <label for="description">Description :</label>
                <input type="text" id="prodDescription" name="description">

                <label for="headImage">Change Head Image</label>
                <div id="headImageDropAreaEdit" class="drop-area">
                    <p>Drag & Drop Head Image Here or Click to Upload</p>
                    <input type="file" id="headImageEdit" name="headImage" accept="image/*" hidden>
                </div>

                <div id="continueImageDropArea1Edit" class="drop-area">
                    <p>Change Continue Image 1</p>
                    <input type="file" id="continueImages1Edit" name="continueImages1" accept="image/*" hidden>
                </div>

                <div id="continueImageDropArea2Edit" class="drop-area">
                    <p>Change Continue Image 2</p>
                    <input type="file" id="continueImages2Edit" name="continueImages2" accept="image/*" hidden>
                </div>

                <div id="continueImageDropArea3Edit" class="drop-area">
                    <p>Change Continue Image 3</p>
                    <input type="file" id="continueImages3Edit" name="continueImages3" accept="image/*" hidden>
                </div>

                <label for="productCountInStock">Count In Stock :</label>
                <input type="number" id="countInStock" name="countInStock">
                <label for="prodType">Product Type :</label>
                <select name="prodType" id="prodType" required>
                    <option value="">Select a Category</option>
                    <?php
                    // Fetch active categories from the database
                    $stm = $db->prepare("SELECT CATEGORY_NAME FROM category WHERE STATUS = 'Active'");
                    $stm->execute();
                    $categories = $stm->fetchAll(PDO::FETCH_ASSOC);

                    // Loop through categories and add them as options
                    foreach ($categories as $category) {
                        echo '<option value="' . htmlspecialchars($category['CATEGORY_NAME']) . '">' . htmlspecialchars($category['CATEGORY_NAME']) . '</option>';
                    }
                    ?>
                </select>
                <input type="submit" value="Update">
                <button type="button" class="cancel-button" onclick="hideUpdateForm()">Cancel</button>
            </form>
        </div>
    </div>

    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <script>
        function showAddForm() {
            document.getElementById('addProductModal').style.display = "block";
        }

        function hideAddForm() {
            document.getElementById('addProductModal').style.display = "none";
        }

        function showEditForm(prodId, prodName, prodPrice, prodDescription, countInStock, prodType) {
            var modal = document.getElementById('updateModal');
            var form = document.getElementById('updateForm');
            modal.style.display = "block";

            // Populate the form fields
            form.elements['Id'].value = prodId;
            form.elements['name'].value = prodName;
            form.elements['price'].value = prodPrice;
            form.elements['description'].value = prodDescription;
            form.elements['countInStock'].value = countInStock;
            form.elements['prodType'].value = prodType;
        }

        function hideUpdateForm() {
            document.getElementById('updateModal').style.display = "none";
        }

        function confirmDeleteMsg() {
            return confirm("Are you confirm to delete this product?");
        }

        document.getElementById("productSearch").addEventListener("input", function() {
            var input = this.value.trim().toLowerCase();
            var rows = document.querySelectorAll(".mProduct tr");
            var found = false;

            rows.forEach(function(row) {
                var idCell = row.querySelector(".productId");
                if (idCell && idCell.textContent.trim().toLowerCase().includes(input)) {
                    row.style.display = "";
                    found = true;
                } else {
                    row.style.display = "none";
                }
            });

            if (!found) {
                var tbody = document.querySelector(".mProduct");
                var notFoundRow = document.createElement("tr");
                notFoundRow.innerHTML = '<td colspan="10" style="color: red; text-align: center;">Product not found</td>';
                tbody.appendChild(notFoundRow);
            } else {
                var notFoundRow = document.querySelector(".mProduct tr[style='color: red; text-align: center;']");
                if (notFoundRow) {
                    notFoundRow.remove();
                }
            }
        });

        // Handle messages
        var ltStatus = document.getElementById("ProdStatus").value;
        if (ltStatus === "Product name or Description are required. Price or Count In Stock need to be greater than 1") {
            swal("Sorry", ltStatus, "error");
        } else if (ltStatus === "Product added successfully") {
            swal("Congrats", ltStatus, "success");
        } else if (ltStatus === "Price or Count In Stock need to be greater than 1") {
            swal("Sorry", ltStatus, "error");
        } else if (ltStatus === "Product Edited successfully") {
            swal("Congrats", ltStatus, "success");
        } else if (ltStatus === "Error Updating product Status") {
            swal("Sorry", ltStatus, "error");
        } else if (ltStatus === "Product Status Updated Successfully") {
            swal("Congrats", ltStatus, "success");
        } else if (ltStatus === "Error updating product") {
            swal("Sorry", ltStatus, "error");
        } else if (ltStatus === "Product Deleted Successfully") {
            swal("Congrats", ltStatus, "success");
        } else if (ltStatus === "Product ID already exists") {
            swal("Sorry", ltStatus, "error");
        } else if (ltStatus === "Cannot delete product. It is in currently in an order.") {
            swal("Sorry", ltStatus, "error");
        }
        

        <?php $_SESSION['ProductMessage'] = null; ?>
        // Drag and drop 
        document.addEventListener('DOMContentLoaded', () => {
            // for add form
            const headImageDropArea = document.getElementById('headImageDropArea');
            const headImageInput = document.getElementById('headImage');
            const continueImageDropArea1 = document.getElementById('continueImageDropArea1');
            const continueImageInput1 = document.getElementById('continueImages1');
            const continueImageDropArea2 = document.getElementById('continueImageDropArea2');
            const continueImageInput2 = document.getElementById('continueImages2');
            const continueImageDropArea3 = document.getElementById('continueImageDropArea3');
            const continueImageInput3 = document.getElementById('continueImages3');

            // Handle drag and drop for head image
            headImageDropArea.addEventListener('click', () => headImageInput.click());
            headImageDropArea.addEventListener('dragover', (e) => e.preventDefault());
            headImageDropArea.addEventListener('drop', (e) => {
                e.preventDefault();
                headImageInput.files = e.dataTransfer.files;
                displayImagePreview(headImageInput, headImageDropArea);
            });
            headImageInput.addEventListener('change', () => displayImagePreview(headImageInput, headImageDropArea));

            // Handle drag and drop for continue image 1
            continueImageDropArea1.addEventListener('click', () => continueImageInput1.click());
            continueImageDropArea1.addEventListener('dragover', (e) => e.preventDefault());
            continueImageDropArea1.addEventListener('drop', (e) => {
                e.preventDefault();
                continueImageInput1.files = e.dataTransfer.files;
                displayImagePreview(continueImageInput1, continueImageDropArea1);
            });
            continueImageInput1.addEventListener('change', () => displayImagePreview(continueImageInput1, continueImageDropArea1));

            // Handle drag and drop for continue image 2
            continueImageDropArea2.addEventListener('click', () => continueImageInput2.click());
            continueImageDropArea2.addEventListener('dragover', (e) => e.preventDefault());
            continueImageDropArea2.addEventListener('drop', (e) => {
                e.preventDefault();
                continueImageInput2.files = e.dataTransfer.files;
                displayImagePreview(continueImageInput2, continueImageDropArea2);
            });
            continueImageInput2.addEventListener('change', () => displayImagePreview(continueImageInput2, continueImageDropArea2));

            // Handle drag and drop for continue image 3
            continueImageDropArea3.addEventListener('click', () => continueImageInput3.click());
            continueImageDropArea3.addEventListener('dragover', (e) => e.preventDefault());
            continueImageDropArea3.addEventListener('drop', (e) => {
                e.preventDefault();
                continueImageInput3.files = e.dataTransfer.files;
                displayImagePreview(continueImageInput3, continueImageDropArea3);
            });
            continueImageInput3.addEventListener('change', () => displayImagePreview(continueImageInput3, continueImageDropArea3));

            // Function to display image preview inside the drop area
            function displayImagePreview(input, dropArea) {
                const file = input.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        dropArea.style.backgroundImage = `url(${e.target.result})`;
                        dropArea.querySelector('p').style.display = 'none'; // Hide the text when image is present
                    };
                    reader.readAsDataURL(file);
                }
            }
            // for Edit form
            const headImageDropAreaEdit = document.getElementById('headImageDropAreaEdit');
            const headImageInputEdit = document.getElementById('headImageEdit');
            const continueImageDropArea1Edit = document.getElementById('continueImageDropArea1Edit');
            const continueImageInput1Edit = document.getElementById('continueImages1Edit');
            const continueImageDropArea2Edit = document.getElementById('continueImageDropArea2Edit');
            const continueImageInput2Edit = document.getElementById('continueImages2Edit');
            const continueImageDropArea3Edit = document.getElementById('continueImageDropArea3Edit');
            const continueImageInput3Edit = document.getElementById('continueImages3Edit');

            // Handle drag and drop for head image
            headImageDropAreaEdit.addEventListener('click', () => headImageInputEdit.click());
            headImageDropAreaEdit.addEventListener('dragover', (e) => e.preventDefault());
            headImageDropAreaEdit.addEventListener('drop', (e) => {
                e.preventDefault();
                headImageInputEdit.files = e.dataTransfer.files;
                displayImagePreview(headImageInputEdit, headImageDropAreaEdit);
            });
            headImageInputEdit.addEventListener('change', () => displayImagePreview(headImageInputEdit, headImageDropAreaEdit));

            // Handle drag and drop for continue image 1
            continueImageDropArea1Edit.addEventListener('click', () => continueImageInput1Edit.click());
            continueImageDropArea1Edit.addEventListener('dragover', (e) => e.preventDefault());
            continueImageDropArea1Edit.addEventListener('drop', (e) => {
                e.preventDefault();
                continueImageInput1Edit.files = e.dataTransfer.files;
                displayImagePreview(continueImageInput1Edit, continueImageDropArea1Edit);
            });
            continueImageInput1Edit.addEventListener('change', () => displayImagePreview(continueImageInput1Edit, continueImageDropArea1Edit));

            // Handle drag and drop for continue image 2
            continueImageDropArea2Edit.addEventListener('click', () => continueImageInput2Edit.click());
            continueImageDropArea2Edit.addEventListener('dragover', (e) => e.preventDefault());
            continueImageDropArea2Edit.addEventListener('drop', (e) => {
                e.preventDefault();
                continueImageInput2Edit.files = e.dataTransfer.files;
                displayImagePreview(continueImageInput2Edit, continueImageDropArea2Edit);
            });
            continueImageInput2Edit.addEventListener('change', () => displayImagePreview(continueImageInput2Edit, continueImageDropArea2Edit));

            // Handle drag and drop for continue image 3
            continueImageDropArea3Edit.addEventListener('click', () => continueImageInput3Edit.click());
            continueImageDropArea3Edit.addEventListener('dragover', (e) => e.preventDefault());
            continueImageDropArea3Edit.addEventListener('drop', (e) => {
                e.preventDefault();
                continueImageInput3Edit.files = e.dataTransfer.files;
                displayImagePreview(continueImageInput3Edit, continueImageDropArea3Edit);
            });
            continueImageInput3Edit.addEventListener('change', () => displayImagePreview(continueImageInput3Edit, continueImageDropArea3Edit));

            // Function to display image preview inside the drop area
            function displayImagePreview(input, dropArea) {
                const file = input.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        dropArea.style.backgroundImage = `url(${e.target.result})`;
                        dropArea.querySelector('p').style.display = 'none'; // Hide the text when image is present
                    };
                    reader.readAsDataURL(file);
                }
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            const urlParams = new URLSearchParams(window.location.search);
            const sortColumn = urlParams.get('sort');
            const sortOrder = urlParams.get('order');

            const headerLink = document.querySelector('th a[href*="?sort=id"]');
            if (headerLink) {
                if (sortOrder === 'asc') {
                    headerLink.classList.add('sort-icon', 'up');
                } else if (sortOrder === 'desc') {
                    headerLink.classList.add('sort-icon', 'down');
                }
            }
        });
    </script>

</body>

</html>