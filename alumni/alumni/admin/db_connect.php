<?php
// db_connect.php
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'UNREConnect_db';

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    // Log the error for debugging
    error_log("Database connection failed: " . $conn->connect_error);
    
    // Return JSON error for AJAX requests
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'error',
            'message' => 'Database connection failed. Please ensure XAMPP MySQL is running and the database exists.'
        ]);
        exit;
    } else {
        die("Connection failed: " . $conn->connect_error);
    }
}

// Set charset to utf8mb4 for proper character handling
$conn->set_charset("utf8mb4");
?>