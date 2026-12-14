<?php
// Prevent session fixation
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'name' => 'ALUMNI_SESSID',
        'cookie_httponly' => true,
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'use_strict_mode' => true,
        'cookie_samesite' => 'Strict'
    ]);
}

require_once 'config.php';

// Check if user is logged in, redirect to login page if not
if (!isset($_SESSION['alumni_id'])) {
    // Store the current URL for redirection after login
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header("Location: ../alumni_login.php");
    exit();
}

// Get the requested page or default to home
$page = isset($_GET['page']) ? basename($_GET['page']) : 'home';
$page_file = "{$page}.php";

// List of valid pages (non-authenticated pages can be accessed without login)
$public_pages = ['about', 'gallery'];

// List of all valid pages
$valid_pages = [
    'home', 'my_account', 'events', 'jobs', 'forum', 'alumni_list', 
    'gallery', 'about', 'view_event', 'view_jobs', 'view_forum'
];

// If requested page is not valid, redirect to home
if (!in_array($page, $valid_pages) || !file_exists($page_file)) {
    $page = 'home';
    $page_file = 'home.php';
}

// Set page title
$page_title = ucfirst(str_replace('_', ' ', $page)) . ' - UNREConnect';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></title>
    
    <!-- Favicon -->
    <link rel="shortcut icon" href="../assets/img/favicon.ico" type="image/x-icon">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <!-- Page-specific CSS -->
    <?php if (file_exists("../assets/css/{$page}.css")): ?>
        <link rel="stylesheet" href="../assets/css/<?= $page ?>.css">
    <?php endif; ?>
</head>
<body>
    <!-- Page Wrapper -->
    <div class="d-flex" id="wrapper">
        <!-- Sidebar -->
        <?php include 'sidebar.php'; ?>
        
        <!-- Page Content -->
        <div id="page-content-wrapper">
            <!-- Topbar -->
            <?php include 'topbar.php'; ?>
            
            <!-- Main Content -->
            <main class="portal-main">
                <!-- Page Content -->
                <?php 
                // Define constant to signal inclusion by template
                define('INCLUDED_BY_TEMPLATE', true);

                // Include the requested page
                include $page_file; 
                ?>
            </main>
            
            <!-- Footer -->
            <footer class="portal-footer">
                &copy; <?= date('Y') ?> UNREConnect <span class="mx-1">·</span> University of Natural Resources and Environment Alumni Portal
            </footer>
        </div>
    </div>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Custom JS -->
    <script src="../assets/js/main.js"></script>
    
    <!-- Page-specific JS -->
    <?php if (file_exists("../assets/js/{$page}.js")): ?>
        <script src="../assets/js/<?= $page ?>.js"></script>
    <?php endif; ?>
</body>
</html>
