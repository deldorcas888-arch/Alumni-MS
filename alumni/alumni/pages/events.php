<?php
// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include DB connection
require_once __DIR__ . '/../admin/db_connect.php';

// Page title
$page_title = 'Events - UNREConnect';

// Settings
$events_per_page = 6;
$upload_dir_path = __DIR__ . '/../admin/assets/uploads/events/'; // filesystem path
$upload_dir_url  = '../admin/assets/uploads/events/';            // public URL path

// Ensure events directory exists
if (!is_dir($upload_dir_path)) {
    if (!mkdir($upload_dir_path, 0755, true)) {
        error_log("Failed to create events directory: " . $upload_dir_path);
    }
}

// Current datetime
$current_datetime = date('Y-m-d H:i:s');

// UPCOMING EVENTS Pagination
$upcoming_page = isset($_GET['upcoming_page']) ? max(1, (int)$_GET['upcoming_page']) : 1;
$upcoming_offset = ($upcoming_page - 1) * $events_per_page;

// Upcoming events query
$upcoming_sql = "
    SELECT 
        events_id AS id, 
        title, 
        content AS description, 
        schedule AS event_date,
        banner,
        date_created
    FROM events 
    WHERE schedule >= ? AND `delete` IS NULL
    ORDER BY schedule ASC
    LIMIT ? OFFSET ?
";

$upcoming_stmt = $conn->prepare($upcoming_sql);
if (!$upcoming_stmt) {
    die("Prepare failed: " . $conn->error);
}
$upcoming_stmt->bind_param("sii", $current_datetime, $events_per_page, $upcoming_offset);
$upcoming_stmt->execute();
$upcoming_result = $upcoming_stmt->get_result();

// Count total upcoming events
$count_upcoming_sql = "SELECT COUNT(*) AS total FROM events WHERE schedule >= ? AND `delete` IS NULL";
$count_upcoming_stmt = $conn->prepare($count_upcoming_sql);
$count_upcoming_stmt->bind_param("s", $current_datetime);
$count_upcoming_stmt->execute();
$total_upcoming = $count_upcoming_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_upcoming_pages = ceil($total_upcoming / $events_per_page);

// PAST EVENTS Pagination
$past_page = isset($_GET['past_page']) ? max(1, (int)$_GET['past_page']) : 1;
$past_offset = ($past_page - 1) * $events_per_page;

// Past events query
$past_sql = "
    SELECT 
        events_id AS id, 
        title, 
        content AS description, 
        schedule AS event_date,
        banner,
        date_created
    FROM events 
    WHERE schedule < ? AND `delete` IS NULL
    ORDER BY schedule DESC
    LIMIT ? OFFSET ?
";

$past_stmt = $conn->prepare($past_sql);
if (!$past_stmt) {
    die("Prepare failed: " . $conn->error);
}
$past_stmt->bind_param("sii", $current_datetime, $events_per_page, $past_offset);
$past_stmt->execute();
$past_result = $past_stmt->get_result();

// Count total past events
$count_past_sql = "SELECT COUNT(*) AS total FROM events WHERE schedule < ? AND `delete` IS NULL";
$count_past_stmt = $conn->prepare($count_past_sql);
$count_past_stmt->bind_param("s", $current_datetime);
$count_past_stmt->execute();
$total_past = $count_past_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_past_pages = ceil($total_past / $events_per_page);

