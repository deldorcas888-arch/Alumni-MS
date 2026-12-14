<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Page-specific variables
$page_title = 'Event Details';
$event_id = 0;
$user_id = 0;
$event = [];
$attendees = [];
$comments = [];
$is_attending = false;
$cids = [];

// Include configuration and session
require_once '../config/config.php';
require_once '../includes/session.php';

// Check if event ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$event_id = (int)$_GET['id'];
$user_id = $_SESSION['login_id'] ?? 0;

// Initialize variables
$event = [];
$attendees = [];
$comments = [];
$is_attending = false;

// Fetch event details
if(isset($_GET['id'])) {
    $event_id = intval($_GET['id']);
    $cids = []; // Initialize $cids array
    
    // Get event details using prepared statement
    $stmt = $conn->prepare("SELECT * FROM events WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $event_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result && $result->num_rows > 0) {
            $event = $result->fetch_assoc();
            $page_title = htmlspecialchars($event['event']);
            
            // Get attendees
            $commits = $conn->prepare("SELECT user_id FROM event_commits WHERE event_id = ?");
            if ($commits) {
                $commits->bind_param("i", $event_id);
                $commits->execute();
                $commits_result = $commits->get_result();
                
                if ($commits_result) {
                    while($row = $commits_result->fetch_assoc()) {
                        $cids[] = $row['user_id'];
                        if($row['user_id'] == $user_id) {
                            $is_attending = true;
                        }
                    }
                }
                $commits->close();
            }
        } else {
            // Event not found
            header("Location: index.php?page=home");
            exit();
        }
        $stmt->close();
    } else {
        // Handle prepare error
        die("Database error: " . $conn->error);
    }
}

// Handle attendance toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_attendance'])) {
    if ($is_attending) {
        // Remove attendance
        $stmt = $conn->prepare("DELETE FROM event_commits WHERE event_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $event_id, $user_id);
        $stmt->execute();
        $is_attending = false;
        $cids = array_diff($cids, [$user_id]);
    } else {
        // Add attendance
        $stmt = $conn->prepare("INSERT INTO event_commits (event_id, user_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $event_id, $user_id);
        $stmt->execute();
        $is_attending = true;
        $cids[] = $user_id;
    }
    $stmt->close();
    
    // Redirect to avoid form resubmission
    header("Location: index.php?page=view_event&id=$event_id");
    exit();
}

// Get event images
$images = [];
$image_dir = "../admin/assets/uploads/events/";

if (!empty($event['banner_path']) && file_exists("../" . $event['banner_path'])) {
    $images[] = $event['banner_path'];
}

// If no banner, use a default image
if (empty($images)) {
    $images[] = "assets/img/default-event.jpg";
}

// Close any open output buffers
while (ob_get_level() > 0) {
    ob_end_clean();
}
?>

<style>
.event-header {
    position: relative;
    margin-bottom: 2rem;
    border-radius: 0.5rem;
    overflow: hidden;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

.event-banner {
    width: 100%;
    height: 400px;
    object-fit: cover;
}

.event-details {
    background: rgba(0, 0, 0, 0.7);
    color: white;
    padding: 1.5rem;
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
}

.event-title {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.event-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 1.5rem;
    margin-bottom: 1rem;
}

.event-meta-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.event-meta-item i {
    font-size: 1.25rem;
}

.attendee-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #fff;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.attendee-more {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    color: #6c757d;
    border: 2px solid #dee2e6;
}

.section-title {
    position: relative;
    padding-bottom: 0.75rem;
    margin-bottom: 1.5rem;
    font-weight: 600;
}

.section-title:after {
    content: '';
    position: absolute;
    left: 0;
    bottom: 0;
    width: 50px;
    height: 3px;
    background: #198754;
}

.gallery-item {
    margin-bottom: 1.5rem;
    border-radius: 0.5rem;
    overflow: hidden;
    box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.05);
    transition: transform 0.3s, box-shadow 0.3s;
}

.gallery-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

.gallery-item img {
    width: 100%;
    height: 200px;
    object-fit: cover;
}

.comment {
    display: flex;
    gap: 1rem;
    padding: 1rem 0;
    border-bottom: 1px solid #eee;
}

.comment:last-child {
    border-bottom: none;
}

.comment-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    object-fit: cover;
}

.comment-content {
    flex: 1;
}

.comment-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.5rem;
}

.comment-author {
    font-weight: 600;
    margin: 0;
}

