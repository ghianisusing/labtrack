<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

// Get user ID based on email (assuming email is unique)
$email = $_SESSION['email'];
$user_sql = "SELECT id FROM users WHERE email = '$email'";
$user_result = $conn->query($user_sql);
$user_row = $user_result->fetch_assoc();
$user_id = $user_row['id'];

// Fetch active borrowings
// Check role
$isAdmin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

// Fetch active borrowings
if ($isAdmin) {
    // Admin sees ALL active loans
    $active_sql = "SELECT b.id, e.name, e.image_url, b.quantity, b.borrow_date, b.borrow_time, b.section, b.status, u.name as borrower_name
                   FROM borrowings b 
                   JOIN equipment e ON b.equipment_id = e.id 
                   JOIN users u ON b.user_id = u.id
                   WHERE b.status = 'Borrowed'
                   ORDER BY b.borrow_date DESC, b.borrow_time DESC";
    
    $pending_sql = "SELECT b.id, e.name, e.image_url, b.quantity, b.borrow_date, b.borrow_time, b.section, b.status, u.name as borrower_name
                    FROM borrowings b 
                    JOIN equipment e ON b.equipment_id = e.id 
                    JOIN users u ON b.user_id = u.id
                    WHERE b.status = 'Pending'
                    ORDER BY b.borrow_date DESC, b.borrow_time DESC";

} else {
    // User sees only THEIR loans
    $active_sql = "SELECT b.id, e.name, e.image_url, b.quantity, b.borrow_date, b.borrow_time, b.section, b.status, u.name as borrower_name
                   FROM borrowings b 
                   JOIN equipment e ON b.equipment_id = e.id 
                   JOIN users u ON b.user_id = u.id
                   WHERE b.user_id = $user_id AND b.status = 'Borrowed'
                   ORDER BY b.borrow_date DESC, b.borrow_time DESC";

    $pending_sql = "SELECT b.id, e.name, e.image_url, b.quantity, b.borrow_date, b.borrow_time, b.section, b.status, u.name as borrower_name
                    FROM borrowings b 
                    JOIN equipment e ON b.equipment_id = e.id 
                    JOIN users u ON b.user_id = u.id
                    WHERE b.user_id = $user_id AND b.status = 'Pending'
                    ORDER BY b.borrow_date DESC, b.borrow_time DESC";

}
$active_result = $conn->query($active_sql);
$pending_result = $conn->query($pending_sql);

// Fetch history
if ($isAdmin) {
    $history_sql = "SELECT b.id, e.name, e.image_url, b.quantity, b.borrow_date, b.return_date, b.status, u.name as borrower_name
                    FROM borrowings b 
                    JOIN equipment e ON b.equipment_id = e.id 
                    JOIN users u ON b.user_id = u.id
                    WHERE b.status IN ('Returned', 'Denied')
                    ORDER BY b.return_date DESC, b.borrow_date DESC";
} else {
    $history_sql = "SELECT b.id, e.name, e.image_url, b.quantity, b.borrow_date, b.return_date, b.status, u.name as borrower_name
                    FROM borrowings b 
                    JOIN equipment e ON b.equipment_id = e.id 
                    JOIN users u ON b.user_id = u.id
                    WHERE b.user_id = $user_id AND b.status IN ('Returned', 'Denied')
                    ORDER BY b.return_date DESC, b.borrow_date DESC";
}

