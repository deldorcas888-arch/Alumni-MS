<?php
/**
 * View Event Page
 * Displays event details and handles event attendance
 */

// Start output buffering at the very beginning
if (!ob_get_level()) {
    ob_start();
}

// Start session if not already started with security settings
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'name' => 'ALUMNI_SESSID',
        'cookie_httponly' => true,
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'use_strict_mode' => true,
        'cookie_samesite' => 'Strict'
    ]);
}

// Include required files - no output should be in these files
require_once __DIR__ . '/config.php';

// Function to safely redirect
function safe_redirect($url) {
    if (!headers_sent()) {
        header('Location: ' . $url);
    } else {
        echo '<script>window.location.href="' . $url . '";</script>';
    }
    exit();
}

// Check if user is logged in
if (!isset($_SESSION['alumni_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    $login_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . 
                $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['PHP_SELF'])) . "/alumni_login.php";
    safe_redirect($login_url);
}

// Initialize variables
$attendee_count = 0;
$attendees = [];

// Process any POST actions before including any files that might output content
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_attendance'])) {
    if (!empty($_SESSION['alumni_id'])) {
        $event_id = isset($_POST['event_id']) ? (int)$_POST['event_id'] : 0;
        if ($event_id > 0) {
            try {
                $conn->begin_transaction();
                // Check current attendance status
                $stmt = $conn->prepare("SELECT 1 FROM event_commits WHERE event_id = ? AND user_id = ?");
                $stmt->bind_param("ii", $event_id, $_SESSION['alumni_id']);
                $stmt->execute();
                $is_attending = $stmt->get_result()->num_rows > 0;
                $stmt->close();

                if ($is_attending) {
                    // Remove attendance
                    $stmt = $conn->prepare("DELETE FROM event_commits WHERE event_id = ? AND user_id = ?");
                    $stmt->bind_param("ii", $event_id, $_SESSION['alumni_id']);
                    $stmt->execute();
                    $stmt->close();
                } else {
                    // Add attendance
                    $stmt = $conn->prepare("INSERT INTO event_commits (event_id, user_id) VALUES (?, ?)");
                    $stmt->bind_param("ii", $event_id, $_SESSION['alumni_id']);
                    $stmt->execute();
                    $stmt->close();
                }
                
                $conn->commit();
                
                // Redirect to avoid form resubmission
                $redirect_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . 
                              $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['PHP_SELF'])) . 
                              "/index.php?page=view_event&id=$event_id";
                safe_redirect($redirect_url);
                
            } catch (Exception $e) {
                if (isset($conn) && $conn) {
                    $conn->rollback();
                }
                $_SESSION['error'] = "Error updating attendance: " . $e->getMessage();
                $redirect_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . 
                              $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['PHP_SELF'])) . 
                              "/index.php?page=events";
                safe_redirect($redirect_url);
            }
        }
    }
}

// Validate event ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $redirect_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . 
                   $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['PHP_SELF'])) . '/index.php?page=events';
    safe_redirect($redirect_url);
}

$event_id = (int)$_GET['id'];
$user_id = $_SESSION['alumni_id'];
$event = [];
$attendees = [];
$is_attending = false;
$error = $_SESSION['error'] ?? '';
unset($_SESSION['error']); // Clear any error messages after displaying them

// Initialize variables
$page_title = 'Event Details';
$event_id = 0;
$user_id = $_SESSION['alumni_id'] ?? 0; // Changed to use alumni_id to match session
$event = [];
$attendees = [];
$is_attending = false;
$error = '';

// Validate event ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    // Use absolute URL for redirect to ensure it works from any directory
    header('Location: ' . (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['PHP_SELF'])) . '/index.php?page=events');
    exit();
}

$event_id = (int)$_GET['id'];

