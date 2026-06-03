<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

// Fetch all logs
// Joining users table to get the 'name' (username)
$sql = "SELECT b.id, u.name as username, e.name as equipment_name, e.image_url, b.quantity, b.borrow_date, b.borrow_time, b.section, b.return_date, b.status, b.return_condition 
        FROM borrowings b 
        JOIN users u ON b.user_id = u.id 
        JOIN equipment e ON b.equipment_id = e.id 
        ORDER BY b.borrow_date DESC, b.borrow_time DESC";

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction Logs - Science Lab Equipment Tracking System</title>
    <link rel="stylesheet" href="dashboard.css?v=<?php echo time(); ?>">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .table-container {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            border: 2px solid #1a1a1a;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            font-weight: 600;
            color: var(--text-dark);
            background: #f8f9fa;
        }
        td {
            color: var(--text-light);
            vertical-align: middle;
        }
        .user-info, .item-info {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .user-avatar {
            width: 32px;
            height: 32px;
            background: #e3f2fd;
            color: #1565c0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }
        .item-thumb {
            width: 40px;
            height: 40px;
            border-radius: 4px;
            object-fit: cover;
            background: #f5f5f5;
        }
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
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
            <a href="borrow_return.php" class="nav-link"><i class='bx bx-transfer'></i> Borrow / Return</a>
            <a href="logs.php" class="nav-link active"><i class='bx bx-history'></i> Logs</a>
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
            <h1>Transaction Logs</h1>
            <p>View history of all equipment borrowing and returns</p>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Equipment</th>
                        <th>Qty</th>
                        <th>Borrowed Date</th>
                        <th>Section</th>
                        <th>Returned Date</th>
                        <th>Condition</th>
                        <th>Status</th>

                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result->num_rows > 0) {
                        while($row = $result->fetch_assoc()) {
                            $userInitial = strtoupper(substr($row['username'], 0, 1));
                    ?>
                    <tr>
                        <td>
                            <div class="user-info">
                                <div class="user-avatar"><?php echo $userInitial; ?></div>
                                <span><?php echo htmlspecialchars($row['username']); ?></span>
                            </div>
                        </td>
                        <td>
                            <div class="item-info">
                                <img src="<?php echo !empty($row['image_url']) ? $row['image_url'] : 'https://placehold.co/40x40'; ?>" alt="" class="item-thumb">
                                <span><?php echo htmlspecialchars($row['equipment_name']); ?></span>
                            </div>
                        </td>
                        <td><?php echo $row['quantity']; ?></td>

                        <td><?php echo date('M d, Y', strtotime($row['borrow_date'] ?? '')); ?><br><small><?php echo date('h:i A', strtotime($row['borrow_time'] ?? '')); ?></small></td>
                        <td><?php echo htmlspecialchars($row['section'] ?? ''); ?></td>
                        <td><?php echo $row['return_date'] ? date('M d, Y H:i', strtotime($row['return_date'])) : '-'; ?></td>
                        <td>
                            <div class="condition-note">
                                <?php echo !empty($row['return_condition']) ? htmlspecialchars($row['return_condition']) : '<span style="color:#ccc">N/A</span>'; ?>
                            </div>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo strtolower($row['status']); ?>">
                                <?php echo $row['status']; ?>
                            </span>
                        </td>
                    </tr>
                    <?php
                        }
                    } else {
                        echo "<tr><td colspan='5' style='text-align:center;'>No logs found</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