$history_result = $conn->query($history_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrow / Return - Science Lab Equipment Tracking System</title>
    <link rel="stylesheet" href="dashboard.css?v=<?php echo time(); ?>">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .section-title {
            color: white;
            margin-bottom: 1.5rem;
            margin-top: 2rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }
        .borrow-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .borrow-item {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .item-info {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        .item-image {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            object-fit: cover;
            background: #f5f5f5;
        }
        .item-details h3 {
            font-size: 1.1rem;
            margin-bottom: 0.25rem;
            color: var(--text-dark);
        }
        .item-details p {
            color: var(--text-light);
            font-size: 0.9rem;
        }
        .return-btn {
            padding: 0.5rem 1.5rem;
            background: #e53935;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: background 0.3s ease;
        }
        .return-btn:hover {
            background: #c62828;
        }
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        .status-pending {
            background: #fff3e0;
            color: #ef6c00;
        }
        .status-borrowed {
            background: #e3f2fd;
            color: #1565c0;
        }
        .status-returned {
            background: #e8f5e9;
            color: #2e7d32;
        }
        .status-denied {
            background: #ffebee;
            color: #c62828;
        }
    </style>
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
            <a href="dashboard.php" class="nav-link"><i class='bx bxs-dashboard'></i> Dashboard</a>
            <a href="inventory.php" class="nav-link"><i class='bx bx-box'></i> Equipment Inventory</a>
            <a href="borrow_return.php" class="nav-link active"><i class='bx bx-transfer'></i> Borrow / Return</a>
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
            <h1>Manage Borrowings</h1>
            <p>Track your active loans and return equipment</p>
        </div>

        <h2 class="section-title">Pending Requests</h2>
        <div class="borrow-list">
            <?php
            if ($pending_result && $pending_result->num_rows > 0) {
                while($row = $pending_result->fetch_assoc()) {
            ?>
            <div class="borrow-item">
                <div class="item-info">
                    <img src="<?php echo !empty($row['image_url']) ? $row['image_url'] : 'https://placehold.co/100x100'; ?>" alt="<?php echo htmlspecialchars($row['name']); ?>" class="item-image">
                    <div class="item-details">
                        <h3><?php echo htmlspecialchars($row['name']); ?> (Qty: <?php echo $row['quantity']; ?>)</h3>
                        <p style="color: #666; margin-bottom: 0.25rem;"><strong>Borrower:</strong> <?php echo htmlspecialchars($row['borrower_name']); ?></p>

                        <p style="color: #666; margin-bottom: 0.25rem;"><strong>Section:</strong> <?php echo htmlspecialchars($row['section']); ?></p>
                        <p>Requested: <?php echo date('M d, Y', strtotime($row['borrow_date'])); ?> at <?php echo date('h:i A', strtotime($row['borrow_time'])); ?></p>
                        <span class="status-badge status-pending">Pending Approval</span>
                    </div>
                </div>
                <?php if ($isAdmin): ?>
                <div class="admin-actions" style="display: flex; gap: 0.5rem;">
                    <form action="actions.php" method="POST">
                        <input type="hidden" name="action" value="approve_borrow">
                        <input type="hidden" name="borrow_id" value="<?php echo $row['id']; ?>">
                        <button type="submit" class="return-btn" style="background: #4caf50;">Approve</button>
                    </form>
                    <form action="actions.php" method="POST">
                        <input type="hidden" name="action" value="deny_borrow">
                        <input type="hidden" name="borrow_id" value="<?php echo $row['id']; ?>">
                        <button type="submit" class="return-btn">Deny</button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
            <?php
                }
            } else {
                echo "<p style='color: white; background: rgba(0,0,0,0.1); padding: 1rem; border-radius: 8px;'>No pending requests.</p>";
            }
            ?>
        </div>

        <h2 class="section-title">Active Loans</h2>
        <div class="borrow-list">
            <?php
            if ($active_result->num_rows > 0) {
                while($row = $active_result->fetch_assoc()) {
            ?>
            <div class="borrow-item">
                <div class="item-info">
                    <img src="<?php echo !empty($row['image_url']) ? $row['image_url'] : 'https://placehold.co/100x100'; ?>" alt="<?php echo htmlspecialchars($row['name']); ?>" class="item-image">
                    <div class="item-details">
                        <h3><?php echo htmlspecialchars($row['name']); ?> (Qty: <?php echo $row['quantity']; ?>)</h3>
                        <p style="color: #666; margin-bottom: 0.25rem;"><strong>Borrower:</strong> <?php echo htmlspecialchars($row['borrower_name']); ?></p>

                        <p style="color: #666; margin-bottom: 0.25rem;"><strong>Section:</strong> <?php echo htmlspecialchars($row['section']); ?></p>
                        <p>Borrowed: <?php echo date('M d, Y', strtotime($row['borrow_date'])); ?> at <?php echo date('h:i A', strtotime($row['borrow_time'])); ?></p>
                        <span class="status-badge status-borrowed">Active Loan</span>
                    </div>
                </div>
                <!-- Only show return button if it's the user's load OR if admin can force return (optional, let's allow admin for now) -->
                <form action="actions.php" method="POST" style="width: 100%; max-width: 300px;">
                    <input type="hidden" name="action" value="return">
                    <input type="hidden" name="borrow_id" value="<?php echo $row['id']; ?>">
                    <input type="hidden" name="return_description" value="Condition not specified by user">
                    <button type="submit" class="return-btn" style="width: 100%;">Return Item</button>
                </form>
            </div>
            <?php
                }
            } else {
                echo "<p style='color: white; background: rgba(0,0,0,0.1); padding: 1rem; border-radius: 8px;'>No active loans.</p>";
            }
            ?>
        </div>

        <h2 class="section-title">History</h2>
        <div class="borrow-list">
            <?php
            if ($history_result->num_rows > 0) {
                while($row = $history_result->fetch_assoc()) {
            ?>
            <div class="borrow-item" style="opacity: 0.8;">
                <div class="item-info">
                    <img src="<?php echo !empty($row['image_url']) ? $row['image_url'] : 'https://placehold.co/100x100'; ?>" alt="<?php echo htmlspecialchars($row['name']); ?>" class="item-image">
                    <div class="item-details">
                        <h3><?php echo htmlspecialchars($row['name']); ?> (Qty: <?php echo $row['quantity']; ?>)</h3>
                        <p style="color: #666; margin-bottom: 0.25rem;"><strong>Borrower:</strong> <?php echo htmlspecialchars($row['borrower_name']); ?></p>

                        <p><?php echo $row['status'] == 'Returned' ? 'Returned' : 'Denied'; ?> on: <?php echo $row['return_date'] ? date('M d, Y', strtotime($row['return_date'])) : date('M d, Y', strtotime($row['borrow_date'])); ?></p>
                        <span class="status-badge status-<?php echo strtolower($row['status']); ?>"><?php echo $row['status']; ?></span>
                    </div>
                </div>
            </div>
            <?php
                }
            } else {
                echo "<p style='color: white; background: rgba(0,0,0,0.1); padding: 1rem; border-radius: 8px;'>No history found.</p>";
            }
            ?>
        </div>
    </main>
</body>
</html>