// Handle attendance toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_attendance'])) {
    if (!empty($user_id)) {
        try {
            // Start transaction for atomic operation
            $conn->begin_transaction();
            
            if ($is_attending) {
                // Remove attendance
                $stmt = $conn->prepare("DELETE FROM event_commits WHERE events_id = ? AND users_id = ?");
                if (!$stmt) {
                    throw new Exception("Database error: " . $conn->error);
                }
                $stmt->bind_param("ii", $event_id, $user_id);
                if (!$stmt->execute()) {
                    throw new Exception("Error executing query: " . $stmt->error);
                }
                $stmt->close();
            } else {
                // Add attendance
                $stmt = $conn->prepare("INSERT INTO event_commits (events_id, users_id) VALUES (?, ?)");
                if (!$stmt) {
                    throw new Exception("Database error: " . $conn->error);
                }
                $stmt->bind_param("ii", $event_id, $user_id);
                if (!$stmt->execute()) {
                    throw new Exception("Error executing query: " . $stmt->error);
                }
                $stmt->close();
            }
            
            // Commit the transaction
            $conn->commit();
            
            // Redirect to avoid form resubmission
            $redirect_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . 
                          $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['PHP_SELF'])) . 
                          "/index.php?page=view_event&id=$event_id";
            header("Location: $redirect_url");
            exit();
            
        } catch (Exception $e) {
            $error = "Error updating attendance: " . $e->getMessage();
        }
    } else {
        $error = "Please log in to update your attendance.";
    }
}

// Fetch event details
try {
    // Get event details
    $stmt = $conn->prepare("SELECT * FROM events WHERE events_id = ?");
    if (!$stmt) {
        throw new Exception("Database error: " . $conn->error);
    }
    
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $event = $result->fetch_assoc();
        $page_title = htmlspecialchars($event['title']);
        
        // Check if current user is attending
        if ($user_id) {
            $stmt = $conn->prepare("SELECT 1 FROM event_commits WHERE events_id = ? AND users_id = ?");
            $stmt->bind_param("ii", $event_id, $user_id);
            $stmt->execute();
            $is_attending = ($stmt->get_result()->num_rows > 0);
            $stmt->close();
        }
        
        // Get attendees count
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM event_commits WHERE events_id = ?");
        $stmt->bind_param("i", $event_id);
        $stmt->execute();
        $attendee_count = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();
        
        // Get first 5 attendees for display
        $stmt = $conn->prepare("
            SELECT u.firstname, u.lastname, u.avatar 
            FROM event_commits ec 
            JOIN users u ON ec.users_id = u.users_id 
            WHERE ec.events_id = ? 
            LIMIT 5
        ");
        $stmt->bind_param("i", $event_id);
        $stmt->execute();
        $attendees_result = $stmt->get_result();
        $attendees = [];
        while ($row = $attendees_result->fetch_assoc()) {
            $attendees[] = $row;
        }
        $stmt->close();
        
    } else {
        // Event not found
        header("Location: index.php?page=events");
        exit();
    }
    
} catch (Exception $e) {
    $error = "Error loading event: " . $e->getMessage();
}

// Set up paths for banner images
$banner_path = '';
$default_banner = '/admin/assets/uploads/events/default-event.jpg';

// Check if we have a banner path in the event data
if (!empty($event['banner_path'])) {
    $banner_file = basename($event['banner_path']);
    $possible_paths = [
        // New path structure
        __DIR__ . '/../admin/assets/uploads/events/' . $banner_file,
        // Legacy paths
        __DIR__ . '/../' . $event['banner_path'],
        __DIR__ . '/../uploads/events/' . $banner_file,
        // Full path if stored that way
        $event['banner_path']
    ];

    // Find the first valid path
    foreach ($possible_paths as $path) {
        if (file_exists($path)) {
            // Convert to web-relative path
            $banner_path = str_replace('\\', '/', str_replace(realpath($_SERVER['DOCUMENT_ROOT']), '', realpath($path)));
            if ($banner_path === '') {
                // If replacement resulted in empty string, use the original path
                $banner_path = $event['banner_path'];
            }
            break;
        }
    }
}

