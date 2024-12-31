<?php
ob_start();
session_start();
require '../_base.php';
$managePromotion = "active";
include 'sideBar.php';

if (!isset($_SESSION['admin']) || !isset($_SESSION['admin']['ROLE'])) {
    header("Location: adminLogin.php");
    exit();
}

// Checking
$checkingSql = "UPDATE PROMOTION SET STATUS = 'Expired' WHERE END_DATE < CURDATE() AND STATUS != 'Expired'";
$stmt = $db->prepare($checkingSql);
$stmt->execute();

// Fetch all promotions
$sql = "SELECT * FROM PROMOTION";
$stmt = $db->prepare($sql);
$stmt->execute();
$promotions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Add Promotion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $promotionId = 'PM' . sprintf('%03d', rand(000, 999));
    $name = $_POST['name'];
    $code = $_POST['code'];
    $description = $_POST['description'];
    $discount = $_POST['discount'];
    $endDate = $_POST['endDate'];
    $currentDate = date('Y-m-d');
    $status = '';

    // Validate required fields
    if (empty($name) || empty($code) || empty($description) || empty($discount) || empty($endDate)) {
        $_SESSION['promoMessage'] = 'All fields are required.';
        redirect();
        exit;
    }

    if ($discount <= 0) {
        $_SESSION['promoMessage'] = 'Discount needs to be greater than 0.';
        redirect();
        exit;
    }

    // Validate date
    if ($endDate < $currentDate) {
        $_SESSION['promoMessage'] = 'End date cannot be before current date.';
        redirect();
        exit;
    } else {
        // If the end date is today, set the time to 23:59:59
        if ($endDate === $currentDate) {
            $endDate = $currentDate . ' 23:59:59';
        }
        $status = 'Active';
    }

    $insertSql = "INSERT INTO PROMOTION (PROMOTION_ID, NAME, CODE, DESCRIPTION, DISCOUNT, END_DATE, STATUS) VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    try{
        $stmt = $db->prepare($insertSql);
        $stmt->execute([$promotionId, $name, $code, $description, $discount, $endDate, $status]);
        $_SESSION['promoMessage'] = 'Promotion Added Successfully.';
    } catch (PDOException $e) {
        $_SESSION['promoMessage'] = 'Error Adding Promotion: ' . $e->getMessage();
        if ($e instanceof PDOException && $e->errorInfo[1] == 1062) {
            $_SESSION['promoMessage'] = 'Promotion ID already exists, try again.';
        }
    }
    
    redirect();
    exit;
}

// Delete Promotion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $promotionId = $_POST['Id'] ?? '';
    $deleteSql = "DELETE FROM PROMOTION WHERE PROMOTION_ID = ?";

    try{
        $stmt = $db->prepare($deleteSql);
        $stmt->execute([$promotionId]);
        $_SESSION['promoMessage'] = 'Promotion Deleted Successfully.';
    } catch (Exception $e) {
        $_SESSION['promoMessage'] = 'Error Deleting Promotion: ' . $e->getMessage();
    }

    redirect();
    exit;
}

//Batch Delete Promotion
if(is_post()){
    if (isset($_POST['batchDelete'])) {
        $promoIds = $_POST['selectedPromos'] ?? [];

        if (!empty($promoIds)) {

            $placeholders = implode(',', array_fill(0, count($promoIds), '?'));
            $deleteSql = "DELETE FROM PROMOTION WHERE PROMOTION_ID IN ($placeholders)";
            $stmt = $db->prepare($deleteSql);
            $stmt->execute($promoIds);
    
            $_SESSION['promoMessage'] = 'Selected Promotions Deleted Successfully.';
        } else {
            $_SESSION['promoMessage'] = 'No Promotions Selected for Deletion.';
        }

        redirect();
        exit();
    }
}

