<?php
require 'config/db_connect.php';

header('Content-Type: application/json');

try {
    // Check if events table exists
    $result = $conn->query("SHOW TABLES LIKE 'events'");
    if ($result->num_rows === 0) {
        die(json_encode(['status' => 'error', 'message' => 'Events table does not exist. Please run the migration.']));
    }

    // Get event count
    $result = $conn->query('SELECT COUNT(*) as count FROM events');
    $count = $result->fetch_assoc()['count'];

    // Get sample events
    $events = [];
    $result = $conn->query('SELECT * FROM events ORDER BY event_date DESC LIMIT 5');
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $events[] = $row;
        }
    }

    echo json_encode([
        'status' => 'success',
        'count' => $count,
        'events' => $events
    ], JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