// Set the final banner image path
$banner_image = !empty($banner_path) 
    ? (strpos($banner_path, '/') === 0 ? $banner_path : "../$banner_path")
    : $default_banner;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Alumni Portal</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .event-banner {
            height: 300px;
            object-fit: cover;
            width: 100%;
        }
        .attendee-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1.25rem;
            color: #2c3e50;
        }
        .btn-attend {
            min-width: 120px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
        <div class="container">
            <a class="navbar-brand" href="homepage.php?page=home">UNREConnect</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="homepage.php?page=home">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="homepage.php?page=events">Events</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="homepage.php?page=jobs">Jobs</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="homepage.php?page=my_account">My Account</a>
                    </li>
                </ul>
                <div class="d-flex">
                    <a href="../logout.php" class="btn btn-outline-light">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container py-4">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="row mb-4">
            <div class="col-12">
                <a href="index.php?page=events" class="btn btn-outline-secondary mb-3">
                    <i class="fas fa-arrow-left me-2"></i> Back to Events
                </a>
            </div>
        </div>

        <!-- Event Banner -->
        <div class="card shadow-sm mb-4">
            <img src="<?php echo $banner_image; ?>" class="event-banner card-img-top" alt="<?php echo htmlspecialchars($event['title'] ?? ''); ?>">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h1 class="h3 mb-0"><?php echo htmlspecialchars($event['title'] ?? ''); ?></h1>
                    <?php if ($user_id): ?>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="toggle_attendance" value="1">
                            <button type="submit" class="btn <?php echo $is_attending ? 'btn-outline-danger' : 'btn-primary'; ?> btn-attend">
                                <i class="fas fa-<?php echo $is_attending ? 'times' : 'check'; ?> me-2"></i>
                                <?php echo $is_attending ? 'Cancel Attendance' : 'Attend Event'; ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                
                <div class="row">
                    <div class="col-md-8">
                        <p class="text-muted mb-4"><?php echo nl2br(htmlspecialchars($event['description'] ?? '')); ?></p>
                        
                        <div class="mb-4">
                            <h5 class="section-title">Event Details</h5>
                            <ul class="list-unstyled">
                                <li class="mb-2">
                                    <i class="far fa-calendar-alt me-2 text-primary"></i>
                                    <strong>Date:</strong> 
                                    <?php 
                                    if (!empty($event['schedule'])) {
                                        echo date('F j, Y', strtotime($event['schedule']));
                                    } else {
                                        echo 'TBD';
                                    }
                                    ?>
                                </li>
                                <?php if (!empty($event['location'])): ?>
                                <li class="mb-2">
                                    <i class="fas fa-map-marker-alt me-2 text-primary"></i>
                                    <strong>Location:</strong> <?php echo htmlspecialchars($event['location']); ?>
                                </li>
                                <?php endif; ?>
                                <?php if (!empty($event['time_start']) || !empty($event['time_end'])): ?>
                                <li class="mb-2">
                                    <i class="far fa-clock me-2 text-primary"></i>
                                    <strong>Time:</strong> 
                                    <?php 
                                    if (!empty($event['time_start'])) {
                                        echo date('g:i A', strtotime($event['time_start']));
                                    }
                                    if (!empty($event['time_end'])) {
                                        echo ' - ' . date('g:i A', strtotime($event['time_end']));
                                    }
                                    ?>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h5 class="section-title">Attendees (<?php echo isset($attendee_count) ? $attendee_count : '0'; ?>)</h5>
                                <?php if (!empty($attendees)): ?>
                                    <div class="d-flex flex-wrap gap-2 mb-3">
                                        <?php foreach ($attendees as $attendee): 
                                            $avatar = !empty($attendee['avatar']) 
                                                ? '../admin/assets/uploads/' . $attendee['avatar'] 
                                                : 'assets/img/default-avatar.jpg';
                                        ?>
                                            <div data-bs-toggle="tooltip" title="<?php echo htmlspecialchars($attendee['firstname'] . ' ' . $attendee['lastname']); ?>">
                                                <img src="<?php echo $avatar; ?>" class="attendee-avatar" alt="<?php echo htmlspecialchars($attendee['firstname']); ?>">
                                            </div>
                                        <?php endforeach; ?>
                                        
                                        <?php if ($attendee_count > 5): ?>
                                            <div class="attendee-count" data-bs-toggle="tooltip" title="And <?php echo $attendee_count - 5; ?> more">
                                                +<?php echo $attendee_count - 5; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No attendees yet. Be the first to join!</p>
                                <?php endif; ?>
                                
                                <?php if ($user_id): ?>
                                    <form method="post" class="mt-3">
                                        <input type="hidden" name="toggle_attendance" value="1">
                                        <button type="submit" class="btn btn-sm <?php echo $is_attending ? 'btn-outline-danger' : 'btn-outline-primary'; ?> w-100">
                                            <i class="fas fa-<?php echo $is_attending ? 'times' : 'check'; ?> me-2"></i>
                                            <?php echo $is_attending ? 'Cancel Attendance' : 'I Will Attend'; ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <a href="login.php" class="btn btn-sm btn-outline-primary w-100">
                                        <i class="fas fa-sign-in-alt me-2"></i>Login to Attend
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>UNREConnect</h5>
                    <p>University of Natural Resources and Environment Alumni Portal</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">&copy; <?= date('Y') ?> UNREConnect. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
    // Initialize tooltips
    document.addEventListener('DOMContentLoaded', function() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });
    </script>
</body>
</html>