// Update Promotion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $promotionId = $_POST['Id'] ?? '';
    $name = $_POST['name'] ?? '';
    $code = $_POST['code'] ?? '';
    $description = $_POST['description'] ?? '';
    $discount = $_POST['discount'] ?? 0;
    $endDate = $_POST['endDate'] ?? '';
    $currentDate = date('Y-m-d');
    
    // Validate required fields
    if (empty($name) || empty($code) || empty($description) || empty($discount) || empty($endDate)) {
        $_SESSION['promoMessage'] = 'All fields are required.';
        redirect();
        exit;
    }

    if ($discount <= 0) {
        $_SESSION['promoMessage'] = 'Discount needs to be greater than 0.';
        redirect();
        exit;
    }

    // Validate date
    if ($endDate < $currentDate) {
        $_SESSION['promoMessage'] = 'End date cannot be before current date.';
        redirect();
        exit;
    } else {
        // If the end date is today, set the time to 23:59:59
        if ($endDate === $currentDate) {
            $endDate = $currentDate . ' 23:59:59';
        }
    }

    $newStatus = 'Active';

    $updateSql = "UPDATE PROMOTION SET NAME = ?, CODE = ?, DESCRIPTION = ?, DISCOUNT = ?";
    $params = [$name, $code, $description, $discount];
    if (!empty($endDate)) {
        $updateSql .= ", END_DATE = ?, STATUS = ?";
        $params[] = $endDate;
        $params[] = $newStatus;
    }
    $updateSql .= " WHERE PROMOTION_ID = ?";
    $params[] = $promotionId;

    try {
        $stmt = $db->prepare($updateSql);
        $stmt->execute($params);
        $_SESSION['promoMessage'] = 'Promotion Edited Successfully.';
    } catch (Exception $e) {
        $_SESSION['promoMessage'] = 'Error Updating Promotion: ' . $e->getMessage();
    }

    redirect();
    exit;
}

// Update Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'updateStatus') {
    $promotionId = $_POST['Id'] ?? '';
    $status = $_POST['status'] ?? '';

    // Fetch the current promotion's end date
    $sql = "SELECT END_DATE FROM PROMOTION WHERE PROMOTION_ID = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute([$promotionId]);
    $promotion = $stmt->fetch(PDO::FETCH_ASSOC);
    $currentDate = date('Y-m-d');

    // Validate date 
    if ($status === 'Active' && $promotion['END_DATE'] < $currentDate) {
        $_SESSION['promoMessage'] = 'Cannot set to Active because the promotion has already expired.';
        redirect();
        exit;
    }

    $statusSql = "UPDATE PROMOTION SET STATUS = ? WHERE PROMOTION_ID = ?";

    try {
        $stmt = $db->prepare($statusSql);
        $stmt->execute([$status, $promotionId]);
        $_SESSION['promoMessage'] = 'Promotion Status Updated Successfully.';
    } catch (Exception $e) {
        $_SESSION['promoMessage'] = 'Error Updating Promotion Status: ' . $e->getMessage();
    }

    redirect();
    exit;
}


$promoMessage = $_SESSION['promoMessage'] ?? null;
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <link rel="stylesheet" href="../css/managePromotion.css">
</head>

<body>

