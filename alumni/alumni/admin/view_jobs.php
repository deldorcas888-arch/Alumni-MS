<?php 
include 'db_connect.php';

if(!isset($_GET['id']) || !is_numeric($_GET['id'])){
    die("<div class='alert alert-danger'>Invalid job ID.</div>");
}

$id = intval($_GET['id']);
$qry = $conn->query("
    SELECT j.*, CONCAT(u.firstname, ' ', u.lastname) as posted_by 
    FROM job_listings j
    LEFT JOIN users u ON j.users_id = u.users_id
    WHERE j.job_listings_id = $id AND j.`delete` IS NULL
");

if($qry->num_rows === 0) {
    die("<div class='alert alert-danger'>Job posting not found or has been removed.</div>");
}

$job = $qry->fetch_assoc();

// Format dates
$date_posted = date('F j, Y', strtotime($job['date_created']));
$deadline = !empty($job['application_deadline']) ? date('F j, Y', strtotime($job['application_deadline'])) : 'Not specified';

// Status badge
$status_class = '';
switch($job['status']) {
    case 'Published': $status_class = 'success'; break;
    case 'Draft': $status_class = 'secondary'; break;
    case 'Closed': $status_class = 'danger'; break;
    default: $status_class = 'info';
}
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8">
            <!-- Job Header -->
            <div class="d-flex justify-content-between align-items-start mb-4">
                <div>
                    <h2 class="mb-2"><?php echo htmlspecialchars($job['job_title']) ?></h2>
                    <h4 class="text-muted"><?php echo htmlspecialchars($job['company']) ?></h4>
                    <div class="d-flex align-items-center text-muted mb-3">
                        <span class="mr-3"><i class="fas fa-map-marker-alt mr-1"></i> <?php echo htmlspecialchars($job['location']) ?></span>
                        <span class="mr-3"><i class="fas fa-briefcase mr-1"></i> <?php echo htmlspecialchars($job['job_type']) ?></span>
                        <span><i class="far fa-clock mr-1"></i> Posted on <?php echo $date_posted ?></span>
                    </div>
                </div>
                <span class="badge badge-<?php echo $status_class ?> badge-pill p-2">
                    <?php echo htmlspecialchars($job['status']) ?>
                </span>
            </div>

            <!-- Job Details -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Job Description</h5>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <?php echo !empty($job['description']) ? nl2br(htmlspecialchars($job['description'])) : 'No description provided.'; ?>
                    </div>

                    <?php if(!empty($job['requirements'])): ?>
                    <h5>Requirements</h5>
                    <div class="mb-4">
                        <?php echo nl2br(htmlspecialchars($job['requirements'])); ?>
                    </div>
                    <?php endif; ?>

                    <?php if(!empty($job['benefits'])): ?>
                    <h5>Benefits</h5>
                    <div class="mb-4">
                        <?php echo nl2br(htmlspecialchars($job['benefits'])); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Company Information -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">About the Company</h5>
                </div>
                <div class="card-body">
                    <?php if(!empty($job['company_website'])): ?>
                    <p>
                        <i class="fas fa-globe mr-2"></i> 
                        <a href="<?php echo htmlspecialchars($job['company_website']) ?>" target="_blank">
                            <?php echo htmlspecialchars($job['company_website']) ?>
                        </a>
                    </p>
                    <?php endif; ?>
                    
                    <?php if(!empty($job['company_description'])): ?>
                    <div class="mt-3">
                        <?php echo nl2br(htmlspecialchars($job['company_description'])); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <!-- Application Details -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Job Details</h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled">
                        <li class="mb-3">
                            <h6 class="text-muted mb-1">Job Type</h6>
                            <div><?php echo htmlspecialchars($job['job_type']) ?></div>
                        </li>
                        <li class="mb-3">
                            <h6 class="text-muted mb-1">Location</h6>
                            <div><?php echo htmlspecialchars($job['location']) ?></div>
                        </li>
                        <li class="mb-3">
                            <h6 class="text-muted mb-1">Salary Range</h6>
                            <div><?php echo !empty($job['salary_range']) ? htmlspecialchars($job['salary_range']) : 'Not specified' ?></div>
                        </li>
                        <li class="mb-3">
                            <h6 class="text-muted mb-1">Application Deadline</h6>
                            <div><?php echo $deadline ?></div>
                        </li>
                        <li class="mb-3">
                            <h6 class="text-muted mb-1">Posted By</h6>
                            <div><?php echo htmlspecialchars($job['posted_by']) ?></div>
                        </li>
                    </ul>

                    <?php if(!empty($job['contact_email'])): ?>
                    <div class="mt-4">
                        <h6 class="text-muted mb-2">Contact Information</h6>
                        <p class="mb-1">
                            <i class="fas fa-envelope mr-2"></i>
                            <a href="mailto:<?php echo htmlspecialchars($job['contact_email']) ?>">
                                <?php echo htmlspecialchars($job['contact_email']) ?>
                            </a>
                        </p>
                    </div>
                    <?php endif; ?>

                    <?php if(!empty($job['application_instructions'])): ?>
                    <div class="mt-4">
                        <h6 class="text-muted mb-2">How to Apply</h6>
                        <div><?php echo nl2br(htmlspecialchars($job['application_instructions'])) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal-footer display">
    <div class="col-md-12">
        <button class="btn btn-secondary" data-dismiss="modal">
            <i class="fas fa-times mr-1"></i> Close
        </button>
        <?php if(isset($_SESSION['login_id'])): ?>
            <button class="btn btn-primary edit_career" data-id="<?php echo $id ?>">
                <i class="fas fa-edit mr-1"></i> Edit
            </button>
        <?php endif; ?>
    </div>
</div>

<style>
    #uni_modal .modal-footer { display: none; }
    #uni_modal .modal-footer.display { display: block; }
    .card { border: none; box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15) !important; }
    .card-header { background-color: #f8f9fc !important; }
    h1, h2, h3, h4, h5, h6 { color: #2c3e50; }
    .text-muted { color: #6c757d !important; }
</style>

<script>
$(document).ready(function() {
    // Handle edit button click
    $('.edit_career').click(function() {
        var id = $(this).data('id');
        uni_modal(
            "<i class='fas fa-edit'></i> Edit Job Posting", 
            "manage_career.php?id=" + id, 
            'large'
        );
    });
});
</script>
