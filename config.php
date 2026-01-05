<?php
/**
 * Database Configuration File
 * 
 * This file contains database connection settings
 * and establishes connection to MySQL/MariaDB
 */

// Database Configuration Constants
define('DB_HOST', 'localhost');      // Database host (usually localhost)
define('DB_USER', 'root');           // Database username (default: root)
define('DB_PASS', '');               // Database password (default: empty)
define('DB_NAME', 'supermarket_db'); // Database name

// Create database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8mb4 for international character support
$conn->set_charset("utf8mb4");

// Optional: Set timezone (adjust as needed)
date_default_timezone_set('America/New_York');
?>