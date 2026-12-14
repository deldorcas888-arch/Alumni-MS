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

require_once '../admin/db_connect.php';

// Page-specific variables
$page_title = 'Dashboard';

// Check if user is logged in
if (!isset($_SESSION['alumni_id']) || !is_numeric($_SESSION['alumni_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header('Location: ../alumni_login.php');
    exit();
}

$alumniId = (int)$_SESSION['alumni_id'];

// Fetch alumni info
$alumni = [];
$alumni_query = $conn->prepare("
    SELECT ab.*, u.*, c.course as course_name 
    FROM alumnus_bio ab
    JOIN users u ON ab.users_id = u.users_id
    LEFT JOIN courses c ON ab.courses_id = c.courses_id
    WHERE ab.alumnus_bio_id = ?
    LIMIT 1
");
if ($alumni_query) {
    $alumni_query->bind_param("i", $alumniId);
    if ($alumni_query->execute()) {
        $result = $alumni_query->get_result();
        $alumni = $result->fetch_assoc();
    } else {
        die("Error executing query: " . $conn->error);
    }
    $alumni_query->close();
} else {
    die("Error preparing query: " . $conn->error);
}

function getCount($conn, $query) {
    $result = $conn->query($query);
    if ($result) {
        return $result->fetch_assoc()['count'] ?? 0;
    }
    return 0;
}

$events_count = getCount($conn, "SELECT COUNT(*) as count FROM events WHERE DATE(schedule) >= CURDATE() AND `delete` IS NULL");
$jobs_count = getCount($conn, "SELECT COUNT(*) as count FROM job_listings WHERE `delete` IS NULL");
$forum_count = getCount($conn, "SELECT COUNT(*) as count FROM forum_topics WHERE `delete` IS NULL");

$recent_events = [];
$events_query = $conn->query("
    SELECT 
        e.events_id, 
        e.title, 
        e.content, 
        e.schedule,
        COUNT(ec.event_commits_id) as attendee_count
    FROM events e
    LEFT JOIN event_commits ec ON e.events_id = ec.events_id
    WHERE e.schedule >= CURDATE() 
    AND e.`delete` IS NULL 
    GROUP BY e.events_id
    ORDER BY e.schedule ASC 
    LIMIT 5
");
if ($events_query) {
    $recent_events = $events_query->fetch_all(MYSQLI_ASSOC);
}

$recent_jobs = [];
$jobs_query = $conn->query("SELECT * FROM job_listings WHERE `delete` IS NULL ORDER BY date_created DESC LIMIT 5");
if ($jobs_query) {
    $recent_jobs = $jobs_query->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= htmlspecialchars($page_title) ?></title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  
  <style>
    /* Background image with overlay */
    body {
      min-height: 100vh;
      background-image: url('https://images.unsplash.com/photo-1504384308090-c894fdcc538d?auto=format&fit=crop&w=1470&q=80');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      position: relative;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      color: #f8f9fa;
      padding-bottom: 5rem; /* space for footer */
    }
    /* Overlay */
    body::before {
      content: "";
      position: fixed;
      inset: 0;
      background: rgba(0,0,0,0.6);
      z-index: -1;
    }
    /* Container with padding and max width */
    .container-fluid.py-4 {
      max-width: 1200px;
      margin: 0 auto;
      padding-left: 2rem;
      padding-right: 2rem;
    }
    /* Header styling */
    h2.mb-0 {
      font-weight: 700;
      font-size: 2rem;
    }
    /* Badge with light background */
    .badge.bg-light.text-dark {
      font-size: 0.9rem;
      padding: 0.5rem 1rem;
      border-radius: 50px;
      box-shadow: 0 0 6px rgba(0,0,0,0.3);
    }
    /* Card style for stats and lists */
    .card {
      background: rgba(255, 255, 255, 0.9);
      border: none;
      border-radius: 12px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.3);
      color: #212529; /* Dark text for readability */
      transition: transform 0.25s ease, box-shadow 0.25s ease;
    }
    .card:hover {
      transform: translateY(-6px);
      box-shadow: 0 15px 30px rgba(0,0,0,0.5);
    }
    /* Card body padding */
    .card-body {
      padding: 1.5rem;
    }
    /* Dashboard card inner icons background */
    .bg-primary.bg-opacity-10,
    .bg-success.bg-opacity-10,
    .bg-warning.bg-opacity-10 {
      background-color: rgba(0 0 0 / 0.05) !important;
      display: flex;
      align-items: center;
      justify-content: center;
      width: 50px;
      height: 50px;
      border-radius: 50%;
      font-size: 1.4rem;
      color: inherit;
    }
    /* Recent lists styling */
    .list-group-item {
      background: transparent;
      border: none;
      border-bottom: 1px solid rgba(0, 0, 0, 0.1);
      color: #212529;
      padding: 1rem 1.25rem;
      transition: background-color 0.3s ease;
    }
    .list-group-item:hover {
      background-color: rgba(0, 0, 0, 0.1);
      cursor: pointer;
      text-decoration: none;
      color: #000;
    }
    .hover-bg-light:hover {
      background-color: rgba(0, 0, 0, 0.1) !important;
    }
    /* Card headers */
    .card-header {
      background: transparent;
      border-bottom: 1px solid rgba(0,0,0,0.1);
      color: #212529;
      font-weight: 600;
      font-size: 1.1rem;
    }
    /* Link styles */
    a.text-decoration-none {
      color: #212529;
    }
    a.text-decoration-none:hover {
      color: #ffc107;
      text-decoration: none;
    }
    /* Badge Apply button */
    .badge.bg-success.bg-opacity-10.text-success {
      font-weight: 600;
      padding: 0.3rem 0.7rem;
      border-radius: 50px;
      font-size: 0.85rem;
      user-select: none;
    }
    /* Responsive adjustments */
    @media (max-width: 767.98px) {
      .container-fluid.py-4 {
        padding-left: 1rem;
        padding-right: 1rem;
      }
      .card-body {
        padding: 1rem;
      }
    }
    /* Footer */
    
  </style>
</head>
<body>

<div class="container-fluid py-4">
  <div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-3">
      <h2 class="mb-0">Welcome back, <span class="text-warning"><?= htmlspecialchars(explode(' ', $_SESSION['alumni_name'])[0]); ?></span> 👋</h2>
      <span class="badge bg-light text-dark"><i class="far fa-calendar-alt me-2"></i><?= date('l, F j, Y') ?></span>
    </div>
  </div>

  <!-- Stats Cards -->
  <div class="row g-4 mb-4">
    <div class="col-md-4">
      <div class="card dashboard-card h-100">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <h6 class="text-uppercase text-muted mb-2">Upcoming Events</h6>
            <h2 class="mb-0"><?= number_format($events_count) ?></h2>
          </div>
          <div class="bg-primary bg-opacity-10 text-primary">
            <i class="fas fa-calendar-alt"></i>
          </div>
        </div>
        <a href="index.php?page=events" class="stretched-link"></a>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card dashboard-card h-100">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <h6 class="text-uppercase text-muted mb-2">Job Opportunities</h6>
            <h2 class="mb-0"><?= number_format($jobs_count) ?></h2>
          </div>
          <div class="bg-success bg-opacity-10 text-success">
            <i class="fas fa-briefcase"></i>
          </div>
        </div>
        <a href="index.php?page=jobs" class="stretched-link"></a>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card dashboard-card h-100">
        <div class="card-body d-flex justify-content-between align-items-center">
          <div>
            <h6 class="text-uppercase text-muted mb-2">Forum Discussions</h6>
            <h2 class="mb-0"><?= number_format($forum_count) ?></h2>
          </div>
          <div class="bg-warning bg-opacity-10 text-warning">
            <i class="fas fa-comments"></i>
          </div>
        </div>
        <a href="index.php?page=forums" class="stretched-link"></a>
      </div>
    </div>
  </div>

  <!-- Recent Activities -->
  <div class="row g-4">
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0"><i class="fas fa-calendar text-primary me-2"></i> Recent Events</h5>
          <a href="index.php?page=events" class="btn btn-sm btn-link text-warning text-decoration-none">View All</a>
        </div>
        <div class="card-body p-0">
          <?php if (!empty($recent_events)): ?>
            <div class="list-group list-group-flush">
              <?php foreach ($recent_events as $event): ?>
                <a href="view_event.php?id=<?= $event['events_id'] ?>" class="list-group-item list-group-item-action">
                  <div class="d-flex w-100 justify-content-between">
                    <h6 class="mb-1"><?= htmlspecialchars($event['title']) ?></h6>
                    <small><?= date('M j', strtotime($event['schedule'])) ?></small>
                  </div>
                  <?php if (!empty($event['content'])): ?>
                    <p class="mb-1 small text-muted"><?= htmlspecialchars(substr(strip_tags($event['content']), 0, 100)) ?>...</p>
                  <?php endif; ?>
                  <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted"><?= date('g:i A', strtotime($event['schedule'])) ?></small>
                    <span class="badge bg-light text-dark">
                      <i class="fas fa-users me-1"></i>
                      <?= isset($event['attendee_count']) ? $event['attendee_count'] : '0' ?> attending
                    </span>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="text-center p-4 text-muted">
              No upcoming events scheduled.
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0"><i class="fas fa-briefcase text-success me-2"></i> Recent Job Postings</h5>
          <a href="index.php?page=jobs" class="btn btn-sm btn-link text-success text-decoration-none">View All</a>
        </div>
        <div class="card-body">
          <?php
          $recent_jobs = $conn->query("SELECT * FROM job_listings WHERE `delete` IS NULL ORDER BY date_created DESC LIMIT 5");
          if ($recent_jobs && $recent_jobs->num_rows > 0):
            while ($job = $recent_jobs->fetch_assoc()):
          ?>
            <a href="#" class="text-decoration-none text-dark hover-bg-light d-block p-3 rounded">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h6 class="mb-1"><?= htmlspecialchars($job['job_title']) ?></h6>
                  <small class="text-muted">
                    <i class="fas fa-building me-1"></i> <?= htmlspecialchars($job['company']) ?>
                    <?php if (!empty($job['location'])): ?>
                      <span class="mx-2">•</span>
                      <i class="fas fa-map-marker-alt me-1"></i> <?= htmlspecialchars($job['location']) ?>
                    <?php endif; ?>
                  </small>
                </div>
                <span class="badge bg-success bg-opacity-10 text-success">Apply</span>
              </div>
            </a>
          <?php 
            endwhile;
          else:
          ?>
            <p class="text-muted">No recent job postings</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
