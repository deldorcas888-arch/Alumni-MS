<?php 
// Main jobs listing page for alumni
$db_connect_path = __DIR__ . '/../admin/db_connect.php';
if (!file_exists($db_connect_path)) die("Database connection file not found.");
require_once $db_connect_path;

// Check if table exists
$table_check = $conn->query("SHOW TABLES LIKE 'job_listings'");
if ($table_check->num_rows == 0) die("Error: The 'job_listings' table does not exist.");

// Fetch job postings
$jobs = $conn->query("SELECT * FROM job_listings WHERE `delete` IS NULL ORDER BY date_created DESC");
if ($jobs === false) die("Error executing query: " . $conn->error);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Job Opportunities - UNREConnect</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="../admin/assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #f4f6f9; font-family:'Segoe UI', sans-serif; color:#333; }
.job-card { transition: transform 0.3s ease, box-shadow 0.3s ease; cursor: pointer; border-radius:10px; }
.job-card:hover { transform: translateY(-10px); box-shadow: 0 15px 30px rgba(0,0,0,0.15); }
.job-card .card-body { display:flex; flex-direction:column; height:100%; }
.job-card h5 { color:#2c3e50; font-weight:700; }
.job-card p { color:#7f8c8d; }
.btn-view-job { margin-top:auto; transition: all 0.3s ease; }
.btn-view-job:hover { transform: translateY(-2px); box-shadow:0 4px 12px rgba(52,152,219,0.3); }
.section-title { text-align:center; margin-bottom:2rem; }
.alert-info { border-radius:10px; }
</style>
</head>
<body>

<div class="container my-5">
    <div class="section-title">
        <h2 class="fw-bold">Available Job Opportunities</h2>
        <p class="text-muted fs-5">Browse through the latest job postings from our partner companies</p>
    </div>

    <?php if($jobs->num_rows > 0): ?>
        <div class="row g-4">
            <?php while($row = $jobs->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card job-card shadow-sm h-100">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?= htmlspecialchars($row['job_title']) ?></h5>
                            <p class="card-subtitle mb-2"><i class="fas fa-building me-1 text-primary"></i><?= htmlspecialchars($row['company']) ?></p>
                            <p class="card-text mb-2"><i class="fas fa-map-marker-alt me-1 text-danger"></i><?= htmlspecialchars($row['location'] ?? 'Not specified') ?></p>
                            <p class="card-text mt-auto"><small class="text-muted">Posted on <?= date('M d, Y', strtotime($row['date_created'])) ?></small></p>
                            <button class="btn btn-outline-primary btn-view-job mt-3" data-id="<?= $row['job_listings_id'] ?>">
                                <i class="fas fa-eye me-1"></i> View Details
                            </button>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center mt-4">
            <i class="fas fa-info-circle me-2"></i> No job postings available at the moment. Please check back later.
        </div>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Modal function
function uni_modal(title, url, size = '') {
    $('#uni_modal .modal-title').html(title);
    $('#uni_modal .modal-body').html(loading());
    if (size != '') {
        $('#uni_modal .modal-dialog').addClass(size);
    } else {
        $('#uni_modal .modal-dialog').removeAttr('class').addClass('modal-dialog modal-md');
    }
    $('#uni_modal').modal('show');
    $.ajax({
        url: url,
        error: function() {
            alert('An error occurred');
            $('#uni_modal').modal('hide');
        },
        success: function(resp) {
            if (resp) {
                $('#uni_modal .modal-body').html(resp);
            } else {
                $('#uni_modal').modal('hide');
                alert('An error occurred');
            }
        },
        complete: function() {
            $('[data-toggle="tooltip"]').tooltip();
        }
    });
}

// Loading indicator
function loading() {
    return '<div class="text-center p-4"><div class="spinner-border text-primary" role="status"><span class="sr-only">Loading...</span></div></div>';
}

document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('.btn-view-job').forEach(function(btn) {
        btn.addEventListener('click', function(){
            const jobId = this.dataset.id;
            uni_modal("Job Details", "view_jobs.php?id=" + jobId, 'large');
        });
    });
});
</script>

<!-- Modal -->
<div class="modal fade" id="uni_modal" role="dialog" tabindex="-1">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"></div>
        </div>
    </div>
</div>

</body>
</html>
