<?php
// Database connection settings for XAMPP
$host = 'localhost';
$port = 3306;
$dbname = 'swasthyacare';
$username = 'root';
$password = '';

// Data Source Name (tells PDO which database type, host, port, name, and charset to use)
$dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4";

// Try to connect to MySQL using PDO
try {
    $pdo = new PDO($dsn, $username, $password);

    // Tell PDO to throw an exception if a database error happens
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Show a friendly message instead of exposing raw database error details
    die('Sorry, we could not connect to the database. Please make sure MySQL is running and the swasthyacare database is imported.');
}
?>
