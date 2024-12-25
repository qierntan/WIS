<?php
session_start();  // Start the session

// Check if the admin is logged in
if (!isset($_SESSION['admin'])) {
    // Redirect to login page if not logged in
    header("Location: adminLogin.php");
    exit();
}

$adminName = $_SESSION['admin']['NAME'];  // Get the admin's name from the session
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../css/sideBar.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.0.9/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="../css/adminDashboard.css"> <!-- Example stylesheet -->
</head>

<body>
    <div class="dashboard-container">
        <!-- Include the sidebar -->
        <?php include('sideBar.php'); ?>

        <!-- Main Content Section -->
        <section id="main-content">
            <div class="content-header">
                <h1>Welcome to the Admin Dashboard</h1>
                <p>Here you can manage users, orders, staff, products, and more!</p>
            </div>

            <!-- Add more dashboard content below -->
            <div class="dashboard-cards">
                <!-- Example card 1 -->
                <div class="card">
                    <h3>Total Users</h3>
                    <p>150</p>
                </div>

                <!-- Example card 2 -->
                <div class="card">
                    <h3>Total Orders</h3>
                    <p>80</p>
                </div>

                <!-- More cards can go here -->
            </div>
        </section>
    </div>
</body>
</html>
