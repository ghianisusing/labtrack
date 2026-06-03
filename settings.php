<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

$message = '';
$error = '';
$email = $_SESSION['email'];
$stmt = $conn->prepare("SELECT id, password, role FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();
$currentUser = $res->fetch_assoc();
$user_id = $currentUser['id'];
$current_role = $currentUser['role'];


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // --- Update Name ---
    if (isset($_POST['action']) && $_POST['action'] === 'update_name') {
        $newName = trim($_POST['name']);
        if (!empty($newName)) {
            $stmt = $conn->prepare("UPDATE users SET name = ? WHERE id = ?");
            $stmt->bind_param("si", $newName, $user_id);
            if ($stmt->execute()) {
                $_SESSION['name'] = $newName; // Update session
                $message = "Name updated successfully!";
            } else {
                $error = "Error updating name: " . $conn->error;
            }
        } else {
            $error = "Name cannot be empty.";
        }
    }

    // --- Update Password ---
    if (isset($_POST['action']) && $_POST['action'] === 'update_password') {
        $currentPass = $_POST['current_password'];
        $newPass = $_POST['new_password'];
        $confirmPass = $_POST['confirm_password'];

        if (password_verify($currentPass, $currentUser['password'])) {
            if ($newPass === $confirmPass) {
                if (!empty($newPass)) {
                    $newHash = password_hash($newPass, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->bind_param("si", $newHash, $user_id);
                    if ($stmt->execute()) {
                        $message = "Password changed successfully!";
                         $currentUser['password'] = $newHash; 
                    } else {
                        $error = "Error updating password.";
                    }
                } else {
                    $error = "New password cannot be empty.";
                }
            } else {
                $error = "New passwords do not match.";
            }
        } else {
            $error = "Incorrect current password.";
        }
    }

    // --- Admin Login (Switch Role) ---
    if (isset($_POST['action']) && $_POST['action'] === 'admin_login') {
        $pin = $_POST['pin'];
        if ($pin === 'admin123') {
            $stmt = $conn->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) {
                $_SESSION['role'] = 'admin';
                $stmt->close();
                // We don't header redirect immediately if we want to show success message, 
                // but usually role switch warrants a redirect to new dashboard. 
                // The prompt requested redirect to Admin Page.
                header("Location: admin_page.php");
                exit();
            } else {
                $error = "Database error during role update.";
            }
            $stmt->close();
        } else {
            $error = "Incorrect PIN.";
        }
    }

    // --- Update Admin PIN ---
    if (isset($_POST['action']) && $_POST['action'] === 'update_admin_pin') {
        if ($current_role !== 'admin') {
            $error = "Unauthorized. Admin mode must be active.";
        } else {
            $current_admin_pin = $_POST['current_admin_pin'];
            $new_admin_pin = $_POST['new_admin_pin'];
            $confirm_admin_pin = $_POST['confirm_admin_pin'];

            if ($current_admin_pin === $admin_pin) {
                if ($new_admin_pin === $confirm_admin_pin) {
                    if (!empty($new_admin_pin)) {
                        $stmt = $conn->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'admin_pin'");
                        $stmt->bind_param("s", $new_admin_pin);
                        if ($stmt->execute()) {
                            $message = "Admin PIN updated successfully!";
                            $admin_pin = $new_admin_pin; // Update local variable
                        } else {
                            $error = "Error updating Admin PIN.";
                        }
                    } else {
                        $error = "New PIN cannot be empty.";
                    }
                } else {
                    $error = "New PINs do not match.";
                }
            } else {
                $error = "Incorrect current Admin PIN.";
            }
        }
    }
    // --- Disable Admin (Self-Contained) ---
    if (isset($_POST['action']) && $_POST['action'] === 'disable_admin') {
        $stmt = $conn->prepare("UPDATE users SET role = 'user' WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $_SESSION['role'] = 'user';
            $current_role = 'user'; // Update local variable for immediate UI refresh
            $message = "Admin mode disabled. You are now a standard user.";
            // Optional: Redirect to ensure clean state, but local update works for feedback
            // header("Location: settings.php"); 
            // exit();
        } else {
            $error = "Failed to update database.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Science Lab Equipment</title>
    <link rel="stylesheet" href="dashboard.css?v=<?php echo time(); ?>">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        .message-alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error-alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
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
            <a href="borrow_return.php" class="nav-link"><i class='bx bx-transfer'></i> Borrow/Return</a>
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
            <a href="settings.php" class="action-btn" style="color: var(--primary-green);"><i class='bx bx-cog'></i></a>
            <a href="logout.php" class="action-btn"><i class='bx bx-log-out'></i></a>
        </div>
    </header>

    <main class="main-content">
        <div class="welcome-section">
            <h1>Account Settings</h1>
            <p>Manage your profile and privileges</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message-alert"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="error-alert"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="settings-grid">
            
            <!-- Profile Settings -->
            <div class="form-card">
                <h2 class="form-group" style="border-bottom: 1px solid #eee; padding-bottom: 0.5rem;">Profile Information</h2>
                
                <form action="" method="POST">
                    <input type="hidden" name="action" value="update_name">
                    <div class="form-group">
                        <label class="form-label">Display Name</label>
                        <input type="text" name="name" class="form-input" value="<?php echo htmlspecialchars($_SESSION['name']); ?>" required>
                    </div>
                    <button type="submit" class="btn-primary">Update Name</button>
                </form>

                <div style="margin: 2rem 0; border-top: 1px solid #eee;"></div>

                <h3 class="form-group">Change Password</h3>
                <form action="" method="POST">
                    <input type="hidden" name="action" value="update_password">
                    
                    <div class="form-group">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-input" required>
                    </div>

                    <button type="submit" class="btn-primary">Change Password</button>
                </form>
            </div>

            <!-- Admin Access -->
            <div class="form-card">
                <h2 class="form-group" style="border-bottom: 1px solid #eee; padding-bottom: 0.5rem;">Access Control</h2>
                
                <form action="" method="POST">
                    <h3 class="form-group">Admin Mode</h3>
                    <p style="margin-bottom: 1.5rem; color: #666; font-size: 0.9rem;">
                        Enter your administrative PIN to unlock admin privileges.
                    </p>

                    <input type="hidden" name="action" value="admin_login">
                    
                    <div class="form-group">
                        <label class="form-label">Admin PIN</label>
                        <input type="password" name="pin" class="form-input" placeholder="Enter PIN" required style="letter-spacing: 2px; font-size: 1.2rem;">
                    </div>

                    <?php if ($current_role === 'admin'): ?>
                        <div style="background: #e8f5e9; padding: 1rem; border-radius: 8px; text-align: center; color: #2e7d32; font-weight: 500; margin-bottom: 1rem;">
                            <i class='bx bx-check-circle'></i> Admin Mode Active
                        </div>
                        
                        <div style="margin: 2rem 0; border-top: 1px solid #eee;"></div>
                        
                        <h3 class="form-group">Change Admin PIN</h3>
                        <form action="" method="POST">
                            <input type="hidden" name="action" value="update_admin_pin">
                            
                            <div class="form-group">
                                <label class="form-label">Current Admin PIN</label>
                                <input type="password" name="current_admin_pin" class="form-input" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">New Admin PIN</label>
                                <input type="password" name="new_admin_pin" class="form-input" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Confirm New PIN</label>
                                <input type="password" name="confirm_admin_pin" class="form-input" required>
                            </div>

                            <button type="submit" class="btn-primary" style="margin-bottom: 1.5rem;">Update PIN</button>
                        </form>

                        <div style="margin: 1.5rem 0; border-top: 1px solid #eee;"></div>

                        <button type="button" class="btn-secondary" onclick="window.location.href='admin_page.php'" style="width: 100%; margin-bottom: 1rem;">Go to Admin Dashboard</button>
                        
                        <form action="" method="POST">
                            <input type="hidden" name="action" value="disable_admin">
                            <button type="submit" class="btn-primary" style="background: #ef5350; width: 100%;">Disable Admin Mode</button>
                        </form>
                    <?php else: ?>
                        <button type="submit" class="btn-primary">Verify & Switch to Admin</button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
