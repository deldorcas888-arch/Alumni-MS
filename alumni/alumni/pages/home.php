<?php
require_once '../admin/db_connect.php';

if (!isset($_SESSION['alumni_id']) || !is_numeric($_SESSION['alumni_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header('Location: ../alumni_login.php');
    exit();
}

function getCount($conn, $query) {
    $result = $conn->query($query);
    if ($result) {
        return (int)($result->fetch_assoc()['count'] ?? 0);
    }
    error_log('Alumni dashboard count query failed: ' . $conn->error);
    return null;
}

$dashboard_error = false;
$events_count = getCount($conn, "SELECT COUNT(*) AS count FROM events WHERE DATE(schedule) >= CURDATE() AND `delete` IS NULL");
$jobs_count = getCount($conn, "SELECT COUNT(*) AS count FROM job_listings WHERE `delete` IS NULL");
$forum_count = getCount($conn, "SELECT COUNT(*) AS count FROM forum_topics WHERE `delete` IS NULL");
$dashboard_error = $events_count === null || $jobs_count === null || $forum_count === null;

$recent_events = [];
$events_error = false;
$events_query = $conn->query("
    SELECT e.events_id, e.title, e.content, e.schedule,
           COUNT(ec.event_commits_id) AS attendee_count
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
} else {
    error_log('Alumni dashboard events query failed: ' . $conn->error);
    $dashboard_error = true;
    $events_error = true;
}

$recent_jobs = [];
$jobs_error = false;
$jobs_query = $conn->query("SELECT * FROM job_listings WHERE `delete` IS NULL ORDER BY date_created DESC LIMIT 5");
if ($jobs_query) {
    $recent_jobs = $jobs_query->fetch_all(MYSQLI_ASSOC);
} else {
    error_log('Alumni dashboard jobs query failed: ' . $conn->error);
    $dashboard_error = true;
    $jobs_error = true;
}

$alumni_name = trim($_SESSION['alumni_name'] ?? 'Alumni');
$first_name = explode(' ', $alumni_name)[0] ?: 'Alumni';
?>

<section class="portal-dashboard">
  <?php if ($dashboard_error): ?>
    <div class="alert alert-warning" role="status">
      Some dashboard information could not be loaded. Please try again later.
    </div>
  <?php endif; ?>
  <header class="portal-welcome mb-4">
    <div>
      <p class="portal-eyebrow mb-2">ALUMNI COMMUNITY</p>
      <h1 class="mb-2">Welcome back, <?= htmlspecialchars($first_name, ENT_QUOTES, 'UTF-8') ?></h1>
      <p class="mb-0">Your community, career opportunities, and upcoming events — all in one place.</p>
    </div>
    <div class="portal-date">
      <i class="far fa-calendar me-2" aria-hidden="true"></i><?= date('l, F j, Y') ?>
    </div>
  </header>

  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <a class="portal-stat-card" href="homepage.php?page=events">
        <span class="portal-stat-icon portal-stat-icon--gold"><i class="fas fa-calendar-days" aria-hidden="true"></i></span>
        <span class="portal-stat-copy"><span>Upcoming events</span><strong><?= $events_count === null ? '—' : number_format($events_count) ?></strong></span>
        <i class="fas fa-arrow-up-right-from-square portal-stat-arrow" aria-hidden="true"></i>
      </a>
    </div>
    <div class="col-md-4">
      <a class="portal-stat-card" href="homepage.php?page=jobs">
        <span class="portal-stat-icon portal-stat-icon--green"><i class="fas fa-briefcase" aria-hidden="true"></i></span>
        <span class="portal-stat-copy"><span>Career opportunities</span><strong><?= $jobs_count === null ? '—' : number_format($jobs_count) ?></strong></span>
        <i class="fas fa-arrow-up-right-from-square portal-stat-arrow" aria-hidden="true"></i>
      </a>
    </div>
    <div class="col-md-4">
      <a class="portal-stat-card" href="homepage.php?page=forum">
        <span class="portal-stat-icon portal-stat-icon--blue"><i class="fas fa-comments" aria-hidden="true"></i></span>
        <span class="portal-stat-copy"><span>Community discussions</span><strong><?= $forum_count === null ? '—' : number_format($forum_count) ?></strong></span>
        <i class="fas fa-arrow-up-right-from-square portal-stat-arrow" aria-hidden="true"></i>
      </a>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-xl-7">
      <section class="card portal-feed h-100">
        <div class="card-header d-flex align-items-center justify-content-between">
          <div>
            <h2 class="h5 mb-1">Upcoming events</h2>
            <p class="small text-muted mb-0">Catch up with your alumni community</p>
          </div>
          <a class="btn btn-sm btn-outline-primary" href="homepage.php?page=events">Browse events</a>
        </div>
        <?php if ($recent_events): ?>
          <div class="list-group list-group-flush">
            <?php foreach ($recent_events as $event): ?>
              <a class="list-group-item list-group-item-action portal-feed-item"
                 href="homepage.php?page=view_event&id=<?= (int)$event['events_id'] ?>">
                <span class="portal-event-date">
                  <strong><?= !empty($event['schedule']) ? date('d', strtotime($event['schedule'])) : '--' ?></strong>
                  <span><?= !empty($event['schedule']) ? date('M', strtotime($event['schedule'])) : '' ?></span>
                </span>
                <span class="portal-feed-copy">
                  <strong><?= htmlspecialchars($event['title'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                  <?php if (!empty($event['content'])): ?>
                    <span><?= htmlspecialchars(substr(trim(strip_tags($event['content'])), 0, 120), ENT_QUOTES, 'UTF-8') ?>...</span>
                  <?php endif; ?>
                  <small><i class="far fa-clock me-1" aria-hidden="true"></i><?= !empty($event['schedule']) ? date('g:i A', strtotime($event['schedule'])) : 'Time to be announced' ?> <span class="mx-2">·</span><i class="fas fa-users me-1" aria-hidden="true"></i><?= (int)$event['attendee_count'] ?> attending</small>
                </span>
                <i class="fas fa-chevron-right portal-feed-chevron" aria-hidden="true"></i>
              </a>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="portal-empty-state">
            <span class="portal-empty-icon"><i class="far fa-calendar" aria-hidden="true"></i></span>
            <strong><?= $events_error ? 'Events could not be loaded' : 'No upcoming events yet' ?></strong>
            <span><?= $events_error ? 'Please refresh the page or try again later.' : 'Check back soon for alumni gatherings and activities.' ?></span>
          </div>
        <?php endif; ?>
      </section>
    </div>

    <div class="col-xl-5">
      <section class="card portal-feed h-100">
        <div class="card-header d-flex align-items-center justify-content-between">
          <div>
            <h2 class="h5 mb-1">Career opportunities</h2>
            <p class="small text-muted mb-0">New roles from your network</p>
          </div>
          <a class="btn btn-sm btn-outline-primary" href="homepage.php?page=jobs">Browse jobs</a>
        </div>
        <?php if ($recent_jobs): ?>
          <div class="list-group list-group-flush">
            <?php foreach ($recent_jobs as $job): ?>
              <a class="list-group-item list-group-item-action portal-job-item" href="homepage.php?page=jobs">
                <span class="portal-job-icon"><i class="fas fa-briefcase" aria-hidden="true"></i></span>
                <span class="portal-feed-copy">
                  <strong><?= htmlspecialchars($job['job_title'] ?? 'Opportunity', ENT_QUOTES, 'UTF-8') ?></strong>
                  <span><?= htmlspecialchars($job['company'] ?? '', ENT_QUOTES, 'UTF-8') ?><?php if (!empty($job['location'])): ?> <span class="mx-1">·</span> <?= htmlspecialchars($job['location'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?></span>
                  <small>View opportunity <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></small>
                </span>
              </a>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="portal-empty-state">
            <span class="portal-empty-icon"><i class="fas fa-briefcase" aria-hidden="true"></i></span>
            <strong><?= $jobs_error ? 'Job postings could not be loaded' : 'No job postings just yet' ?></strong>
            <span><?= $jobs_error ? 'Please refresh the page or try again later.' : 'Explore the jobs page again soon for new openings.' ?></span>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>
</section>
