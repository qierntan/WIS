<?php
session_start();
// Check if the admin is logged in
if (!isset($_SESSION['admin'])) {
    // Redirect to login page if not logged in
    header("Location: adminLogin.php");
    exit();
}

$adminName = $_SESSION['admin']['NAME'];

include('../_base.php'); // Adjust the path accordingly

// Fetch Monthly Sales Data
$salesQuery = "
    SELECT DATE_FORMAT(ORDERDATE, '%Y-%m') AS Month, SUM(TOTALAMOUNT) AS TotalSales 
    FROM ORDERS 
    GROUP BY Month 
    ORDER BY Month;
";
$salesResult = $db->query($salesQuery);
$salesData = [];
while ($row = $salesResult->fetch(PDO::FETCH_OBJ)) {
    $salesData[] = $row;
}

// Fetch Top-Selling Products Data
$topProductsQuery = "
    SELECT NAME, PRODUCTSOLD 
    FROM PRODUCT 
    ORDER BY PRODUCTSOLD DESC 
    LIMIT 5;
";
$topProductsResult = $db->query($topProductsQuery);
$topProductsData = [];
while ($row = $topProductsResult->fetch(PDO::FETCH_OBJ)) {
    $topProductsData[] = $row;
}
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            display: flex;
            margin: 0;
            font-family: Arial, sans-serif;
        }

        main {
            flex-grow: 1;
            padding: 20px;
        }

        h2 {
            margin-left: 280px;
            text-align: center;
            margin-bottom: 20px;
        }

        #monthlySalesChart,
        #topProductsPieChart {
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
        }

        .chart-container {
            margin-bottom: 40px;
        }
    </style>
</head>

<body>
    <!-- Include Sidebar -->
    <?php include('sideBar.php'); ?>

    <!-- Main Content -->
    <main>

        <!-- Monthly Sales Trends Chart -->
        <div class="chart-container">
            <h2>Monthly Sales Trends</h2>
            <canvas id="monthlySalesChart" style="max-width: 1000px; max-height: 600px; margin-left: 370px;"></canvas>
        </div>

        <!-- Top-Selling Products Pie Chart -->
        <div class="chart-container">
            <h2>Top 5 Bestsellers</h2>
            <canvas id="topProductsPieChart" style="max-width: 500px; max-height: 500px; margin-right: 350px;"></canvas>
        </div>
    </main>

    <script>
        // Monthly Sales Data
        const monthlySalesData = <?php echo json_encode($salesData); ?>;
        const months = [
            "2024-01", "2024-02", "2024-03", "2024-04", "2024-05", "2024-06",
            "2024-07", "2024-08", "2024-09", "2024-10", "2024-11", "2024-12"
        ];

        // Map the sales data to match months in YYYY-MM format
        let monthlySales = months.map(month => {
            const data = monthlySalesData.find(item => item.Month === month);
            return data ? parseFloat(data.TotalSales) : 0;
        });

        // Convert YYYY-MM to month name for display
        const monthNames = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
        const monthLabels = months.map(month => monthNames[parseInt(month.split('-')[1], 10) - 1]);

        // Render Monthly Sales Line Chart
        const ctx1 = document.getElementById('monthlySalesChart').getContext('2d');
        new Chart(ctx1, {
            type: 'line',
            data: {
                labels: monthLabels, // Use the month names
                datasets: [{
                    label: 'Monthly Sales',
                    data: monthlySales,
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 2,
                    fill: false,
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'top' } },
                scales: { y: { beginAtZero: true } }
            }
        });

        // Top-Selling Products Data
        const topProductsData = <?php echo json_encode($topProductsData); ?>;
        const productLabels = topProductsData.map(item => item.NAME);
        const productsSold = topProductsData.map(item => parseInt(item.PRODUCTSOLD));

        // Render Top-Selling Products Pie Chart
        const ctx2 = document.getElementById('topProductsPieChart').getContext('2d');
        new Chart(ctx2, {
            type: 'pie',
            data: {
                labels: productLabels,
                datasets: [{
                    label: 'Top-Selling Products',
                    data: productsSold,
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.2)',
                        'rgba(54, 162, 235, 0.2)',
                        'rgba(255, 206, 86, 0.2)',
                        'rgba(75, 192, 192, 0.2)',
                        'rgba(153, 102, 255, 0.2)'
                    ],
                    borderColor: [
                        'rgba(255, 99, 132, 1)',
                        'rgba(54, 162, 235, 1)',
                        'rgba(255, 206, 86, 1)',
                        'rgba(75, 192, 192, 1)',
                        'rgba(153, 102, 255, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'top' } }
            }
        });
    </script>
</body>

</html>