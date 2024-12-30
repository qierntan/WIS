<?php
ob_start();
session_start();
require '../_base.php';
$manageMember = "active";
include 'sideBar.php';

if (!isset($_SESSION['admin']) || !isset($_SESSION['admin']['ROLE'])) {
    header("Location: adminLogin.php");
    exit();
}

// Default sorting options
$sortColumn = isset($_GET['sortColumn']) ? $_GET['sortColumn'] : 'MEMBER_ID';
$sortOrder = isset($_GET['sortOrder']) && $_GET['sortOrder'] == 'desc' ? 'desc' : 'asc';

// Pagination variables
$recordsPerPage = 6;
$currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($currentPage - 1) * $recordsPerPage;

$stmt = $db->prepare("SELECT COUNT(*) FROM MEMBER");
$stmt->execute();
$totalRecords = $stmt->fetchColumn();
$totalPages = ceil($totalRecords / $recordsPerPage);

// Fetch with LIMIT and OFFSET
$stmt = $db->prepare("SELECT * FROM MEMBER ORDER BY $sortColumn $sortOrder LIMIT :limit OFFSET :offset");
$stmt->bindParam(':limit', $recordsPerPage, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$members = $stmt->fetchAll(PDO::FETCH_OBJ);

// Add Member
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $memberId = 'M' . rand(1000, 9999);
    $name = $_POST['name'];
    $contact = $_POST['contact'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    $username = $_POST['username'];
    $password = sha1("Member1234");
    $status = $_POST['status'];
    $role = 'Member';

    $addSql = "INSERT INTO MEMBER (MEMBER_ID, NAME, CONTACT, EMAIL, ADDRESS, USERNAME, PASSWORD, STATUS, ROLE) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    try{
        $stmt = $db->prepare($addSql);
        $stmt->execute([$memberId, $name, $contact, $email, $address, $username, $password, $status, $role]);
        $_SESSION['memberMessage'] = 'Member Added Successfully.';
    } catch (PDOException $e) {
        $_SESSION['memberMessage'] = 'Error Adding Member: ' . $e->getMessage();
        if ($e instanceof PDOException && $e->errorInfo[1] == 1062) {
            $_SESSION['memberMessage'] = 'Member ID already exists, try again.';
        }
    }

    redirect();
    exit;
}

// Edit Member
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $memberId = $_POST['Id'] ?? '';
    $name = $_POST['name'];
    $contact = $_POST['contact'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    $status = $_POST['status'];

    // Retrieve current password from the database
    $stmt = $db->prepare("SELECT PASSWORD FROM MEMBER WHERE MEMBER_ID = ?");
    $stmt->execute([$memberId]);
    $currentPassword = $stmt->fetchColumn();  // Fetch the current password

    // If the new password is provided, hash it
    $password = !empty($_POST['password']) ? sha1($_POST['password']) : $currentPassword;

     // If a new password is provided, update it
    if ($password !== $currentPassword) {
        // Update with the new password
        $editSql = "UPDATE MEMBER SET NAME = ?, CONTACT = ?, EMAIL = ?, ADDRESS = ?, PASSWORD = ?, STATUS = ? WHERE MEMBER_ID = ?";
        $stmt = $db->prepare($editSql);
        $stmt->execute([$name, $contact, $email, $address, $password, $status, $memberId]);
        $_SESSION['memberMessage'] = 'Member Updated Successfully.';
    } else {
        // Update without changing the password
        $editSql = "UPDATE MEMBER SET NAME = ?, CONTACT = ?, EMAIL = ?, ADDRESS = ?, STATUS = ? WHERE MEMBER_ID = ?";
        $stmt = $db->prepare($editSql);
        $stmt->execute([$name, $contact, $email, $address, $status, $memberId]);
        $_SESSION['memberMessage'] = 'Member Updated Successfully.';
    }

    redirect();
    exit;
}

