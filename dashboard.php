<?php
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

// Fetch dashboard stats
require_once 'db_connect.php';

// Total Tools (total quantity of equipment)
$sql = "SELECT SUM(total_quantity) as total_tools FROM equipment";
$result = $conn->query($sql);
$total_tools = 0;
if ($result && $row = $result->fetch_assoc()) {
    $total_tools = $row['total_tools'] ? $row['total_tools'] : 0;
}

// Total Items (distinct equipment types)
$sql = "SELECT COUNT(*) as total_items FROM equipment";
$result = $conn->query($sql);
$total_items = 0;
if ($result && $row = $result->fetch_assoc()) {
    $total_items = $row['total_items'] ? $row['total_items'] : 0;
}

// Available Items
$sql = "SELECT SUM(available_quantity) as available_items FROM equipment";
$result = $conn->query($sql);
$available_items = 0;
if ($result && $row = $result->fetch_assoc()) {
    $available_items = $row['available_items'] ? $row['available_items'] : 0;
}

// Active Loans (user specific or total? Let's show total active loans for now, or user specific if we want personalization. The design implies global stats, but user actions imply personal. Let's do global active loans for now as it's a dashboard.)
// Actually, usually a user dashboard shows THEIR active loans? Or system stats?
// Given the context of "Science Lab Equipment Tracking System", and the user might be a student/staff.
// If typical user: they care about their loans.
// If admin: they care about all loans.
// The code checks for session email. Let's assume this is a general dashboard.
// However, to make it more useful, let's show "Active Loans" as total borrowed items.
$sql = "SELECT COUNT(*) as active_loans FROM borrowings WHERE status = 'Borrowed'";
$result = $conn->query($sql);
$active_loans = 0;
if ($result && $row = $result->fetch_assoc()) {
    $active_loans = $row['active_loans'] ? $row['active_loans'] : 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Science Lab Equipment Tracking System</title>
    <link rel="stylesheet" href="dashboard.css?v=<?php echo time(); ?>">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <header class="header">
        <div class="logo-container">
            <i class='bx bx-test-tube logo-icon'></i>
            <div class="logo-text">
                <h3>Science Lab Equipment</h3>
                <span>Tracking System</span>
            </div>
        </div>
        
        <nav class="navbar">
            <a href="#" class="nav-link active"><i class='bx bxs-dashboard'></i> Dashboard</a>
            <a href="inventory.php" class="nav-link"><i class='bx bx-box'></i> Equipment Inventory</a>
            <a href="borrow_return.php" class="nav-link"><i class='bx bx-transfer'></i> Borrow / Return</a>
            <a href="logs.php" class="nav-link"><i class='bx bx-history'></i> Logs</a>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="admin_page.php" class="nav-link">
                <i class='bx bx-shield-quarter'></i> Admin
                <?php if ($pending_count > 0): ?>
                    <span class="nav-badge"><?php echo $pending_count; ?></span>
                <?php endif; ?>
            </a>
            <?php endif; ?>
        </nav>

        <div class="user-actions">
            <a href="settings.php" class="action-btn"><i class='bx bx-cog'></i></a>
            <a href="logout.php" class="action-btn"><i class='bx bx-log-out'></i></a>
        </div>
    </header>

    <main class="main-content">
        <div class="welcome-section">
            <h1>Dashboard</h1>
            <p>Welcome to the Science Lab Equipment Tracking System</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card" onclick="highlightCard('browse-borrow-card')">
                <div class="stat-info">
                    <span class="stat-label">Total Tools</span>
                    <h2 class="stat-value"><?php echo $total_tools; ?></h2>
                </div>
                <div class="stat-icon icon-tools">
                    <i class='bx bx-wrench'></i>
                </div>
            </div>

            <div class="stat-card" onclick="highlightCard('browse-borrow-card')">
                <div class="stat-info">
                    <span class="stat-label">Total Items</span>
                    <h2 class="stat-value"><?php echo $total_items; ?></h2>
                </div>
                <div class="stat-icon icon-items">
                    <i class='bx bx-cube'></i>
                </div>
            </div>

            <div class="stat-card" onclick="highlightCard('browse-borrow-card')">
                <div class="stat-info">
                    <span class="stat-label">Available</span>
                    <h2 class="stat-value"><?php echo $available_items; ?></h2>
                </div>
                <div class="stat-icon icon-available">
                    <i class='bx bx-line-chart'></i>
                </div>
            </div>

            <div class="stat-card" onclick="highlightCard('manage-borrowings-card')">
                <div class="stat-info">
                    <span class="stat-label">Active Loans</span>
                    <h2 class="stat-value"><?php echo $active_loans; ?></h2>
                </div>
                <div class="stat-icon icon-loans">
                    <i class='bx bx-group'></i>
                </div>
            </div>
        </div>

        <div class="quick-actions-section">
            <h2>Quick Actions</h2>
            <div class="quick-actions-grid">
                <div id="browse-borrow-card" class="action-card" onclick="window.location.href='inventory.php'">
                    <div class="action-header">
                        <div class="action-icon icon-borrow">
                            <i class='bx bx-test-tube'></i>
                        </div>
                        <i class='bx bx-right-arrow-alt arrow-icon'></i>
                    </div>
                    <h3>Browse & Borrow Tools</h3>
                    <p>Search through our inventory and borrow equipment for your experiments</p>
                </div>

                <div id="manage-borrowings-card" class="action-card" onclick="window.location.href='borrow_return.php'">
                    <div class="action-header">
                        <div class="action-icon icon-manage">
                            <i class='bx bx-clipboard'></i>
                        </div>
                        <i class='bx bx-right-arrow-alt arrow-icon'></i>
                    </div>
                    <h3>Manage Borrowings</h3>
                    <p>Track active loans, view history, and process returns</p>
                </div>
            </div>
        </div>
    </main>
    
    <script>
        function highlightCard(cardId) {
            const card = document.getElementById(cardId);
            if (card) {
                // Scroll to card if it's not well visible
                card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                // Add highlight class
                card.classList.add('highlight-guidance');
                
                // Remove highlight after 3 seconds
                setTimeout(() => {
                    card.classList.remove('highlight-guidance');
                }, 3000);
            }
        }
    </script>
</body>
</html>
