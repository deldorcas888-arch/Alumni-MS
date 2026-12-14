<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base URL configuration
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . '/alumni';
$pages_dir = __DIR__;

// Database connection
require_once __DIR__ . '/../admin/db_connect.php';

// Check if user is logged in (for protected pages)
function require_login() {
    if (!isset($_SESSION['alumni_id'])) {
        header("Location: ../index.php");
        exit();
    }
}

// Get page title from URL parameter
$page = isset($_GET['page']) ? $_GET['page'] : 'home';
$page_title = ucfirst($page) . ' - UNREConnect';

// Set active page for navigation highlighting
function is_active($page_name) {
    global $page;
    return ($page === $page_name) ? 'active' : '';
}
?>
