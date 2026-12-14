<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if not logged in
if (!isset($_SESSION['alumni_id'])) {
    header("Location: ../index.php");
    exit();
}

// Include the template which will handle the rest
include 'homepage.php';
?>