// Batch Delete Members
if (is_post()) {
    if (isset($_POST['deleteSelected'])) {

        $selectedMembers = $_POST['memberIds'] ?? [];
        $errorMessages = [];

        if (!empty($selectedMembers)) {
            foreach ($selectedMembers as $memberId) {
                // Check if the member has any cart items
                $checkCartSql = "SELECT CART_ID FROM CART WHERE MEMBER_ID = ?";
                $stmt = $db->prepare($checkCartSql);
                $stmt->execute([$memberId]);
                $cartId = $stmt->fetchColumn();

                if ($cartId) {
                    // Check if the cart has any items
                    $checkCartItemsSql = "SELECT COUNT(*) FROM CARTITEM WHERE CART_ID = ?";
                    $stmt = $db->prepare($checkCartItemsSql);
                    $stmt->execute([$cartId]);
                    $cartItemsCount = $stmt->fetchColumn();

                    if ($cartItemsCount > 0) {
                        $setInactiveSql = "UPDATE MEMBER SET STATUS = 'Inactive' WHERE MEMBER_ID = ?";
                        $stmt = $db->prepare($setInactiveSql);
                        $stmt->execute([$memberId]);
                        $inactiveMembers[] = $memberId;

                        $errorMessages[] = "Member has items in their cart. Status set to Inactive.";
                        continue; // Skip to the next member
                    } else {
                        // If the cart has no items, delete the cart record
                        $deleteCartSql = "DELETE FROM CART WHERE CART_ID = ?";
                        $stmt = $db->prepare($deleteCartSql);
                        $stmt->execute([$cartId]);
                    }
                }

                // Proceed with member deletion
                $deleteMemberSql = "DELETE FROM MEMBER WHERE MEMBER_ID = ?";
                $stmt = $db->prepare($deleteMemberSql);
                $stmt->execute([$memberId]);
            }

            if (!empty($errorMessages)) {
                // If there were issues with some members, set an error message
                $_SESSION['memberMessageError'] = implode('<br>', $errorMessages);
            } else {
                $_SESSION['memberMessage'] = 'Selected Members Deleted Successfully.';
            }

            redirect();
        } else {
            // No members selected
            $_SESSION['memberMessageError'] = 'No members selected for deletion.';
            redirect();
        }
    }
}


// Batch Edit Member Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'batch_update') {
    if (isset($_POST['memberIds']) && is_array($_POST['memberIds'])) {
        $memberIds = $_POST['memberIds'];
        $status = $_POST['status'];

        foreach ($memberIds as $memberId) {
            $updateSql = "UPDATE MEMBER SET STATUS = ? WHERE MEMBER_ID = ?";
            $stmt = $db->prepare($updateSql);
            $stmt->execute([$status, $memberId]);
        }
    
        $_SESSION['memberMessage'] = 'All Members Updated Successfully.';
        redirect();
        exit;
    }
}

// Individual Delete Member
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $memberId = $_POST['Id'] ?? '';

    // Check if the member has any cart items
    $checkCartSql = "SELECT CART_ID FROM CART WHERE MEMBER_ID = ?";
    $stmt = $db->prepare($checkCartSql);
    $stmt->execute([$memberId]);
    $cartId = $stmt->fetchColumn();

    if ($cartId) {
        // Check if the cart has any items
        $checkCartItemsSql = "SELECT COUNT(*) FROM CARTITEM WHERE CART_ID = ?";
        $stmt = $db->prepare($checkCartItemsSql);
        $stmt->execute([$cartId]);
        $cartItemsCount = $stmt->fetchColumn();

        if ($cartItemsCount > 0) {
            $_SESSION['memberMessage'] = 'Member has item(s) in their cart. Please clear the cart first.';
            redirect();
            exit;
        } else {
            // If the cart has no items, delete the cart record
            $deleteCartSql = "DELETE FROM CART WHERE CART_ID = ?";
            $stmt = $db->prepare($deleteCartSql);
            $stmt->execute([$cartId]);
        }
    }

    // Proceed with member deletion
    $deleteMemberSql = "DELETE FROM MEMBER WHERE MEMBER_ID = ?";
    $stmt = $db->prepare($deleteMemberSql);
    $stmt->execute([$memberId]);

    $_SESSION['memberMessage'] = 'Member Deleted Successfully.';
    redirect();
    exit;
}

$memberMessage = $_SESSION['memberMessage'] ?? null;
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <link rel="stylesheet" href="../css/manageMember.css">
</head>

<body>
     <!-- Display error message if email exists -->
     <?php if (isset($_SESSION['memberMessageError']) && $_SESSION['memberMessageError']): ?>
    <div style="
        color: red; 
        padding: 10px; 
        margin-top: 10px; 
        margin-left: 350px;">
        <?php echo $_SESSION['memberMessageError']; ?>
    </div>
