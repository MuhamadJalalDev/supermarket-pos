<?php
// config/database.php

// Database connection settings
$host    = 'localhost';
$db      = 'retailpos';
$user    = 'root';        // change if needed
$pass    = '';            // change if needed
$charset = 'utf8mb4';

// Base URL of the project (adjust if your folder name/path is different)
define('BASE_URL', '/supermarket-pos');

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}