.comment-time {
    font-size: 0.875rem;
    color: #6c757d;
}

.comment-text {
    margin-bottom: 0.5rem;
}

.comment-actions {
    display: flex;
    gap: 1rem;
}

.comment-actions a {
    color: #6c757d;
    font-size: 0.875rem;
    text-decoration: none;
}

.comment-actions a:hover {
    color: #198754;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .event-title {
        font-size: 2rem;
    }
    
    .event-banner {
        height: 300px;
    }
    
    .event-meta {
        flex-direction: column;
        gap: 0.75rem;
    }
}
</style>
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <!-- Back button -->
            <div class="mb-4">
                <a href="index.php?page=events" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i> Back to Events
                </a>
            </div>
            
            <!-- Event Header -->
            <div class="event-header">
                <img src="<?= htmlspecialchars($images[0]) ?>" alt="<?= htmlspecialchars($event['title']) ?>" class="event-banner">
                <div class="event-details">
                    <h1 class="event-title"><?= htmlspecialchars($event['title']) ?></h1>
                    <div class="event-meta">
                        <div class="event-meta-item">
                            <i class="far fa-calendar-alt"></i>
                            <span><?= date('F j, Y', strtotime($event['event_date'])) ?></span>
                        </div>
                        <?php if (!empty($event['location'])): ?>
                        <div class="event-meta-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span><?= htmlspecialchars($event['location']) ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($event['organizer'])): ?>
                        <div class="event-meta-item">
                            <i class="fas fa-user-tie"></i>
                            <span>Organized by <?= htmlspecialchars($event['organizer']) ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="d-flex">
                            <?php 
                            $attendee_count = count($cids);
                            $display_attendees = array_slice($cids, 0, 5);
                            foreach ($display_attendees as $i => $uid): 
                                $user = $conn->query("SELECT avatar FROM users WHERE id = $uid")->fetch_assoc();
                                $avatar = !empty($user['avatar']) ? $user['avatar'] : 'assets/img/default-avatar.png';
                            ?>
                                <img src="<?= htmlspecialchars($avatar) ?>" class="attendee-avatar" style="margin-left: <?= $i > 0 ? '-15px' : '0' ?>;" data-bs-toggle="tooltip" data-bs-placement="top" title="User <?= $uid ?>">
                            <?php endforeach; ?>
                            <?php if ($attendee_count > 5): ?>
                                <div class="attendee-more" data-bs-toggle="tooltip" data-bs-placement="top" title="And <?= $attendee_count - 5 ?> more">
                                    +<?= $attendee_count - 5 ?>
                                </div>
                            <?php endif; ?>
                            <div class="ms-3 d-flex align-items-center">
                                <span class="text-white"><?= $attendee_count ?> <?= $attendee_count === 1 ? 'person' : 'people' ?> attending</span>
                            </div>
                        </div>
                        <?php if (isset($_SESSION['login_id'])): ?>
                        <form method="post" class="mb-0">
                            <button type="submit" name="toggle_attendance" class="btn <?= $is_attending ? 'btn-outline-light' : 'btn-primary' ?> rounded-pill px-4">
                                <i class="fas <?= $is_attending ? 'fa-user-minus' : 'fa-user-plus' ?> me-2"></i>
                                <?= $is_attending ? 'Cancel RSVP' : 'RSVP Now' ?>
                            </button>
                        </form>
                        <?php else: ?>
                        <a href="login.php" class="btn btn-primary rounded-pill px-4">
                            <i class="fas fa-sign-in-alt me-2"></i>Login to RSVP
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- Main Content -->
                <div class="col-lg-8">
                    <!-- About Section -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-body">
                            <h2 class="section-title">About This Event</h2>
                            <div class="mb-4">
                                <?= nl2br(htmlspecialchars($event['description'])) ?>
                            </div>
                            
                            <?php if (!empty($event['additional_info'])): ?>
                            <div class="mt-4">
                                <h5>Additional Information</h5>
                                <p class="mb-0"><?= nl2br(htmlspecialchars($event['additional_info'])) ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Gallery Section -->
                    <?php if (count($images) > 1): ?>
                    <div class="card shadow-sm mb-4">
                        <div class="card-body">
                            <h2 class="section-title">Gallery</h2>
                            <div class="row">
                                <?php foreach (array_slice($images, 1) as $image): ?>
                                <div class="col-md-4">
                                    <div class="gallery-item">
                                        <img src="<?= htmlspecialchars($image) ?>" alt="Event Image" class="img-fluid">
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Comments Section -->
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h2 class="section-title">Discussion</h2>
                            
                            <!-- Comment Form -->
                            <?php if (isset($_SESSION['login_id'])): ?>
                            <div class="mb-4">
                                <form id="comment-form">
                                    <input type="hidden" name="event_id" value="<?= $event_id ?>">
                                    <input type="hidden" name="parent_id" id="parent_id" value="0">
                                    <div class="mb-3">
                                        <label for="comment" class="form-label">Leave a comment</label>
                                        <textarea class="form-control" id="comment" name="comment" rows="3" required></textarea>
                                        <div id="reply-to" class="small text-muted mt-2 d-none">
                                            Replying to: <span id="reply-to-user"></span>
                                            <button type="button" id="cancel-reply" class="btn btn-sm btn-link p-0 ms-2">Cancel</button>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-end">
                                        <button type="submit" class="btn btn-primary">Post Comment</button>
                                    </div>
                                </form>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-info">
                                <a href="login.php" class="alert-link">Sign in</a> to leave a comment.
                            </div>
                            <?php endif; ?>
                            
                            <!-- Comments List -->
                            <div id="comments-container">
                                <!-- Comments will be loaded here via AJAX -->
                                <div class="text-center py-4">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Sidebar -->
                <div class="col-lg-4">
                    <!-- Event Details -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-body">
                            <h3 class="section-title">Event Details</h3>
                            <ul class="list-unstyled">
                                <li class="mb-3">
                                    <div class="d-flex align-items-start">
                                        <div class="me-3 text-primary">
                                            <i class="far fa-calendar-alt fa-fw"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-1">Date & Time</h6>
                                            <p class="mb-0">
                                                <?= date('l, F j, Y', strtotime($event['event_date'])) ?><br>
                                                <?= !empty($event['start_time']) ? date('g:i A', strtotime($event['start_time'])) : 'All day' ?>
                                                <?= !empty($event['end_time']) ? ' - ' . date('g:i A', strtotime($event['end_time'])) : '' ?>
                                            </p>
                                        </div>
                                    </div>
                                </li>
                                
                                <?php if (!empty($event['location'])): ?>
                                <li class="mb-3">
                                    <div class="d-flex align-items-start">
                                        <div class="me-3 text-primary">
                                            <i class="fas fa-map-marker-alt fa-fw"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-1">Location</h6>
                                            <p class="mb-0"><?= nl2br(htmlspecialchars($event['location'])) ?></p>
                                            <?php if (!empty($event['map_url'])): ?>
                                            <div class="mt-2">
                                                <a href="<?= htmlspecialchars($event['map_url']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-map-marked-alt me-1"></i> View on Map
                                                </a>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </li>
                                <?php endif; ?>
                                
                                <?php if (!empty($event['speakers'])): ?>
                                <li class="mb-3">
                                    <div class="d-flex align-items-start">
                                        <div class="me-3 text-primary">
                                            <i class="fas fa-users fa-fw"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-1">Speakers</h6>
                                            <p class="mb-0"><?= nl2br(htmlspecialchars($event['speakers'])) ?></p>
                                        </div>
                                    </div>
                                </li>
                                <?php endif; ?>
                                
                                <?php if (!empty($event['contact_email']) || !empty($event['contact_phone'])): ?>
                                <li>
                                    <div class="d-flex align-items-start">
                                        <div class="me-3 text-primary">
                                            <i class="fas fa-info-circle fa-fw"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-0">Contact Information</h6>
                                            <?php if (!empty($event['contact_email'])): ?>
                                                <p class="mb-1">
                                                    <i class="far fa-envelope me-2"></i>
                                                    <a href="mailto:<?php echo htmlspecialchars($event['contact_email']); ?>">
                                                        <?php echo htmlspecialchars($event['contact_email']); ?>
                                                    </a>
                                                </p>
                                            <?php endif; ?>
                                            <?php if (!empty($event['contact_phone'])): ?>
                                                <p class="mb-0">
                                                    <i class="fas fa-phone-alt me-2"></i>
                                                    <a href="tel:<?php echo preg_replace('/[^0-9+]/', '', $event['contact_phone']); ?>">
                                                        <?php echo htmlspecialchars($event['contact_phone']); ?>
                                                    </a>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Attendees -->
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h3 class="section-title mb-0">Attendees</h3>
                                <span class="badge bg-primary rounded-pill"><?php echo count($cids); ?></span>
                            </div>
                            
                            <?php if (count($cids) > 0): ?>
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <?php 
                                    // Get first 5 attendees
                                    $attendee_query = "SELECT a.*, u.firstname, u.lastname, u.avatar 
                                                     FROM alumnus_bio a 
                                                     JOIN users u ON a.users_id = u.users_id 
                                                     WHERE a.alumnus_bio_id IN (" . implode(',', array_slice($cids, 0, 5)) . ")";
                                    $attendees = $conn->query($attendee_query);
                                    
                                    while ($attendee = $attendees->fetch_assoc()):
                                        $avatar = !empty($attendee['avatar']) ? '../admin/assets/uploads/' . $attendee['avatar'] : 'assets/img/default-avatar.jpg';
                                    ?>
                                        <div class="position-relative" data-bs-toggle="tooltip" title="<?php echo htmlspecialchars($attendee['firstname'] . ' ' . $attendee['lastname']); ?>">
                                            <img src="<?php echo $avatar; ?>" alt="" class="attendee-avatar">
                                        </div>
                                    <?php 
                                    endwhile; 
                                    
                                    // Show more indicator if there are more than 5 attendees
                                    if (count($cids) > 5): 
                                    ?>
                                        <div class="position-relative">
                                            <div class="attendee-more" data-bs-toggle="tooltip" title="And <?php echo count($cids) - 5; ?> more">
                                                +<?php echo count($cids) - 5; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <a href="#" class="btn btn-outline-primary btn-sm w-100" data-bs-toggle="modal" data-bs-target="#attendeesModal">
                                    View All Attendees
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Attendees Modal -->
<div class="modal fade" id="attendeesModal" tabindex="-1" aria-labelledby="attendeesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="attendeesModalLabel">Event Attendees (<?php echo count($cids); ?>)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php if (count($cids) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php 
                        $attendee_query = "SELECT a.*, u.firstname, u.lastname, u.avatar, c.course_name 
                                        FROM alumnus_bio a 
                                        JOIN users u ON a.users_id = u.users_id 
                                        LEFT JOIN courses c ON a.course_id = c.course_id
                                        WHERE a.alumnus_bio_id IN (" . implode(',', $cids) . ")
                                        ORDER BY u.firstname, u.lastname";
                        $attendees = $conn->query($attendee_query);
                        
                        while ($attendee = $attendees->fetch_assoc()):
                            $avatar = !empty($attendee['avatar']) ? '../admin/assets/uploads/' . $attendee['avatar'] : 'assets/img/default-avatar.jpg';
                            $grad_year = !empty($attendee['year_graduated']) ? date('Y', strtotime($attendee['year_graduated'])) : 'N/A';
                        ?>
                            <div class="list-group-item">
                                <div class="d-flex align-items-center">
                                    <img src="<?php echo $avatar; ?>" alt="" class="rounded-circle me-3" width="50" height="50">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-0"><?php echo htmlspecialchars($attendee['firstname'] . ' ' . $attendee['lastname']); ?></h6>
                                        <small class="text-muted">
                                            <?php 
                                            echo htmlspecialchars($attendee['course_name'] ?? 'Not specified'); 
                                            if (!empty($grad_year)) {
                                                echo ' • ' . $grad_year;
                                            }
                                            ?>
                                        </small>
                                    </div>
                                    <?php if ($attendee['users_id'] == $user_id): ?>
                                        <span class="badge bg-primary">You</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="far fa-calendar-times fa-3x text-muted mb-3"></i>
                        <p class="mb-0">No one has RSVP'd to this event yet.</p>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Share Modal -->
