<?php
$host = '127.0.0.1';   // localhost
$user = 'root';         // MySQL username
$pass = '';             // XAMPP default password (blank)
$dbname = 'cryptox';      // Database name
$port = 3307;           // Tumhare MySQL port (replace if different)

$conn = new mysqli($host, $user, $pass, $dbname, $port);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
