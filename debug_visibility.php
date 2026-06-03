<?php
require_once 'db_connect.php';

echo "<h2>Borrowings Table Schema:</h2>";
$res = $conn->query("DESCRIBE borrowings");
if ($res) {
    echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while($row = $res->fetch_assoc()) {
        echo "<tr>";
        foreach($row as $val) echo "<td>$val</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "Error describing borrowings: " . $conn->error;
}

echo "<h2>Pending Requests in Database:</h2>";
$res = $conn->query("SELECT * FROM borrowings WHERE status = 'Pending'");
if ($res) {
    if ($res->num_rows > 0) {
        echo "<table border='1'>";
        while($row = $res->fetch_assoc()) {
            echo "<tr>";
            foreach($row as $val) echo "<td>$val</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "No records found with status 'Pending'.";
    }
} else {
    echo "Error querying borrowings: " . $conn->error;
}

echo "<h2>Recent Borrowing Attempts (All statuses):</h2>";
$res = $conn->query("SELECT * FROM borrowings ORDER BY id DESC LIMIT 5");
if ($res) {
    if ($res->num_rows > 0) {
        echo "<table border='1'>";
        while($row = $res->fetch_assoc()) {
            echo "<tr>";
            foreach($row as $val) echo "<td>$val</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "No records found in borrowings table.";
    }
}

$conn->close();
?>