// Pagination rendering function
function render_pagination($current_page, $total_pages, $page_param) {
    if ($total_pages <= 1) return;
    echo '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';
    // Prev
    $disabled_prev = ($current_page <= 1) ? ' disabled' : '';
    $prev_page = max(1, $current_page - 1);
    echo '<li class="page-item' . $disabled_prev . '"><a class="page-link" href="?' . $page_param . '=' . $prev_page . '">' .
         '&laquo; Prev</a></li>';

    // Pages (limit to 7 max)
    $start = max(1, $current_page - 3);
    $end = min($total_pages, $current_page + 3);

    if ($start > 1) {
        echo '<li class="page-item"><a class="page-link" href="?' . $page_param . '=1">1</a></li>';
        if ($start > 2) {
            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }

    for ($i = $start; $i <= $end; $i++) {
        $active = ($i === $current_page) ? ' active' : '';
        echo '<li class="page-item' . $active . '"><a class="page-link" href="?' . $page_param . '=' . $i . '">' . $i . '</a></li>';
    }

    if ($end < $total_pages) {
        if ($end < $total_pages - 1) {
            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        echo '<li class="page-item"><a class="page-link" href="?' . $page_param . '=' . $total_pages . '">' . $total_pages . '</a></li>';
    }

    // Next
    $disabled_next = ($current_page >= $total_pages) ? ' disabled' : '';
    $next_page = min($total_pages, $current_page + 1);
    echo '<li class="page-item' . $disabled_next . '"><a class="page-link" href="?' . $page_param . '=' . $next_page . '">Next &raquo;</a></li>';

    echo '</ul></nav>';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($page_title) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    :root {
      --primary-color: #2c3e50;
      --secondary-color: #3498db;
      --accent-color: #e74c3c;
      --light-gray: #f8f9fa;
      --dark-gray: #343a40;
      --transition: all 0.3s ease;
    }
    
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f5f7fa;
      color: #333;
      line-height: 1.6;
    }
    
    .page-header {
      background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
      color: white;
      padding: 4rem 0;
      margin-bottom: 3rem;
      text-align: center;
    }
    
    .page-title {
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 1rem;
    }
    
    .page-subtitle {
      font-size: 1.2rem;
      opacity: 0.9;
      max-width: 700px;
      margin: 0 auto;
    }
    
    .section-title {
      font-size: 1.8rem;
      font-weight: 600;
      color: var(--primary-color);
      margin-bottom: 2rem;
      position: relative;
      padding-bottom: 0.8rem;
    }
    
    .section-title:after {
      content: '';
      position: absolute;
      left: 0;
      bottom: 0;
      width: 60px;
      height: 4px;
      background: var(--secondary-color);
      border-radius: 2px;
    }
    
    .events-container {
      padding: 2rem 0;
    }
    
    .event-card {
      background: white;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
      transition: var(--transition);
      height: 100%;
      display: flex;
      flex-direction: column;
    }
    
    .event-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    }
    
    .event-image {
      width: 100%;
      height: 200px;
      object-fit: cover;
    }
    
    .event-details {
      padding: 1.5rem;
      flex-grow: 1;
      display: flex;
      flex-direction: column;
    }
    
    .event-date {
      font-size: 0.9rem;
      color: var(--secondary-color);
      font-weight: 600;
      margin-bottom: 0.5rem;
    }
    
    .event-title {
      font-size: 1.3rem;
      font-weight: 600;
      margin-bottom: 0.8rem;
      color: var(--primary-color);
    }
    
    .event-description {
      color: #666;
      margin-bottom: 1.5rem;
      flex-grow: 1;
    }
    
    .btn-event {
      background: var(--primary-color);
      color: white;
      border: none;
      padding: 0.6rem 1.2rem;
      border-radius: 5px;
      font-weight: 500;
      transition: var(--transition);
      text-decoration: none;
      display: inline-block;
      text-align: center;
    }
    
    .btn-event:hover {
      background: var(--secondary-color);
      color: white;
      transform: translateY(-2px);
    }
    
    .no-events {
      text-align: center;
      padding: 3rem 0;
      color: #666;
    }
    
    .pagination {
      margin-top: 3rem;
      justify-content: center;
    }
    
    .page-link {
      color: var(--primary-color);
      border: 1px solid #dee2e6;
      margin: 0 0.3rem;
      border-radius: 5px !important;
      transition: var(--transition);
    }
    
    .page-link:hover {
      background: var(--secondary-color);
      color: white;
      border-color: var(--secondary-color);
    }
    
    .page-item.active .page-link {
      background: var(--primary-color);
      border-color: var(--primary-color);
    }
    
    @media (max-width: 768px) {
      .page-title {
        font-size: 2rem;
      }
      
      .page-subtitle {
        font-size: 1rem;
        padding: 0 1rem;
      }
      
      .event-card {
        margin-bottom: 2rem;
      }
    }
  </style>
  <style>
    body {
      background: #f9fafb;
      font-family: 'Open Sans', Arial, sans-serif;
      color: #212529;
    }
    h2 {
      border-bottom: 3px solid #4361ee;
      padding-bottom: 0.3rem;
      margin-bottom: 1.5rem;
      font-weight: 700;
      color: #4361ee;
    }
    .card {
      border-radius: 12px;
      box-shadow: 0 6px 18px rgb(0 0 0 / 0.1);
      transition: box-shadow 0.3s ease;
    }
    .card:hover {
      box-shadow: 0 12px 28px rgb(0 0 0 / 0.15);
    }
    .event-image {
      width: 100%;
      height: 200px;
      object-fit: cover;
      border-top-left-radius: 12px;
      border-top-right-radius: 12px;
      background-color: #f8f9fa;
    }
    .event-description {
      max-height: 4.5rem; /* limit height for text preview */
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .pagination > li > a {
      color: #4361ee;
      font-weight: 600;
    }
    .pagination > li.active > a {
      background-color: #4361ee;
      border-color: #4361ee;
      color: white !important;
    }
  </style>
</head>
<body>
  <!-- Page Header -->
  <header class="page-header">
    <div class="container">
      <h1 class="page-title">Events & Activities</h1>
      <p class="page-subtitle">Stay updated with the latest events, workshops, and activities from UNREConnect</p>
    </div>
  </header>

  <!-- Upcoming Events Section -->
  <div class="container events-container">
    <h2 class="section-title">Upcoming Events</h2>
    <?php if ($upcoming_result->num_rows > 0): ?>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mb-5">
      <?php while($event = $upcoming_result->fetch_assoc()): 
        $event_date = new DateTime($event['event_date']);
        $formatted_date = $event_date->format('M d, Y');
        $time = $event_date->format('h:i A');
        
        // Initialize banner path
        $banner_path = '';
        $banner_file = basename($event['banner']);
        
        // Check possible locations for the banner file
        $possible_paths = [
            $upload_dir_path . $banner_file,  // New location
            __DIR__ . '/../uploads/events/' . $banner_file,  // Old location
            __DIR__ . '/../' . $event['banner']  // Full path if stored that way
        ];
        
        // Try to find the first valid path
        foreach ($possible_paths as $path) {
            if (file_exists($path)) {
                $banner_path = $upload_dir_url . $banner_file;
                break;
            }
        }
        
        // Fallback to placeholder if no valid image found
        if (empty($banner_path)) {
            $banner_path = 'https://via.placeholder.com/800x450/2c3e50/ffffff?text=' . urlencode($event['title']);
        }
      ?>
      <div class="col">
        <div class="event-card">
          <img src="<?= htmlspecialchars($banner_path) ?>" class="event-image" alt="<?= htmlspecialchars($event['title']) ?>">
          <div class="event-details">
            <div class="event-date">
              <i class="far fa-calendar-alt me-1"></i> 
              <?= $formatted_date ?>
            </div>
            <h3 class="event-title"><?= htmlspecialchars($event['title']) ?></h3>
            <p class="event-description">
              <?= mb_strimwidth(strip_tags($event['description']), 0, 150, '...') ?>
            </p>
            <a href="homepage.php?page=view_event&id=<?= (int)$event['id'] ?>" class="btn-event">
              Learn More <i class="fas fa-arrow-right ms-1"></i>
            </a>
          </div>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
    <?php else: ?>
      <div class="no-events">
        <i class="far fa-calendar-alt fa-3x mb-3" style="color: #ccc;"></i>
        <h4>No Upcoming Events</h4>
        <p>There are no scheduled events at the moment. Please check back soon for updates!</p>
      </div>
    <?php endif; ?>
    <?= render_pagination($upcoming_page, $total_upcoming_pages, 'upcoming_page') ?>

    <!-- Past Events Section -->
    <h2 class="section-title mt-5">Past Events</h2>
    <?php if ($past_result->num_rows > 0): ?>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
      <?php while($event = $past_result->fetch_assoc()): 
        $event_date = new DateTime($event['event_date']);
        $formatted_date = $event_date->format('M d, Y');
        $time = $event_date->format('h:i A');
        
        // Initialize banner path
        $banner_path = '';
        $banner_file = basename($event['banner']);
        
        // Check possible locations for the banner file
        $possible_paths = [
            $upload_dir_path . $banner_file,  // New location
            __DIR__ . '/../uploads/events/' . $banner_file,  // Old location
            __DIR__ . '/../' . $event['banner']  // Full path if stored that way
        ];
        
        // Try to find the first valid path
        foreach ($possible_paths as $path) {
            if (file_exists($path)) {
                $banner_path = $upload_dir_url . $banner_file;
                break;
            }
        }
        
        // Fallback to placeholder if no valid image found
        if (empty($banner_path)) {
            $banner_path = 'https://via.placeholder.com/800x450/2c3e50/ffffff?text=' . urlencode($event['title']);
        }
      ?>
      <div class="col">
        <div class="event-card">
          <img src="<?= htmlspecialchars($banner_path) ?>" class="event-image" alt="<?= htmlspecialchars($event['title']) ?>">
          <div class="event-details">
            <div class="event-date">
              <i class="far fa-calendar-alt me-1"></i> 
              <?= $formatted_date ?>
            </div>
            <h3 class="event-title"><?= htmlspecialchars($event['title']) ?></h3>
            <p class="event-description">
              <?= mb_strimwidth(strip_tags($event['description']), 0, 150, '...') ?>
            </p>
            <a href="homepage.php?page=view_event&id=<?= (int)$event['id'] ?>" class="btn-event" style="background: #95a5a6;">
              View Event <i class="fas fa-arrow-right ms-1"></i>
            </a>
          </div>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
    <?php else: ?>
      <div class="no-events">
        <i class="far fa-calendar-times fa-3x mb-3" style="color: #eee;"></i>
        <h4>No Past Events</h4>
        <p>There are no past events to display at this time.</p>
      </div>
    <?php endif; ?>
    <?= render_pagination($past_page, $total_past_pages, 'past_page') ?>
  </section>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
