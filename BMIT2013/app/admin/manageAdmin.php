<?php
session_start();
// Check if the admin is logged in
if (!isset($_SESSION['admin']) || !isset($_SESSION['admin']['ROLE'])) {
    // Redirect to login page if not logged in or 'role' key is missing
    header("Location: adminLogin.php");
    exit();
}

$manageAdmin = "active";
$adminName = $_SESSION['admin']['NAME'];
$adminRole = $_SESSION['admin']['ROLE']; // Ensure role is set

include('../_base.php'); // Adjust the path accordingly

// Default sorting options
$sortColumn = isset($_GET['sortColumn']) ? $_GET['sortColumn'] : 'ADMIN_ID';
$sortOrder = isset($_GET['sortOrder']) && $_GET['sortOrder'] == 'desc' ? 'desc' : 'asc';

// Pagination variables
$recordsPerPage = 5;
$currentPage = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($currentPage - 1) * $recordsPerPage;

// Fetch the total number of admins to calculate total pages
$stmt = $db->prepare("SELECT COUNT(*) FROM ADMIN WHERE ROLE = 'Admin'");
$stmt->execute();
$totalRecords = $stmt->fetchColumn();
$totalPages = ceil($totalRecords / $recordsPerPage);

// Fetch admins with LIMIT and OFFSET
$stmt = $db->prepare("SELECT * FROM ADMIN WHERE ROLE = 'Admin' ORDER BY $sortColumn $sortOrder LIMIT :limit OFFSET :offset");
$stmt->bindParam(':limit', $recordsPerPage, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$admins = $stmt->fetchAll(PDO::FETCH_OBJ);

// Handling form submissions for Add and Edit actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        // Check for unique email
        $email = htmlspecialchars($_POST['adminEmail']);
        $stmt = $db->prepare("SELECT COUNT(*) FROM ADMIN WHERE EMAIL = ?");
        $stmt->execute([$email]);
        $emailExists = $stmt->fetchColumn() > 0;

        if ($emailExists) {
            $errorMessage = "This email is already in use. Please choose a different one.";
        } else {
            if ($action === 'add') {
                // Generate dynamic Admin ID
                $adminId = 'A' . rand(1000, 9999);

                // Add new admin
                $name = htmlspecialchars($_POST['adminName']);
                $role = "Admin";  // Default role set to Admin
                $password = sha1("Admin12345");
                $salary = 3500;
                $joinDate = date("Y-m-d");

                // Insert into database
                $stmt = $db->prepare("INSERT INTO ADMIN (ADMIN_ID, NAME, EMAIL, ROLE, PASSWORD, SALARY, JOINDATE) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$adminId, $name, $email, $role, $password, $salary, $joinDate]);

                header("Location: manageAdmin.php"); // Redirect after adding
                exit();
            } elseif ($action === 'update') {
                // Edit existing admin (no change in ID)
                $adminId = $_POST['adminId'];
                $name = htmlspecialchars($_POST['adminName']);
                $role = "Admin";  // Default role set to Admin

                // Update in database
                $stmt = $db->prepare("UPDATE ADMIN SET NAME = ?, EMAIL = ?, ROLE = ? WHERE ADMIN_ID = ?");
                $stmt->execute([$name, $email, $role, $adminId]);

                header("Location: manageAdmin.php"); // Redirect after updating
                exit();
            } elseif ($action === 'delete') {
                $adminId = $_POST['adminId'];

                $stmt = $db->prepare("DELETE FROM ADMIN WHERE ADMIN_ID = ?");
                $stmt->execute([$adminId]);

                header("Location: manageAdmin.php");
                exit();
            } elseif ($action === 'batch_delete') {
                // Get the selected admin IDs
                if (isset($_POST['adminIds']) && is_array($_POST['adminIds'])) {
                    $adminIds = $_POST['adminIds'];

                    // Prepare the placeholders for the SQL query
                    $placeholders = implode(',', array_fill(0, count($adminIds), '?'));

                    // Delete admins in batch
                    $stmt = $db->prepare("DELETE FROM ADMIN WHERE ADMIN_ID IN ($placeholders)");
                    $stmt->execute($adminIds);

                    header("Location: manageAdmin.php"); // Redirect after deleting
                    exit();
                } else {
                    $errorMessage = "No admins selected for deletion.";
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/manageAdmin.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>
    <?php include('sideBar.php'); ?>

    <!-- Content Area -->
    <div class="content">
        <h1 style="font-size:35px; margin-top:18px;">Manage Admins</h1>

        <!-- Display error message if email exists -->
        <?php if (isset($errorMessage)): ?>
            <div class="error-message"><?php echo $errorMessage; ?></div>
        <?php endif; ?>

        <!-- Add Button above the table -->
        <div>
            <button class="add-button" onclick="openAddModal()">+ Add Admin</button>
        </div>
        <div class="search-box">
            <input type="text" id="adminSearch" placeholder="Search Admins by ID or Name" class="search" />
        </div>
        <form action="manageAdmin.php" method="POST">
            <input type="hidden" name="action" value="batch_delete">
            <table>
                <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAll" onclick="selectAllAdmins()"></th>
                        <th>
                            <a href="?sortColumn=ADMIN_ID&sortOrder=<?php echo $sortOrder == 'asc' ? 'desc' : 'asc'; ?>"
                                style="color:black;">
                                ADMIN ID
                                <?php echo $sortColumn == 'ADMIN_ID' ? ($sortOrder == 'asc' ? '▲' : '▼') : ''; ?>
                            </a>
                        </th>
                        <th>NAME</th>
                        <th>EMAIL</th>
                        <th>ROLE</th>
                        <th>ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($admins as $admin): ?>
                        <tr>
                            <td><input type="checkbox" name="adminIds[]" value="<?php echo $admin->ADMIN_ID; ?>"></td>
                            <td><?php echo htmlspecialchars($admin->ADMIN_ID); ?></td>
                            <td><?php echo htmlspecialchars($admin->NAME); ?></td>
                            <td><?php echo htmlspecialchars($admin->EMAIL); ?></td>
                            <td><?php echo htmlspecialchars($admin->ROLE); ?></td>
                            <td class="action-buttons">
                                <button class="edit" data-admin-id="<?php echo $admin->ADMIN_ID; ?>"
                                    data-admin-name="<?php echo htmlspecialchars($admin->NAME); ?>"
                                    data-admin-email="<?php echo htmlspecialchars($admin->EMAIL); ?>">
                                    Edit
                                </button>

                                <button class="delete" data-admin-id="<?php echo $admin->ADMIN_ID; ?>">
                                    Delete
                                </button>

                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div>
                <button type="submit" class="batch-delete-button"
                    onclick="return confirm('Are you sure you want to delete selected admins?')">Batch Delete</button>
            </div>
        </form>


        <!-- Pagination Controls -->
        <div class="pagination">
            <?php if ($currentPage > 1): ?>
                <a
                    href="?page=<?php echo $currentPage - 1; ?>&sortColumn=<?php echo $sortColumn; ?>&sortOrder=<?php echo $sortOrder; ?>">Previous</a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?php echo $i; ?>&sortColumn=<?php echo $sortColumn; ?>&sortOrder=<?php echo $sortOrder; ?>"
                    <?php echo ($i == $currentPage) ? 'class="active"' : ''; ?>><?php echo $i; ?></a>
            <?php endfor; ?>
            <?php if ($currentPage < $totalPages): ?>
                <a
                    href="?page=<?php echo $currentPage + 1; ?>&sortColumn=<?php echo $sortColumn; ?>&sortOrder=<?php echo $sortOrder; ?>">Next</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal for adding admin -->
    <div id="addAdminModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddModal()">&times;</span>
            <form action="manageAdmin.php" method="POST">
                <input type="hidden" name="action" value="add">
                <label for="adminName" style="font-weight: bold;">Admin Name:</label>
                <input type="text" id="adminName" name="adminName" required><br>
                <label for="adminEmail" style="font-weight: bold;">Email:</label>
                <input type="email" id="adminEmail" name="adminEmail" required><br>
                <input type="hidden" name="adminRole" value="Admin">
                <input type="submit" value="Add Admin" class="submit-button">
                <button type="button" onclick="closeAddModal()" class="cancel-button">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Modal for editing admin -->
    <div id="editAdminModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeEditModal()">&times;</span>
            <h2>Edit Admin</h2>
            <form action="manageAdmin.php" method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="adminId" id="editAdminId">
                <label for="editAdminName">Admin Name:</label>
                <input type="text" id="editAdminName" name="adminName" required><br>
                <label for="editAdminEmail">Email:</label>
                <input type="email" id="editAdminEmail" name="adminEmail" required><br>
                <input type="submit" value="Update Admin" class="submit-button">
                <button type="button" onclick="closeEditModal()" class="cancel-button">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Delete Modal -->
    <div id="deleteAdminModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeDeleteModal()">&times;</span>
            <h2>Confirm Delete</h2>
            <p>Are you sure you want to delete this admin?</p>
            <form action="manageAdmin.php" method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="adminId" id="deleteAdminId">
                <input type="submit" value="Delete Admin" class="submit-button"
                    style="background-color: #f44336; margin-top:20px;">
                <button type="button" onclick="closeDeleteModal()" class="cancel-button">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        $(document).ready(function () {
            // Open Add Modal
            function openAddModal() {
                $('#addAdminModal').show();
            }

            // Close Add Modal
            function closeAddModal() {
                $('#addAdminModal').hide();
            }

            // Open Edit Modal
            function openEditModal(adminId, adminName, adminEmail) {
                event.preventDefault();
                $('#editAdminModal').show();
                $('#editAdminId').val(adminId);
                $('#editAdminName').val(adminName);
                $('#editAdminEmail').val(adminEmail);
            }

            // Close Edit Modal
            function closeEditModal() {
                $('#editAdminModal').hide();
            }

            // Confirm Delete Modal
            function confirmDelete(adminId) {
                event.preventDefault();
                $('#deleteAdminModal').show();
                $('#deleteAdminId').val(adminId);
            }

            // Close Delete Modal
            function closeDeleteModal() {
                $('#deleteAdminModal').hide();
            }

            // Select All Admins
            function selectAllAdmins() {
                var selectAll = $('#selectAll').prop('checked');
                $('input[name="adminIds[]"]').prop('checked', selectAll);
            }

            // Attach event handlers using jQuery
            $('#selectAll').on('click', selectAllAdmins);
            $('.add-button').on('click', openAddModal);
            $('.close').on('click', function () {
                closeAddModal();
                closeEditModal();
                closeDeleteModal();
            });
            $('.edit').on('click', function () {
                const adminId = $(this).data('admin-id');
                const adminName = $(this).data('admin-name');
                const adminEmail = $(this).data('admin-email');
                openEditModal(adminId, adminName, adminEmail);
            });
            $('.delete').on('click', function () {
                const adminId = $(this).data('admin-id');
                confirmDelete(adminId);
            });
        });
    </script>

    <script>
        document.getElementById("adminSearch").addEventListener("input", function () {
            var input = this.value.trim().toLowerCase(); // Get the search input
            var rows = document.querySelectorAll("table tbody tr"); // Get all table rows

            rows.forEach(function (row) {
                var adminIdCell = row.querySelector("td:nth-child(2)"); // Get the admin ID cell
                var adminNameCell = row.querySelector("td:nth-child(3)"); // Get the admin Name cell

                // Check if either Admin ID or Name contains the search input
                if (adminIdCell && adminNameCell) {
                    var adminId = adminIdCell.textContent.trim().toLowerCase();
                    var adminName = adminNameCell.textContent.trim().toLowerCase();

                    if (adminId.includes(input) || adminName.includes(input)) {
                        row.style.display = ""; // Show row if it matches
                    } else {
                        row.style.display = "none"; // Hide row if it doesn't match
                    }
                }
            });
        });
    </script>
</body>

</html>