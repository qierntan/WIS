<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: adminLogin.php");
    exit();
}

$dashboard = "active";

$adminName = $_SESSION['admin']['NAME'];

include('../_base.php'); 

$selectedYear = isset($_GET['year']) ? $_GET['year'] : date('Y');

$months = [];
for ($i = 1; $i <= 12; $i++) {
    $months[] = str_pad($i, 2, '0', STR_PAD_LEFT);  // Format months as "01", "02", ..., "12"
}

// Initialize the salesData array with 0 sales for each month
$salesData = array_fill_keys($months, 0);

$salesQuery = "
    SELECT DATE_FORMAT(ORDERDATE, '%m') AS Month, SUM(TOTALAMOUNT) AS TotalSales 
    FROM ORDERS 
    WHERE YEAR(ORDERDATE) = :selectedYear AND (CANCELSTATUS = 'Decline' OR CANCELSTATUS IS NULL OR CANCELSTATUS = 'Requested')
    GROUP BY Month 
    ORDER BY Month;
";
$stmt = $db->prepare($salesQuery);
$stmt->bindParam(':selectedYear', $selectedYear, PDO::PARAM_INT);
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_OBJ)) {
    $salesData[$row->Month] = $row->TotalSales;
}

// Fetch Top-Selling Products Data
$topProductsQuery = "
    SELECT P.NAME, SUM(OI.TOTALPRICE) AS PRODUCTSOLD
    FROM ORDERITEM OI
    JOIN ORDERS O ON O.ORDER_ID = OI.ORDER_ID
    JOIN PRODUCT P ON OI.PRODUCT_ID = P.PRODUCT_ID
    WHERE YEAR(O.ORDERDATE) = :selectedYear AND (CANCELSTATUS = 'Decline' OR CANCELSTATUS IS NULL OR CANCELSTATUS = 'Requested')
    GROUP BY P.PRODUCT_ID, P.NAME
    ORDER BY PRODUCTSOLD DESC
    LIMIT 5;
";
$stmtTopProducts = $db->prepare($topProductsQuery);
$stmtTopProducts->bindParam(':selectedYear', $selectedYear, PDO::PARAM_INT);
$stmtTopProducts->execute();
$topProductsData = [];
while ($row = $stmtTopProducts->fetch(PDO::FETCH_OBJ)) {
    $topProductsData[] = $row;
}

$currentYear = date('Y');
$yearsArray = [];
for ($i = 0; $i < 5; $i++) {
    $yearsArray[] = $currentYear - (4 - $i);
}

$totalMembersQuery = "SELECT COUNT(*) AS totalActiveMembers FROM MEMBER WHERE STATUS = 'Active'";
$stmtMembers = $db->query($totalMembersQuery);
$totalMembers = $stmtMembers->fetch(PDO::FETCH_OBJ)->totalActiveMembers;

$totalAdminsQuery = "SELECT COUNT(*) AS totalAdmins FROM ADMIN WHERE ROLE = 'Admin'";
$stmtAdmins = $db->query($totalAdminsQuery);
$totalAdmins = $stmtAdmins->fetch(PDO::FETCH_OBJ)->totalAdmins;

$totalSalesQuery = "
    SELECT SUM(TOTALAMOUNT) AS totalSales 
    FROM ORDERS 
    WHERE YEAR(ORDERDATE) = :selectedYear 
    AND (CANCELSTATUS = 'Decline' OR CANCELSTATUS IS NULL OR CANCELSTATUS = 'Requested')