<?php endif; ?>

    
<!-- Content Area -->
<div class="content">
    <div class="head-title">
        <div class="left">
            <h1 style="font-size:35px; margin-top:18px;">Manage Members</h1> 
            <button onclick="openAddModal()" class="add-button">+ Add Member</button>
                   
            <div class="search">
            <input type="text" id="memberSearch" placeholder="Search Members by ID or Status" class="search"/>
            </div>
        </div>
    </div>

    <!-- Table -->
    <form action="manageMember.php" method="POST">
        <input type="hidden" name="action" value="batch_delete">
        <input type="hidden" name="action" value="batch_update">
        <table>
            <thead>
                <tr>
                    <th><input type="checkbox" id="selectAll" onclick="selectAllMembers()"></th>
                    <th style="width: 135px;">
                        <a href="?sortColumn=MEMBER_ID&sortOrder=<?php echo $sortOrder == 'asc' ? 'desc' : 'asc'; ?>"
                            style="color:black;">
                            MEMBER ID
                            <?php echo $sortColumn == 'MEMBER_ID' ? ($sortOrder == 'asc' ? '▲' : '▼') : ''; ?>
                        </a>
                    </th>
                    <th>NAME</th>
                    <th>CONTACT</th>
                    <th>EMAIL</th>
                    <th>ADDRESS</th>
                    <th>STATUS</th>
                    <th>ACTION</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($members as $member): ?>
                    <tr>
                        <td><input type="checkbox" name="memberIds[]" value="<?php echo $member->MEMBER_ID; ?>"></td>
                        <td><?php echo htmlspecialchars($member->MEMBER_ID); ?></td>
                        <td><?php echo htmlspecialchars($member->NAME); ?></td>
                        <td><?php echo htmlspecialchars($member->CONTACT); ?></td>
                        <td><?php echo htmlspecialchars($member->EMAIL); ?></td>
                        <td><?php echo htmlspecialchars($member->ADDRESS); ?></td>
                        <td><?php echo htmlspecialchars($member->STATUS); ?></td>

                        <td class="action-buttons">
                            <button class="edit"
                                onclick="openEditModal('<?php echo $member->MEMBER_ID; ?>', 
                                '<?php echo htmlspecialchars($member->NAME); ?>', 
                                '<?php echo htmlspecialchars($member->CONTACT); ?>',
                                '<?php echo htmlspecialchars($member->EMAIL); ?>',
                                '<?php echo htmlspecialchars($member->ADDRESS); ?>',
                                '<?php echo htmlspecialchars($member->PASSWORD); ?>',
                                '<?php echo htmlspecialchars($member->STATUS); ?>')">Edit</button>
                            <button class="delete" onclick="confirmDelete('<?php echo $member->MEMBER_ID; ?>')">Delete</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="button-row">
            <button class="batch-update" onclick="openBatchEditModal()">Batch Update</button>
            <button class="batch-delete" type="submit" name="deleteSelected" onclick="return confirm('Are you sure you want to delete selected members?')">Batch Delete</button>
        </div>
    </form>
    <input type="hidden" id="msgStatus" value="<?php echo isset($_SESSION['memberMessage']) ? $_SESSION['memberMessage'] : ''; ?>">

    <!-- Pagination Controls -->
    <div class="pagination">
        <?php if ($currentPage > 1): ?>
            <a href="?page=<?php echo $currentPage - 1; ?>&sortColumn=<?php echo $sortColumn; ?>&sortOrder=<?php echo $sortOrder; ?>">Previous</a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&sortColumn=<?php echo $sortColumn; ?>&sortOrder=<?php echo $sortOrder; ?>" <?php echo ($i == $currentPage) ? 'class="active"' : ''; ?>><?php echo $i; ?></a>
        <?php endfor; ?>
        <?php if ($currentPage < $totalPages): ?>
            <a href="?page=<?php echo $currentPage + 1; ?>&sortColumn=<?php echo $sortColumn; ?>&sortOrder=<?php echo $sortOrder; ?>">Next</a>
        <?php endif; ?>
    </div>
</div>

