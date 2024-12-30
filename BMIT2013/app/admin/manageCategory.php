<?php
session_start();

// Check if the admin is logged in
if (!isset($_SESSION['admin']) || !isset($_SESSION['admin']['ROLE'])) {
    header("Location: adminLogin.php");
    exit();
}

$manageCategory = "active";

$adminName = $_SESSION['admin']['NAME'];
$adminRole = $_SESSION['admin']['ROLE'];

include('../_base.php');

// Default sorting options
$sortColumn = isset($_GET['sortColumn']) ? $_GET['sortColumn'] : 'CATEGORY_NAME';
$sortOrder = isset($_GET['sortOrder']) && $_GET['sortOrder'] == 'desc' ? 'desc' : 'asc';

// Pagination variables
$recordsPerPage = 5;
$currentPage = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($currentPage - 1) * $recordsPerPage;

// Fetch the total number of categories to calculate total pages
$stmt = $db->prepare("SELECT COUNT(*) FROM CATEGORY");
$stmt->execute();
$totalRecords = $stmt->fetchColumn();
$totalPages = ceil($totalRecords / $recordsPerPage);

// Fetch categories with LIMIT and OFFSET
$stmt = $db->prepare("SELECT CATEGORY_ID, CATEGORY_NAME, STATUS FROM CATEGORY ORDER BY $sortColumn $sortOrder LIMIT :limit OFFSET :offset");
$stmt->bindParam(':limit', $recordsPerPage, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_OBJ);

// Handling form submissions for Add, Update, and Batch Delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if the batch delete button was clicked
    if (isset($_POST['batchDelete'])) {
        if (isset($_POST['selectedCategories']) && is_array($_POST['selectedCategories'])) {
            $selectedCategories = $_POST['selectedCategories'];
            $errors = [];

            foreach ($selectedCategories as $categoryId) {
                // Check if the category has associated products
                $stmt = $db->prepare("SELECT COUNT(*) FROM PRODUCT WHERE CATEGORY_ID = ?");
                $stmt->execute([$categoryId]);
                $productCount = $stmt->fetchColumn();

                if ($productCount > 0) {
                    $errors[] = "Category ID $categoryId cannot be deleted because it has associated products.";
                } else {
                    // Proceed to delete the category
                    $stmt = $db->prepare("DELETE FROM CATEGORY WHERE CATEGORY_ID = ?");
                    $stmt->execute([$categoryId]);
                }
            }

            if (!empty($errors)) {
                $_SESSION['delete_errors'] = $errors;
            }

            header("Location: manageCategory.php");
            exit();
        }
    }


    // Handle individual category deletion
    if (isset($_POST['action']) && $_POST['action'] === 'delete_single') {
        $categoryId = $_POST['category_id'];

        // Check if the category has associated products
        $stmt = $db->prepare("SELECT COUNT(*) FROM PRODUCT WHERE CATEGORY_ID = ?");
        $stmt->execute([$categoryId]);
        $productCount = $stmt->fetchColumn();

        if ($productCount > 0) {
            $_SESSION['delete_error'] = "Category ID $categoryId cannot be deleted because it has associated products.";
        } else {
            // Delete the specific category
            $stmt = $db->prepare("DELETE FROM CATEGORY WHERE CATEGORY_ID = ?");
            $stmt->execute([$categoryId]);
        }

        header("Location: manageCategory.php");
        exit();
    }


    if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
        $categoryId = $_POST['category_id'];
        $newStatus = $_POST['new_status'];

        $stmt = $db->prepare("UPDATE CATEGORY SET STATUS = ? WHERE CATEGORY_ID = ?");
        $stmt->execute([$newStatus, $categoryId]);

        $_SESSION['status_updated'] = true;
        header("Location: manageCategory.php");
        exit();
    }

    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $categoryName = htmlspecialchars($_POST['category_name']);

        // Check for unique category name
        $stmt = $db->prepare("SELECT COUNT(*) FROM CATEGORY WHERE CATEGORY_NAME = ?");
        $stmt->execute([$categoryName]);
        $categoryExists = $stmt->fetchColumn() > 0;

        if ($categoryExists) {
            $errorMessage = "This category already exists. Please choose a different name.";
        } else {
            $id = 'C' . rand(1000, 9999);
            $stmt = $db->prepare("INSERT INTO CATEGORY (CATEGORY_ID, CATEGORY_NAME, STATUS) VALUES (?, ?, 'Active')");
            $stmt->execute([$id, $categoryName]);

            header("Location: manageCategory.php");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/manageCategory.css">
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<?php if (isset($_SESSION['status_updated']) && $_SESSION['status_updated']): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            swal("Success!", "Category status updated successfully.", "success");
        });
    </script>
    <?php unset($_SESSION['status_updated']); ?>
<?php endif; ?>

