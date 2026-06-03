<?php
session_start();
require_once 'db_connect.php';

echo "<h1>Debug: Role Status</h1>";

echo "<h3>Session Data</h3>";
echo "Session Name: " . (isset($_SESSION['name']) ? $_SESSION['name'] : 'Not Set') . "<br>";
echo "Session Email: " . (isset($_SESSION['email']) ? $_SESSION['email'] : 'Not Set') . "<br>";
echo "Session Role: <strong>" . (isset($_SESSION['role']) ? $_SESSION['role'] : 'Not Set') . "</strong><br>";

echo "<h3>Database Data</h3>";
if (isset($_SESSION['email'])) {
    $email = $_SESSION['email'];
    $sql = "SELECT * FROM users WHERE email = '$email'";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo "DB Role: <strong>" . $row['role'] . "</strong><br>";
        echo "DB ID: " . $row['id'] . "<br>";
    } else {
        echo "User not found in DB.<br>";
    }
} else {
    echo "No email in session to query DB.<br>";
}

echo "<br><hr><br>";
echo "<a href='inventory.php'>Go to Inventory</a>";
?>
