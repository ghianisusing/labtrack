<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Database Diagnostic Tool</h1>";

$servername = "localhost";
$user = "root";
$password = "";
$dbname = "users_idb";

echo "<h2>1. Testing Connection to MySQL Server...</h2>";
// Create connection without database first
$conn = new mysqli($servername, $user, $password);

if ($conn->connect_error) {
    die("<p style='color:red'>Connection failed: " . $conn->connect_error . "</p>");
}
echo "<p style='color:green'>Connected to MySQL server successfully.</p>";

echo "<h2>2. Checking for Database '$dbname'...</h2>";
$db_check = $conn->select_db($dbname);
if (!$db_check) {
    die("<p style='color:red'>Database '$dbname' does not exist! Please create it.</p>");
}
echo "<p style='color:green'>Database '$dbname' exists.</p>";

echo "<h2>3. Checking for Table 'users'...</h2>";
$result = $conn->query("SHOW TABLES LIKE 'users'");
if ($result->num_rows > 0) {
    echo "<p style='color:green'>Table 'users' exists.</p>";
    
    echo "<h3>Table Structure:</h3>";
    $structure = $conn->query("DESCRIBE users");
    echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while($row = $structure->fetch_assoc()) {
        echo "<tr>";
        foreach($row as $cell) {
            echo "<td>$cell</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
    
} else {
    echo "<p style='color:red'>Table 'users' does not exist!</p>";
    echo "<p>You can create it using this SQL:</p>";
    echo "<pre>
CREATE TABLE users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user'
);
    </pre>";
}

$conn->close();
?>