<div class="modal fade" id="shareModal" tabindex="-1" aria-labelledby="shareModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="shareModalLabel">Share This Event</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="shareLink" class="form-label">Shareable Link</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="shareLink" value="<?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/UNREConnect/index.php?page=view_event&id=' . $event_id; ?>" readonly>
                        <button class="btn btn-outline-secondary" type="button" id="copyLinkBtn">
                            <i class="far fa-copy"></i>
                        </button>
                    </div>
                </div>
                <div class="text-center">
                    <p class="mb-2">Or share via:</p>
                    <div class="d-flex justify-content-center gap-3">
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/UNREConnect/index.php?page=view_event&id=' . $event_id); ?>" 
                           target="_blank" class="btn btn-outline-primary btn-sm">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/UNREConnect/index.php?page=view_event&id=' . $event_id); ?>&text=<?php echo urlencode('Check out this event: ' . html_entity_decode($event['event'])); ?>" 
                           target="_blank" class="btn btn-outline-info btn-sm">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="mailto:?subject=<?php echo rawurlencode('Invitation to: ' . html_entity_decode($event['event'])); ?>&body=<?php echo rawurlencode('You\'re invited to: ' . html_entity_decode($event['event']) . '\n\n' . (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/UNREConnect/index.php?page=view_event&id=' . $event_id); ?>" 
                           class="btn btn-outline-secondary btn-sm">
                            <i class="far fa-envelope"></i>
                        </a>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