<section id="content">
    <!-- MAIN -->
    <main>
        <div class="head-title">
            <div class="left">
                <h1 style="font-weight: bold;">Manage Promotion</h1>
                    <div class="search">
                        <label for="promoSearch" class="form-label"></label>
                        <input type="text" class="form-control" id="promoSearch" placeholder="Search Promotion ID or Name Here...">
                    </div>
            </div>

            <!-- Add Button -->
            <button onclick="showAddForm()" class="add-user-button">+ Add Promotion</button>
        </div>

        <!-- Display All Promotions -->
        <form action="managePromotion.php" method="POST">
        <div class="table-data">
            <div class="promotion-table">
                <table>
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="selectAll" onclick="selectAllPromos()"></th>
                            <th>ID</th>
                            <th>NAME</th>
                            <th>CODE</th>
                            <th>DESCRIPTION</th>
                            <th>DISCOUNT (RM)</th>
                            <th>END DATE</th>
                            <th>STATUS</th>
                            <th style="width: 115px">Action</th>
                        </tr>
                    </thead>

                    <tbody class="mPromotion">
                        <?php foreach ($promotions as $promotion) { ?>
                            <tr>
                                <td><input type="checkbox" class="promoCheckbox" name="selectedPromos[]" value="<?= $promotion['PROMOTION_ID'] ?>"></td>
                                <td class="promotionId"><?= $promotion['PROMOTION_ID'] ?></td>
                                <td><?= $promotion['NAME'] ?></td>
                                <td><?= $promotion['CODE'] ?></td>
                                <td><?= $promotion['DESCRIPTION'] ?></td>
                                <td><?= $promotion['DISCOUNT'] ?></td>
                                <td><?= $promotion['END_DATE'] ?></td>
                                <td>
                                    <form method="post" class="status-form" style="display:inline;">
                                        <select name="status" class="status-select" data-promotion-id="<?= $promotion['PROMOTION_ID'] ?>" onchange="this.form.submit()" required>
                                            <option value="Active" <?= $promotion['STATUS'] == 'Active' ? 'selected' : '' ?>>Active</option>
                                            <option value="Expired" <?= $promotion['STATUS'] == 'Expired' ? 'selected' : '' ?>>Expired</option>
                                        </select>
                                        <input type="hidden" name="Id" value="<?= $promotion['PROMOTION_ID'] ?>">
                                        <input type="hidden" name="action" value="updateStatus">
                                    </form>
                                </td>
                                <td>
                                    <button class="edit-button"
                                    onclick="showUpdateForm('<?= $promotion['PROMOTION_ID'] ?>', 
                                    '<?= $promotion['NAME'] ?>', 
                                    '<?= $promotion['CODE'] ?>', 
                                    '<?= $promotion['DESCRIPTION'] ?>', 
                                    '<?= $promotion['DISCOUNT'] ?>', 
                                    '<?= $promotion['END_DATE'] ?>')">Edit</button>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="Id" value="<?= $promotion['PROMOTION_ID'] ?>">
                                        <button onclick="return confirmDeleteMsg()" class="delete-button"> Delete</button>
                                    </form>
                                       
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
                <div class="button-row">
                    <!-- <button class="batch-update" onclick="openBatchEditModal()">Batch Edit</button> -->
                    <button class="batch-delete" type="submit" name="batchDelete" onclick="return confirm('Are you sure you want to delete selected promotions?')">Batch Delete</button>
                </div>
            </div>
        </div>
        </form>
        <input type="hidden" id="promoStatus" value="<?= $promoMessage ?>">
    </main>  
</section>

<!-- Add Promotion -->
<div id="addPromoModal" class="modal" style="display: none;">
    <div class="modal-content">
        <span class="close-button" onclick="hideAddForm()">&times;</span>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add">
            <label for="promoName">Promotion Name :</label>
            <input type="text" id="promoName" name="name">
            <label for="promoCode">Promotion Code :</label>
            <input type="text" id="promoCode" name="code">
            <label for="description">Description :</label>
            <input type="text" id="promoDescription" name="description">
            <label for="promoDiscount">Discount (RM):</label>
            <input type="number" step="0.01" id="promoDiscount" name="discount">
            <label for="endDate">End Date:</label>
            <input type="date" id="promoEndDate" name="endDate">

            <input type="submit" name="add" value="Add Promotion">
        </form>
    </div>
</div>

<!-- Update Promotion -->
<div id="updateModal" class="modal" style="display: none;">
    <div class="modal-content">
        <span class="close-button" onclick="hideUpdateForm()">&times;</span>
        <form id="updateForm" method="POST" enctype="multipart/form-data" class="update-form">
            <input type="hidden" name="action" value="update">
            <!-- <label for="promoId">Promotion ID :</label> -->
            <input type="hidden" id="promoId" name="Id">
            <label for="promoName">Promotion Name :</label>
            <input type="text" id="promoName" name="name">
            <label for="promoCode">Promotion Code :</label>
            <input type="text" id="promoCode" name="code">
            <label for="description">Description :</label>
            <input type="text" id="promoDescription" name="description">
            <label for="promoDiscount">Discount (RM):</label>
            <input type="number" step="0.01" id="promoDiscount" name="discount">
            <label for="endDate">End Date:</label>
            <input type="date" id="promoEndDate" name="endDate">

            <input type="submit" value="Update">
        </form>
    </div>
