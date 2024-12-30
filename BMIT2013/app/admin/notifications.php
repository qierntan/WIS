<?php
include('../_base.php');
include('sideBar.php');

$lowStockThreshold = 2;

// Prepare the query
$query = "SELECT p.PRODUCT_ID, p.NAME, p.COUNTINSTOCK, c.CATEGORY_NAME 
          FROM PRODUCT p 
          JOIN CATEGORY c ON p.CATEGORY_ID = c.CATEGORY_ID
          WHERE p.COUNTINSTOCK < :lowStockThreshold AND p.STATUS = 'active'";

// Prepare the statement
$stmt = $db->prepare($query);

// Bind the parameter using PDO method
$stmt->bindParam(':lowStockThreshold', $lowStockThreshold, PDO::PARAM_INT);

// Execute the query
$stmt->execute();

// Check if there are any low stock products
if ($stmt->rowCount() > 0) {
    echo "<h1>Low Stock Alert</h1>";
    echo "<table>
            <tr>
                <th>Product Name</th>
                <th>Category</th>
                <th>Stock Remaining</th>
            </tr>";

    // Fetch and display the results
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>
                <td>" . htmlspecialchars($row['NAME']) . "</td>
                <td>" . htmlspecialchars($row['CATEGORY_NAME']) . "</td>
                <td style=\"color: red;\">" . htmlspecialchars($row['COUNTINSTOCK']) . "</td>
              </tr>";
    }

    echo "</table>";
} else {
    echo "<p style='color: black;'>No products are low in stock.</p>";
}

// Close the statement after it's done
$stmt = null;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Low Stock Notifications</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin-left: 250px;
            margin-top: 180px;
        }

        h1 {
            color: red;
            text-align: center;
            margin-top: 20px;
        }

        table {
            width: 80%;
            margin: 20px auto;
            border-collapse: separate;
            background-color: #fff;
            box-shadow: 0 3px 5px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            border: 1px solid black;
        }

        th,
        td {
            padding: 12px 20px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color:
                color: white;
        }

        p {
            text-align: center;
            color: black;
            font-size: 18px;
        }
    </style>
</head>

<body>

</body>

</html>