<body>
    <?php include('sideBar.php'); ?>

    <div class="content">
        <h1 style="font-size:35px; margin-top:18px;">Manage Categories</h1>

        <!-- Display error message if category exists -->
        <?php if (isset($errorMessage)): ?>
            <div class="error-message"><?php echo $errorMessage; ?></div>
        <?php endif; ?>

        <?php if (isset($_SESSION['delete_error'])): ?>
            <div class="error-message">
                <?php echo $_SESSION['delete_error']; ?>
            </div>
            <?php unset($_SESSION['delete_error']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['delete_errors']) && is_array($_SESSION['delete_errors'])): ?>
            <div class="error-message">
                <?php foreach ($_SESSION['delete_errors'] as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
            <?php unset($_SESSION['delete_errors']); ?>
        <?php endif; ?>


        <!-- Add Button above the table -->
        <div>
            <button class="add-button" onclick="openAddModal()">+ Add Category</button>
        </div>
        <div class="search-box">
            <input type="text" id="categorySearch" placeholder="Search Category by ID or Name" class="search" />
        </div>
        <!-- Form for batch delete -->
        <form action="manageCategory.php" method="POST">
            <table>
                <thead>
                    <tr>
                        <th>
                            <input type="checkbox" id="selectAll" onclick="toggleSelectAll()"
                                style="margin-left: -1px;">
                        </th>
                        <th>
                            <a href="?sortColumn=CATEGORY_ID&sortOrder=<?php echo $sortOrder == 'asc' ? 'desc' : 'asc'; ?>"
                                style="color:black;">
                                Category ID
                                <?php echo $sortColumn == 'CATEGORY_ID' ? ($sortOrder == 'asc' ? '▲' : '▼') : ''; ?>
                            </a>
                        </th>
                        <th>
                            <a href="?sortColumn=CATEGORY_NAME&sortOrder=<?php echo $sortOrder == 'asc' ? 'desc' : 'asc'; ?>"
                                style="color:black;">
                                Category Name
                                <?php echo $sortColumn == 'CATEGORY_NAME' ? ($sortOrder == 'asc' ? '▲' : '▼') : ''; ?>
                            </a>
                        </th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td>
                                <input type="checkbox" name="selectedCategories[]"
                                    value="<?php echo $category->CATEGORY_ID; ?>">
                            </td>
                            <td><?php echo htmlspecialchars($category->CATEGORY_ID); ?></td>
                            <td><?php echo htmlspecialchars($category->CATEGORY_NAME); ?></td>
                            <td>
                                <form action="manageCategory.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="category_id" value="<?php echo $category->CATEGORY_ID; ?>">
                                    <select name="new_status" onchange="this.form.submit()">
                                        <option value="Active" <?php echo $category->STATUS == 'Active' ? 'selected' : ''; ?>>
                                            Active</option>
                                        <option value="Inactive" <?php echo $category->STATUS == 'Inactive' ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                </form>
                            </td>
                            <td>
                                <button type="button" class="delete-button"
                                    onclick="openDeleteModal('<?php echo $category->CATEGORY_ID; ?>')">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Batch delete button -->
            <div>
                <input type="submit" name="batchDelete" value="Batch Delete" class="batch-delete-button"
                    onclick="return confirm('Are you sure you want to delete the selected categories?');">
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

    <!-- Modal for Add Category -->
    <div id="addCategoryModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddModal()">&times;</span>
            <form action="manageCategory.php" method="POST">
                <input type="hidden" name="action" value="add">
                <label for="category_name" style="font-weight: bold;">Category Name:</label>
                <input type="text" id="category_name" name="category_name" required><br>
                <input type="submit" value="Add Category" class="submit-button">
                <button type="button" onclick="closeAddModal()" class="cancel-button">Cancel</button>
            </form>
        </div>
    </div>

    <!-- Modal for Delete Confirmation -->
    <div id="deleteCategoryModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeDeleteModal()">&times;</span>
            <p>Are you sure you want to delete this category?</p>
            <form id="deleteForm" action="manageCategory.php" method="POST">
                <input type="hidden" name="action" value="delete_single">
                <input type="hidden" name="category_id" id="category_id_to_delete">
                <button type="submit" class="delete-confirm-button">Delete Category</button>
                <button type="button" class="cancel-button" onclick="closeDeleteModal()">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        // Open the delete modal and set the category id
        function openDeleteModal(categoryId) {
            $('#category_id_to_delete').val(categoryId);
            $('#deleteCategoryModal').fadeIn();
        }

        // Close the delete modal
        function closeDeleteModal() {
            $('#deleteCategoryModal').fadeOut();
        }

        // Toggle select all checkboxes
        function toggleSelectAll() {
            var selectAll = $('#selectAll').prop('checked');
            $('input[name="selectedCategories[]"]').prop('checked', selectAll);
        }

        // Open and close Add Modal
        function openAddModal() {
            $('#addCategoryModal').fadeIn();
        }

        function closeAddModal() {
            $('#addCategoryModal').fadeOut();
        }

        // Search functionality for categories
        $('#categorySearch').on('input', function () {
            var input = $(this).val().trim().toLowerCase();
            $('table tbody tr').each(function () {
                var categoryId = $(this).find('td:nth-child(2)').text().trim().toLowerCase();
                var categoryName = $(this).find('td:nth-child(3)').text().trim().toLowerCase();

                if (categoryId.includes(input) || categoryName.includes(input)) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });

        // SweetAlert for category status update success
        <?php if (isset($_SESSION['status_updated']) && $_SESSION['status_updated']): ?>
            $(document).ready(function () {
                swal("Success!", "Category status updated successfully.", "success");
            });
            <?php unset($_SESSION['status_updated']); ?>
        <?php endif; ?>
    </script>
</body>

</html>