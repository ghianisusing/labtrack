<?php
require_once 'db_connect.php';

$sql = "ALTER TABLE borrowings MODIFY COLUMN status ENUM('Pending', 'Borrowed', 'Returned', 'Denied') DEFAULT 'Pending'";

if ($conn->query($sql) === TRUE) {
    echo "Table 'borrowings' updated successfully with new statuses.";
} else {
    echo "Error updating table: " . $conn->error;
}

$conn->close();
?>
