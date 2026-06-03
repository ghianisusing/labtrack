<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

// Optional: Redirect admins back to admin page if they try to access user page? 
// Or allow admins to see user page too. Usually, strict separation is better.
if ($_SESSION['role'] === 'admin') {
    header("Location: admin_page.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?></h1>
        <p>This is the User Dashboard.</p>
        
        <div class="menu">
            <ul>
                <!-- User specific links -->
                <li><a href="inventory.php">View Inventory</a></li>
                 <!-- Users might only borrow, not manage -->
                <li><a href="settings.php">Settings</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</body>
</html>
