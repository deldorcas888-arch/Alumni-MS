<?php
session_start();
include 'db_connect.php'; // Adjust this path if needed

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Sanitize inputs
    $firstname = trim($_POST['firstname']);
    $middlename = trim($_POST['middlename']);
    $lastname = trim($_POST['lastname']);
    $gender = trim($_POST['gender']);
    $dob = $_POST['dob'];
    $contact = trim($_POST['contact']);
    $address = trim($_POST['address']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $batch = $_POST['batch'];
    $courses_id = $_POST['courses_id'];

    // 2. Insert into users table
    $stmt = $conn->prepare("INSERT INTO users (firstname, middlename, lastname, gender, dob, contact, address, email, username, password, role, account_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'alumnus', 'Pending')");
    $stmt->bind_param("ssssssssss", $firstname, $middlename, $lastname, $gender, $dob, $contact, $address, $email, $username, $password);
    
    if ($stmt->execute()) {
        $users_id = $stmt->insert_id;

        // 3. Insert into alumnus_bio
        $stmt2 = $conn->prepare("INSERT INTO alumnus_bio (users_id, batch, courses_id, status) VALUES (?, ?, ?, 0)");
        $stmt2->bind_param("isi", $users_id, $batch, $courses_id);
        
        if ($stmt2->execute()) {
            // ✅ Redirect to confirmation message page
            header("Location: ../pages/register_msg.php");
            exit;
        } else {
            // Optional: rollback user entry if alumni bio fails
            $conn->query("DELETE FROM users WHERE id = $users_id");
            die("Error inserting alumnus bio: " . $stmt2->error);
        }
    } else {
        die("User registration failed: " . $stmt->error);
    }
} else {
    die("Invalid request.");
}
?>