";
$stmtSales = $db->prepare($totalSalesQuery);
$stmtSales->bindParam(':selectedYear', $selectedYear, PDO::PARAM_INT);
$stmtSales->execute();
$totalSales = $stmtSales->fetch(PDO::FETCH_OBJ)->totalSales;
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
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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

        #yearlySalesChart,
        #topProductsPieChart {
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
        }

        .chart-container {
            margin-bottom: 40px;
        }

        .year-selector {
            margin-bottom: 20px;
            text-align: center;
        }

        .year-selector select {
            padding: 8px 12px;
            font-size: 16px;
        }

        /* Styling for the stats boxes */
        .stats-boxes {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            padding: 10px;
        }

        .stats-box {
            background-color: #f8f8f8;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            width: 30%;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .stats-box:hover {
            background-color: #e0e0e0;
        }

        .stats-box h3 {
            margin: 0;
            font-size: 24px;
            font-weight: bold;
        }

        .stats-box p {
            font-size: 16px;
            margin-top: 5px;
        }
    </style>
</head>

<body>
    <?php include('sideBar.php'); ?>

    <main>
        <div class="stats-boxes" style="margin-left: 280px;">
            <a href="activeMembersPage.php" class="stats-box" style="color:black;">
                <h3><?php echo $totalMembers; ?></h3>
                <p>Total Active Members</p>
            </a>
            <a href="manageAdmin.php" class="stats-box" style="color:black;">
                <h3><?php echo $totalAdmins; ?></h3>
                <p>Total Admins</p>
            </a>
            <a href="salesPage.php?year=<?php echo $selectedYear; ?>" class="stats-box" style="color:black;">
                <h3><?php echo number_format($totalSales, 2); ?></h3>
                <p>Total Sales for <?php echo $selectedYear; ?></p>
            </a>
        </div>

        <div class="year-selector" style="margin-left:1050px; margin-top: 70px;">
            <label for="yearSelect">Select Year: </label>
            <select id="yearSelect" onchange="window.location.href = 'adminDashboard.php?year=' + this.value;">
                <?php foreach ($yearsArray as $year): ?>
                    <option value="<?php echo $year; ?>" <?php echo $year == $selectedYear ? 'selected' : ''; ?>>
                        <?php echo $year; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="chart-container">
            <h2>Yearly Sales Trends</h2>
            <canvas id="yearlySalesChart" style="max-width: 1000px; max-height: 600px; margin-left: 370px;"></canvas>
        </div>

        <!-- Top-Selling Products Pie Chart -->
        <div class="chart-container">
            <h2>Top 5 Bestsellers</h2>
            <canvas id="topProductsPieChart" style="max-width: 500px; max-height: 500px; margin-right: 350px;"></canvas>
        </div>
    </main>

    <script>
        $(document).ready(function () {
            const yearlySalesData = <?php echo json_encode($salesData); ?>;
            const months = [
                "01", "02", "03", "04", "05", "06", "07", "08", "09", "10", "11", "12"
            ];

            let yearlySales = $.map(months, function (month) {
                const data = yearlySalesData[month];
                return data ? parseFloat(data) : 0;
            });

            const monthNames = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
            const monthLabels = $.map(months, function (month) {
                return monthNames[parseInt(month, 10) - 1];
            });

            const ctx1 = $('#yearlySalesChart')[0].getContext('2d');
            new Chart(ctx1, {
                type: 'line',
                data: {
                    labels: monthLabels,
                    datasets: [{
                        label: 'Yearly Sales',
                        data: yearlySales,
                        borderColor: 'rgba(75, 192, 192, 1)',
                        borderWidth: 2,
                        fill: false,
                        tension: 0.1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { position: 'top' } },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Amount',
                                font: {
                                    family: 'Poppins',
                                    size: 14
                                }
                            }
                        }
                    }
                }
            });

            // Top-Selling Products Data
            const topProductsData = <?php echo json_encode($topProductsData); ?>;
            const productLabels = $.map(topProductsData, function (item) {
                return item.NAME;
            });
            const productsSold = $.map(topProductsData, function (item) {
                return parseInt(item.PRODUCTSOLD);
            });

            const ctx2 = $('#topProductsPieChart')[0].getContext('2d');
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

            // Handle year selection change
            $('#yearSelect').on('change', function () {
                const selectedYear = $(this).val();
                window.location.href = 'adminDashboard.php?year=' + selectedYear;
            });
        });
    </script>

</body>

</html>