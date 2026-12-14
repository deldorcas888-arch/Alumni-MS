<?php
require 'config/db_connect.php';

// Test database connection
try {
    $conn->ping();
    echo "Database connection successful!<br>";
    
    // Check if events table exists
    $result = $conn->query("SHOW TABLES LIKE 'events'");
    if ($result->num_rows > 0) {
        echo "Events table exists.<br>";
        
        // Count events
        $count = $conn->query("SELECT COUNT(*) as c FROM events")->fetch_assoc()['c'];
        echo "Number of events: $count<br>";
        
        if ($count > 0) {
            echo "<h3>Sample Event:</h3>";
            $event = $conn->query("SELECT * FROM events LIMIT 1")->fetch_assoc();
            echo "<pre>" . print_r($event, true) . "</pre>";
        }
    } else {
        echo "Events table does not exist. Please run the SQL migration.<br>";
    }
    
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

// Add a test event if none exists
if (isset($count) && $count === 0) {
    $sql = "INSERT INTO events (title, description, event_date, location, organizer) 
            VALUES ('Test Event', 'This is a test event', DATE_ADD(NOW(), INTERVAL 7 DAY), 'Test Location', 'Test Organizer')";
    if ($conn->query($sql)) {
        $event_id = $conn->insert_id;
        echo "<p>Added test event with ID: $event_id</p>";
    } else {
        echo "<p>Failed to add test event: " . $conn->error . "</p>";
    }
}

// Show all tables in the database
$tables = $conn->query("SHOW TABLES")->fetch_all();
echo "<h3>Database Tables:</h3><ul>";
foreach ($tables as $table) {
    echo "<li>" . $table[0] . "</li>";
}
echo "</ul>";
?>