<!-- Add Member Modal -->
<div id="addMemberModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeAddModal()">&times;</span>
        <h2>Add Member</h2>
        <form action="manageMember.php" method="POST">
            <input type="hidden" name="action" value="add">
            <label for="memberName">Name:</label>
            <input type="text" id="name" name="name" required><br>

            <label for="memberName">Username:</label>
            <input type="text" id="username" name="username" required><br>

            <label for="memberContact">Contact:</label>
            <input type="text" id="contact" name="contact" required><br>

            <label for="memberEmail">Email:</label>
            <input type="email" id="email" name="email" required><br>

            <label for="memberAddress">Address:</label>
            <input type="text" id="address" name="address" required><br>

            <label for="memberStatus">Status:</label>
            <select name="status" id="status" required>
                    <option value="">Select a Status</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                    <option value="Blocked">Blocked</option>
            </select>
            <input type="submit" value="Add Member" class="submit-button">
            <button type="button" onclick="closeAddModal()" class="cancel-button">Cancel</button>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editMemberModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeEditModal()">&times;</span>
        <h2>Edit Member</h2>
        <form action="manageMember.php" id="editForm" method="POST">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="Id" id="Id">

            <label for="memberName">Name:</label>
            <input type="text" id="name" name="name" required><br>

            <label for="memberContact">Contact:</label>
            <input type="text" id="contact" name="contact" required><br>

            <label for="memberEmail">Email:</label>
            <input type="email" id="email" name="email" required><br>

            <label for="memberAddress">Address:</label>
            <input type="text" id="address" name="address" required><br>

            <label for="memberPassword">Password:</label>
            <input type="text" id="password" name="password" placeholder="Leave blank to remain unchanged"><br>

            <label for="memberStatus">Status:</label>
            <select name="status" id="status" required>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                    <option value="Blocked">Blocked</option>
            </select>

            <input type="submit" value="Update Member" class="submit-button">
            <button type="button" onclick="closeEditModal()" class="cancel-button">Cancel</button>
        </form>
    </div>
</div>

<!-- Delete Modal -->
<div id="deleteMemberModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeDeleteModal()">&times;</span>
        <h2>Confirm Delete</h2>
        <p>Are you sure you want to delete this member?</p>
        <form action="manageMember.php" method="POST">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="Id" id="deleteMemberId">
            <input type="submit" value="Delete Member" class="submit-button" style="background-color: #f44336; margin-top:20px;">
            <button type="button" onclick="closeDeleteModal()" class="cancel-button">Cancel</button>
        </form>
    </div>
</div>

<!-- Batch Edit Modal -->
<div id="batchEditModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeBatchEditModal()">&times;</span>
        <h2>Batch Update Status</h2>
        <p>You are about to update the following members:</p>
        <ul id="selectedMembersList">
            <!-- dynamically populate member IDs and names -->
        </ul>
        <form action="manageMember.php" id="batchEditForm" method="POST">
            <input type="hidden" name="action" value="batch_update">
            <select name="status" id="batchStatus" required>
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
                <option value="Blocked">Blocked</option>
            </select>

            <button type="button" onclick="confirmBatchEdit()">Confirm</button>
            <button type="button" onclick="closeBatchEditModal()" class="cancel-button">Cancel</button>
        </form>
    </div>
</div>

