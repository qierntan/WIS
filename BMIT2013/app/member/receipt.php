<?php
session_start();
if (isset($_SESSION['Orders'])) {
    foreach ($_SESSION['Orders'] as $key => $value) {
        // Check if the value is an array (e.g., orderItems)
        if (is_array($value)) {
            echo "$key: " . implode(', ', $value) . "<br>";
        } else {
            echo "$key: $value<br>";
        }
    }
} else {
    echo "No order details available.";
}
?>
