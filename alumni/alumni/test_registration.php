<?php
// Test script to verify database connection and table structure
echo "<h1>Registration System Test</h1>";

// Test database connection
echo "<h2>1. Database Connection Test</h2>";
try {
    require_once 'admin/db_connect.php';
    
    if (isset($conn) && !$conn->connect_error) {
        echo "<p style='color: green;'>✓ Database connection successful</p>";
        echo "<p><strong>Server:</strong> " . $conn->server_info . "</p>";
        echo "<p><strong>Database:</strong> " . $conn->database . "</p>";
    } else {
        echo "<p style='color: red;'>✗ Database connection failed</p>";
        if (isset($conn)) {
            echo "<p><strong>Error:</strong> " . $conn->connect_error . "</p>";
        }
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Database connection error: " . $e->getMessage() . "</p>";
}

// Test table existence
echo "<h2>2. Table Existence Test</h2>";
if (isset($conn) && !$conn->connect_error) {
    $tables = ['users', 'alumnus_bio', 'courses'];
    
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result && $result->num_rows > 0) {
            echo "<p style='color: green;'>✓ Table '$table' exists</p>";
        } else {
            echo "<p style='color: red;'>✗ Table '$table' does not exist</p>";
        }
    }
}

// Test table structure
echo "<h2>3. Table Structure Test</h2>";
if (isset($conn) && !$conn->connect_error) {
    // Check users table structure
    echo "<h3>Users Table Structure:</h3>";
    $result = $conn->query("DESCRIBE users");
    if ($result) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Default']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>✗ Unable to describe users table</p>";
    }
    
    // Check alumnus_bio table structure
    echo "<h3>Alumnus Bio Table Structure:</h3>";
    $result = $conn->query("DESCRIBE alumnus_bio");
    if ($result) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Default']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>✗ Unable to describe alumnus_bio table</p>";
    }
}

// Test sample data insertion
echo "<h2>4. Sample Data Insertion Test</h2>";
if (isset($conn) && !$conn->connect_error) {
    try {
        $conn->begin_transaction();
        
        // Test users table insert
        $testUser = $conn->prepare("INSERT INTO users (firstname, lastname, email, username, password, role, account_status) VALUES (?, ?, ?, ?, ?, 'alumnus', 'Pending')");
        if ($testUser) {
            $testFirstName = 'Test';
            $testLastName = 'User';
            $testEmail = 'test' . time() . '@example.com';
            $testUsername = 'testuser' . time();
            $testPassword = password_hash('test123', PASSWORD_DEFAULT);
            
            $testUser->bind_param("sssss", $testFirstName, $testLastName, $testEmail, $testUsername, $testPassword);
            
            if ($testUser->execute()) {
                $testUserId = $conn->insert_id;
                echo "<p style='color: green;'>✓ Test user inserted successfully (ID: $testUserId)</p>";
                
                // Test alumnus_bio table insert
                $testBio = $conn->prepare("INSERT INTO alumnus_bio (users_id, batch, courses_id, status) VALUES (?, ?, ?, 0)");
                if ($testBio) {
                    $testBatch = 2020;
                    $testCourseId = 1;
                    
                    $testBio->bind_param("iii", $testUserId, $testBatch, $testCourseId);
                    
                    if ($testBio->execute()) {
                        echo "<p style='color: green;'>✓ Test alumni bio inserted successfully</p>";
                        
                        // Clean up test data
                        $conn->query("DELETE FROM alumnus_bio WHERE users_id = $testUserId");
                        $conn->query("DELETE FROM users WHERE users_id = $testUserId");
                        echo "<p style='color: blue;'>ℹ Test data cleaned up</p>";
                    } else {
                        echo "<p style='color: red;'>✗ Test alumni bio insertion failed: " . $testBio->error . "</p>";
                    }
                } else {
                    echo "<p style='color: red;'>✗ Test alumni bio prepare failed: " . $conn->error . "</p>";
                }
            } else {
                echo "<p style='color: red;'>✗ Test user insertion failed: " . $testUser->error . "</p>";
            }
        } else {
            echo "<p style='color: red;'>✗ Test user prepare failed: " . $conn->error . "</p>";
        }
        
        $conn->commit();
        
    } catch (Exception $e) {
        $conn->rollback();
        echo "<p style='color: red;'>✗ Test data insertion failed: " . $e->getMessage() . "</p>";
    }
}

echo "<h2>5. Recommendations</h2>";
echo "<ul>";
echo "<li>Check that XAMPP MySQL service is running</li>";
echo "<li>Verify the database 'UNREConnect_db' exists</li>";
echo "<li>Ensure the database user has proper permissions</li>";
echo "<li>Check the error logs in XAMPP for any PHP errors</li>";
echo "</ul>";

echo "<p><a href='pages/signup.php'>← Back to Signup Form</a></p>";
?>
