<?php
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Flexbox layout to center the content */
        body {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            height: 100vh;
            margin: 0;
            font-family: Arial, sans-serif;
            padding: 20px;
        }

        /* Title aligned to the left */
        h1 {
            text-align: left;
            width: 100%;
            margin-bottom: 20px;
        }

        h2 {
            text-align: center;
            margin-bottom: 20px;
        }

        /* Ensuring the canvas size is respected */
        #topProductsPieChart {
            width: 500px !important;
            height: 500px !important;
        }

        /* Container for the pie chart */
        .pie-chart-container {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
        }

        /* To make sure the line chart also looks good */
        #monthlySalesChart {
            width: 500px;
            height: 150px; /* Increased height for better visibility */
            margin-bottom: 50px;
        }

        /* Adjust spacing between charts */
        .chart-container {
            width: 100%;
            text-align: center;
            margin-bottom: 50px;
        }
    </style>
</head>
<body>
    <h1>Admin Dashboard</h1>

    <!-- Monthly Sales Trends Chart -->
    <div class="chart-container">
        <h2>Monthly Sales Trends</h2>
        <canvas id="monthlySalesChart"></canvas>
    </div>

    <!-- Top-Selling Products Pie Chart -->
    <div class="pie-chart-container">
        <h2>Top 5 Bestsellers</h2>
        <canvas id="topProductsPieChart"></canvas>
    </div>

    <script>
        // Monthly Sales Data
        const monthlySalesData = <?php echo json_encode($salesData); ?>;
        const months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];

        // Create an array of sales values for each month
        let monthlySales = months.map(month => {
            const data = monthlySalesData.find(item => item.Month === month);
            return data ? parseFloat(data.TotalSales) : 0;
        });

        // Render Monthly Sales Line Chart
        const ctx1 = document.getElementById('monthlySalesChart').getContext('2d');
        new Chart(ctx1, {
            type: 'line',
            data: {
                labels: months, // Fixed months from Jan to Dec
                datasets: [{
                    label: 'Monthly Sales',
                    data: monthlySales,
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 2,
                    fill: false,
                    lineTension: 0.1 // Reduces the gap and smoothens the line
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' }
                },
                scales: {
                    y: {
                        beginAtZero: true, // Ensure the y-axis starts at 0
                    }
                }
            }
        });

        // Top-Selling Products Data
        const topProductsData = <?php echo json_encode($topProductsData); ?>;
        const productLabels = topProductsData.map(item => item.NAME); // Product names as labels
        const productsSold = topProductsData.map(item => parseInt(item.PRODUCTSOLD)); // Units sold as data

        // Render Top-Selling Products Pie Chart
        const ctx2 = document.getElementById('topProductsPieChart').getContext('2d');
        new Chart(ctx2, {
            type: 'pie',
            data: {
                labels: productLabels, // Product names as chart labels
                datasets: [{
                    label: 'Top-Selling Products',
                    data: productsSold, // Number of units sold for each product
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
                        'rgba(153, 102, 255, 1)',
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                aspectRatio: 1,  // Ensures the pie chart is circular
                plugins: {
                    legend: { 
                        position: 'top',
                        labels: {
                            font: {
                                size: 14
                            }
                        }
                    }
                },
                layout: {
                    padding: {
                        top: 10,
                        bottom: 10,
                        left: 10,
                        right: 10
                    }
                }
            }
        });
    </script>
</body>
</html>
