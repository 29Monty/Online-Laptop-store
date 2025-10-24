<?php
session_start();

$host = "localhost";
$user = "root";  
$pass = "";      
$db   = "laptop-store";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8
$conn->set_charset("utf8");
?>