<script>
    // Add Function
    function openAddModal() {
        document.getElementById('addMemberModal').style.display = "block";
    }

    function closeAddModal() {
        document.getElementById('addMemberModal').style.display = "none";
    }

    // Individiual Edit Function
    function openEditModal(memberId, memberName, memberContact, memberEmail, memberAddress, memberPassword, memberStatus) {
        event.preventDefault();
        var modal = document.getElementById('editMemberModal');
        var form = document.getElementById('editForm');
        modal.style.display = "block";

        form.elements['Id'].value = memberId;
        form.elements['name'].value = memberName;
        form.elements['contact'].value = memberContact;
        form.elements['email'].value = memberEmail;
        form.elements['address'].value = memberAddress;
        form.elements['password'].value = '';
        form.elements['status'].value = memberStatus;
    }

    function closeEditModal() {
        document.getElementById('editMemberModal').style.display = "none";
    }

    // Individual Delete Function
    function confirmDelete(memberId) {
        event.preventDefault();
        document.getElementById('deleteMemberModal').style.display = "block";
        document.getElementById('deleteMemberId').value = memberId;
    }

    function closeDeleteModal() {
        document.getElementById('deleteMemberModal').style.display = "none";
    }

    // Select All Members Function
    function selectAllMembers() {
        var checkboxes = document.querySelectorAll('input[name="memberIds[]"]');
        var selectAll = document.getElementById('selectAll').checked;
        checkboxes.forEach(function (checkbox) {
            checkbox.checked = selectAll;
        });
    }

    // Search Function
    document.getElementById("memberSearch").addEventListener("input", function () {
        var input = this.value.trim().toLowerCase(); // Get the search input
        var rows = document.querySelectorAll("table tbody tr"); // Get all table rows

        rows.forEach(function (row) {
            var memberIdCell = row.querySelector("td:nth-child(2)"); // Get id cell
            var memberStatusCell = row.querySelector("td:nth-child(7)"); // Get status cell

            // Check if  ID or status contains the search input
            if (memberIdCell && memberStatusCell) {
                var memberId = memberIdCell.textContent.trim().toLowerCase();
                var memberStatus = memberStatusCell.textContent.trim().toLowerCase();

                if (memberId.includes(input) || memberStatus.includes(input)) {
                    row.style.display = ""; 
                } else {
                    row.style.display = "none";
                }
            }
        });
    });

    //  Batch Edit Function
        function openBatchEditModal() {
        event.preventDefault();
        document.getElementById('batchEditModal').style.display = "block";
        var selectedMembers = document.querySelectorAll('input[name="memberIds[]"]:checked');
        var selectedMembersList = document.getElementById('selectedMembersList');
        var batchEditForm = document.getElementById('batchEditForm');
        selectedMembersList.innerHTML = '';

        batchEditForm.querySelectorAll('input[name="memberIds[]"]').forEach(function(input) {
            input.remove();
        });

            // Loop through each selected member
            selectedMembers.forEach(function (member) {
            var memberId = member.value;
            var memberName = member.closest('tr').querySelector('td:nth-child(3)').textContent; // Get member name

            // Create list item to show in modal
            var listItem = document.createElement('li');
            listItem.textContent = memberId + ' - ' + memberName;
            selectedMembersList.appendChild(listItem);

            // Add hidden input field for each selected member ID to submit with the form
            var hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'memberIds[]'; // Same name as in your checkboxes
            hiddenInput.value = memberId;
            batchEditForm.appendChild(hiddenInput);
        });
    }
    
    function closeBatchEditModal() {
        document.getElementById('batchEditModal').style.display = "none";
    }

    function confirmBatchEdit() {
        const status = document.getElementById('batchStatus').value;
        const selectedMembers = document.querySelectorAll('#selectedMembersList li');
        const confirmationMessage = `You are about to update ${selectedMembers.length} members to "${status}". Proceed?`;
        
        if (confirm(confirmationMessage)) {
            document.getElementById('batchEditForm').submit();
        }
    }

    // Handle messages
    var ltStatus = document.getElementById("msgStatus").value;
    if (ltStatus === "Member Added Successfully.") {
        swal("Congrats", ltStatus, "success");
    } else if (ltStatus === "Error Adding Member") {
        swal("Sorry", ltStatus, "error");
    } else if (ltStatus === "Member ID already exists, try again.") {
        swal("Sorry", ltStatus, "error");
    } else if (ltStatus === "Selected Members Deleted Successfully.") {
        swal("Congrats", ltStatus, "success");
    } else if (ltStatus === "Member has item(s) in their cart. Please clear the cart first.") {
        swal("Sorry", ltStatus, "error");
    } else if (ltStatus === "All Members Updated Successfully.") {
        swal("Congrats", ltStatus, "success");
    } else if (ltStatus === "Member Updated Successfully.") {
        swal("Congrats", ltStatus, "success");
    } else if (ltStatus === "Member Deleted Successfully.") {
        swal("Congrats", ltStatus, "success");
    } else if (ltStatus === "All Members Updated Successfully.") {
        swal("Congrats", ltStatus, "success");
    } else if (ltStatus === "All Members Deleted Successfully.") {
        swal("Congrats", ltStatus, "success");
    } 
    
    <?php $_SESSION['memberMessage'] = null; ?>
    <?php $_SESSION['memberMessageError'] = null; ?>
</script>
</body>
</html>
