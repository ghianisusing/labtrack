<?php

$servername = "localhost";
$user = "root";
$password = "";
$dbname = "users_idb";

$conn = new mysql($host, $user, $password, $database);

if ($conn->connect_error){
    die("Connection failed: ". $conn->connect_error);
}

?>