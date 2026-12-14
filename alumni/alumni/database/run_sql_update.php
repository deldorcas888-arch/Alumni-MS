<?php
// Database connection details
$host = 'localhost';
$dbname = 'UNREConnect_db';
$username = 'root';
$password = '';

// Path to the SQL file
$sqlFile = __DIR__ . '/update_job_listings_schema.sql';

// Check if the file exists
if (!file_exists($sqlFile)) {
    die("Error: SQL file not found at $sqlFile");
}

// Read the SQL file
$sql = file_get_contents($sqlFile);

if ($sql === false) {
    die("Error reading SQL file");
}

try {
    // Create a new PDO instance
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Split the SQL file into individual queries
    $queries = explode(';', $sql);
    
    // Execute each query
    foreach ($queries as $query) {
        $query = trim($query);
        if (!empty($query)) {
            $pdo->exec($query);
            echo "Executed: " . substr($query, 0, 50) . "...<br>\n";
        }
    }
    
    echo "<br>Database update completed successfully!";
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
