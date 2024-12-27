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

                // Insert into database (example query, adjust based on your DB structure)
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
            }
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
    <link rel="stylesheet" href="../css/manageAdmin.css">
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
            document.getElementById('deleteAdminModal').style.display = "block";
            document.getElementById('deleteAdminId').value = adminId;
        }

        function closeDeleteModal() {
            document.getElementById('deleteAdminModal').style.display = "none";
        }
    </script>
</body>

</html>
