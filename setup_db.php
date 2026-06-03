<?php
require_once 'db_connect.php';

// Set timezone for the session
$conn->query("SET time_zone = '+08:00'");

// Create users table (if not exists)
$sql_users = "CREATE TABLE IF NOT EXISTS users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user'
)";

if ($conn->query($sql_users) === TRUE) {
    echo "Table 'users' verified successfully.<br>";
} else {
    echo "Error creating table 'users': " . $conn->error . "<br>";
}

// Create equipment table
$sql_equipment = "CREATE TABLE IF NOT EXISTS equipment (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    category VARCHAR(100),
    total_quantity INT(11) NOT NULL DEFAULT 0,
    available_quantity INT(11) NOT NULL DEFAULT 0,
    status ENUM('Available', 'Low Stock', 'Out of Stock') DEFAULT 'Available',
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql_equipment) === TRUE) {
    echo "Table 'equipment' verified successfully.<br>";
} else {
    echo "Error creating table 'equipment': " . $conn->error . "<br>";
}

// Create borrowings table (updated with quantity, borrow_time, section, and new statuses)
$sql_borrowings = "CREATE TABLE IF NOT EXISTS borrowings (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    equipment_id INT(11) NOT NULL,
    quantity INT(11) NOT NULL DEFAULT 1,
    borrow_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    borrow_time TIME DEFAULT NULL,
    section VARCHAR(100) DEFAULT NULL,
    return_date DATETIME NULL,
    return_condition TEXT,
    status ENUM('Pending', 'Borrowed', 'Returned', 'Denied') DEFAULT 'Pending',
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE
)";

if ($conn->query($sql_borrowings) === TRUE) {
    echo "Table 'borrowings' verified successfully.<br>";
} else {
    echo "Error creating table 'borrowings': " . $conn->error . "<br>";
}

// Seed dummy data if equipment table is empty
$check_empty = $conn->query("SELECT COUNT(*) as count FROM equipment");
$row = $check_empty->fetch_assoc();
if ($row && $row['count'] == 0) {
    $stmt = $conn->prepare("INSERT INTO equipment (name, description, category, total_quantity, available_quantity, status, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    $items = [
        ['Microscope', 'High precision optical microscope', 'Optics', 10, 10, 'Available', 'https://placehold.co/600x400?text=Microscope'],
        ['test tube', 'Glass test tube for mixing chemicals', 'Glassware', 100, 95, 'Available', 'https://placehold.co/600x400?text=Test+Tube'],
        ['Beaker', 'Borosilicate glass beaker, 250ml', 'Glassware', 50, 48, 'Available', 'https://placehold.co/600x400?text=Beaker'],
        ['Bunsen Burner', 'Gas burner for heating', 'Heating', 15, 15, 'Available', 'https://placehold.co/600x400?text=Bunsen+Burner'],
        ['Thermometer', 'Digital thermometer', 'Measurement', 20, 18, 'Available', 'https://placehold.co/600x400?text=Thermometer']
    ];

    foreach ($items as $item) {
        $stmt->bind_param("sssiiss", $item[0], $item[1], $item[2], $item[3], $item[4], $item[5], $item[6]);
        $stmt->execute();
    }
    echo "Seeds inserted successfully.<br>";
}

$conn->close();
echo "<strong>Database setup complete!</strong>";
?>

