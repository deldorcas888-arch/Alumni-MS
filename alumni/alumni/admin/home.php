<?php
session_start();
include 'db_connect.php';

// Redirect if not admin
if (!isset($_SESSION['login_id']) || $_SESSION['login_role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}

// Dashboard counts
$alumni_count = $conn->query("SELECT COUNT(*) AS count FROM users WHERE role = 'alumnus' AND account_status = 'Approved'")->fetch_assoc()['count'];
$pending_alumni_count = $conn->query("SELECT COUNT(*) AS count FROM users WHERE role = 'alumnus' AND account_status = 'Pending'")->fetch_assoc()['count'];
$events_count = $conn->query("SELECT COUNT(*) AS count FROM events WHERE DATE(schedule) >= CURDATE()")->fetch_assoc()['count'];
$jobs_count = $conn->query("SELECT COUNT(*) AS count FROM job_listings")->fetch_assoc()['count'];
$messages_count = $conn->query("SELECT COUNT(*) AS count FROM forum_comments")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Admin Dashboard - UNREConnect</title>

<!-- Bootstrap 4 & Font Awesome -->
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" />

<style>
/* Sidebar & Topbar from previous styles (keep them included here) */

/* Page content wrapper */
#page-content-wrapper {
    margin-left: 220px;
    padding: 120px 30px 30px 30px;
    background: linear-gradient(135deg, #e0f2e9, #ffffff);
    min-height: 100vh;
}

/* Dashboard cards */
.dashboard-card {
    border-radius: 1rem;
    box-shadow: 0 8px 20px rgba(0,0,0,0.08);
    transition: transform 0.3s, box-shadow 0.3s;
    color: #fff;
}
.dashboard-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.15);
}

/* Card backgrounds */
.bg-success { background: linear-gradient(135deg, #28a745, #1e7e34); }
.bg-warning { background: linear-gradient(135deg, #ffc107, #e0a800); color: #000 !important; }
.bg-info { background: linear-gradient(135deg, #17a2b8, #117a8b); }
.bg-primary { background: linear-gradient(135deg, #007bff, #0056b3); }

/* Recent activities cards */
.card {
    border-radius: 1rem;
    box-shadow: 0 6px 18px rgba(0,0,0,0.08);
    transition: transform 0.3s, box-shadow 0.3s;
}
.card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(0,0,0,0.12);
}

/* Badges */
.badge {
    font-weight: 600;
}

/* Headers */
h2 {
    font-weight: 700;
    color: #004d25;
    margin-bottom: 1.5rem;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    #page-content-wrapper { margin-left: 0; padding-top: 140px; }
    .dashboard-card { margin-bottom: 1rem; }
}
</style>
</head>

<body>
<?php include 'sidebar.php'; ?>
<?php include 'topbar.php'; ?>

<div id="page-content-wrapper">
    <h2>Admin Dashboard</h2>

    <!-- Top Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card dashboard-card bg-success p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3><?= number_format($alumni_count) ?></h3>
                        <p>Verified Alumni</p>
                    </div>
                    <i class="fas fa-user-graduate fa-3x"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card dashboard-card bg-warning p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3><?= number_format($pending_alumni_count) ?></h3>
                        <p>Pending Verification</p>
                    </div>
                    <i class="fas fa-user-clock fa-3x"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card dashboard-card bg-info p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3><?= number_format($events_count) ?></h3>
                        <p>Upcoming Events</p>
                    </div>
                    <i class="fas fa-calendar-alt fa-3x"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card dashboard-card bg-primary p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3><?= number_format($jobs_count) ?></h3>
                        <p>Jobs Posted</p>
                    </div>
                    <i class="fas fa-briefcase fa-3x"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card p-3">
                <h5 class="mb-3"><i class="fas fa-users"></i> Recent Alumni Registrations</h5>
                <?php
                $recent_alumni = $conn->query("
                    SELECT u.firstname, u.lastname, a.status, u.date_created 
                    FROM alumnus_bio a 
                    INNER JOIN users u ON u.users_id = a.users_id 
                    ORDER BY u.date_created DESC 
                    LIMIT 5
                ");
                if ($recent_alumni->num_rows > 0):
                    while ($alumni = $recent_alumni->fetch_assoc()):
                ?>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <strong><?= htmlspecialchars($alumni['firstname'] . ' ' . $alumni['lastname']) ?></strong>
                            <br><small class="text-muted"><?= date('M d, Y', strtotime($alumni['date_created'])) ?></small>
                        </div>
                        <span class="badge badge-<?= $alumni['status'] == 1 ? 'success' : 'warning' ?>">
                            <?= $alumni['status'] == 1 ? 'Verified' : 'Pending' ?>
                        </span>
                    </div>
                <?php endwhile; else: ?>
                    <p class="text-muted">No recent registrations</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-md-6 mb-4">
            <div class="card p-3">
                <h5 class="mb-3"><i class="fas fa-calendar"></i> Recent Events</h5>
                <?php
                $recent_events = $conn->query("SELECT * FROM events ORDER BY date_created DESC LIMIT 5");
                if ($recent_events->num_rows > 0):
                    while ($event = $recent_events->fetch_assoc()):
                ?>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <strong><?= htmlspecialchars($event['title']) ?></strong>
                            <br><small class="text-muted"><?= date('M d, Y', strtotime($event['schedule'])) ?></small>
                        </div>
                        <a href="events.php" class="btn btn-sm btn-outline-primary">View</a>
                    </div>
                <?php endwhile; else: ?>
                    <p class="text-muted">No recent events</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

</body>
</html>
