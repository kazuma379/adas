<?php
// Database configuration
$host = 'localhost';      // Database server
$dbname = 'school_db';    // Database name
$username = 'root';       // Database username
$password = '';           // Database password (empty for default root user in UniServer)

try {
    // Create a new PDO instance and set error mode to exception
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    
    // Set the PDO error mode to exception for debugging purposes
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // If there is an error, display it
    die("Database connection failed: " . $e->getMessage());
}


?>
