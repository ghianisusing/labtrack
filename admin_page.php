<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

$show_pin_form = false;
if ($_SESSION['role'] !== 'admin') {
    $show_pin_form = true;
}

// Handle PIN entry specifically for this page
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'admin_login') {
    $pin = $_POST['pin'];
    if ($pin === $admin_pin) {
        $user_email = $_SESSION['email'];
        $stmt = $conn->prepare("UPDATE users SET role = 'admin' WHERE email = ?");
        $stmt->bind_param("s", $user_email);
        if ($stmt->execute()) {
            $_SESSION['role'] = 'admin';
            $show_pin_form = false;
        }
        $stmt->close();
    } else {
        $error = "Incorrect PIN.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Science Lab Equipment Tracking System</title>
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
            <a href="dashboard.php" class="nav-link"><i class='bx bxs-dashboard'></i> Dashboard</a>
            <a href="inventory.php" class="nav-link"><i class='bx bx-box'></i> Inventory</a>
            <a href="borrow_return.php" class="nav-link"><i class='bx bx-transfer'></i> Borrow/Return</a>
            <a href="logs.php" class="nav-link"><i class='bx bx-history'></i> Logs</a>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <a href="admin_page.php" class="nav-link active">
                <i class='bx bx-shield-quarter'></i> Admin
                <?php if ($pending_count > 0): ?>
                    <span class="nav-badge"><?php echo $pending_count; ?></span>
                <?php endif; ?>
            </a>
            <?php endif; ?>
        </nav>

        <div class="user-actions">
            <a href="settings.php" class="action-btn"><i class='bx bx-cog'></i></a>
            <form action="actions.php" method="POST" style="display:inline;">
                <input type="hidden" name="action" value="exit_admin">
                <button type="submit" class="action-btn" title="Exit Admin Mode" style="background:none; border:none; padding:0; cursor:pointer;">
                    <i class='bx bx-log-out'></i>
                </button>
            </form>
        </div>
    </header>

    <main class="main-content">
        <?php if ($show_pin_form): ?>
            <div class="welcome-section">
                <h1>Admin Access Required</h1>
                <p>Please enter the administrative PIN to continue.</p>
            </div>
            <div class="form-card" style="margin: 0 auto; max-width: 400px; text-align: center;">
                <form action="" method="POST">
                    <input type="hidden" name="action" value="admin_login">
                    <?php if (isset($error)): ?>
                        <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; border: 1px solid #f5c6cb;">
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label class="form-label">Admin PIN</label>
                        <input type="password" name="pin" class="form-input" placeholder="Enter PIN" required style="letter-spacing: 2px; font-size: 1.2rem; text-align: center;">
                    </div>
                    <button type="submit" class="btn-primary">Verify & Enter Admin Mode</button>

                    <p style="margin-top: 1.5rem; font-size: 0.9rem; color: #666;">
                        <a href="dashboard.php" style="color: var(--primary-green); text-decoration: none;">Return to Dashboard</a>
                    </p>
                </form>
            </div>
        <?php else: ?>
            <div class="welcome-section">
                <h1>Admin Dashboard</h1>
                <p>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>. Manage your laboratory system here.</p>
            </div>
            <!-- ... current dashboard content ... -->

        <div class="quick-actions-section">
            <h2>Administrative Actions</h2>
            <div class="quick-actions-grid">
                
                <div class="action-card" onclick="window.location.href='inventory.php'">
                    <div class="action-header">
                        <div class="action-icon icon-tools">
                            <i class='bx bx-edit'></i>
                        </div>
                        <i class='bx bx-right-arrow-alt arrow-icon'></i>
                    </div>
                    <h3>Manage Inventory</h3>
                    <p>Add, edit, or remove equipment from the system database.</p>
                </div>

                <div class="action-card" onclick="window.location.href='borrow_return.php'">
                    <div class="action-header">
                        <div class="action-icon icon-loans">
                            <i class='bx bx-transfer-alt'></i>
                        </div>
                        <i class='bx bx-right-arrow-alt arrow-icon'></i>
                    </div>
                    <h3>Borrow/Return Operations</h3>
                    <p>Process loans and returns for students and staff.</p>
                </div>

                <div class="action-card" onclick="window.location.href='logs.php'">
                    <div class="action-header">
                        <div class="action-icon icon-available">
                            <i class='bx bx-list-ul'></i>
                        </div>
                        <i class='bx bx-right-arrow-alt arrow-icon'></i>
                    </div>
                    <h3>System Logs</h3>
                    <p>View history of all transactions and system activities.</p>
                </div>

                 <div class="action-card" onclick="window.location.href='admin_reports.php'">
                    <div class="action-header">
                        <div class="action-icon icon-available">
                            <i class='bx bx-printer'></i>
                        </div>
                        <i class='bx bx-right-arrow-alt arrow-icon'></i>
                    </div>
                    <h3>System Reports</h3>
                    <p>Generate and print inventory summaries and transaction history reports.</p>
                </div>

                <div class="action-card" onclick="window.location.href='settings.php'">
                    <div class="action-header">
                        <div class="action-icon icon-borrow">
                            <i class='bx bx-cog'></i>
                        </div>
                        <i class='bx bx-right-arrow-alt arrow-icon'></i>
                    </div>
                    <h3>System Settings</h3>
                    <p>Configure system preferences, user roles, and security pins.</p>
                </div>

        </div>
        <div class="pending-requests-section">
            <h2>Pending Borrow Requests</h2>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Equipment</th>
                            <th>Qty</th>
                            <th>Date/Time</th>
                            <th>Section</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $pending_sql = "SELECT b.id, u.name as user_name, e.name as equip_name, b.quantity, b.borrow_date, b.borrow_time, b.section 
                                       FROM borrowings b 
                                       JOIN users u ON b.user_id = u.id 
                                       JOIN equipment e ON b.equipment_id = e.id 
                                       WHERE b.status = 'Pending'";
                        $pending_result = $conn->query($pending_sql);

                        if (!$pending_result) {
                            echo "<tr><td colspan='6' style='text-align:center; color:red;'>SQL Error: " . $conn->error . "</td></tr>";
                        } elseif ($pending_result->num_rows > 0) {
                            while($row = $pending_result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row['user_name']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['equip_name']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['quantity']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['borrow_date']) . " " . htmlspecialchars($row['borrow_time']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['section']) . "</td>";

                                echo "<td>
                                        <form action='actions.php' method='POST' style='display:inline;'>
                                            <input type='hidden' name='action' value='approve_borrow'>
                                            <input type='hidden' name='borrow_id' value='" . $row['id'] . "'>
                                            <button type='submit' class='approve-btn'>Approve</button>
                                        </form>
                                        <form action='actions.php' method='POST' style='display:inline;'>
                                            <input type='hidden' name='action' value='deny_borrow'>
                                            <input type='hidden' name='borrow_id' value='" . $row['id'] . "'>
                                            <button type='submit' class='deny-btn'>Deny</button>
                                        </form>
                                      </td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' style='text-align:center;'>No pending requests.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pending-requests-section">
            <h2>Pending Return Requests</h2>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Equipment</th>
                            <th>Qty</th>
                            <th>Return Date/Time</th>
                            <th>Remarks</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $returning_sql = "SELECT b.id, u.name as user_name, e.name as equip_name, b.quantity, b.return_date, b.return_condition 
                                         FROM borrowings b 
                                         JOIN users u ON b.user_id = u.id 
                                         JOIN equipment e ON b.equipment_id = e.id 
                                         WHERE b.status = 'Returning'";
                        $returning_result = $conn->query($returning_sql);

                        if (!$returning_result) {
                            echo "<tr><td colspan='6' style='text-align:center; color:red;'>SQL Error: " . $conn->error . "</td></tr>";
                        } elseif ($returning_result->num_rows > 0) {
                            while($row = $returning_result->fetch_assoc()) {
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($row['user_name']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['equip_name']) . "</td>";
                                echo "<td>" . htmlspecialchars($row['quantity']) . "</td>";
                                $return_dt = $row['return_date'] ? date('M d, Y h:i A', strtotime($row['return_date'])) : '-';
                                echo "<td>" . htmlspecialchars($return_dt) . "</td>";
                                echo "<td>" . (!empty($row['return_condition']) ? htmlspecialchars($row['return_condition']) : '<span style="color:#ccc">N/A</span>') . "</td>";

                                echo "<td>
                                        <form action='actions.php' method='POST' style='display:inline;'>
                                            <input type='hidden' name='action' value='approve_return'>
                                            <input type='hidden' name='borrow_id' value='" . $row['id'] . "'>
                                            <textarea name='admin_remarks' placeholder='Add remarks...' style='width: 100%; border-radius: 4px; border: 1px solid #ddd; padding: 0.3rem; margin-bottom: 0.5rem; font-size: 0.85rem; height: 40px; resize: vertical;'></textarea>
                                            <button type='submit' class='approve-btn' style='width: 100%; margin-bottom: 0.5rem;'>Approve Return</button>
                                        </form>
                                        <form action='actions.php' method='POST' style='display:inline;'>
                                            <input type='hidden' name='action' value='deny_return'>
                                            <input type='hidden' name='borrow_id' value='" . $row['id'] . "'>
                                            <button type='submit' class='deny-btn'>Deny</button>
                                        </form>
                                      </td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='6' style='text-align:center;'>No pending return requests.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </main>
</body>
</html>
