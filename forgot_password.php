<?php
session_start();
require_once 'db_connect.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    
    // Check if email exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $token = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $update_stmt = $conn->prepare("UPDATE users SET reset_token = ?, token_expiry = ? WHERE id = ?");
        $update_stmt->bind_param("ssi", $token, $expiry, $user['id']);
        $update_stmt->execute();
        
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $host = $_SERVER['HTTP_HOST'];
        $path = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
        $reset_link = "$protocol://$host$path/reset_password.php?token=$token";
        
        $message = "Password reset link generated!<br><a href='$reset_link' class='link-btn'>Reset Password Now</a>";
    } else {
        $error = "Email address not found.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Lab Track</title>
    <link rel="stylesheet" href="style.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
</head>
<body>
    <div class="wrapper">
        <form action="forgot_password.php" method="post">
            <h1>Forgot Password</h1>
            <?php if ($message): ?>
                <div class="success-message">
                    <?= $message ?>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <p class="error-message" style="color: #ff4d4d; margin-bottom: 20px; font-size: 14px; text-align: center;"><?= $error ?></p>
            <?php endif; ?>
            
            <p style="color: #fff; font-size: 14px; text-align: center; margin-bottom: 20px;">
                Enter your email address and we'll send you a link to reset your password.
            </p>

            <div class="input-box">
                <input type="email" name="email" placeholder="Email Address" required>
                <i class='bx bxs-envelope'></i>
            </div>
            
            <button type="submit" class="btn">Send Reset Link</button>
            
            <div class="register-link">
                <p>Remembered your password? <a href="index.php">Login</a></p>
            </div>
        </form>
    </div>
</body>
</html>
