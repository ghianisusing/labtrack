<?php
session_start();
require_once 'db_connect.php';

$message = '';
$error = '';
$token = $_GET['token'] ?? ($_POST['token'] ?? '');

if (empty($token)) {
    header("Location: index.php");
    exit();
}

// Verify token
$stmt = $conn->prepare("SELECT id FROM users WHERE reset_token = ? AND token_expiry > NOW()");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $error = "Invalid or expired reset link. Please request a new one.";
} else {
    $user = $result->fetch_assoc();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        if ($password !== $confirm_password) {
            $error = "Passwords do not match!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Update password and clear token
            $update_stmt = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, token_expiry = NULL WHERE id = ?");
            $update_stmt->bind_param("si", $hashed_password, $user['id']);
            
            if ($update_stmt->execute()) {
                $_SESSION['login_error'] = "Password reset successful! You can now login.";
                header("Location: index.php");
                exit();
            } else {
                $error = "Failed to reset password. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | Lab Track</title>
    <link rel="stylesheet" href="style.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
</head>
<body>
    <div class="wrapper">
        <form action="reset_password.php" method="post">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
            <h1>Reset Password</h1>
            
            <?php if ($error): ?>
                <p class="error-message"><?= $error ?></p>
                <?php if ($error === "Invalid or expired reset link. Please request a new one."): ?>
                    <div class="register-link">
                        <p><a href="forgot_password.php">Request New Link</a></p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php if (!$error || $error !== "Invalid or expired reset link. Please request a new one."): ?>
                <p style="color: #fff; font-size: 14px; text-align: center; margin-bottom: 20px;">
                    Enter your new password below.
                </p>

                <div class="input-box">
                    <input type="password" name="password" placeholder="New Password" required>
                    <i class='bx bxs-lock-alt'></i>
                </div>
                
                <div class="input-box">
                    <input type="password" name="confirm_password" placeholder="Confirm New Password" required>
                    <i class='bx bxs-lock-alt'></i>
                </div>
                
                <button type="submit" class="btn">Reset Password</button>
            <?php endif; ?>
            
            <div class="register-link">
                <p>Remembered your password? <a href="index.php">Login</a></p>
            </div>
        </form>
    </div>
</body>
</html>
