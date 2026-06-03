<?php
require_once 'db_connect.php';

// Query equipment table
$sql = "SELECT id, name, image_url FROM equipment";
$result = $conn->query($sql);

echo "<h2>Equipment Database Check</h2>";
echo "<p>Total equipment items: " . $result->num_rows . "</p>";

echo "<table border='1' cellpadding='10'>";
echo "<tr><th>ID</th><th>Name</th><th>Image URL</th><th>Image Preview</th></tr>";

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['image_url']) . "</td>";
        echo "<td><img src='" . htmlspecialchars($row['image_url']) . "' width='100' height='100' style='object-fit: cover;'></td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='4'>No equipment found</td></tr>";
}

echo "</table>";

echo "<br><p>Current directory: " . getcwd() . "</p>";
echo "<p>Images folder exists: " . (file_exists('images') ? 'YES' : 'NO') . "</p>";

if (file_exists('images')) {
    echo "<p>Images in folder:</p><ul>";
    $files = scandir('images');
    foreach($files as $file) {
        if ($file != '.' && $file != '..') {
            echo "<li>$file</li>";
        }
    }
    echo "</ul>";
}

$conn->close();
?>
