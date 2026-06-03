<?php
require_once 'db_connect.php';

// Update existing equipment with new image URLs
$updates = [
    ['image' => 'images/microscope.png', 'name' => 'Microscope'],
    ['image' => 'images/test_tubes.png', 'name' => 'test tube'],
    ['image' => 'images/beaker.png', 'name' => 'Beaker'],
    ['image' => 'images/bunsen_burner.png', 'name' => 'Bunsen Burner'],
    ['image' => 'images/thermometer.png', 'name' => 'Thermometer']
];

foreach ($updates as $update) {
    $stmt = $conn->prepare("UPDATE equipment SET image_url = ? WHERE name = ?");
    $stmt->bind_param("ss", $update['image'], $update['name']);
    
    if ($stmt->execute()) {
        echo "Updated {$update['name']} with new image path.<br>";
    } else {
        echo "Error updating {$update['name']}: " . $conn->error . "<br>";
    }
}

echo "<br>All equipment images have been updated!<br>";
echo "<a href='inventory.php'>View Equipment Inventory</a>";

$conn->close();
?>
