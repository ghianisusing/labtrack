<?php
date_default_timezone_set('Asia/Manila');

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

$conn = new mysqli($servername, $user, $password, $dbname);

if ($conn->connect_error){
    error_log("Connection failed: " . $conn->connect_error);
    die("Database connection failed.");
}

// Set MySQL session timezone to match Asia/Manila (+08:00)
$conn->query("SET time_zone = '+08:00'");



?>