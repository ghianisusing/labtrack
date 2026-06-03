<?php
date_default_timezone_set('Asia/Manila');

// Enable error reporting for debugging on live host (Turn off for production later)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Environment Detection
$is_localhost = ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_ADDR'] === '127.0.0.1' || $_SERVER['SERVER_ADDR'] === '::1');

if ($is_localhost) {
    // Local XAMPP Settings
    $servername = "127.0.0.1";
    $user = "root";
    $password = "";
    $dbname = "users_idb";
} else {
    // Live Hosting Settings (ProFreeHost / Ezyro)
    $servername = "sql103.ezyro.com";
    $user = "ezyro_41275640";
    $password = "608eeaa";
    $dbname = "ezyro_41275640_cccslabtrack_db";
}

// Create connection using mysqli
$conn = new mysqli($servername, $user, $password, $dbname);

// Check connection
if ($conn->connect_error){
    error_log("Connection failed: " . $conn->connect_error);
    die("Database connection failed. [Error: " . $conn->connect_error . "]<br>If you are on the live site, please ensure you have created the database and imported the SQL file in your Hosting Control Panel.");
}

// Set MySQL session timezone to match Asia/Manila (+08:00)
$conn->query("SET time_zone = '+08:00'");



// Schema Migrations
function migrateSchema($conn) {
    // 1. Update borrowings table
    $table_check = $conn->query("SHOW TABLES LIKE 'borrowings'");
    if ($table_check->num_rows > 0) {
        $cols = $conn->query("SHOW COLUMNS FROM borrowings");
        if ($cols) {
            $existing_cols = [];
            while ($r = $cols->fetch_assoc()) $existing_cols[] = $r['Field'];

            if (!in_array('borrow_time', $existing_cols)) {
                $conn->query("ALTER TABLE borrowings ADD COLUMN borrow_time TIME NULL AFTER borrow_date");
            }
            if (!in_array('section', $existing_cols)) {
                $conn->query("ALTER TABLE borrowings ADD COLUMN section VARCHAR(100) NULL AFTER borrow_time");
            }
            if (!in_array('return_condition', $existing_cols)) {
                $conn->query("ALTER TABLE borrowings ADD COLUMN return_condition TEXT NULL AFTER return_date");
            }

            // Update status ENUM
            $res = $conn->query("SHOW COLUMNS FROM borrowings LIKE 'status'");
            if ($res && $status_info = $res->fetch_assoc()) {
                if (strpos($status_info['Type'], 'Returning') === false) {
                    $conn->query("ALTER TABLE borrowings MODIFY status ENUM('Pending', 'Borrowed', 'Returning', 'Returned', 'Denied') DEFAULT 'Pending'");
                }
            }
        }
    }

    // 2. Update users table for reset columns
    $user_table_check = $conn->query("SHOW TABLES LIKE 'users'");
    if ($user_table_check->num_rows > 0) {
        $user_cols = $conn->query("SHOW COLUMNS FROM users");
        if ($user_cols) {
            $existing_user_cols = [];
            while ($r = $user_cols->fetch_assoc()) $existing_user_cols[] = $r['Field'];

            if (!in_array('reset_token', $existing_user_cols)) {
                $conn->query("ALTER TABLE users ADD COLUMN reset_token VARCHAR(255) DEFAULT NULL");
            }
            if (!in_array('token_expiry', $existing_user_cols)) {
                $conn->query("ALTER TABLE users ADD COLUMN token_expiry DATETIME DEFAULT NULL");
            }
        }
    }
    
    // Fix empty statuses for borrowings if table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'borrowings'");
    if ($table_check->num_rows > 0) {
        $conn->query("UPDATE borrowings SET status = 'Pending' WHERE status = '' OR status IS NULL");
    }

    // 3. System Settings Table
    $conn->query("CREATE TABLE IF NOT EXISTS system_settings (
        setting_key VARCHAR(50) PRIMARY KEY,
        setting_value TEXT
    )");

    // Initialize Admin PIN if not exists
    $res = $conn->query("SELECT setting_value FROM system_settings WHERE setting_key = 'admin_pin'");
    if ($res->num_rows == 0) {
        $conn->query("INSERT INTO system_settings (setting_key, setting_value) VALUES ('admin_pin', 'admin123')");
    }
}

migrateSchema($conn);

// Fetch global settings
$admin_pin = 'admin123'; // Default fallback
$settings_res = $conn->query("SELECT setting_value FROM system_settings WHERE setting_key = 'admin_pin'");
if ($settings_res && $row = $settings_res->fetch_assoc()) {
    $admin_pin = $row['setting_value'];
}

// Fetch pending borrow count globally for notifications
$pending_count = 0;
// Only run if table exists
$table_check = $conn->query("SHOW TABLES LIKE 'borrowings'");
if ($table_check && $table_check->num_rows > 0) {
    $count_res = $conn->query("SELECT COUNT(*) as total FROM borrowings WHERE status IN ('Pending', 'Returning')");
    if ($count_res) {
        $c_row = $count_res->fetch_assoc();
        $pending_count = $c_row['total'] ?? 0;
    }
}
?>
