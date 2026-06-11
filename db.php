<?php
// Suppress HTML error output (prevents breaking JSON API responses)
ini_set('display_errors', 0);
error_reporting(0);

// Database configuration
$host     = 'localhost';
$dbname   = 'inven';
$username = 'root';
$password = '';

// Create connection
$conn = new mysqli($host, $username, $password, $dbname);

// Check connection - return JSON-safe error instead of HTML die()
if ($conn->connect_error) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'DB connection failed: ' . $conn->connect_error]);
    exit;
}

// Set charset
$conn->set_charset("utf8");