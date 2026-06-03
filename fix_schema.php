<?php
require_once 'db_connect.php';

// Add the missing 'role' column
$sql = "ALTER TABLE users ADD COLUMN role ENUM('user', 'admin') DEFAULT 'user' NOT NULL";

if ($conn->query($sql) === TRUE) {
    echo "<h1>Success!</h1>";
    echo "<p>Column 'role' added successfully to table 'users'.</p>";
    echo "<p>You can now try to register again.</p>";
} else {
    echo "<h1>Error</h1>";
    echo "<p>Error updating table: " . $conn->error . "</p>";
    // Check if it failed because it exists (just in case)
    if (strpos($conn->error, "Duplicate column name") !== false) {
        echo "<p>It seems the column already exists. This is unexpected given the previous error.</p>";
    }
}

$conn->close();
?>
