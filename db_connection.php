<?php
$server = "localhost";
$username = "root";
$password = ""; // Your MySQL password
$dbname = "student_db";
$port = 3306; // Default MySQL port

// Create connection with error handling
$conn = new mysqli($server, $username, $password, $dbname, $port);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
} else {
    echo "";
}
?>
