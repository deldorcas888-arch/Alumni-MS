<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['login_role']) || $_SESSION['login_role'] !== 'Admin') {
    header("Location: ../index.php");
    exit();
}

// Fetch job listings (only not deleted)
$sql = "SELECT * FROM job_listings WHERE `delete` IS NULL ORDER BY date_created DESC";
$result = $conn->query($sql);

if (!$result) {
    die("Database query failed: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin - Job Listings</title>

<!-- Bootstrap 5 CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Font Awesome -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

<style>
body {
    padding-top: 56px;
}
#content {
    margin-left: 250px;
    padding: 20px;
}

/* Make modal content scrollable */
.modal-dialog-scrollable .modal-content {
    max-height: calc(100vh - 200px);
    overflow-y: auto;
}

/* Ensure form elements don't overflow */
.modal-body {
    padding: 20px;
}

/* Adjust modal header and footer to be fixed */
.modal-header, .modal-footer {
    flex-shrink: 0;
}
.job-item {
    cursor: pointer;
    transition: background 0.2s;
}
.job-item:hover {
    background-color: #f8f9fa;
}
.job-badge {
    font-size: 0.85em;
}
.offcanvas-body {
    overflow-y: auto;
}
.offcanvas-actions .btn {
    margin-right: 10px;
}
.company-logo {
    max-width: 100%;
    height: auto;
    object-fit: contain;
    margin-bottom: 15px;
    border-radius: 8px;
}
</style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div id="content">
    <?php include 'topbar.php'; ?>

    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4><i class="fas fa-briefcase me-2"></i>Job Listings</h4>
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#postJobModal">
                <i class="fas fa-plus"></i> Post New Job
            </button>
        </div>

        <!-- Job List -->
        <div class="list-group shadow-sm">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php
                        $status = strtolower($row['status']);
                        $badgeClass = 'bg-secondary';
                        if ($status === 'published') $badgeClass = 'bg-success';
                        elseif ($status === 'draft') $badgeClass = 'bg-warning text-dark';
                        elseif ($status === 'closed') $badgeClass = 'bg-danger';
                    ?>
                    <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-start job-item" 
                       data-bs-toggle="offcanvas" 
                       href="#jobDetailsCanvas" 
                       data-job='<?= json_encode($row) ?>'>
                        <div>
                            <div class="fw-bold"><?= htmlspecialchars($row['job_title']) ?></div>
                            <small class="text-muted"><?= htmlspecialchars($row['company']) ?> - <?= htmlspecialchars($row['location']) ?></small>
                        </div>
                        <span class="badge <?= $badgeClass ?> rounded-pill"><?= htmlspecialchars($row['status']) ?></span>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="text-center py-3">No jobs found</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Offcanvas for Job Details -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="jobDetailsCanvas">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title" id="jobDetailsTitle">Job Details</h5>
    <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body">
    <!-- Company Logo -->
    <img id="jobLogo" class="company-logo" src="" alt="Company Logo" style="display:none;">

    <div class="offcanvas-actions mb-3">
        <a href="#" id="editJobBtn" class="btn btn-warning"><i class="fas fa-edit me-1"></i> Edit</a>
        <a href="#" id="deleteJobBtn" class="btn btn-danger"><i class="fas fa-trash me-1"></i> Delete</a>
    </div>

    <p><strong>Company:</strong> <span id="jobCompany"></span></p>
    <p><strong>Location:</strong> <span id="jobLocation"></span></p>
    <p><strong>Job Type:</strong> <span id="jobType"></span></p>
    <p><strong>Salary Range:</strong> <span id="jobSalary"></span></p>
    <p><strong>Status:</strong> <span id="jobStatus"></span></p>
    <p><strong>Posted:</strong> <span id="jobPosted"></span></p>
    <p><strong>Deadline:</strong> <span id="jobDeadline"></span></p>
    <p><strong>Contact Email:</strong> <span id="jobEmail"></span></p>
    <hr>
    <p><strong>Company Description:</strong><br><span id="jobCompanyDesc"></span></p>
    <p><strong>Job Description:</strong><br><span id="jobDescription"></span></p>
    <p><strong>Requirements:</strong><br><span id="jobRequirements"></span></p>
    <p><strong>Benefits:</strong><br><span id="jobBenefits"></span></p>
    <p><strong>Application Instructions:</strong><br><span id="jobInstructions"></span></p>
  </div>
</div>

<!-- Post Job Modal -->
<div class="modal fade" id="postJobModal" tabindex="-1" aria-labelledby="postJobModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <form id="postJobForm" autocomplete="off">
        <div class="modal-header">
          <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Post New Job</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <?php include 'job_form_fields.php'; ?>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Post Job</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
$(document).ready(function(){
    // Handle job item clicks
    $('.job-item').click(function(){
        var job = $(this).data('job');
        showJobDetails(job);
    });

    // Handle form submission
    $('#postJobForm').on('submit', function(e) {
        e.preventDefault();
        
        var form = $(this);
        var submitBtn = form.find('button[type="submit"]');
        var originalBtnText = submitBtn.html();
        
        // Show loading state
        submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...');
        
        // Get form data
        var formData = new FormData(this);
        
        // Add action to form data
        formData.append('action', 'save_job');
        
        // Submit form via AJAX
        $.ajax({
            url: 'ajax.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                console.log('Response:', response);
                
                if (response.status === 'success') {
                    // Show success message
                    alert('Job posted successfully!');
                    
                    // Close modal
                    var modal = bootstrap.Modal.getInstance(document.getElementById('postJobModal'));
                    if (modal) {
                        modal.hide();
                    }
                    
                    // Reload the page to show the new job
                    location.reload();
                } else {
                    // Show error message
                    alert('Error: ' + (response.message || 'Failed to save job'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Error:', error);
                alert('An error occurred while saving the job. Please try again.');
            },
            complete: function() {
                // Restore button state
                submitBtn.prop('disabled', false).html(originalBtnText);
            }
        });
    });
});

function showJobDetails(job) {
    $('#jobDetailsTitle').text(job.job_title);

    // Logo
    if(job.company_logo){
        $('#jobLogo').attr('src', job.company_logo).show();
    } else {
        $('#jobLogo').hide();
    }

    $('#jobCompany').text(job.company);
    $('#jobLocation').text(job.location);
    $('#jobType').text(job.job_type);
    $('#jobSalary').text(job.salary_range || '-');
    $('#jobStatus').text(job.status);
    $('#jobPosted').text(new Date(job.date_created).toLocaleDateString());
    $('#jobDeadline').text(job.application_deadline ? new Date(job.application_deadline).toLocaleDateString() : '-');
    $('#jobEmail').html(job.contact_email ? '<a href="mailto:'+job.contact_email+'">'+job.contact_email+'</a>' : '-');
    $('#jobCompanyDesc').text(job.company_description || '-');
    $('#jobDescription').text(job.description || '-');
    $('#jobRequirements').text(job.requirements || '-');
    $('#jobBenefits').text(job.benefits || '-');
    $('#jobInstructions').text(job.application_instructions || '-');

    // Set Edit/Delete buttons URLs
    $('#editJobBtn').attr('href', 'index.php?page=edit_job&id=' + job.job_listings_id);
    $('#deleteJobBtn').attr('href', 'index.php?page=delete_job&id=' + job.job_listings_id)
        .off('click').on('click', function(e){
            e.preventDefault();
            if(confirm('Are you sure you want to delete this job?')){
                window.location.href = $(this).attr('href');
            }
        });
}
</script>

</body>
</html>
