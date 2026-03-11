<?php
// Database credentials
$host = "localhost";
$user = "root";           // Your MySQL username
$password = "";           // Your MySQL password
$dbname = "hotel";        // Your database name

// Create connection
$conn = new mysqli($host, $user, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
// echo "Connected successfully"; // Optional for testing
?>