$(document).ready(function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Copy share link to clipboard
    $('#copyLinkBtn').on('click', function() {
        var copyText = document.getElementById("shareLink");
        copyText.select();
        copyText.setSelectionRange(0, 99999);
        document.execCommand("copy");
        
        // Show feedback
        var originalText = $(this).html();
        $(this).html('<i class="fas fa-check"></i> Copied!');
        
        setTimeout(function() {
            $('#copyLinkBtn').html(originalText);
        }, 2000);
    });

    // Handle comments form submission
    $('#comment-form').on('submit', function(e) {
        e.preventDefault();
        
        var formData = $(this).serialize();
        
        $.ajax({
            url: 'admin/ajax.php?action=save_comment',
            type: 'POST',
            data: formData,
            dataType: 'json',
            beforeSend: function() {
                $('#comment-form button[type="submit"]').prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Posting...');
            },
            success: function(response) {
                if (response.status) {
                    loadComments();
                    $('#comment-form textarea').val('');
                    
                    // Show success message
                    var alert = '<div class="alert alert-success alert-dismissible fade show" role="alert">' +
                                'Your comment has been posted!' +
                                '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>' +
                                '</div>';
                    $('#comment-form').before(alert);
                    
                    // Auto-hide alert after 3 seconds
                    setTimeout(function() {
                        $('.alert').alert('close');
                    }, 3000);
                } else {
                    alert('Error: ' + response.msg);
                }
            },
            error: function(xhr, status, error) {
                console.error('Error:', error);
                alert('An error occurred while posting your comment. Please try again.');
            },
            complete: function() {
                $('#comment-form button[type="submit"]').prop('disabled', false).html('<i class="far fa-paper-plane me-1"></i> Post Comment');
            }
        });
    });

    // Function to load comments
    function loadComments() {
        $.ajax({
            url: 'admin/ajax.php?action=get_comments&event_id=<?php echo $event_id; ?>',
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                if (response.status && response.data.length > 0) {
                    var commentsHtml = '';
                    
                    $.each(response.data, function(index, comment) {
                        var avatar = comment.avatar ? '../admin/assets/uploads/' + comment.avatar : 'assets/img/default-avatar.jpg';
                        var isCurrentUser = comment.user_id == <?php echo $user_id; ?>;
                        
                        commentsHtml += `
                            <div class="comment ${isCurrentUser ? 'current-user' : ''}">
                                <img src="${avatar}" alt="${comment.name}" class="comment-avatar">
                                <div class="comment-content">
                                    <div class="comment-header">
                                        <h6 class="comment-author mb-0">${comment.name} ${isCurrentUser ? '<span class="badge bg-primary">You</span>' : ''}</h6>
                                        <small class="comment-time">${comment.time_ago}</small>
                                    </div>
                                    <p class="comment-text mb-1">${comment.comment}</p>
                                    <div class="comment-actions">
                                        <a href="#" class="like-comment" data-id="${comment.id}">
                                            <i class="far fa-thumbs-up"></i> Like
                                        </a>
                                        <a href="#" class="reply-comment" data-id="${comment.id}">
                                            <i class="far fa-comment-dots"></i> Reply
                                        </a>
                                        ${isCurrentUser ? `
                                        <a href="#" class="delete-comment text-danger" data-id="${comment.id}">
                                            <i class="far fa-trash-alt"></i> Delete
                                        </a>` : ''}
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                    
                    $('#comments-container').html(commentsHtml);
                } else {
                    $('#comments-container').html(`
                        <div class="text-center py-4 text-muted">
                            <i class="far fa-comment-dots fa-2x mb-2"></i>
                            <p>No comments yet. Be the first to comment!</p>
                        </div>
                    `);
                }
            },
            error: function(xhr, status, error) {
                console.error('Error loading comments:', error);
                $('#comments-container').html(`
                    <div class="alert alert-danger">
                        Error loading comments. Please refresh the page to try again.
                    </div>
                `);
            }
        });
    }

    // Load comments on page load
    loadComments();

    // Handle share button click
    $('.btn-share').on('click', function(e) {
        e.preventDefault();
        var shareModal = new bootstrap.Modal(document.getElementById('shareModal'));
        shareModal.show();
    });

    // Handle delete comment
    $(document).on('click', '.delete-comment', function(e) {
        e.preventDefault();
        
        if (!confirm('Are you sure you want to delete this comment?')) {
            return false;
        }
        
        var commentId = $(this).data('id');
        
        $.ajax({
            url: 'admin/ajax.php?action=delete_comment',
            type: 'POST',
            data: { id: commentId },
            dataType: 'json',
            success: function(response) {
                if (response.status) {
                    loadComments();
                } else {
                    alert('Error: ' + response.msg);
                }
            },
            error: function() {
                alert('An error occurred while deleting the comment. Please try again.');
            }
        });
    });

    // Handle like comment
    $(document).on('click', '.like-comment', function(e) {
        e.preventDefault();
        
        var commentId = $(this).data('id');
        var $likeBtn = $(this);
        
        $.ajax({
            url: 'admin/ajax.php?action=like_comment',
            type: 'POST',
            data: { comment_id: commentId },
            dataType: 'json',
            success: function(response) {
                if (response.status) {
                    if (response.action === 'liked') {
                        $likeBtn.addClass('text-primary').html('<i class="fas fa-thumbs-up"></i> Liked');
                    } else {
                        $likeBtn.removeClass('text-primary').html('<i class="far fa-thumbs-up"></i> Like');
                    }
                    $likeBtn.next('.like-count').text(response.likes);
                } else {
                    if (response.msg === 'login_required') {
                        window.location.href = 'index.php?page=login&redirect=' + encodeURIComponent(window.location.href);
                    } else {
                        alert('Error: ' + response.msg);
                    }
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
            }
        });
    });
});
</script>

<style>
    #banner img{
        max-width: calc(100%);
        max-height: 50vh;
        cursor :pointer;
    }
    <?php if(!empty($banner)): ?>
    header.masthead {
        background: url(admin/assets/uploads/<?php echo $banner ?>);
        background-repeat: no-repeat;
        background-size: cover;
    }
    <?php endif; ?>
</style>

</head>
<body>
<?php include('topbar.php') ?>
<?php include('sidebar.php') ?>
<header class="masthead">
    <div class="container-fluid h-100">
        <div class="row h-100 align-items-center justify-content-center text-center">
            <div class="col-lg-4 align-self-end mb-4 pt-2 page-title">
                <h4 class="text-center text-white"><b><?php echo isset($title) ? htmlspecialchars(ucwords($title)) : 'Event Details'; ?></b></h4>
                <hr class="divider my-4" />
            </div>
        </div>
    </div>
</header>

<!-- Footer -->
<footer class="footer mt-auto py-3 bg-light">
    <div class="container text-center">
        <span class="text-muted">  <?php echo date('Y'); ?> UNREConnect. All rights reserved.</span>
    </div>
</footer>

<!-- Include JavaScript libraries -->
<script src="../assets/js/jquery-3.6.0.min.js"></script>
<script src="../assets/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/sweetalert2.all.min.js"></script>

<script>
$(document).ready(function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Handle image click for lightbox
    $('#imagesCarousel img, #banner img').click(function() {
        var src = $(this).attr('src');
        $('#imageViewer').attr('src', src);
        $('#imageViewerModal').modal('show');
    });

    // Handle participate button
    $('#participate').click(function() {
        _conf("Are you sure you want to participate in this event?", "participate", [<?php echo $event_id; ?>], 'mid-large');
    });

    // Participate function
    function participate(id) {
        start_load();
        $.ajax({
            url: 'admin/ajax.php?action=participate',
            method: 'POST',
            data: { event_id: id },
            success: function(resp) {
                if (resp == 1) {
                    alert_toast("You have successfully registered for this event!", 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    alert_toast("An error occurred. Please try again.", 'error');
                    end_load();
                }
            },
            error: function() {
                alert_toast("An error occurred. Please try again.", 'error');
                end_load();
            }
        });
    }
});
</script>

<!-- Image Viewer Modal -->
<div class="modal fade" id="imageViewerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center p-0">
                <img id="imageViewer" src="" class="img-fluid" alt="Event Image">
            </div>
        </div>
    </div>
</div>

</body>
</html>
