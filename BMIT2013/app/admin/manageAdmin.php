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

// Handling form submissions for Add and Edit actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        if ($action === 'add') {
            // Generate dynamic Admin ID
            $adminId = 'A' . rand(1000, 9999);

            // Add new admin
            $name = htmlspecialchars($_POST['adminName']);
            $email = htmlspecialchars($_POST['adminEmail']);
            $role = "Admin";  // Default role set to Admin
            $password = sha1("Admin12345");

            // Insert into database (example query, adjust based on your DB structure)
            $stmt = $db->prepare("INSERT INTO ADMIN (ADMIN_ID, NAME, EMAIL, ROLE, PASSWORD) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$adminId, $name, $email, $role, $password]);

            header("Location: manageAdmin.php"); // Redirect after adding
            exit();
        } elseif ($action === 'update') {
            // Edit existing admin (no change in ID)
            $adminId = $_POST['adminId'];
            $name = htmlspecialchars($_POST['adminName']);
            $email = htmlspecialchars($_POST['adminEmail']);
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
        }
    }
}

// Fetch all admins and superadmins from the database
$admins = $db->query("SELECT * FROM ADMIN")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }

        /* Content area */
        .content {
            margin-left: 300px;
            padding: 20px;
        }

        /* Table styling */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        table,
        th,
        td {
            border-bottom: 1px solid #ddd;
        }

        th,
        td {
            padding: 12px;
            text-align: left;
        }

        /* Button styling */
        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .action-buttons button {
            padding: 5px 10px;
            cursor: pointer;
            border-radius: 4px;
            border: 1px solid #ddd;
        }

        .action-buttons .edit {
            background-color: #ffa500;
            color: white;
        }

        .action-buttons .delete {
            background-color: #f44336;
            color: white;
        }

        .action-buttons button:hover {
            opacity: 0.8;
        }

        /* Modal styling */
        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.4);
            padding-top: 60px;
        }

        .modal-content {
            background-color: #fefefe;
            margin: 5% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 39%;
            border-radius: 10px;
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
        }

        .close:hover,
        .close:focus {
            color: black;
            text-decoration: none;
            cursor: pointer;
        }

        input[type="text"],
        input[type="email"],
        select {
            width: 100%;
            padding: 10px;
            margin: 5px 0 15px 0;
            border: 1px solid #ccc;
        }

        .submit-button {
            width: 100%;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            padding: 5px 20px;
            text-align: center;
            text-decoration: none;
            display: inline-block;
            font-size: 15px;
            margin-right: 10px;
            cursor: pointer;
        }

        .cancel-button {
            margin-top: 10px;
            width: 100%;
            color: black;
            background-color: lightgrey;
            border: none;
            border-radius: 4px;
            padding: 5px 20px;
            text-align: center;
            text-decoration: none;
            display: inline-block;
            font-size: 15px;
            margin-right: 10px;
            cursor: pointer;
        }

        /* Add button styling above the table */
        .add-button {
            margin-left: 81%;
            margin-bottom: 20px;
            color: white;
            background-color: #007bff;
            border: none;
            border-radius: 4px;
            padding: 5px 20px;
            text-align: center;
            text-decoration: none;
            display: inline-block;
            font-size: 15px;
            margin-right: 10px;
            cursor: pointer;
        }
    </style>
</head>

<body>
    <?php include('sideBar.php'); ?>

    <!-- Content Area -->
    <div class="content">
        <h1 style="font-size:35px; margin-top:18px;">Manage Admins</h1>

        <!-- Add Button above the table -->
        <div>
            <button class="add-button" onclick="openAddModal()">+ Add Admin</button>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ADMIN ID</th>
                    <th>NAME</th>
                    <th>EMAIL</th>
                    <th>ROLE</th>
                    <th>ACTION</th> <!-- New Action column -->
                </tr>
            </thead>
            <tbody>
                <?php foreach ($admins as $admin): ?>
                    <tr>
                        <td><?php echo encode($admin->ADMIN_ID); ?></td>
                        <td><?php echo encode($admin->NAME); ?></td>
                        <td><?php echo encode($admin->EMAIL); ?></td>
                        <td><?php echo encode($admin->ROLE); ?></td>
                        <td class="action-buttons">
                            <!-- Action buttons for each admin -->
                            <button class="edit"
                                onclick="openEditModal('<?php echo $admin->ADMIN_ID; ?>', '<?php echo $admin->NAME; ?>', '<?php echo $admin->EMAIL; ?>', '<?php echo $admin->ROLE; ?>')">Edit</button>
                            <button class="delete"
                                onclick="confirmDelete('<?php echo $admin->ADMIN_ID; ?>')">Delete</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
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
                <input type="hidden" name="adminRole" value="Admin"> <!-- Default role set to Admin -->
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
                <input type="submit" value="Delete Admin" class="submit-button" style="background-color: #f44336; margin-top:20px;">
                <button type="button" onclick="closeDeleteModal()" class="cancel-button">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        // Modal functionality
        function openAddModal() {
            document.getElementById('addAdminModal').style.display = "block";
        }

        function closeAddModal() {
            document.getElementById('addAdminModal').style.display = "none";
        }

        function openEditModal(adminId, adminName, adminEmail, adminRole) {
            document.getElementById('editAdminModal').style.display = "block";
            document.getElementById('editAdminId').value = adminId;
            document.getElementById('editAdminName').value = adminName;
            document.getElementById('editAdminEmail').value = adminEmail;
            document.getElementById('editAdminRole').value = adminRole;
        }

        function closeEditModal() {
            document.getElementById('editAdminModal').style.display = "none";
        }

        // Delete confirmation
        function confirmDelete(adminId) {
            var confirmation = confirm("Are you sure you want to delete this admin?");
            if (confirmation) {
                window.location.href = 'manageAdmin.php';
            }
        }

        function confirmDelete(adminId) {
            document.getElementById('deleteAdminModal').style.display = "block";
            document.getElementById('deleteAdminId').value = adminId;
        }

        function closeDeleteModal() {
            document.getElementById('deleteAdminModal').style.display = "none";
        }
    </script>
</body>

</html>