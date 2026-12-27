<?php
// Database settings (XAMPP defaults)
$host     = 'localhost';
$username = 'root';
$password = '';
$database = 'car_rental';

// Stop with a clear error if something goes wrong
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = new mysqli($host, $username, $password, $database);
$conn->set_charset('utf8mb4');