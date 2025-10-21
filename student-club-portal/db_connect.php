<?php
// DB CONNECTION
$host = 'localhost';
$db   = 'rvrjc_clubs'; // Ensure this is your correct database name
$user = 'root';
$pass = '';           // Your database password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
     // If connection fails, output a clean JSON error for the frontend
     http_response_code(500);
     die(json_encode(['status' => 'error', 'message' => 'Database connection failed.']));
}
?>