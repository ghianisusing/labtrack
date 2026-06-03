<?php
session_start();
require_once 'db_connect.php';  // Loads $conn

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'register') {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $confirmPassword = $_POST['confirm_password'];
        $role = $_POST['role'] ?? 'user';

        // Password confirmation check
        if ($password !== $confirmPassword) {
            $_SESSION['register_error'] = 'Passwords do not match!';
            $_SESSION['active_form'] = 'register';
            header("Location: registration.php");
            exit();
        }

        // Check if email or username exists (using prepared statement)
        $stmt = $conn->prepare("SELECT email FROM users WHERE email = ? OR name = ?");
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("ss", $email, $name);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            // Determine which one exists
            $existing = $result->fetch_assoc();
            if ($existing['email'] === $email) {
                 $_SESSION['register_error'] = 'Email is already registered!';
            } else {
                 $_SESSION['register_error'] = 'Username is already taken!';
            }
            $_SESSION['active_form'] = 'register';
        } else {
            // Insert user (using prepared statement)
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            try {
                $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
                if (!$stmt) {
                    throw new Exception("Prepare failed: " . $conn->error);
                }
                $stmt->bind_param("ssss", $name, $email, $hashedPassword, $role);
                $stmt->execute();
                $_SESSION['register_error'] = 'Registration successful! Please login.';
            } catch (Exception $e) {
                // Check for "Unknown column 'role'" error (Error 1054)
                // Also check specifically for the prepare error if exception mode is not on for prepare
                if (($e instanceof mysqli_sql_exception && $e->getCode() == 1054) || strpos($e->getMessage(), "'role'") !== false) {
                    if (isset($stmt) && $stmt) $stmt->close(); // Close previous statement if it exists
                    
                    // Add the missing column
                    $conn->query("ALTER TABLE users ADD COLUMN role ENUM('user', 'admin') DEFAULT 'user' NOT NULL");
                    
                    // Re-prepare and retry the insert
                    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("ssss", $name, $email, $hashedPassword, $role);
                    $stmt->execute();
                    $_SESSION['register_error'] = 'Registration successful! Please login.';
                } else {
                    throw $e; // Re-throw if it's a different error
                }
            }
        }
        $stmt->close();
        header("Location: index.php");
        exit();
    }

    if (isset($_POST['action']) && $_POST['action'] === 'login') {
        $username = trim($_POST['username']);
        $password = $_POST['password'];

        // Fetch user (using prepared statement)
        $stmt = $conn->prepare("SELECT * FROM users WHERE name = ?");
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                header("Location: dashboard.php");
                exit();
            }
        }
        $_SESSION['login_error'] = 'Incorrect username or password';
        $_SESSION['active_form'] = 'login';
        header("Location: index.php");
        exit();
    }
}

$conn->close();  // Close connection at end
?>