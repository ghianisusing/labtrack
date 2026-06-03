<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

// Fetch Inventory Summary
$inventory_sql = "SELECT name, category, total_quantity, available_quantity, status FROM equipment ORDER BY name ASC";
$inventory_result = $conn->query($inventory_sql);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Equipment Inventory Report - Lab Track</title>

    <link rel="stylesheet" href="dashboard.css?v=<?php echo time(); ?>">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--primary-green);
        }

        .report-section {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 3rem;
            border: 1px solid #eee;
        }

        .report-section h2 {
            margin-bottom: 1.5rem;
            color: var(--primary-green);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .print-btn {
            background: var(--primary-green);
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .print-btn:hover {
            background: var(--accent-green);
            transform: translateY(-2px);
        }

        .status-pill {
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-returned { background: #e8f5e9; color: #2e7d32; }
        .status-borrowed { background: #fff3e0; color: #ef6c00; }
        .status-pending { background: #e3f2fd; color: #1565c0; }

        @media print {
            .header, .navbar, .user-actions, .print-btn, .back-link {
                display: none !important;
            }
            .main-content {
                padding: 0 !important;
                margin: 0 !important;
            }
            .report-section {
                box-shadow: none !important;
                border: 1px solid #ccc !important;
                margin-bottom: 2rem !important;
                padding: 1rem !important;
            }
            body {
                background: white !important;
            }
            .logo-container {
                display: flex !important;
            }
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
            <a href="inventory.php" class="nav-link"><i class='bx bx-box'></i> Inventory</a>
            <a href="admin_page.php" class="nav-link"><i class='bx bx-shield-quarter'></i> Admin</a>
        </nav>

        <div class="user-actions">
            <button onclick="window.print()" class="print-btn"><i class='bx bx-printer'></i> Print Report</button>
        </div>
    </header>

    <main class="main-content">
        <div class="report-header">
            <div>
                <h1>Equipment Inventory Report</h1>
                <p>Generated on <?php echo date('F d, Y - h:i A'); ?></p>

            </div>
            <a href="admin_page.php" class="nav-link back-link"><i class='bx bx-arrow-back'></i> Back to Admin</a>
        </div>

        <!-- Inventory Summary Section -->
        <div class="report-section">
            <h2><i class='bx bx-package'></i> Equipment Inventory Summary</h2>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Equipment Name</th>
                            <th>Category</th>
                            <th>Total Qty</th>
                            <th>Available Qty</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($inventory_result->num_rows > 0): ?>
                            <?php while($row = $inventory_result->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['category']); ?></td>
                                    <td><?php echo $row['total_quantity']; ?></td>
                                    <td><?php echo $row['available_quantity']; ?></td>
                                    <td>
                                        <span class="status-pill <?php 
                                            echo $row['available_quantity'] > 0 ? 'status-returned' : 'status-borrowed'; 
                                        ?>">
                                            <?php echo htmlspecialchars($row['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center;">No equipment found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        </div>


        <div style="text-align: center; margin-top: 2rem; color: #999; font-size: 0.9rem;" class="print-only">
            <p>© <?php echo date('Y'); ?> Science Lab Equipment Tracking System - Official Report</p>
        </div>
    </main>

    <script>
        // Auto-refresh summary when returning to tab? Not needed for now.
    </script>
</body>
</html>