</div>

<script>
    function showAddForm() {
        document.getElementById('addPromoModal').style.display = "block";
    }

    function hideAddForm() {
        document.getElementById('addPromoModal').style.display = "none";
    }

    function showUpdateForm(promoId, promoName, promoCode, promoDescription, promoDiscount, endDate) {
        event.preventDefault();
        var modal = document.getElementById('updateModal');
        var form = document.getElementById('updateForm');
        modal.style.display = "block";

        // Populate the form fields
        form.elements['Id'].value = promoId;
        form.elements['name'].value = promoName;
        form.elements['code'].value = promoCode;
        form.elements['description'].value = promoDescription;
        form.elements['discount'].value = promoDiscount;
        form.elements['endDate'].value = endDate;
    }

    function hideUpdateForm() {
        document.getElementById('updateModal').style.display = "none";
    }

    function confirmDeleteMsg() {
        return confirm("Are you sure you want to delete this promotion?");
    }

    document.getElementById("promoSearch").addEventListener("input", function() {
        var input = this.value.trim().toLowerCase();
        var rows = document.querySelectorAll(".mPromotion tr");

        rows.forEach(function(row) {
            var idCell = row.querySelector(".promotionId");
            var nameCell = row.querySelector("td:nth-child(3)");

            if (idCell && nameCell) {
                var id = idCell.textContent.trim().toLowerCase();
                var name = nameCell.textContent.trim().toLowerCase();

                if (id.includes(input) || name.includes(input)) {
                row.style.display = "";
                } else {
                row.style.display = "none";
                }
            }
        });
    });

    function selectAllPromos() {
    var isChecked = document.getElementById("selectAll").checked;
    var checkboxes = document.querySelectorAll(".promoCheckbox");
    checkboxes.forEach(function(checkbox) {
        checkbox.checked = isChecked;
    });
}
    // Handle messages
    var ltStatus = document.getElementById("promoStatus").value;
    if (ltStatus === "Promotion Added Successfully.") {
        swal("Congrats", ltStatus, "success");
    } else if (ltStatus === "Error Adding Promotion") {
        swal("Sorry", ltStatus, "error");
    } else if (ltStatus === "End date cannot be before current date.") {
        swal("Sorry", ltStatus, "error");
    } else if (ltStatus === "All fields are required.") {
        swal("Sorry", ltStatus, "error");
    }  else if (ltStatus === "Promotion Edited Successfully.") {
        swal("Congrats", ltStatus, "success");
    } else if (ltStatus === "Error Updating Promotion") {
        swal("Sorry", ltStatus, "error");
    } else if (ltStatus === "Promotion code is required.") {
        swal("Sorry", ltStatus, "error");
    } else if (ltStatus === "Discount needs to be greater than 0.") {
        swal("Sorry", ltStatus, "error");
    } else if (ltStatus === "Promotion Status Updated Successfully.") {
        swal("Congrats", ltStatus, "success");
    } else if (ltStatus === "Error Updating Promotion Status") {
        swal("Sorry", ltStatus, "error");
    } else if (ltStatus === "Promotion Deleted Successfully.") {
        swal("Congrats", ltStatus, "success");
    } else if (ltStatus === "Error Deleting Promotion") {
        swal("Sorry", ltStatus, "error");
    } else if (ltStatus === "Selected Promotions Deleted Successfully.") {
        swal("Congrats", ltStatus, "success");
    } else if (ltStatus === "No Promotions Selected for Deletion.") {
        swal("Sorry", ltStatus, "error");
    } else if (ltStatus === "Promotion ID already exists, try again.") {
        swal("Sorry", ltStatus, "error");
    } else if (ltStatus === "Cannot set to Active because the promotion has already expired.") {
        swal("Sorry", ltStatus, "error");
    }

    <?php $_SESSION['promoMessage'] = null; ?>
</script>
</body>
</html>